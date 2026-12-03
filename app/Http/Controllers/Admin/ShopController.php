<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** OpticShops: partner optical shops that list their own products on the website. */
class ShopController extends Controller
{
    public function index(Request $request)
    {
        $shops = Shop::withCount(['products', 'products as pending_count' => fn ($q) => $q->where('approval_status', 'pending')])
            ->with('users:id,shop_id,email')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->when(array_key_exists((string) $request->status, Shop::STATUSES), fn ($q) => $q->where('status', $request->status))
            ->orderByRaw("status = 'pending' desc")->orderBy('name')->paginate(25)->withQueryString();

        $pendingRequests = Shop::where('status', 'pending')->count();

        return view('admin.shops.index', compact('shops', 'pendingRequests'));
    }

    public function create()
    {
        return view('admin.shops.form', ['shop' => new Shop(['is_active' => true]), 'login' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $login = $request->validate([
            'login_name' => 'required|string|max:120',
            'login_email' => 'required|email|max:190|unique:users,email',
            'password' => ['required', Password::min(8)],
        ]);
        $shop = DB::transaction(function () use ($data, $login) {
            $shop = Shop::create($data);
            User::create([
                'name' => $login['login_name'], 'email' => $login['login_email'], 'password' => $login['password'],
                'role_id' => $this->partnerRoleId(), 'shop_id' => $shop->id, 'is_active' => $shop->is_active,
            ]);

            return $shop;
        });
        ActivityLog::record('shop.create', $shop, "Added OpticShop {$shop->name}");

        return redirect()->route('admin.shops.index')->with('success', "OpticShop added. They can sign in at /admin/login with {$login['login_email']}.");
    }

    public function edit(Shop $shop)
    {
        return view('admin.shops.form', ['shop' => $shop, 'login' => $shop->users()->first()]);
    }

    public function update(Request $request, Shop $shop)
    {
        $login = $shop->users()->first();
        $data = $this->validated($request, $shop);
        $creds = $request->validate([
            'login_name' => 'required|string|max:120',
            'login_email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($login?->id)],
            'password' => ['nullable', Password::min(8)],
        ]);
        DB::transaction(function () use ($shop, $data, $creds, $login) {
            $wasActive = $shop->is_active;
            $shop->update($data);
            $attrs = ['name' => $creds['login_name'], 'email' => $creds['login_email'], 'is_active' => $shop->is_active];
            if (! empty($creds['password'])) {
                $attrs['password'] = $creds['password'];
            }
            $login ? $login->update($attrs) : User::create($attrs + ['password' => $creds['password'] ?: Str::random(24), 'role_id' => $this->partnerRoleId(), 'shop_id' => $shop->id]);
            $shop->users()->where('id', '!=', $login?->id)->update(['is_active' => $shop->is_active]);

            // Deactivating a shop hides its products; reactivating brings back the approved ones.
            if ($wasActive && ! $shop->is_active) {
                $shop->products()->update(['is_active' => false]);
            } elseif (! $wasActive && $shop->is_active) {
                $shop->products()->where('approval_status', 'approved')->update(['is_active' => true]);
            }
        });
        ActivityLog::record('shop.update', $shop, "Updated OpticShop {$shop->name}");

        return redirect()->route('admin.shops.index')->with('success', 'OpticShop saved.');
    }

    public function destroy(Shop $shop)
    {
        DB::transaction(function () use ($shop) {
            $shop->products()->update(['is_active' => false]);
            $shop->users()->update(['is_active' => false, 'role_id' => null]);
            Media::delete($shop->logo);
            $shop->delete();
        });
        ActivityLog::record('shop.delete', null, "Deleted OpticShop {$shop->name}");

        return back()->with('success', 'OpticShop removed. Its products were hidden from the website (not deleted).');
    }

    public function approve(Request $request, Shop $shop)
    {
        $n = $shop->products()->where('approval_status', 'pending')->update(['approval_status' => 'approved', 'is_active' => $shop->is_active]);
        ActivityLog::record('shop.approve', $shop, "Approved {$n} products from {$shop->name}");

        return back()->with('success', "{$n} products approved and live.");
    }

    /** Approve a shop that registered on the website: it goes live and the owner can sign in. */
    public function approveRequest(Shop $shop)
    {
        DB::transaction(function () use ($shop) {
            $shop->update(['status' => 'approved', 'is_active' => true, 'rejection_reason' => null, 'reviewed_at' => now()]);
            $shop->users()->update(['is_active' => true]);
            $shop->products()->where('approval_status', 'approved')->update(['is_active' => true]);
        });
        $this->mailShop($shop, 'approved');
        ActivityLog::record('shop.request.approve', $shop, "Approved OpticShop request {$shop->name}");

        return back()->with('success', "{$shop->name} approved. They have been emailed and can now sign in.");
    }

    /** Reject a shop request: the owner cannot sign in and gets an email (with the reason, if given). */
    public function rejectRequest(Request $request, Shop $shop)
    {
        $reason = $request->validate(['reason' => 'nullable|string|max:500'])['reason'] ?? null;
        DB::transaction(function () use ($shop, $reason) {
            $shop->update(['status' => 'rejected', 'is_active' => false, 'show_in_menu' => false, 'rejection_reason' => $reason, 'reviewed_at' => now()]);
            $shop->users()->update(['is_active' => false]);
            $shop->products()->update(['is_active' => false]);
        });
        $this->mailShop($shop, 'rejected');
        ActivityLog::record('shop.request.reject', $shop, "Rejected OpticShop request {$shop->name}");

        return back()->with('success', "{$shop->name} rejected. They have been emailed.");
    }

    private function mailShop(Shop $shop, string $event): void
    {
        $to = $shop->email ?: $shop->users()->value('email');
        if (! $to) {
            return;
        }
        try {
            \Illuminate\Support\Facades\Notification::route('mail', $to)->notify(new \App\Notifications\ShopApplication($shop, $event));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Shop email failed: '.$e->getMessage());
        }
    }

    private function partnerRoleId(): int
    {
        return Role::firstOrCreate(['slug' => 'shop-partner'], ['name' => 'Shop partner', 'permissions' => ['my_products', 'my_orders']])->id;
    }

    private function validated(Request $request, ?Shop $shop = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('name', ''))]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'max:140', Rule::unique('shops')->ignore($shop?->id)],
            'owner_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'city' => 'nullable|string|max:80',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
        $data['is_active'] = $request->boolean('is_active') && ($shop?->status ?? 'approved') === 'approved';
        $data['auto_approve'] = $request->boolean('auto_approve');
        $data['show_in_menu'] = $request->boolean('show_in_menu');
        if ($request->hasFile('logo')) {
            Media::delete($shop?->logo);
            $data['logo'] = Media::store($request->file('logo'), 'shops');
        } elseif ($request->boolean('remove_logo')) {
            Media::delete($shop?->logo);
            $data['logo'] = null;
        } else {
            unset($data['logo']);
        }

        return $data;
    }
}
