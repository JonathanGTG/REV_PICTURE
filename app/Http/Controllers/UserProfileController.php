<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\RentalOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        $profile = null;
        $reputation = null;
        $recentOrders = collect();
        $crewStats = null;

        if ($user->role === 'customer') {
            $profile = $user->customerProfile;

            $reputation = DB::table('v_customer_rental_reputation')
                ->where('user_id', $user->id)
                ->first();

            $recentOrders = RentalOrder::with('rentals.items.product')
                ->where('customer_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();
        } elseif ($user->role === 'crew') {
            $assignments = DB::table('rental_crew_assignments')
                ->where('crew_user_id', $user->id)
                ->get();

            $crewStats = [
                'total_jobs' => $assignments->count(),
                'accepted_jobs' => $assignments->where('confirmation_status', 'accepted')->count(),
                'completed_jobs' => $assignments->where('assignment_status', 'completed')->count(),
                'paid_honor' => (float) $assignments->where('payout_status', 'paid')->sum('agreed_crew_honorarium'),
                'pending_honor' => (float) $assignments->whereIn('payout_status', ['unpaid', 'ready_to_pay'])->sum('agreed_crew_honorarium'),
            ];
        }

        return view('user.profile', compact('user', 'profile', 'reputation', 'recentOrders', 'crewStats'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:30|unique:users,phone,'.$user->id,
            'new_password' => 'nullable|string|min:6|max:100|confirmed',
        ];

        if ($user->role === 'customer') {
            $rules['nik'] = 'nullable|string|max:32';
            $rules['instagram_handle'] = 'nullable|string|max:100';
            $rules['address'] = 'nullable|string|max:500';
            $rules['customer_type'] = 'nullable|string|in:personal,production_house,corporate_agency';
            $rules['company_name'] = 'nullable|string|max:150';
            $rules['company_npwp'] = 'nullable|string|max:40';
            $rules['pic_position'] = 'nullable|string|max:80';
            $rules['corporate_po_number'] = 'nullable|string|max:100';
        }

        $validated = $request->validate($rules, [
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $actorId = (int) $user->id;
            if ($actorId > 0) {
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
            }

            $userUpdate = [
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ];
            if (! empty($validated['new_password'])) {
                $userUpdate['password'] = Hash::make($validated['new_password']);
            }

            $user->update($userUpdate);

            // Hanya buat/perbarui profil penyewa untuk akun ber-role customer
            if ($user->role === 'customer') {
                $existingProfile = CustomerProfile::where('user_id', $user->id)->first();
                $type = $validated['customer_type'] ?? 'personal';
                $isB2B = in_array($type, ['production_house', 'corporate_agency'], true);
                $keepCorpVerified = $isB2B && ($existingProfile?->is_corporate_verified ?? false);

                CustomerProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'customer_type' => $type,
                        'full_name' => $validated['name'],
                        'phone_whatsapp' => $validated['phone'],
                        'nik' => $validated['nik'] ?? null,
                        'instagram_handle' => $validated['instagram_handle'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'company_name' => $isB2B ? ($validated['company_name'] ?? null) : null,
                        'company_npwp' => $isB2B ? ($validated['company_npwp'] ?? null) : null,
                        'pic_position' => $isB2B ? ($validated['pic_position'] ?? null) : null,
                        'corporate_po_number' => $isB2B ? ($validated['corporate_po_number'] ?? null) : null,
                        'is_corporate_verified' => $keepCorpVerified,
                    ]
                );
            }
        });

        return redirect()->route('user.profile')
            ->with('success', 'Profil dan informasi akun Anda berhasil diperbarui!');
    }
}
