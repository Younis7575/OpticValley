<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\ShopApplication;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Public "Register your OpticShop" form. Requests wait for admin approval. */
class ShopRegistrationController extends Controller
{
    public function create()
    {
        return view('store.shops.register');
    }

    public function store(Request $request)
    {
        $request->merge(['slug' => Str::slug($request->input('name', ''))]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'required|max:140|unique:shops,slug',
            'owner_name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'email' => 'required|email|max:190|unique:users,email',
            'city' => 'required|string|max:80',
            'address' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => 'accepted',
        ], ['slug.unique' => 'A shop with this name is already registered.', 'email.unique' => 'This email is already registered.']);

        $shop = DB::transaction(function () use ($data, $request) {
            $shop = Shop::create([
                'name' => $data['name'], 'slug' => $data['slug'], 'owner_name' => $data['owner_name'], 'phone' => $data['phone'],
                'email' => $data['email'], 'city' => $data['city'], 'address' => $data['address'], 'notes' => $data['notes'] ?? null,
                'logo' => $request->hasFile('logo') ? Media::store($request->file('logo'), 'shops') : null,
                'is_active' => false, 'status' => 'pending', 'auto_approve' => false,
            ]);
            User::create([
                'name' => $data['owner_name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password'],
                'role_id' => Role::firstOrCreate(['slug' => 'shop-partner'], ['name' => 'Shop partner', 'permissions' => ['my_products', 'my_orders']])->id,
                'shop_id' => $shop->id, 'is_active' => false,
            ]);

            return $shop;
        });

        try {
            Notification::route('mail', $shop->email)->notify(new ShopApplication($shop, 'received'));
            if ($admin = Setting::get('store_email')) {
                Notification::route('mail', $admin)->notify(new ShopApplication($shop, 'admin'));
            }
        } catch (\Throwable $e) {
            Log::warning('Shop application email failed: '.$e->getMessage());
        }

        return redirect()->route('shops.register')->with('submitted', $shop->name);
    }
}
