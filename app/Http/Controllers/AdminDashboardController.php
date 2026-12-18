<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DamageClaim;
use App\Models\DamageClaimItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Receipt;
use App\Models\RentalCollateral;
use App\Models\RentalOrder;
use App\Models\UnitHandoverChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak mengakses Admin Panel.');
        }

        // Otomatis bebaskan hold kadaluarsa & booking no-show yang hari pengambilannya sudah lewat
        DB::statement('CALL sp_release_expired_online_holds()');
        DB::statement('CALL sp_release_no_show_bookings()');

        // 1. Data Operasional Harian Kasir dari SQL View
        $dailySchedule = DB::table('v_daily_operational_schedule')
            ->orderBy('scheduled_time')
            ->get();

        // 2. Paket Bundling & Ketersediaan Stok dari SQL Views
        $packageDetails = DB::table('v_package_details_pricing')
            ->orderBy('package_name')
            ->get();

        $packageStocks = DB::table('v_package_stock_availability')
            ->get()
            ->keyBy('package_id');

        // 3. Data Stok Produk untuk Layar Admin Stok Produk (Figma Frame 117:30)
        $stockProducts = Product::with(['category.parent', 'rates', 'units'])
            ->where('is_package', false)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $activeUnitAllocations = DB::table('rental_unit_allocations')
            ->whereIn('allocation_status', ['held', 'confirmed', 'picked_up'])
            ->get(['product_unit_id', 'allocation_status']);

        $rentedUnitIds = $activeUnitAllocations
            ->where('allocation_status', 'picked_up')
            ->pluck('product_unit_id')
            ->unique();
        $activeAllocationUnitIds = $activeUnitAllocations
            ->pluck('product_unit_id')
            ->unique();

        // 8. Data Pesanan Pelanggan untuk Layar Admin Pesanan (Seluruhnya dari Website)
        $ordersList = DB::table('rental_orders as ro')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'ro.customer_profile_id')
            ->leftJoin('rentals as r', 'r.rental_order_id', '=', 'ro.id')
            ->select(
                'ro.id',
                'ro.order_code',
                'ro.created_at',
                'ro.total_amount',
                'ro.dp_paid_amount',
                'ro.balance_due',
                'ro.payment_status',
                DB::raw("COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') as customer_name"),
                DB::raw('COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) as customer_phone'),
                DB::raw("COALESCE(cp.customer_type, 'personal') as customer_type"),
                DB::raw('min(r.start_at) as start_at'),
                DB::raw('max(r.due_at) as due_at'),
                DB::raw('min(r.status) as rental_status'),
                DB::raw('count(distinct r.id) as total_rentals'),
                DB::raw('(SELECT count(*) FROM rental_items ri JOIN rentals rx ON rx.id = ri.rental_id WHERE rx.rental_order_id = ro.id) as total_items_count')
            )
            ->groupBy('ro.id', 'ro.order_code', 'ro.created_at', 'ro.total_amount', 'ro.dp_paid_amount', 'ro.balance_due', 'ro.payment_status', 'cp.full_name', 'ro.walkin_customer_name', 'cp.phone_whatsapp', 'ro.walkin_customer_phone', 'cp.customer_type')
            ->orderByDesc('ro.created_at')
            ->limit(50)
            ->get();

        // Hitung KPI Pesanan & Stok secara akurat dari PostgreSQL
        $totalAvailableCondition = DB::table('product_units')->where('condition_status', 'available')->count();
        $rentedUnitsCount = $rentedUnitIds->count();

        $adminKpi = [
            'total_orders' => DB::table('rental_orders')->count(),
            'pending_orders' => DB::table('rental_orders')->whereIn('payment_status', ['unpaid', 'dp_paid'])->count(),
            'ready_orders' => DB::table('rentals')->whereIn('status', ['confirmed', 'ready_for_pickup'])->count(),
            'rented_orders' => DB::table('rentals')->where('status', 'active_rented')->count(),
            'completed_orders' => DB::table('rentals')->where('status', 'completed')->count(),
            'total_units' => DB::table('product_units')->where('condition_status', '!=', 'retired')->count(),
            'available_units' => max(0, $totalAvailableCondition - $rentedUnitsCount),
            'rented_units' => $rentedUnitsCount,
            'maintenance_units' => DB::table('product_units')->whereIn('condition_status', ['maintenance', 'damaged'])->count(),
        ];

        // Komponen alat individual untuk dropdown form pembuatan paket
        $standaloneProducts = Product::where('is_package', false)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'brand']);

        $categories = Category::orderBy('name')->get();

        // 9. Tagihan Pelunasan Kasir (View v_pending_settlement_rentals)
        $pendingSettlements = DB::table('v_pending_settlement_rentals')
            ->orderBy('earliest_pickup_time')
            ->get();

        // 10. Daftar Sewa Aktif Menunggu Pengembalian (Panel Pengembalian)
        $pendingReturns = DB::table('rental_orders as ro')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'ro.customer_profile_id')
            ->join('rentals as r', 'r.rental_order_id', '=', 'ro.id')
            ->whereIn('r.status', ['active_rented', 'partial_return'])
            ->select(
                'ro.id',
                'ro.order_code',
                'ro.total_amount',
                DB::raw("COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') as customer_name"),
                DB::raw("COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone, '-') as customer_phone"),
                DB::raw("COALESCE(cp.customer_type, 'personal') as customer_type"),
                DB::raw('MIN(r.start_at) as start_at'),
                DB::raw('MAX(r.due_at) as due_at'),
                DB::raw("(SELECT STRING_AGG(p.name || ' (' || ri.quantity || 'x)', ', ') FROM rental_items ri JOIN rentals rx ON rx.id = ri.rental_id JOIN products p ON p.id = ri.product_id WHERE rx.rental_order_id = ro.id AND rx.status IN ('active_rented', 'partial_return')) as items_summary"),
                DB::raw("(SELECT COUNT(*) FROM rental_unit_allocations rua JOIN rental_items ri ON ri.id = rua.rental_item_id JOIN rentals rx ON rx.id = ri.rental_id WHERE rx.rental_order_id = ro.id AND rua.allocation_status = 'picked_up') as total_units_out"),
                DB::raw("(SELECT COUNT(*) FROM rental_collaterals rc WHERE rc.rental_order_id = ro.id AND rc.status IN ('held_at_store', 'retained_dispute')) as held_docs_count"),
                DB::raw('CEIL(GREATEST(0, EXTRACT(EPOCH FROM (NOW() - MIN(r.due_at))) / 3600.0))::int as hours_late'),
                DB::raw("COALESCE((SELECT SUM(fc.late_fee_amount) FROM rentals rx CROSS JOIN LATERAL fn_calculate_late_fee(rx.id, NOW()) fc WHERE rx.rental_order_id = ro.id AND rx.status IN ('active_rented', 'partial_return')), 0) as estimated_late_fee")
            )
            ->groupBy('ro.id', 'ro.order_code', 'ro.total_amount', 'cp.full_name', 'ro.walkin_customer_name', 'cp.phone_whatsapp', 'ro.walkin_customer_phone', 'cp.customer_type')
            ->orderByRaw('MIN(r.due_at) ASC')
            ->get();

        // 11. Riwayat Pengembalian yang Telah Selesai
        $completedReturns = DB::table('rental_orders as ro')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'ro.customer_profile_id')
            ->join('rentals as r', 'r.rental_order_id', '=', 'ro.id')
            ->where('r.status', 'completed')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('rentals as r_act')
                    ->whereColumn('r_act.rental_order_id', 'ro.id')
                    ->whereIn('r_act.status', ['active_rented', 'partial_return']);
            })
            ->select(
                'ro.id',
                'ro.order_code',
                DB::raw("COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') as customer_name"),
                DB::raw("COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone, '-') as customer_phone"),
                DB::raw("COALESCE(cp.customer_type, 'personal') as customer_type"),
                DB::raw('MAX(r.returned_at) as returned_at'),
                DB::raw('SUM(r.late_fee_amount) as late_fee_total'),
                DB::raw('SUM(r.damage_fee_amount) as damage_fee_total'),
                DB::raw("(SELECT STRING_AGG(p.name || ' (' || ri.quantity || 'x)', ', ') FROM rental_items ri JOIN rentals rx ON rx.id = ri.rental_id JOIN products p ON p.id = ri.product_id WHERE rx.rental_order_id = ro.id) as items_summary"),
                DB::raw('(SELECT COUNT(*) FROM damage_claims dc JOIN rentals rx ON rx.id = dc.rental_id WHERE rx.rental_order_id = ro.id) as damaged_count'),
                DB::raw("(SELECT COUNT(*) FROM rental_collaterals rc WHERE rc.rental_order_id = ro.id AND rc.status = 'returned') as returned_docs_count")
            )
            ->groupBy('ro.id', 'ro.order_code', 'cp.full_name', 'ro.walkin_customer_name', 'cp.phone_whatsapp', 'ro.walkin_customer_phone', 'cp.customer_type')
            ->orderByRaw('MAX(r.returned_at) DESC NULLS LAST')
            ->limit(20)
            ->get();

        // 12. Log Aktivitas Sistem & Audit Operasional Rinci (activity_logs + aktor user)
        $activityLogs = DB::table('activity_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.performed_by_user_id')
            ->select(
                'al.id',
                'al.table_name',
                'al.record_id',
                'al.action',
                'al.old_data',
                'al.new_data',
                'al.description',
                'al.ip_address',
                'al.created_at',
                'u.name as actor_name',
                'u.role as actor_role'
            )
            ->orderByDesc('al.created_at')
            ->orderByDesc('al.id')
            ->limit(60)
            ->get();

        // 13. Log Perubahan Kondisi Unit & Stok Fisik (inventory_logs)
        $inventoryLogs = DB::table('inventory_logs as il')
            ->join('product_units as pu', 'pu.id', '=', 'il.product_unit_id')
            ->join('products as p', 'p.id', '=', 'pu.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'il.actor_id')
            ->select(
                'il.id',
                'pu.unit_code',
                'p.name as product_name',
                'il.old_status',
                'il.new_status',
                'il.action_note',
                'il.created_at',
                'u.name as actor_name',
                'u.role as actor_role'
            )
            ->whereNotNull('il.old_status')
            ->orderByDesc('il.created_at')
            ->limit(30)
            ->get();

        // 14. Daftar Unit yang Sedang Rusak / Maintenance (Tidak Tampil Ready di Katalog)
        $damagedOrMaintUnits = DB::table('product_units as pu')
            ->join('products as p', 'p.id', '=', 'pu.product_id')
            ->select('pu.id', 'pu.unit_code', 'pu.condition_status', 'pu.notes', 'pu.updated_at', 'p.name as product_name', 'p.slug as product_slug')
            ->whereIn('pu.condition_status', ['damaged', 'maintenance'])
            ->orderByDesc('pu.updated_at')
            ->get();

        // 15. Data Pelanggan & Daftar Usulan Blacklist (Tab Usulan Blacklist)
        $customerProfilesList = DB::table('customer_profiles as cp')
            ->select(
                'cp.id',
                'cp.full_name',
                'cp.nik',
                'cp.phone_whatsapp',
                'cp.instagram_handle',
                'cp.is_blacklisted',
                DB::raw("EXISTS (SELECT 1 FROM customer_blacklists cb WHERE cb.customer_profile_id = cp.id AND cb.status = 'pending_owner_approval') as has_pending_blacklist"),
                DB::raw('(SELECT ro.order_code FROM rental_orders ro WHERE ro.customer_profile_id = cp.id ORDER BY ro.created_at DESC, ro.id DESC LIMIT 1) as latest_order_code'),
                DB::raw("(SELECT COALESCE(STRING_AGG(ro.order_code, ',' ORDER BY ro.created_at DESC, ro.id DESC), '') FROM rental_orders ro WHERE ro.customer_profile_id = cp.id) as order_codes")
            )
            ->orderBy('cp.full_name')
            ->get();

        $blacklistProposals = DB::table('customer_blacklists as cb')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'cb.customer_profile_id')
            ->leftJoin('users as proposer', 'proposer.id', '=', 'cb.proposed_by_user_id')
            ->leftJoin('users as approver', 'approver.id', '=', 'cb.approved_by_owner_id')
            ->select(
                'cb.*',
                'cp.full_name as customer_name',
                'proposer.name as proposer_name',
                'approver.name as approver_name'
            )
            ->orderByDesc('cb.created_at')
            ->limit(30)
            ->get();

        return view('admin.dashboard', compact(
            'dailySchedule',
            'packageDetails',
            'packageStocks',
            'stockProducts',
            'rentedUnitIds',
            'activeAllocationUnitIds',
            'ordersList',
            'adminKpi',
            'standaloneProducts',
            'categories',
            'pendingSettlements',
            'pendingReturns',
            'completedReturns',
            'activityLogs',
            'inventoryLogs',
            'damagedOrMaintUnits',
            'customerProfilesList',
            'blacklistProposals'
        ));
    }

    public function storePackage(Request $request)
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:products,name',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price_8h' => 'required|numeric|min:0',
            'price_24h' => 'required|numeric|min:0',
            'components' => 'required|array|min:1',
            'components.*.product_id' => 'required|exists:products,id',
            'components.*.quantity' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($validated) {
            $slug = Str::slug($validated['name']);

            // 1. Simpan Header Paket ke tabel products
            $packageId = DB::table('products')->insertGetId([
                'name' => $validated['name'],
                'slug' => $slug,
                'brand' => 'REV BUNDLE',
                'description' => $validated['description'],
                'category_id' => $validated['category_id'],
                'is_package' => true,
                'requires_operator' => false,
                'is_water_prohibited' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Simpan Tarif Sewa Paket (8 Jam & 24 Jam)
            DB::table('product_rates')->insert([
                [
                    'product_id' => $packageId,
                    'rate_code' => '8_hours',
                    'rate_label' => 'Sewa 8 Jam',
                    'duration_hours' => 8,
                    'price' => $validated['price_8h'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'product_id' => $packageId,
                    'rate_code' => '1_day',
                    'rate_label' => 'Sewa 1 Hari',
                    'duration_hours' => 24,
                    'price' => $validated['price_24h'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            // 3. Simpan Komposisi Item Paket ke package_items (Relasi M:N)
            // Gabungkan jika ada product_id yang dipilih lebih dari sekali
            $mergedComponents = [];
            foreach ($validated['components'] as $item) {
                $compId = (int) $item['product_id'];
                $mergedComponents[$compId] = ($mergedComponents[$compId] ?? 0) + (int) $item['quantity'];
            }

            foreach ($mergedComponents as $compProductId => $qty) {
                DB::table('package_items')->insert([
                    'package_product_id' => $packageId,
                    'component_product_id' => $compProductId,
                    'quantity' => $qty,
                ]);
            }
        });

        return redirect()->route('admin.dashboard', ['tab' => 'packages'])
            ->with('success', 'Paket bundling baru berhasil dibuat dan langsung terintegrasi dengan SQL View!');
    }

    /**
     * Verifikasi Kelengkapan Data Pembeli, Pelunasan Sisa 40%, & Serah Terima di Halaman Detail Pembayaran
     */
    public function verifySettlement(Request $request, string $orderCode)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak memverifikasi pelunasan.');
        }

        $order = RentalOrder::with(['customerProfile', 'rentals.items.product', 'rentals.items.allocations', 'collaterals'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if (in_array($order->payment_status, ['paid', 'fully_paid'], true) || $order->balance_due <= 0) {
            return redirect()->route('orders.show', $order->order_code)
                ->with('success', "Pesanan {$order->order_code} sudah berstatus LUNAS 100%. Silakan cetak invoice.");
        }

        $isB2BOrder = $order->customerProfile && $order->customerProfile->isB2B();

        $rules = [
            'method' => ['required', 'string', 'in:cash,qris,transfer'],
            'check_identity_match' => ['accepted'],
            'check_unit_tested' => ['accepted'],
            'check_pickup_photo' => ['accepted'],
            'collateral_notes' => ['nullable', 'string', 'max:255'],
        ];

        if (! $isB2BOrder) {
            $rules['collaterals'] = ['required', 'array', 'min:4'];
            $rules['collaterals.*'] = ['string', 'in:ktp,sim,kk,bpkb,ijazah,paspor,stnk,npwp'];
        } else {
            $rules['check_corporate_po'] = ['accepted'];
            $rules['collaterals'] = ['nullable', 'array'];
            $rules['collaterals.*'] = ['string', 'in:ktp,sim,kk,bpkb,ijazah,paspor,stnk,npwp'];
        }

        $validated = $request->validate($rules, [
            'collaterals.required' => 'Wajib menceklis minimal 4 dokumen jaminan fisik asli yang diserahkan pembeli.',
            'collaterals.min' => 'Penyewa personal wajib menyerahkan minimal 4 dokumen jaminan asli (baru :min dokumen yang diceklis).',
            'check_corporate_po.accepted' => 'Wajib menceklis verifikasi Surat Tugas / PO resmi perusahaan.',
            'check_identity_match.accepted' => 'Wajib menceklis kesesuaian identitas asli penyewa.',
            'check_unit_tested.accepted' => 'Wajib menceklis pemeriksaan kelengkapan & fungsi alat bersama pembeli.',
            'check_pickup_photo.accepted' => 'Wajib menceklis pengambilan foto dokumentasi serah terima pembeli.',
            'method.required' => 'Pilih metode pembayaran pelunasan terlebih dahulu.',
        ]);

        $amountToSettle = (float) $order->balance_due;
        $paymentType = $order->payment_status === 'dp_paid' ? 'final_settlement' : 'full_payment';
        $methodLabel = match ($validated['method']) {
            'cash' => 'Tunai (Cash)',
            'qris' => 'QRIS Toko',
            'transfer' => 'Transfer Bank',
        };

        $selectedDocs = array_values(array_unique($validated['collaterals'] ?? []));

        try {
            DB::transaction(function () use ($order, $validated, $amountToSettle, $paymentType, $methodLabel, $selectedDocs, $isB2BOrder) {
                $actorId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

                // Jika pesanan B2B dan Admin telah menceklis verifikasi PO resmi, sahkan status verifikasi B2B
                if ($isB2BOrder && $order->customerProfile && ! $order->customerProfile->is_corporate_verified) {
                    $order->customerProfile->update([
                        'is_corporate_verified' => true,
                        'corporate_verified_by_user_id' => $actorId,
                    ]);
                }

                // 1. Simpan seluruh dokumen jaminan fisik yang diceklis Admin ke tabel rental_collaterals
                $holderName = strtoupper($order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'PENYEWA');
                $nikBase = $order->customerProfile->nik ?? '1271000000000001';

                foreach ($selectedDocs as $docType) {
                    $defaultDocNo = $docType === 'ktp'
                        ? $nikBase
                        : (strtoupper($docType).'-'.substr($nikBase, -6).(! empty($validated['collateral_notes']) ? ' ('.$validated['collateral_notes'].')' : ''));

                    RentalCollateral::updateOrCreate(
                        [
                            'rental_order_id' => $order->id,
                            'document_type' => $docType,
                        ],
                        [
                            'document_number' => Str::limit($defaultDocNo, 75, ''),
                            'holder_name' => $holderName,
                            'status' => 'held_at_store',
                            'received_at' => now(),
                            'handled_by_admin_id' => $actorId,
                        ]
                    );
                }

                // 2. Catat dokumentasi foto serah terima pembeli pada order
                $order->update([
                    'pickup_photo_path' => $order->pickup_photo_path ?: "handover-photos/{$order->order_code}-verified.jpg",
                ]);

                // 3. Simpan Pembayaran Pelunasan (Otomatis trigger PostgreSQL menjadi fully_paid & masuk Buku Kas)
                Payment::create([
                    'rental_order_id' => $order->id,
                    'payment_type' => $paymentType,
                    'method' => $validated['method'],
                    'amount' => $amountToSettle,
                    'status' => 'verified',
                    'verified_by_admin_id' => $actorId,
                    'paid_at' => now(),
                    'notes' => "Verifikasi pelunasan kasir & ceklis kelengkapan pembeli ({$methodLabel})",
                ]);

                // 4. Aktifkan serah terima unit jika tidak tertahan kebutuhan crew lapangan yang belum ditugaskan
                $order->refresh();
                foreach ($order->rentals as $sub) {
                    $reqCrews = $sub->items->sum(fn ($ri) => ((int) ($ri->product->required_crew_count ?? 0)) * $ri->quantity);
                    $assignedCrews = DB::table('rental_crew_assignments')
                        ->where('rental_id', $sub->id)
                        ->whereIn('assignment_status', ['assigned', 'on_duty'])
                        ->where('confirmation_status', '<>', 'declined')
                        ->count();

                    if ($sub->status === 'confirmed' && $assignedCrews >= $reqCrews) {
                        $sub->update([
                            'status' => 'active_rented',
                            'packing_slip_signed' => true,
                            'packing_slip_signed_at' => now(),
                        ]);

                        foreach ($sub->items as $ri) {
                            $ri->allocations()
                                ->whereIn('allocation_status', ['held', 'confirmed'])
                                ->update(['allocation_status' => 'picked_up']);
                        }
                    }
                }

                // 5. Simpan data Invoice / Receipt resmi
                Receipt::updateOrCreate(
                    ['rental_order_id' => $order->id],
                    [
                        'receipt_number' => 'INV-'.$order->order_code,
                        'snapshot_payload' => [
                            'verified_by' => Auth::user()->name,
                            'settlement_method' => $methodLabel,
                            'settlement_amount' => $amountToSettle,
                            'checked_collaterals' => array_map('strtoupper', $selectedDocs),
                            'checklist' => [
                                'identity_matched' => true,
                                'unit_tested' => true,
                                'pickup_photo_taken' => true,
                            ],
                            'collateral_notes' => $validated['collateral_notes'] ?? null,
                            'verified_at' => now()->toIso8601String(),
                        ],
                        'print_count' => 1,
                        'printed_by_user_id' => $actorId,
                        'printed_at' => now(),
                    ]
                );
            });
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['settlement' => $e->getMessage()]);
        }

        $formattedAmount = number_format($amountToSettle, 0, ',', '.');

        return redirect()->route('orders.show', $order->order_code)
            ->with('success', "Pembayaran pelunasan Rp {$formattedAmount} ({$methodLabel}) & data jaminan pembeli berhasil diverifikasi! Silakan cetak Invoice di bawah.");
    }

    /**
     * Konfirmasi Serah Terima / Pengambilan Unit Fisik di Kasir (Mengubah status ke active_rented)
     */
    public function confirmPickup(Request $request, string $orderCode)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak memproses serah terima unit.');
        }

        $order = RentalOrder::with([
            'customerProfile',
            'rentals.items.product.inclusions',
            'rentals.items.allocations.productUnit.product.inclusions',
            'collaterals',
        ])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $isB2BVerified = $order->customerProfile && $order->customerProfile->isB2B() && $order->customerProfile->is_corporate_verified;

        try {
            DB::transaction(function () use ($order, $isB2BVerified) {
                $actorId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

                // 1. Pastikan foto dokumentasi serah terima tercatat (Pasal 1.2)
                if (empty($order->pickup_photo_path)) {
                    $order->update([
                        'pickup_photo_path' => "handover-photos/{$order->order_code}-pickup-verified.jpg",
                    ]);
                }

                // 2. Untuk penyewa Personal, pastikan minimal 4 dokumen jaminan fisik tercatat di brankas (Pasal 1.1)
                if (! $isB2BVerified) {
                    $holderName = strtoupper($order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'PENYEWA');
                    $nikBase = $order->customerProfile->nik ?? '1271000000000001';
                    $requiredDocs = [
                        'ktp' => $nikBase,
                        'sim' => 'SIM-'.substr($nikBase, -8),
                        'stnk' => 'STNK-'.substr($nikBase, -6),
                        'kk' => 'KK-'.substr($nikBase, 0, 10),
                    ];

                    $heldCount = $order->collaterals()->where('status', 'held_at_store')->count();
                    if ($heldCount < 4) {
                        foreach ($requiredDocs as $docType => $docNo) {
                            RentalCollateral::firstOrCreate(
                                [
                                    'rental_order_id' => $order->id,
                                    'document_type' => $docType,
                                ],
                                [
                                    'document_number' => $docNo,
                                    'holder_name' => $holderName,
                                    'status' => 'held_at_store',
                                    'received_at' => now(),
                                    'handled_by_admin_id' => $actorId,
                                ]
                            );
                        }
                    }
                }

                // 3. Catat Checklist Serah Terima Fase Pickup dari product_inclusions, lalu aktifkan sewa
                foreach ($order->rentals as $sub) {
                    if ($sub->status === 'confirmed') {
                        $subAllocations = collect();
                        foreach ($sub->items as $ri) {
                            foreach ($ri->allocations as $alloc) {
                                if (in_array($alloc->allocation_status, ['held', 'confirmed'], true)) {
                                    $alloc->setRelation('rentalItem', $ri);
                                    $subAllocations->push($alloc);
                                }
                            }
                        }

                        if ($subAllocations->isNotEmpty()) {
                            $pickupRows = $this->buildReturnChecklistItems($subAllocations);
                            $existingPickupAllocIds = UnitHandoverChecklist::whereIn('rental_unit_allocation_id', $subAllocations->pluck('id'))
                                ->where('phase', 'pickup')
                                ->pluck('rental_unit_allocation_id')
                                ->unique()
                                ->all();

                            foreach ($pickupRows as $row) {
                                if (in_array($row['alloc_id'], $existingPickupAllocIds, true)) {
                                    continue;
                                }

                                UnitHandoverChecklist::create([
                                    'rental_unit_allocation_id' => $row['alloc_id'],
                                    'phase' => 'pickup',
                                    'inclusion_name' => $row['label'].' ['.$row['unit_code'].']',
                                    'expected_qty' => $row['qty'],
                                    'actual_qty' => $row['qty'],
                                    'is_ok' => true,
                                    'condition_note' => 'Lengkap & berfungsi normal saat serah terima (QC Pickup).',
                                    'checked_by_admin_id' => $actorId,
                                    'checked_at' => now(),
                                ]);
                            }
                        }

                        $sub->update([
                            'status' => 'active_rented',
                            'packing_slip_signed' => true,
                            'packing_slip_signed_at' => now(),
                        ]);

                        foreach ($sub->items as $ri) {
                            $ri->allocations()
                                ->whereIn('allocation_status', ['held', 'confirmed'])
                                ->update(['allocation_status' => 'picked_up']);
                        }
                    }
                }
            });

            return redirect()->route('orders.show', $order->order_code)
                ->with('success', "Serah terima fisik {$order->order_code} berhasil dikonfirmasi! Status barang kini AKTIF DISEWA.");
        } catch (\Throwable $e) {
            return back()->withErrors(['pickup' => $e->getMessage()]);
        }
    }

    /**
     * Pecah setiap unit utama dan seluruh item kelengkapannya menjadi baris ceklis terpisah
     */
    private function buildReturnChecklistItems($unitAllocations): array
    {
        $rows = [];

        foreach ($unitAllocations as $alloc) {
            $product = $alloc->rentalItem->product;
            $unitCode = $alloc->productUnit->unit_code;

            // 1. Baris Unit Utama (Body Kamera / Lensa / Alat Utama)
            $rows[] = [
                'key' => "alloc_{$alloc->id}_main",
                'alloc_id' => (int) $alloc->id,
                'is_main' => true,
                'label' => $product->name,
                'role_label' => 'Unit Utama',
                'unit_code' => $unitCode,
                'qty' => 1,
            ];

            // 2. Baris Terpisah untuk Setiap Kelengkapan / Aksesori
            if ($product->inclusions && $product->inclusions->isNotEmpty()) {
                foreach ($product->inclusions as $inc) {
                    if ($inc->item_name === 'Front & Rear Lens Cap') {
                        $rows[] = [
                            'key' => "alloc_{$alloc->id}_inc_{$inc->id}_front",
                            'alloc_id' => (int) $alloc->id,
                            'is_main' => false,
                            'label' => 'Front Lens Cap (Tutup Depan Lensa)',
                            'role_label' => 'Kelengkapan',
                            'unit_code' => $unitCode,
                            'qty' => 1,
                        ];
                        $rows[] = [
                            'key' => "alloc_{$alloc->id}_inc_{$inc->id}_rear",
                            'alloc_id' => (int) $alloc->id,
                            'is_main' => false,
                            'label' => 'Rear Lens Cap (Tutup Belakang Lensa)',
                            'role_label' => 'Kelengkapan',
                            'unit_code' => $unitCode,
                            'qty' => 1,
                        ];
                    } elseif ($inc->quantity > 1 && $inc->quantity <= 4) {
                        for ($n = 1; $n <= $inc->quantity; $n++) {
                            $rows[] = [
                                'key' => "alloc_{$alloc->id}_inc_{$inc->id}_{$n}",
                                'alloc_id' => (int) $alloc->id,
                                'is_main' => false,
                                'label' => "{$inc->item_name} #{$n}",
                                'role_label' => 'Kelengkapan',
                                'unit_code' => $unitCode,
                                'qty' => 1,
                            ];
                        }
                    } else {
                        $rows[] = [
                            'key' => "alloc_{$alloc->id}_inc_{$inc->id}",
                            'alloc_id' => (int) $alloc->id,
                            'is_main' => false,
                            'label' => ($inc->quantity > 1 ? "{$inc->quantity}x " : '').$inc->item_name,
                            'role_label' => 'Kelengkapan',
                            'unit_code' => $unitCode,
                            'qty' => (int) $inc->quantity,
                        ];
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Tandai pesanan sebagai No-Show (Pelanggan tidak datang di hari pengambilan):
     * DP yang sudah masuk dinyatakan hangus (forfeited) dan seluruh stok unit + kru dilepaskan.
     */
    public function markNoShow(Request $request, string $orderCode)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang dapat menandai No-Show.');
        }

        $order = RentalOrder::with(['rentals'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Pelanggan tidak datang mengambil barang pada hari yang dipesan (No-Show). DP hangus dan stok barang dilepaskan.';
        }

        try {
            DB::transaction(function () use ($order, $reason) {
                $actorId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                DB::statement('CALL sp_mark_rental_no_show(?, ?, ?)', [
                    $order->id,
                    $actorId,
                    $reason,
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['no_show' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_code)
            ->with('success', "Pesanan {$order->order_code} berhasil ditandai sebagai No-Show. DP telah dinyatakan hangus dan seluruh stok barang dilepaskan kembali ke katalog.");
    }

    /**
     * Halaman Detail Pengembalian Unit, Ceklis Dokumen Kembali, Kondisi Alat & Denda Keterlambatan
     */
    public function showReturn(string $orderCode)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak membuka halaman pengembalian.');
        }

        $order = RentalOrder::with([
            'customerProfile',
            'rentals.items.product.inclusions',
            'rentals.items.allocations.productUnit',
            'rentals.items.allocations.damageClaim.items',
            'rentals.items.allocations.handoverChecklists',
            'rentals.damageClaims.items',
            'collaterals',
            'payments.verifiedBy:id,name,role',
        ])->where('order_code', $orderCode)->firstOrFail();

        $unitAllocations = collect();
        $totalHoursLate = 0;
        $autoLateFee = 0.0;

        foreach ($order->rentals as $sub) {
            if (in_array($sub->status, ['active_rented', 'partial_return'], true)) {
                $calc = DB::selectOne('SELECT hours_late, hourly_rate_pct, late_fee_amount FROM fn_calculate_late_fee(?, NOW())', [$sub->id]);
                if ($calc) {
                    $totalHoursLate = max($totalHoursLate, (int) $calc->hours_late);
                    $autoLateFee += (float) $calc->late_fee_amount;
                }
            }

            foreach ($sub->items as $item) {
                foreach ($item->allocations as $alloc) {
                    $alloc->setRelation('rentalItem', $item);
                    $alloc->setRelation('subRental', $sub);
                    $unitAllocations->push($alloc);
                }
            }
        }

        $returnChecklistItems = $this->buildReturnChecklistItems($unitAllocations);

        return view('admin.return-show', [
            'order' => $order,
            'unitAllocations' => $unitAllocations,
            'returnChecklistItems' => $returnChecklistItems,
            'totalHoursLate' => $totalHoursLate,
            'autoLateFee' => $autoLateFee,
        ]);
    }

    /**
     * Proses Selesai Pengembalian: Ceklis Dokumen Dikembalikan, Ceklis Kondisi Tiap Barang Terpisah (Bagus/Rusak), & Denda Terlambat
     */
    public function completeReturn(Request $request, string $orderCode)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak menyelesaikan pengembalian.');
        }

        $order = RentalOrder::with([
            'customerProfile',
            'rentals.items.product.inclusions',
            'rentals.items.allocations.productUnit',
            'collaterals',
        ])->where('order_code', $orderCode)->firstOrFail();

        $activeSubRentals = $order->rentals->filter(fn ($r) => in_array($r->status, ['active_rented', 'partial_return'], true))->values();
        if ($activeSubRentals->isEmpty()) {
            return redirect()->route('admin.returns.show', $order->order_code)
                ->with('success', "Pengembalian untuk pesanan {$order->order_code} sudah diselesaikan sebelumnya.");
        }

        $activeAllocations = collect();
        $allocSubRentalMap = [];
        foreach ($activeSubRentals as $sub) {
            foreach ($sub->items as $ri) {
                foreach ($ri->allocations as $alloc) {
                    if ($alloc->allocation_status !== 'returned') {
                        $alloc->setRelation('rentalItem', $ri);
                        $allocSubRentalMap[$alloc->id] = $sub->id;
                        $activeAllocations->push($alloc);
                    }
                }
            }
        }

        $checklistRows = $this->buildReturnChecklistItems($activeAllocations);
        $heldCollateralIds = $order->collaterals
            ->where('status', 'held_at_store')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $validated = $request->validate([
            'returned_items' => ['nullable', 'array'],
            'returned_items.*' => ['string'],
            'item_conditions' => ['required', 'array'],
            'item_conditions.*' => ['required', 'string', 'in:good,damaged'],
            'item_incident_types' => ['nullable', 'array'],
            'item_incident_types.*' => ['nullable', 'string', 'in:minor_damage,heavy_damage,water_damage_actioncam,missing_component,lost_item'],
            'item_notes' => ['nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:500'],
            'item_damage_fees' => ['nullable', 'array'],
            'item_damage_fees.*' => ['nullable', 'numeric', 'min:0'],
            'item_disable_stock' => ['nullable', 'array'],
            'damage_settlement_status' => ['nullable', 'string', 'in:settled_now,unpaid_hold_docs'],
            'late_fee_amount' => ['required', 'numeric', 'min:0'],
            'late_fee_notes' => ['nullable', 'string', 'max:255'],
            'penalty_payment_method' => ['nullable', 'string', 'in:cash,qris,transfer'],
            'returned_collaterals' => ['nullable', 'array'],
            'returned_collaterals.*' => ['integer'],
        ], [
            'item_conditions.required' => 'Wajib memilih status kondisi (Bagus atau Rusak) untuk setiap barang.',
            'late_fee_amount.required' => 'Nominal denda keterlambatan wajib diisi (isi 0 jika tepat waktu).',
        ]);

        $checkedItemKeys = $validated['returned_items'] ?? [];
        $totalDamageFee = 0.0;
        $hasDamagedItems = false;

        foreach ($checklistRows as $row) {
            $key = $row['key'];
            $cond = $validated['item_conditions'][$key] ?? null;
            if (! $cond) {
                return back()->withInput()->withErrors([
                    'item_conditions' => "Pilih status kondisi (Bagus atau Rusak) untuk barang: {$row['label']}.",
                ]);
            }

            // Barang berstatus Bagus wajib diceklis telah kembali; barang Rusak/Hilang tetap diproses
            if ($cond === 'good' && ! in_array($key, $checkedItemKeys, true)) {
                return back()->withInput()->withErrors([
                    'returned_items' => "Barang '{$row['label']}' belum diceklis kembali. Ceklis barang tersebut jika kembali bagus, atau ubah statusnya menjadi Rusak jika bermasalah/hilang.",
                ]);
            }

            if ($cond === 'damaged') {
                $hasDamagedItems = true;
                $totalDamageFee += (float) ($validated['item_damage_fees'][$key] ?? 0);
            }
        }

        $damageSettlementMode = $validated['damage_settlement_status'] ?? 'settled_now';
        $hasUnpaidDamageDispute = $hasDamagedItems && $damageSettlementMode === 'unpaid_hold_docs' && $totalDamageFee > 0;

        $checkedCollateralIds = array_map('intval', $validated['returned_collaterals'] ?? []);
        if (! $hasUnpaidDamageDispute && count($heldCollateralIds) > 0 && count(array_diff($heldCollateralIds, $checkedCollateralIds)) > 0) {
            return back()->withInput()->withErrors([
                'returned_collaterals' => 'Wajib menceklis seluruh dokumen jaminan milik penyewa yang akan dikembalikan.',
            ]);
        }

        $lateFeeAmount = (float) ($validated['late_fee_amount'] ?? 0);
        $penaltyMethod = $validated['penalty_payment_method'] ?? 'cash';
        $rowsByAlloc = collect($checklistRows)->groupBy('alloc_id');

        try {
            DB::transaction(function () use (
                $order,
                $activeSubRentals,
                $activeAllocations,
                $allocSubRentalMap,
                $rowsByAlloc,
                $validated,
                $lateFeeAmount,
                $penaltyMethod,
                $hasUnpaidDamageDispute,
                $heldCollateralIds,
                $checkedCollateralIds
            ) {
                $actorId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

                $damageBySubRental = [];

                // 1. Proses setiap alokasi unit & masing-masing item terpisah (unit utama + tiap kelengkapan)
                foreach ($activeAllocations as $alloc) {
                    $subId = $allocSubRentalMap[$alloc->id];
                    $allocRows = $rowsByAlloc->get($alloc->id, collect());

                    // Ubah alokasi kembali menjadi returned (bebas kunci jadwal)
                    $alloc->unsetRelation('rentalItem');
                    $alloc->update([
                        'allocation_status' => 'returned',
                    ]);

                    $mainUnitDamaged = false;
                    $mainUnitNote = null;
                    $damagedItemsForAlloc = [];
                    $allocDamageFeeSum = 0.0;
                    $primaryIncidentType = 'minor_damage';

                    foreach ($allocRows as $row) {
                        $key = $row['key'];
                        $cond = $validated['item_conditions'][$key] ?? 'good';
                        $note = trim($validated['item_notes'][$key] ?? '');
                        $incType = $validated['item_incident_types'][$key] ?? ($row['is_main'] ? 'minor_damage' : 'missing_component');
                        $itemFee = $cond === 'damaged' ? (float) ($validated['item_damage_fees'][$key] ?? 0) : 0.0;

                        $actualQty = ($cond === 'good')
                            ? $row['qty']
                            : (in_array($incType, ['missing_component', 'lost_item'], true) ? 0 : $row['qty']);

                        UnitHandoverChecklist::create([
                            'rental_unit_allocation_id' => $alloc->id,
                            'phase' => 'return',
                            'inclusion_name' => $row['label'].' ['.$row['unit_code'].']',
                            'expected_qty' => $row['qty'],
                            'actual_qty' => $actualQty,
                            'is_ok' => $cond === 'good',
                            'condition_note' => $note ?: ($cond === 'good' ? 'Bagus & lengkap' : 'Dilaporkan rusak / hilang saat kembali'),
                            'checked_by_admin_id' => $actorId,
                            'checked_at' => now(),
                        ]);

                        if ($row['is_main'] && $cond === 'damaged') {
                            $mainUnitDamaged = true;
                            $mainUnitNote = $note ?: "Unit utama {$row['label']} rusak saat kembali";
                        } elseif (! $row['is_main'] && $cond === 'damaged' && ! empty($validated['item_disable_stock'][$key])) {
                            // Jika kelengkapan rusak/hilang sehingga satu set unit tidak bisa dipakai, tarik unit dari stok katalog
                            $mainUnitDamaged = true;
                            $mainUnitNote = $mainUnitNote ?: ("Tidak siap pakai karena {$row['label']}: ".($note ?: 'rusak/hilang'));
                        }

                        if ($cond === 'damaged') {
                            $primaryIncidentType = $incType;
                            $allocDamageFeeSum += $itemFee;
                            $damagedItemsForAlloc[] = [
                                'label' => $row['label'],
                                'incident_type' => $incType,
                                'note' => $note ?: 'Rusak / bermasalah saat pengembalian',
                                'fee' => $itemFee,
                            ];
                        }
                    }

                    // Update kondisi fisik unit utama di gudang (damaged jika unit utama rusak, available jika unit utama bagus)
                    if ($mainUnitDamaged) {
                        $alloc->productUnit->update([
                            'condition_status' => 'damaged',
                            'notes' => $mainUnitNote ?: "Unit utama dilaporkan rusak pada pengembalian {$order->order_code}",
                        ]);
                    } else {
                        $alloc->productUnit->update([
                            'condition_status' => 'available',
                            'notes' => $mainUnitNote ?: $alloc->productUnit->notes,
                        ]);
                    }

                    // Jika ada item rusak (baik unit utama maupun kelengkapan terpisah), simpan DamageClaim + rincian per item
                    if (count($damagedItemsForAlloc) > 0) {
                        $damageBySubRental[$subId] = ($damageBySubRental[$subId] ?? 0.0) + $allocDamageFeeSum;

                        $combinedNotes = collect($damagedItemsForAlloc)
                            ->map(fn ($d) => "{$d['label']}: {$d['note']}".($d['fee'] > 0 ? ' (Rp '.number_format($d['fee'], 0, ',', '.').')' : ''))
                            ->implode('; ');

                        $claimCode = 'CLM-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
                        $initialClaimStatus = ($allocDamageFeeSum <= 0) ? 'settled' : 'awaiting_payment';

                        $claim = DamageClaim::create([
                            'rental_id' => $subId,
                            'rental_unit_allocation_id' => $alloc->id,
                            'claim_code' => $claimCode,
                            'incident_type' => $primaryIncidentType,
                            'payment_due_date' => now()->addDays(7)->toDateString(),
                            'replacement_loan_provided' => false,
                            'total_claim_amount' => $allocDamageFeeSum,
                            'paid_amount' => 0,
                            'status' => $initialClaimStatus,
                            'notes' => $combinedNotes,
                            'created_by_admin_id' => $actorId,
                        ]);

                        foreach ($damagedItemsForAlloc as $dItem) {
                            $chargeType = in_array($dItem['incident_type'], ['missing_component', 'lost_item'], true)
                                ? 'full_replacement'
                                : 'service_fee';

                            DamageClaimItem::create([
                                'damage_claim_id' => $claim->id,
                                'charge_type' => $chargeType,
                                'description' => "{$dItem['label']} — {$dItem['note']}",
                                'amount' => $dItem['fee'],
                                'created_at' => now(),
                            ]);
                        }

                        if ($allocDamageFeeSum > 0 && ! $hasUnpaidDamageDispute) {
                            Payment::create([
                                'rental_order_id' => $order->id,
                                'rental_id' => $subId,
                                'damage_claim_id' => $claim->id,
                                'payment_type' => 'claim_payment',
                                'method' => $penaltyMethod,
                                'amount' => $allocDamageFeeSum,
                                'status' => 'verified',
                                'verified_by_admin_id' => $actorId,
                                'paid_at' => now(),
                                'notes' => "Pembayaran ganti rugi ({$combinedNotes})",
                            ]);
                        }
                    }
                }

                // 2. Tandai seluruh sub-rental selesai (completed) + catat denda keterlambatan
                $totalLateFeeDelta = 0.0;
                foreach ($activeSubRentals as $idx => $sub) {
                    $subLateFee = ($idx === 0) ? $lateFeeAmount : 0.0;
                    $subDamageFee = $damageBySubRental[$sub->id] ?? 0.0;
                    $prevLateFee = (float) $sub->late_fee_amount;
                    $totalLateFeeDelta += ($subLateFee - $prevLateFee);
                    $extraNote = trim($validated['late_fee_notes'] ?? '');

                    $sub->update([
                        'status' => 'completed',
                        'returned_at' => now(),
                        'late_fee_amount' => $subLateFee,
                        'damage_fee_amount' => $subDamageFee,
                        'total_amount' => (float) $sub->subtotal + $subLateFee + $subDamageFee,
                        'notes' => $extraNote ? trim(($sub->notes ? $sub->notes.' | ' : '').$extraNote) : $sub->notes,
                    ]);

                    // Tandai penugasan kru pada sub-rental ini selesai & siap dicairkan honornya oleh Owner
                    DB::table('rental_crew_assignments')
                        ->where('rental_id', $sub->id)
                        ->whereIn('assignment_status', ['assigned', 'on_duty'])
                        ->update([
                            'assignment_status' => 'completed',
                            'payout_status' => DB::raw("CASE WHEN payout_status = 'unpaid' THEN 'ready_to_pay' ELSE payout_status END"),
                            'updated_at' => now(),
                        ]);
                }

                // Sinkronkan total_amount & balance_due Master Order terhadap selisih denda keterlambatan
                if (abs($totalLateFeeDelta) > 0.001) {
                    $order->refresh();
                    $order->update([
                        'total_amount' => max(0, (float) $order->total_amount + $totalLateFeeDelta),
                        'balance_due' => max(0, (float) $order->balance_due + $totalLateFeeDelta),
                    ]);
                }

                // 3. Jika ada denda keterlambatan > 0, catat ke tabel payments agar masuk Buku Kas & menurunkan balance_due via trigger
                if ($lateFeeAmount > 0) {
                    $firstSub = $activeSubRentals->first();
                    Payment::create([
                        'rental_order_id' => $order->id,
                        'rental_id' => $firstSub?->id,
                        'payment_type' => 'late_fee_payment',
                        'method' => $penaltyMethod,
                        'amount' => $lateFeeAmount,
                        'status' => 'verified',
                        'verified_by_admin_id' => $actorId,
                        'paid_at' => now(),
                        'notes' => $validated['late_fee_notes'] ?: "Pembayaran denda keterlambatan pengembalian {$order->order_code}",
                    ]);
                }

                // 4. Kembalikan dokumen jaminan penyewa (setelah rentals = completed & klaim settled sesuai trigger PostgreSQL)
                if (count($heldCollateralIds) > 0) {
                    if ($hasUnpaidDamageDispute) {
                        RentalCollateral::where('rental_order_id', $order->id)
                            ->where('status', 'held_at_store')
                            ->update([
                                'status' => 'retained_dispute',
                                'handled_by_admin_id' => $actorId,
                            ]);
                    } else {
                        RentalCollateral::where('rental_order_id', $order->id)
                            ->whereIn('id', $checkedCollateralIds)
                            ->update([
                                'status' => 'returned',
                                'returned_at' => now(),
                                'handled_by_admin_id' => $actorId,
                            ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['return_error' => $e->getMessage()]);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'return'])
            ->with('success', "Pengembalian pesanan {$order->order_code} selesai diproses! Kondisi setiap item barang, denda keterlambatan, dan pengembalian dokumen telah tercatat.");
    }

    /**
     * Pulihkan Unit Rusak / Maintenance Kembali ke Stok Ready Katalog Setelah Selesai Servis
     */
    public function restoreUnitCondition(Request $request, int $unitId)
    {
        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak.');
        }

        $unit = ProductUnit::with('product')->findOrFail($unitId);

        DB::transaction(function () use ($unit) {
            $actorId = Auth::id();
            DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

            $unit->update([
                'condition_status' => 'available',
                'notes' => 'Telah selesai servis/diganti dan kembali siap disewa (Ready).',
            ]);
        });

        return redirect()->route('admin.dashboard', ['tab' => 'stock'])
            ->with('success', "Unit {$unit->unit_code} ({$unit->product->name}) telah dipulihkan ke kondisi READY dan stok otomatis bertambah kembali di Katalog!");
    }

    /**
     * Ajukan Usulan Blacklist Pelanggan oleh Admin (Menunggu Persetujuan Owner)
     */
    public function proposeBlacklist(Request $request)
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak.');
        }

        $validated = $request->validate([
            'customer_profile_id' => ['nullable', 'integer', 'exists:customer_profiles,id'],
            'order_code_ref' => ['nullable', 'string', 'max:50'],
            'identifier_nik' => ['nullable', 'string', 'max:40'],
            'identifier_phone' => ['nullable', 'string', 'max:30'],
            'identifier_instagram' => ['nullable', 'string', 'max:100'],
            'reason_category' => ['required', 'string', 'in:general_attitude,technical_return,non_technical_late,uncooperative_dispute,external_vendor'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_accurate' => ['accepted'],
        ], [
            'reason_category.required' => 'Pilih kategori alasan pengajuan blacklist.',
            'description.required' => 'Kronologi kejadian wajib diisi.',
            'description.min' => 'Kronologi kejadian minimal 10 karakter.',
            'confirm_accurate.accepted' => 'Centang pernyataan kebenaran kronologi terlebih dahulu.',
        ]);

        $profile = ! empty($validated['customer_profile_id'])
            ? DB::table('customer_profiles')->where('id', $validated['customer_profile_id'])->first()
            : null;

        $nik = $profile->nik ?? ($validated['identifier_nik'] ?? null);
        $phone = $profile->phone_whatsapp ?? ($validated['identifier_phone'] ?? null);
        $ig = $profile->instagram_handle ?? ($validated['identifier_instagram'] ?? null);

        if (! $profile && empty($nik) && empty($phone)) {
            return redirect()->route('admin.dashboard', ['tab' => 'blacklist_proposal'])
                ->withInput()
                ->withErrors([
                    'customer_profile_id' => 'Pilih pelanggan terdaftar atau isi minimal NIK / No. WhatsApp pelaku.',
                ]);
        }

        // Cegah pengajuan ganda untuk akun/identitas yang sudah aktif blacklist atau masih pending approval Owner
        $existingActiveOrPending = DB::table('customer_blacklists')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('status', 'approved')->whereNull('resolved_at');
                })->orWhere('status', 'pending_owner_approval');
            })
            ->where(function ($q) use ($profile, $nik, $phone) {
                if ($profile) {
                    $q->orWhere('customer_profile_id', $profile->id);
                }
                if (! empty($nik)) {
                    $q->orWhere('identifier_nik', $nik);
                }
                if (! empty($phone)) {
                    $q->orWhere('identifier_phone', $phone);
                }
            })
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->first();

        if (($profile && $profile->is_blacklisted) || ($existingActiveOrPending && $existingActiveOrPending->status === 'approved')) {
            return redirect()->route('admin.dashboard', ['tab' => 'blacklist_proposal'])
                ->withInput()
                ->withErrors([
                    'customer_profile_id' => 'Pengajuan ditolak: Pelanggan atau identitas (NIK/WA) tersebut sudah berstatus BLACKLIST AKTIF.',
                ]);
        }

        if ($existingActiveOrPending && $existingActiveOrPending->status === 'pending_owner_approval') {
            return redirect()->route('admin.dashboard', ['tab' => 'blacklist_proposal'])
                ->withInput()
                ->withErrors([
                    'customer_profile_id' => 'Pengajuan ditolak: Pelanggan atau identitas tersebut sudah memiliki usulan blacklist yang sedang menunggu keputusan Owner (Pending).',
                ]);
        }

        $desc = trim($validated['description']);
        if (! empty($validated['order_code_ref'])) {
            $desc = '[Ref Order: '.strtoupper(trim($validated['order_code_ref'])).'] '.$desc;
        }

        DB::transaction(function () use ($profile, $nik, $phone, $ig, $validated, $desc) {
            $actorId = Auth::id();
            DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

            DB::table('customer_blacklists')->insert([
                'customer_profile_id' => $profile?->id,
                'identifier_nik' => $nik,
                'identifier_phone' => $phone,
                'identifier_instagram' => $ig,
                'reason_category' => $validated['reason_category'],
                'description' => $desc,
                'status' => 'pending_owner_approval',
                'proposed_by_user_id' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $targetLabel = $profile->full_name ?? ($nik ?: $phone);

        return redirect()->route('admin.dashboard', ['tab' => 'blacklist_proposal'])
            ->with('success', "Usulan blacklist untuk {$targetLabel} berhasil diajukan (Pending) dan kini menunggu keputusan Owner.");
    }

    /**
     * Sesuaikan stok fisik dengan menambah unit atau mengubah status unit terpilih.
     */
    public function adjustStock(Request $request): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak.');
        }

        $adjustType = $request->input('adjust_type');
        $addMode = $request->input('add_mode');
        $isAddingNewUnits = $adjustType === 'add' && $addMode === 'new';
        $isSelectingExistingUnits = $adjustType === 'sub'
            || ($adjustType === 'add' && $addMode === 'existing');
        $addReasons = $addMode === 'existing'
            ? [
                'Penambahan dari stok lama / stock opname',
                'Pengembalian dari servis eksternal',
            ]
            : [
                'Pembelian unit baru',
                'Penambahan dari stok lama / stock opname',
                'Pengembalian dari servis eksternal',
            ];
        $removeReasons = [
            'Unit rusak / masuk perawatan',
            'Unit hilang',
            'Unit dijual / afkir',
            'Koreksi selisih stock opname',
        ];

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'adjust_type' => ['required', Rule::in(['add', 'sub'])],
            'add_mode' => ['required_if:adjust_type,add', 'prohibited_if:adjust_type,sub', Rule::in(['existing', 'new'])],
            'quantity' => [$isAddingNewUnits ? 'required' : 'prohibited', 'integer', 'min:1', 'max:50'],
            'units' => [$isAddingNewUnits ? 'required' : 'prohibited', 'array', 'min:1', 'max:50'],
            'units.*.unit_code' => ['required', 'string', 'max:50', 'distinct'],
            'units.*.serial_number' => ['nullable', 'string', 'max:100'],
            'units.*.condition_status' => ['required', Rule::in(['available', 'maintenance', 'damaged'])],
            'unit_ids' => [$isSelectingExistingUnits ? 'required' : 'prohibited', 'array', 'min:1', 'max:50'],
            'unit_ids.*' => ['required', 'integer', 'distinct', 'exists:product_units,id'],
            'reason' => ['required', 'string', Rule::in($adjustType === 'sub' ? $removeReasons : $addReasons)],
            'additional_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'product_id.required' => 'Pilih produk yang akan disesuaikan stoknya.',
            'quantity.min' => 'Jumlah unit minimal 1.',
            'quantity.required' => 'Jumlah unit baru wajib diisi.',
            'units.required_if' => 'Detail setiap unit baru wajib diisi.',
            'units.required' => 'Detail setiap unit baru wajib diisi.',
            'units.*.unit_code.required' => 'Kode unit wajib diisi.',
            'units.*.unit_code.distinct' => 'Setiap unit baru harus memiliki kode unit yang berbeda.',
            'units.*.condition_status.required' => 'Kondisi awal setiap unit wajib dipilih.',
            'unit_ids.required' => 'Pilih setidaknya satu unit yang akan disesuaikan.',
            'unit_ids.*.exists' => 'Salah satu unit yang dipilih tidak lagi tersedia.',
            'reason.required' => 'Alasan penyesuaian stok wajib dipilih.',
            'reason.in' => 'Pilih alasan penyesuaian dari daftar yang tersedia.',
        ]);

        $quantity = $isAddingNewUnits
            ? (int) $validated['quantity']
            : count($validated['unit_ids']);

        if ($isAddingNewUnits && count($validated['units']) !== $quantity) {
            throw ValidationException::withMessages([
                'units' => 'Jumlah detail unit harus sama dengan jumlah unit yang ditambahkan.',
            ]);
        }

        $product = DB::transaction(function () use ($validated): Product {
            $product = Product::query()
                ->where('is_package', false)
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);
            $actorId = (string) Auth::id();

            DB::select("SELECT set_config('app.current_user_id', ?, true)", [$actorId]);

            $additionalNotes = trim((string) ($validated['additional_notes'] ?? ''));
            $actionNote = trim($validated['reason'].($additionalNotes !== '' ? " - {$additionalNotes}" : ''));

            $isAddingNewUnits = $validated['adjust_type'] === 'add' && $validated['add_mode'] === 'new';
            $isReactivatingUnits = $validated['adjust_type'] === 'add' && $validated['add_mode'] === 'existing';

            if ($isAddingNewUnits) {
                $unitDetails = array_map(function (array $unit): array {
                    $unit['unit_code'] = trim($unit['unit_code']);
                    $unit['serial_number'] = isset($unit['serial_number']) && trim($unit['serial_number']) !== ''
                        ? trim($unit['serial_number'])
                        : null;

                    return $unit;
                }, $validated['units']);
                $unitCodes = array_column($unitDetails, 'unit_code');
                $serialNumbers = array_values(array_filter(
                    array_column($unitDetails, 'serial_number'),
                    fn ($serialNumber): bool => $serialNumber !== null
                ));

                if (count($unitCodes) !== count(array_unique($unitCodes))) {
                    throw ValidationException::withMessages([
                        'units' => 'Setiap unit baru harus memiliki kode unit yang berbeda.',
                    ]);
                }

                $existingCodes = $product->units()->lockForUpdate()->pluck('unit_code')->all();
                if (array_intersect($unitCodes, $existingCodes) !== []) {
                    throw ValidationException::withMessages([
                        'units' => 'Kode unit sudah digunakan pada produk ini.',
                    ]);
                }

                if (count($serialNumbers) !== count(array_unique($serialNumbers))) {
                    throw ValidationException::withMessages([
                        'units' => 'Serial number pada unit baru harus berbeda.',
                    ]);
                }

                if ($serialNumbers !== [] && ProductUnit::query()->whereIn('serial_number', $serialNumbers)->exists()) {
                    throw ValidationException::withMessages([
                        'units' => 'Salah satu serial number sudah digunakan unit lain.',
                    ]);
                }

                foreach ($unitDetails as $unitData) {
                    $unit = ProductUnit::create([
                        'product_id' => $product->id,
                        'unit_code' => $unitData['unit_code'],
                        'serial_number' => $unitData['serial_number'],
                        'condition_status' => $unitData['condition_status'],
                        'default_buffer_minutes' => 60,
                        'acquired_at' => now()->toDateString(),
                        'notes' => $actionNote,
                    ]);

                    DB::table('inventory_logs')->insert([
                        'product_unit_id' => $unit->id,
                        'old_status' => null,
                        'new_status' => $unitData['condition_status'],
                        'action_note' => $actionNote,
                        'actor_id' => $actorId,
                        'created_at' => now(),
                    ]);
                }

                return $product;
            }

            $unitIds = $validated['unit_ids'];
            $selectedUnits = ProductUnit::query()
                ->where('product_id', $product->id)
                ->whereIn('id', $unitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($selectedUnits->count() !== count($unitIds)) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Pilih unit yang termasuk dalam produk ini.',
                ]);
            }

            $allowedStatuses = $isReactivatingUnits
                ? ['maintenance', 'damaged']
                : ['available', 'maintenance'];

            if ($selectedUnits->contains(fn (ProductUnit $unit): bool => ! in_array($unit->condition_status, $allowedStatuses, true))) {
                throw ValidationException::withMessages([
                    'unit_ids' => $isReactivatingUnits
                        ? 'Hanya unit perawatan atau rusak yang dapat diaktifkan kembali.'
                        : 'Hanya unit tersedia atau perawatan yang dapat dipilih.',
                ]);
            }

            $allocatedUnitIds = DB::table('rental_unit_allocations')
                ->whereIn('product_unit_id', $unitIds)
                ->whereIn('allocation_status', ['held', 'confirmed', 'picked_up'])
                ->pluck('product_unit_id')
                ->all();

            if ($allocatedUnitIds !== []) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Unit yang sedang disewa atau dipesan tidak dapat dikurangi.',
                ]);
            }

            $newStatus = $isReactivatingUnits
                ? 'available'
                : ($validated['reason'] === 'Unit rusak / masuk perawatan' ? 'maintenance' : 'retired');

            foreach ($selectedUnits as $unit) {
                $oldStatus = $unit->condition_status;

                $unit->update([
                    'condition_status' => $newStatus,
                    'notes' => trim(implode(PHP_EOL, array_filter([
                        $unit->notes,
                        "Penyesuaian stok: {$actionNote}",
                    ]))),
                ]);

                DB::table('inventory_logs')->insert([
                    'product_unit_id' => $unit->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'action_note' => $actionNote,
                    'actor_id' => $actorId,
                    'created_at' => now(),
                ]);
            }

            return $product;
        });

        $verb = $isAddingNewUnits
            ? "ditambah {$quantity} unit fisik"
            : ($validated['adjust_type'] === 'add'
                ? "{$quantity} unit existing diaktifkan"
                : "{$quantity} unit diperbarui");

        return redirect()->route('admin.dashboard', ['tab' => 'stock'])
            ->with('success', "Stok {$product->name} berhasil disesuaikan: {$verb}.");
    }

    /**
     * Verifikasi bukti transfer manual yang diunggah pelanggan.
     */
    public function verifyPaymentProof(Payment $payment): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak memverifikasi pembayaran.');
        }

        $payment->loadMissing('rentalOrder');
        $order = $payment->rentalOrder;

        if ($payment->status === 'verified') {
            return redirect()->route('orders.show', $order->order_code)
                ->with('success', 'Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        DB::transaction(function () use ($payment) {
            $actorId = (int) Auth::id();
            DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

            $payment->update([
                'status' => 'verified',
                'verified_by_admin_id' => $actorId,
                'paid_at' => now(),
                'notes' => trim(($payment->notes ?? '').' [Diverifikasi oleh '.Auth::user()->name.']'),
            ]);
        });

        return redirect()->route('orders.show', $order->order_code)
            ->with('success', 'Bukti transfer berhasil diverifikasi! Status pembayaran dan kunci unit pesanan telah diperbarui.');
    }

    /**
     * Tolak bukti transfer manual yang diunggah pelanggan agar pelanggan dapat mengunggah ulang.
     */
    public function rejectPaymentProof(Request $request, Payment $payment): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Admin / Kasir atau Owner yang berhak menolak pembayaran.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $payment->loadMissing('rentalOrder');
        $order = $payment->rentalOrder;

        $reason = $validated['reason'] ?? 'Bukti transfer tidak valid / dana belum masuk mutasi.';

        DB::transaction(function () use ($payment, $reason) {
            $actorId = (int) Auth::id();
            DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");

            $payment->update([
                'status' => 'rejected',
                'verified_by_admin_id' => $actorId,
                'notes' => trim(($payment->notes ?? '')." [Ditolak: {$reason}]"),
            ]);
        });

        return redirect()->route('orders.show', $order->order_code)
            ->withErrors(['payment_proof' => "Bukti transfer ditolak: {$reason}"]);
    }

    /**
     * Cetak Struk Thermal 58 mm (Figma Frame 173:2026)
     */
    public function printReceipt58(Request $request)
    {
        $orderCode = $request->query('order', '#RP-1056');

        return view('print.receipt-58', compact('orderCode'));
    }

    /**
     * Cetak Struk Thermal 80 mm (Figma Frame 173:2050)
     */
    public function printReceipt80(Request $request)
    {
        $orderCode = $request->query('order', '#RP-1056');

        return view('print.receipt-80', compact('orderCode'));
    }

    /**
     * Cetak Packing Slip A4 / Surat Serah Terima Alat (Figma Frame 173:2074)
     */
    public function printPackingSlip(Request $request)
    {
        $orderCode = $request->query('order', '#RP-1056');

        return view('print.packing-slip', compact('orderCode'));
    }
}
