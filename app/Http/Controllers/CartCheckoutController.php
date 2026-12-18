<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductRate;
use App\Models\RentalOrder;
use App\Services\PaymentGatewayService;
use App\Services\RentalAvailabilityService;
use App\Services\RentalBookingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartCheckoutController extends Controller
{
    public function __construct(
        protected RentalAvailabilityService $availabilityService,
        protected RentalBookingService $bookingService,
        protected WhatsAppService $whatsAppService,
        protected PaymentGatewayService $paymentGatewayService
    ) {}

    /**
     * Pastikan akun internal (Admin, Crew, Owner) tidak dapat mengakses keranjang atau melakukan pemesanan.
     */
    protected function ensureCanOrder(): void
    {
        if (Auth::check() && ! Auth::user()->isCustomer()) {
            abort(403, 'Akses Ditolak: Akun internal (Admin, Crew, atau Owner) hanya dapat meninjau katalog dan tidak diperbolehkan melakukan pemesanan sewa.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureCanOrder();

        $cart = $request->session()->get('rental_cart', []);

        // Kelompokkan untuk preview Order Splitting di halaman keranjang
        $groupedPreview = [];
        $grandTotal = 0;

        foreach ($cart as $rowId => $item) {
            $key = $item['start_at_iso'].'|'.$item['due_at_iso'].'|'.$item['rate_code'];
            $groupedPreview[$key]['meta'] = [
                'rate_label' => $item['rate_label'],
                'start_display' => Carbon::parse($item['start_at_iso'])->format('d M Y, H:i'),
                'due_display' => Carbon::parse($item['due_at_iso'])->format('d M Y, H:i'),
                'days' => $item['rental_days_count'],
            ];
            $groupedPreview[$key]['items'][$rowId] = $item;
            $grandTotal += $item['line_total'];
        }

        $user = Auth::user();
        $profile = $user?->customerProfile;

        return view('cart.index', [
            'cart' => $cart,
            'groupedPreview' => $groupedPreview,
            'grandTotal' => $grandTotal,
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    public function add(Request $request)
    {
        $this->ensureCanOrder();

        // Normalisasi input fallback
        if (! $request->filled('start_time')) {
            $request->merge(['start_time' => '10:00']);
        }
        if (! $request->filled('days') && $request->filled('days_count')) {
            $request->merge(['days' => $request->input('days_count')]);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rate_code' => ['required', 'string', 'in:8_hours,1_day,7_days'],
            'start_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'pickup_method' => ['nullable', 'string', 'in:pickup,delivery'],
        ]);

        $isB2BUser = Auth::check() && Auth::user()->customerProfile?->isB2B();
        $pickupMethod = $data['pickup_method'] ?? 'pickup';
        if ($pickupMethod === 'delivery' && ! $isB2BUser) {
            return back()->withInput()->withErrors([
                'pickup_method' => 'Metode pengantaran hanya berlaku untuk akun Korporat / Perusahaan. Penyewa personal wajib ambil di tempat.',
            ]);
        }

        $startAt = Carbon::parse("{$data['start_date']} {$data['start_time']}", 'Asia/Jakarta');

        // Validasi jam operasional 09:00 - 23:00 WIB
        $minutesOfDay = ((int) $startAt->format('H')) * 60 + ((int) $startAt->format('i'));
        if ($minutesOfDay < 9 * 60 || $minutesOfDay > 23 * 60) {
            return back()->withInput()->withErrors([
                'start_time' => 'Waktu pengambilan alat harus berada pada jam operasional toko (09:00 - 23:00 WIB).',
            ]);
        }

        if ($startAt->lessThan(now()->subMinutes(5))) {
            return back()->withInput()->withErrors([
                'start_date' => 'Waktu pengambilan alat tidak boleh di masa lalu.',
            ]);
        }

        $product = Product::with(['rates', 'inclusions', 'packageComponents.componentProduct'])->findOrFail($data['product_id']);
        $rate = ProductRate::where('product_id', $product->id)
            ->where('rate_code', $data['rate_code'])
            ->where('is_active', true)
            ->firstOrFail();

        $daysCount = ($data['rate_code'] === '7_days') ? 7 : max(1, (int) ($data['days'] ?? 1));
        if ($data['rate_code'] === '8_hours') {
            $dueAt = $startAt->copy()->addHours(8 * $daysCount);
        } elseif ($data['rate_code'] === '7_days') {
            $dueAt = $startAt->copy()->addHours(168);
        } else {
            $dueAt = $startAt->copy()->addHours(24 * $daysCount);
        }

        $cart = $request->session()->get('rental_cart', []);

        // Kunci unik item keranjang: produk + skema durasi + jam mulai + jumlah hari
        $rowId = md5(sprintf('%d|%s|%s|%d', $product->id, $data['rate_code'], $startAt->toIso8601String(), $daysCount));
        $existingQty = $cart[$rowId]['quantity'] ?? 0;
        $requestedTotalQty = $existingQty + (int) $data['quantity'];

        // Cek stok unit fisik (dan SDM Crew jika wajib) yang bebas bentrok
        $availableCount = $this->availabilityService->getAvailableStockCount($product, $startAt, $dueAt);
        if ($availableCount < $requestedTotalQty) {
            return back()->withInput()->withErrors([
                'quantity' => sprintf(
                    'Stok unit fisik / Crew untuk "%s" pada jadwal %s s/d %s hanya tersedia %d set/unit.',
                    $product->name,
                    $startAt->format('d/m/Y H:i'),
                    $dueAt->format('d/m/Y H:i'),
                    $availableCount
                ),
            ]);
        }

        $multiplier = ($data['rate_code'] === '7_days') ? 1 : $daysCount;
        $baseUnitPrice = (float) $rate->price * $multiplier;
        $reqCrew = (int) ($product->required_crew_count ?? 0);
        $crewDailyFee = (float) ($product->crew_daily_fee ?? 0);
        $extraCrewFee = ($reqCrew > 0 && $crewDailyFee > 0) ? ($reqCrew * $crewDailyFee * $daysCount) : 0;
        $unitPrice = $baseUnitPrice + $extraCrewFee;

        $rateLabel = $rate->rate_label;
        if ($data['rate_code'] === '8_hours') {
            $rateLabel .= ($multiplier > 1) ? " ({$multiplier}x 8 Jam / ".($multiplier * 8).' Jam)' : ' (8 Jam)';
        } elseif ($data['rate_code'] === '7_days') {
            $rateLabel .= ' (7 Hari)';
        } else {
            $rateLabel .= ($multiplier > 1) ? " ({$multiplier} Hari)" : ' (1 Hari)';
        }
        if ($reqCrew > 0) {
            $rateLabel .= $crewDailyFee > 0 ? " + Wajib {$reqCrew} Pengawal" : " (Include {$reqCrew} Crew)";
        }

        $cart[$rowId] = [
            'row_id' => $rowId,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'thumbnail_url' => $product->imageUrl(240),
            'brand' => $product->brand,
            'rate_code' => $rate->rate_code,
            'rate_label' => $rateLabel,
            'rental_days_count' => $daysCount,
            'start_at_iso' => $startAt->toIso8601String(),
            'due_at_iso' => $dueAt->toIso8601String(),
            'unit_price' => $unitPrice,
            'quantity' => $requestedTotalQty,
            'line_total' => $unitPrice * $requestedTotalQty,
            'pickup_method' => $pickupMethod,
            'inclusions' => $product->inclusions->map(fn ($inc) => "{$inc->item_name} ({$inc->quantity}x)")->all(),
        ];

        $request->session()->put('rental_cart', $cart);

        return redirect()->route('cart.index')
            ->with('success', sprintf('"%s" berhasil ditambahkan ke keranjang sewa.', $product->name));
    }

    public function remove(Request $request, string $rowId)
    {
        $this->ensureCanOrder();

        $cart = $request->session()->get('rental_cart', []);
        unset($cart[$rowId]);
        $request->session()->put('rental_cart', $cart);

        return redirect()->route('cart.index')
            ->with('success', 'Item dihapus dari keranjang.');
    }

    public function clear(Request $request)
    {
        $this->ensureCanOrder();

        $request->session()->forget('rental_cart');

        return redirect()->route('cart.index')
            ->with('success', 'Keranjang sewa telah dikosongkan.');
    }

    public function checkout(Request $request)
    {
        $this->ensureCanOrder();

        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['identity' => 'Wajib login / daftar akun terlebih dahulu untuk melakukan pemesanan online.']);
        }

        $cart = $request->session()->get('rental_cart', []);
        if (empty($cart)) {
            return redirect()->route('catalog.index')
                ->withErrors(['cart' => 'Keranjang sewa Anda masih kosong.']);
        }

        $validated = $request->validate([
            'customer_type' => ['nullable', 'string', 'in:personal,production_house,corporate_agency'],
            'pickup_method' => ['nullable', 'string', 'in:pickup,delivery'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone_whatsapp' => ['required', 'string', 'max:30'],
            'nik' => ['required', 'string', 'min:8', 'max:32'],
            'instagram_handle' => ['required', 'string', 'max:100'], // Pasal 1.2 S&K
            'address' => ['required', 'string', 'max:500'],
            'company_name' => ['nullable', 'required_if:customer_type,production_house,corporate_agency', 'string', 'max:150'],
            'company_npwp' => ['nullable', 'string', 'max:40'],
            'pic_position' => ['nullable', 'required_if:customer_type,production_house,corporate_agency', 'string', 'max:80'],
            'corporate_po_number' => ['nullable', 'required_if:customer_type,production_house,corporate_agency', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'terms_accepted' => ['accepted'], // Pasal 7 S&K
        ], [
            'instagram_handle.required' => 'Akun Instagram wajib diisi sesuai S&K Pasal 1.2.',
            'terms_accepted.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan REV PICTURE (Pasal 7).',
            'company_name.required_if' => 'Nama Instansi / Production House wajib diisi untuk kategori B2B.',
            'corporate_po_number.required_if' => 'Nomor Purchase Order (PO) / Surat Tugas resmi wajib diisi untuk kategori B2B.',
        ]);

        try {
            $customerType = $validated['customer_type'] ?? 'personal';
            $isB2B = in_array($customerType, ['production_house', 'corporate_agency'], true);
            $pickupMethod = $validated['pickup_method'] ?? 'pickup';

            if (! $isB2B && $pickupMethod === 'delivery') {
                return back()->withInput()->withErrors([
                    'pickup_method' => 'Penyewa personal wajib mengambil alat langsung di tempat (store). Layanan pengantaran hanya untuk Korporat / Perusahaan.',
                ]);
            }
            if (! $isB2B) {
                $pickupMethod = 'pickup';
            }

            $pickupTag = $pickupMethod === 'delivery'
                ? '[Pengambilan: Diantar ke Lokasi (Korporat/Perusahaan)]'
                : '[Pengambilan: Ambil di Tempat (Store)]';
            $combinedNotes = trim($pickupTag.' '.($validated['notes'] ?? ''));

            $order = DB::transaction(function () use ($user, $customerType, $isB2B, $validated, $cart, $combinedNotes) {
                $actorId = (int) $user->id;
                if ($actorId > 0) {
                    DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                }

                $existingProfile = CustomerProfile::where('user_id', $user->id)->first();
                $keepCorpVerified = $isB2B && ($existingProfile?->is_corporate_verified ?? false);

                $profile = CustomerProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'customer_type' => $customerType,
                        'full_name' => $validated['full_name'],
                        'nik' => $validated['nik'],
                        'phone_whatsapp' => $validated['phone_whatsapp'],
                        'instagram_handle' => $validated['instagram_handle'],
                        'address' => $validated['address'],
                        'company_name' => $isB2B ? ($validated['company_name'] ?? null) : null,
                        'company_npwp' => $isB2B ? ($validated['company_npwp'] ?? null) : null,
                        'pic_position' => $isB2B ? ($validated['pic_position'] ?? null) : null,
                        'corporate_po_number' => $isB2B ? ($validated['corporate_po_number'] ?? null) : null,
                        'is_corporate_verified' => $keepCorpVerified, // Wajib diverifikasi Admin/Owner, tidak auto-approve sendiri
                        'terms_accepted_at' => now(),
                        'terms_version' => '1.0',
                    ]
                );

                $cartPayload = [];
                foreach ($cart as $item) {
                    $cartPayload[] = [
                        'product_id' => $item['product_id'],
                        'rate_code' => $item['rate_code'],
                        'start_at' => Carbon::parse($item['start_at_iso'], 'Asia/Jakarta'),
                        'rental_days_count' => $item['rental_days_count'],
                        'quantity' => $item['quantity'],
                    ];
                }

                return $this->bookingService->createBooking(
                    [
                        'user_id' => $user->id,
                        'customer_profile_id' => $profile->id,
                        'name' => $validated['full_name'],
                        'phone' => $validated['phone_whatsapp'],
                        'instagram' => $validated['instagram_handle'],
                        'nik' => $validated['nik'],
                        'notes' => $combinedNotes,
                    ],
                    $cartPayload,
                    'online'
                );
            });

            $request->session()->forget('rental_cart');

            $whatsappBookingUrl = $this->whatsAppService->getBookingWhatsAppUrl($order);
            $autoOpenWhatsapp = $request->boolean('connect_whatsapp', true);

            return redirect()->route('orders.show', $order->order_code)
                ->with('success', 'Pesanan berhasil dibuat! Unit fisik telah dikunci sementara selama 15 menit. Silakan selesaikan pembayaran atau hubungi WhatsApp Admin.')
                ->with('whatsapp_booking_url', $whatsappBookingUrl)
                ->with('auto_open_whatsapp', $autoOpenWhatsapp);
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            if ($sqlState === '23P01') {
                return back()->withInput()->withErrors([
                    'checkout' => 'Maaf, unit fisik pada jadwal yang Anda pilih baru saja dikunci oleh pelanggan lain (bentrok jadwal sewa). Silakan pilih jam atau tanggal lain.',
                ]);
            }

            return back()->withInput()->withErrors([
                'checkout' => 'Terjadi kendala saat memproses pesanan. Silakan periksa kembali jadwal sewa Anda.',
            ]);
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }
    }

    public function myOrders()
    {
        DB::statement('CALL sp_release_expired_online_holds()');
        DB::statement('CALL sp_release_no_show_bookings()');

        $orders = RentalOrder::with(['rentals.items.product', 'rentals.damageClaims', 'payments'])
            ->where('customer_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $reputation = DB::table('v_customer_rental_reputation')
            ->where('user_id', Auth::id())
            ->first();

        return view('orders.index', [
            'orders' => $orders,
            'reputation' => $reputation,
        ]);
    }

    public function showOrder(string $orderCode)
    {
        DB::statement('CALL sp_release_expired_online_holds()');
        DB::statement('CALL sp_release_no_show_bookings()');

        $isStaff = in_array(Auth::user()?->role, ['admin', 'owner'], true);

        $relations = [
            'customerProfile',
            'rentals.items.product.inclusions',
            'rentals.items.allocations.productUnit',
            'rentals.crewAssignments',
            'rentals.damageClaims.items',
            'rentals.damageClaims.allocation.productUnit.product',
            'payments',
            'receipts',
            'cancellation',
        ];

        if ($isStaff) {
            $relations[] = 'rentals.crewAssignments.crew:id,name,phone,role';
            $relations[] = 'payments.verifiedBy:id,name,role';
            $relations[] = 'collaterals';
        }

        $order = RentalOrder::with($relations)->where('order_code', $orderCode)->firstOrFail();

        if (! $isStaff) {
            $order->setRelation('collaterals', collect());
            $order->payments->each(fn ($p) => $p->setRelation('verifiedBy', null));
            $order->rentals->each(function ($r): void {
                if ($r->relationLoaded('crewAssignments')) {
                    $r->crewAssignments->each(fn ($ca) => $ca->setRelation('crew', null));
                }
            });
        }

        if (Auth::check() && Auth::user()->isCustomer() && $order->customer_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $isCancellable = $order->cancellation === null
            && ! $order->rentals->contains(fn ($r) => in_array($r->status, ['active_rented', 'partial_return', 'completed', 'cancelled', 'expired', 'no_show'], true));

        $cancelPreview = $isCancellable
            ? DB::selectOne('SELECT days_before, fee_percentage, fee_amount, refund_amount FROM fn_calculate_cancellation_fee(?, NOW(), false)', [$order->id])
            : null;

        $whatsappBookingUrl = $this->whatsAppService->getBookingWhatsAppUrl($order);
        $whatsappBookingMessage = $this->whatsAppService->buildBookingMessage($order);
        $customerWhatsappUrl = $isStaff ? $this->whatsAppService->getCustomerContactWhatsAppUrl($order) : null;
        $dpNominal = (float) ($order->dp_amount_required > 0 ? $order->dp_amount_required : round($order->total_amount * 0.6, 2));
        $paymentChannels = $this->paymentGatewayService->buildChannelInstructions($order, $dpNominal);

        return view('orders.show', [
            'order' => $order,
            'isCancellable' => $isCancellable,
            'cancelPreview' => $cancelPreview,
            'whatsappBookingUrl' => $whatsappBookingUrl,
            'whatsappBookingMessage' => $whatsappBookingMessage,
            'customerWhatsappUrl' => $customerWhatsappUrl,
            'paymentChannels' => $paymentChannels,
            'isMidtransConfigured' => $this->paymentGatewayService->isMidtransConfigured(),
            'midtransClientKey' => config('services.midtrans.client_key'),
            'midtransIsProduction' => (bool) config('services.midtrans.is_production', false),
        ]);
    }

    public function cancelOrder(Request $request, string $orderCode)
    {
        DB::statement('CALL sp_release_expired_online_holds()');
        DB::statement('CALL sp_release_no_show_bookings()');

        $order = RentalOrder::with(['rentals', 'cancellation'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $user = Auth::user();
        $isStaff = in_array($user->role, ['admin', 'owner'], true);

        if (! $isStaff && $order->customer_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk membatalkan pesanan ini.');
        }

        if ($order->rentals->contains(fn ($r) => $r->status === 'no_show')) {
            return redirect()->route('orders.show', $order->order_code)
                ->with('success', "Pesanan {$order->order_code} sudah berstatus No-Show (DP Hangus).");
        }

        if ($order->cancellation !== null || $order->rentals->contains(fn ($r) => $r->status === 'cancelled')) {
            return redirect()->route('orders.show', $order->order_code)
                ->with('success', "Pesanan {$order->order_code} sudah dibatalkan sebelumnya.");
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'cancellation_type' => ['nullable', 'string', 'in:customer_cancel,store_internal_incident'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $cancelType = ($isStaff && ($validated['cancellation_type'] ?? 'customer_cancel') === 'store_internal_incident')
            ? 'store_internal_incident'
            : 'customer_cancel';

        try {
            DB::transaction(function () use ($order, $user, $cancelType, $validated) {
                $actorId = $user->id;
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                DB::statement('CALL sp_cancel_rental_order(?, ?, ?, ?)', [
                    $order->id,
                    $actorId,
                    $cancelType,
                    $validated['reason'],
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_code)
            ->with('success', "Pesanan {$order->order_code} berhasil dibatalkan melalui sistem. Seluruh jadwal unit fisik telah dilepaskan kembali ke katalog.");
    }

    public function printInvoice(string $orderCode)
    {
        $isStaff = in_array(Auth::user()?->role, ['admin', 'owner'], true);

        $relations = [
            'customerProfile',
            'rentals.items.product.inclusions',
            'rentals.items.allocations.productUnit',
            'payments',
            'receipts',
        ];

        if ($isStaff) {
            $relations[] = 'payments.verifiedBy:id,name,role';
            $relations[] = 'collaterals';
        }

        $order = RentalOrder::with($relations)->where('order_code', $orderCode)->firstOrFail();

        if (! $isStaff) {
            $order->setRelation('collaterals', collect());
            $order->payments->each(fn ($p) => $p->setRelation('verifiedBy', null));
            $order->rentals->each(function ($r): void {
                if ($r->relationLoaded('crewAssignments')) {
                    $r->crewAssignments->each(fn ($ca) => $ca->setRelation('crew', null));
                }
            });
        }

        if (Auth::check() && Auth::user()->isCustomer() && $order->customer_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke invoice pesanan ini.');
        }

        if (! in_array($order->payment_status, ['paid', 'fully_paid'], true)) {
            return redirect()->route('orders.show', $order->order_code)
                ->withErrors(['invoice' => 'Invoice resmi hanya dapat dicetak setelah pembayaran diverifikasi LUNAS 100% oleh Admin.']);
        }

        $receipt = $order->receipts->first();
        if ($receipt) {
            $receipt->increment('print_count');
        }

        return view('print.invoice', [
            'order' => $order,
            'receipt' => $receipt,
        ]);
    }

    public function payOrder(Request $request, string $orderCode)
    {
        DB::statement('CALL sp_release_expired_online_holds()');

        $supportedChannels = $this->paymentGatewayService->getSupportedChannels();
        $data = $request->validate([
            'gateway_channel' => ['required', 'string', Rule::in(array_keys($supportedChannels))],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'gateway_channel.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'gateway_channel.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'payment_proof.mimes' => 'Bukti transfer harus berupa gambar (JPG/PNG/WEBP) atau PDF.',
            'payment_proof.max' => 'Ukuran file bukti transfer maksimal 4 MB.',
        ]);

        $channel = $data['gateway_channel'];
        $channelMeta = $supportedChannels[$channel];

        if ($channelMeta['requires_proof'] && ! $request->hasFile('payment_proof')) {
            return back()->withInput()->withErrors([
                'payment_proof' => 'Wajib mengunggah foto / screenshot bukti transfer untuk metode '.$channelMeta['label'].'.',
            ]);
        }

        $order = RentalOrder::with(['rentals', 'customerProfile'])->where('order_code', $orderCode)->firstOrFail();

        if (Auth::check() && Auth::user()->isCustomer() && $order->customer_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        if (in_array($order->payment_status, ['paid', 'fully_paid'], true)) {
            return back()->with('success', 'Pesanan ini sudah lunas.');
        }

        if ($order->payment_status === 'dp_paid') {
            return back()->withErrors([
                'payment' => 'Booking Fee (DP 60%) sudah terverifikasi dan unit sudah terkunci. Sisa pelunasan 40% dibayarkan langsung di kasir toko saat pengambilan alat.',
            ]);
        }

        $hasExpired = $order->rentals->contains(fn ($r) => $r->status === 'expired')
            || ($order->hold_expires_at && $order->hold_expires_at->isPast());

        if ($hasExpired) {
            return back()->withErrors([
                'payment' => 'Waktu hold 15 menit telah habis dan unit fisik telah dilepaskan kembali. Silakan buat pesanan baru.',
            ]);
        }

        // Customer online membayar Booking Fee (DP 60%); pelunasan 40% dilakukan langsung di kasir toko
        $paymentType = 'down_payment_60';
        $payAmount = (float) ($order->dp_amount_required > 0 ? $order->dp_amount_required : round($order->total_amount * 0.6, 2));

        // 1. Transfer Bank Manual (wajib upload bukti, status pending menunggu verifikasi Admin)
        if ($channelMeta['requires_proof']) {
            $proofPath = $request->file('payment_proof')->store('payment-proofs', 'local');
            $refCode = 'TRF-'.strtoupper(Str::random(8));

            DB::transaction(function () use ($order, $paymentType, $channelMeta, $payAmount, $proofPath, $refCode) {
                $actorId = (int) (Auth::id() ?? $order->customer_id ?? 0);
                if ($actorId > 0) {
                    DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                }

                Payment::create([
                    'rental_order_id' => $order->id,
                    'payment_type' => $paymentType,
                    'method' => $channelMeta['db_method'],
                    'amount' => $payAmount,
                    'proof_image_path' => $proofPath,
                    'status' => 'pending',
                    'paid_at' => now(),
                    'notes' => "Transfer Bank Manual ({$channelMeta['label']}) [{$paymentType}] Ref: {$refCode} — Menunggu verifikasi Admin",
                ]);
            });

            return redirect()->route('orders.show', $order->order_code)
                ->with('success', 'Bukti transfer '.$channelMeta['label'].' berhasil diunggah! Admin kami akan segera memverifikasi pembayaran Anda.');
        }

        // 2. Mode Real Midtrans Snap (jika MIDTRANS_SERVER_KEY & MIDTRANS_CLIENT_KEY dikonfigurasi di .env)
        if ($this->paymentGatewayService->isMidtransConfigured()) {
            $snap = $this->paymentGatewayService->createMidtransSnapTransaction($order, $payAmount, $channel);

            if ($snap) {
                DB::transaction(function () use ($order, $paymentType, $channelMeta, $payAmount, $snap) {
                    $actorId = (int) (Auth::id() ?? $order->customer_id ?? 0);
                    if ($actorId > 0) {
                        DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                    }

                    Payment::create([
                        'rental_order_id' => $order->id,
                        'payment_type' => $paymentType,
                        'method' => $channelMeta['db_method'],
                        'amount' => $payAmount,
                        'status' => 'pending',
                        'paid_at' => now(),
                        'notes' => "Menunggu pembayaran Midtrans ({$channelMeta['label']}) [{$paymentType}] Ref: {$snap['midtrans_order_id']}",
                    ]);

                    $order->update([
                        'payment_gateway_ref' => $snap['midtrans_order_id'],
                    ]);
                });

                return redirect()->route('orders.show', $order->order_code)
                    ->with('midtrans_snap_token', $snap['token'])
                    ->with('midtrans_redirect_url', $snap['redirect_url'])
                    ->with('success', 'Sesi pembayaran '.$channelMeta['label'].' siap! Silakan selesaikan pembayaran pada jendela Midtrans.');
            }
        }

        // 3. Mode Direct Channel / Sandbox Gateway (QRIS, Virtual Account, E-Wallet)
        $pgRef = 'PG-'.strtoupper($channel).'-'.strtoupper(Str::random(8));
        $extraDetail = $channelMeta['category'] === 'va'
            ? ' | No. VA: '.$this->paymentGatewayService->generateVirtualAccountNumber($channel, $order)
            : '';

        DB::transaction(function () use ($order, $channelMeta, $paymentType, $payAmount, $pgRef, $extraDetail) {
            $actorId = (int) (Auth::id() ?? $order->customer_id ?? 0);
            if ($actorId > 0) {
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
            }

            // Trigger PostgreSQL trg_sync_order_payment_stages akan otomatis sinkronisasi master order dan konfirmasi unit!
            Payment::create([
                'rental_order_id' => $order->id,
                'payment_type' => $paymentType,
                'method' => $channelMeta['db_method'],
                'amount' => $payAmount,
                'status' => 'verified',
                'paid_at' => now(),
                'notes' => "Pembayaran online via {$channelMeta['label']} [{$paymentType}] Ref: {$pgRef}{$extraDetail}",
            ]);

            $order->update([
                'payment_gateway_ref' => $pgRef,
            ]);
        });

        return redirect()->route('orders.show', $order->order_code)
            ->with('success', "Pembayaran Booking Fee (DP 60%) via {$channelMeta['label']} berhasil diverifikasi! Jadwal unit Anda telah terkunci (BOOKED). Sisa pelunasan 40% dibayarkan langsung di kasir saat pengambilan alat.");
    }

    /**
     * Tampilkan file bukti transfer secara aman (hanya pemilik pesanan atau Admin/Owner).
     */
    public function showPaymentProof(Payment $payment)
    {
        $payment->loadMissing('rentalOrder');
        $user = Auth::user();
        $isStaff = $user && in_array($user->role, ['admin', 'owner'], true);

        if (! $isStaff && $payment->rentalOrder?->customer_id !== $user?->id) {
            abort(403, 'Anda tidak memiliki akses ke bukti pembayaran ini.');
        }

        if (empty($payment->proof_image_path) || ! Storage::disk('local')->exists($payment->proof_image_path)) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($payment->proof_image_path);
    }

    /**
     * Webhook callback resmi dari Midtrans untuk memverifikasi pembayaran secara otomatis.
     */
    public function midtransWebhook(Request $request)
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', 'accept');

        if (! $this->paymentGatewayService->verifyMidtransSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = RentalOrder::where('payment_gateway_ref', $orderId)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $isSettled = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        if ($isSettled) {
            DB::transaction(function () use ($order, $orderId) {
                $actorId = (int) ($order->customer_id ?? 0);
                if ($actorId > 0) {
                    DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                }

                $pendingPayment = Payment::where('rental_order_id', $order->id)
                    ->where('status', 'pending')
                    ->latest('id')
                    ->first();

                if ($pendingPayment) {
                    $pendingPayment->update([
                        'status' => 'verified',
                        'paid_at' => now(),
                        'notes' => $pendingPayment->notes.' [Verified via Midtrans Webhook: '.$orderId.']',
                    ]);
                }
            });
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            Payment::where('rental_order_id', $order->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'notes' => "Pembayaran Midtrans {$transactionStatus} ({$orderId})",
                ]);
        }

        return response()->json(['message' => 'OK']);
    }
}
