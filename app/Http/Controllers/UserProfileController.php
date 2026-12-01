<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\RentalOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UserProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        $profile = $user->customerProfile;

        // Ambil data reputasi dan tier loyalitas dari SQL View v_customer_rental_reputation
        $reputation = DB::table('v_customer_rental_reputation')
            ->where('user_id', $user->id)
            ->first();

        // 5 Pesanan terakhir
        $recentOrders = RentalOrder::with('rentals.items.product')
            ->where('customer_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('user.profile', compact('user', 'profile', 'reputation', 'recentOrders'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:30|unique:users,phone,'.$user->id,
            'nik' => 'nullable|string|max:32',
            'instagram_handle' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'customer_type' => 'nullable|string|in:personal,production_house,corporate_agency',
            'company_name' => 'nullable|string|max:150',
            'company_npwp' => 'nullable|string|max:40',
            'pic_position' => 'nullable|string|max:80',
            'corporate_po_number' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ]);

            $type = $validated['customer_type'] ?? 'personal';
            $isB2B = in_array($type, ['production_house', 'corporate_agency'], true);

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
                    'is_corporate_verified' => $isB2B ? true : false,
                ]
            );
        });

        return redirect()->route('user.profile')
            ->with('success', 'Profil dan informasi akun Anda berhasil diperbarui!');
    }
}
