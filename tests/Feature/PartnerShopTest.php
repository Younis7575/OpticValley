<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\ShopOrderReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PartnerShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedStore();
        Notification::fake();
    }

    private function makeShop(array $attrs = []): array
    {
        $this->actingAs($this->admin());
        $this->post('/admin/shops', $attrs + [
            'name' => 'Lahore Optics', 'email' => 'orders@lahoreoptics.test', 'is_active' => 1,
            'login_name' => 'Ali', 'login_email' => 'ali@lahoreoptics.test', 'password' => 'secret-pass-1',
        ])->assertRedirect('/admin/shops');
        $shop = Shop::where('name', $attrs['name'] ?? 'Lahore Optics')->firstOrFail();
        auth()->logout();

        return [$shop, User::where('shop_id', $shop->id)->firstOrFail()];
    }

    private function productPayload(string $name): array
    {
        return ['name' => $name, 'sku' => strtoupper(str_replace(' ', '-', $name)), 'price' => 3000, 'stock' => 5, 'low_stock_threshold' => 1, 'gender' => 'unisex', 'is_active' => 1,
            'category_id' => Category::where('slug', 'eyeglasses')->value('id')];
    }

    public function test_admin_adds_shop_and_partner_only_sees_their_own_section(): void
    {
        [$shop, $partner] = $this->makeShop();
        $this->assertTrue($partner->isAdmin());

        $this->post('/admin/login', ['email' => 'ali@lahoreoptics.test', 'password' => 'secret-pass-1'])->assertRedirect();
        $this->get('/admin')->assertRedirect(route('admin.partner.orders.index'));
        $this->get('/admin/products')->assertOk()->assertSee('My products')->assertDontSee('microfibre');
        foreach (['/admin/orders', '/admin/categories', '/admin/brands', '/admin/settings', '/admin/shops', '/admin/customers', '/admin/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
        // cannot open OpticValley's own products
        $own = Product::whereNull('shop_id')->first();
        $this->get(route('admin.products.edit', $own))->assertNotFound();
        $this->put(route('admin.products.update', $own), $this->productPayload('Hijack'))->assertNotFound();
        $this->delete(route('admin.products.destroy', $own))->assertNotFound();
    }

    public function test_partner_products_need_approval_then_show_on_website(): void
    {
        [$shop, $partner] = $this->makeShop();
        $this->actingAs($partner)->post('/admin/products', $this->productPayload('Partner Frame') + ['is_featured' => 1, 'shop_id' => 999, 'approval_status' => 'approved'])->assertRedirect();
        $p = Product::where('name', 'Partner Frame')->firstOrFail();
        $this->assertSame($shop->id, $p->shop_id);
        $this->assertSame('pending', $p->approval_status);
        $this->assertFalse($p->is_active);
        $this->assertFalse($p->is_featured);

        auth()->logout();
        $this->get(route('product.show', $p))->assertNotFound();

        $this->actingAs($this->admin())->get('/admin/shops')->assertSee('1 pending');
        $this->post(route('admin.shops.approve', $shop))->assertSessionHas('success');
        $this->assertTrue($p->fresh()->is_active);
        auth()->logout();
        $this->get(route('product.show', $p))->assertOk()->assertSee('Sold by')->assertSee('Lahore Optics');

        // deactivating the shop hides its products and blocks the login
        $this->actingAs($this->admin())->put(route('admin.shops.update', $shop), ['name' => 'Lahore Optics', 'login_name' => 'Ali', 'login_email' => 'ali@lahoreoptics.test'])->assertRedirect();
        $this->assertFalse($p->fresh()->is_active);
        $this->assertFalse($partner->fresh()->is_active);
    }

    public function test_partner_sees_only_their_lines_of_an_order_and_gets_notified(): void
    {
        [$shop, $partner] = $this->makeShop(['auto_approve' => 1]);
        $this->actingAs($partner)->post('/admin/products', $this->productPayload('Auto Frame'));
        $p = Product::where('name', 'Auto Frame')->firstOrFail();
        $this->assertTrue($p->is_active);
        auth()->logout();

        $own = Product::where('slug', 'microfibre-cloth-pack-of-3')->first();
        $this->post("/cart/add/{$p->slug}", ['qty' => 1]);
        $this->post("/cart/add/{$own->slug}", ['qty' => 1]);
        $this->post('/checkout', ['name' => 'Bilal', 'email' => 'b@example.com', 'phone' => '03001234567', 'line1' => 'House 1', 'city' => 'Lahore', 'payment_method' => 'cod']);
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame($shop->id, $order->items->firstWhere('product_id', $p->id)->shop_id);
        Notification::assertSentOnDemand(ShopOrderReceived::class, fn ($n, $ch, $notifiable) => $notifiable->routes['mail'] === 'orders@lahoreoptics.test');

        $this->flushSession();
        $this->actingAs($partner)->get('/admin/my-orders')->assertOk()->assertSee($order->order_number)->assertSee('Auto Frame')->assertDontSee('Microfibre');
        $this->get(route('admin.partner.orders.show', $order))->assertOk()->assertSee('Auto Frame')->assertDontSee('Microfibre')->assertDontSee('03001234567');
        $item = $order->items->firstWhere('product_id', $p->id);
        $this->put(route('admin.partner.orders.item', [$order, $item]), ['shop_status' => 'ready'])->assertSessionHas('success');
        $this->assertSame('ready', $item->fresh()->shop_status);
        $ownItem = $order->items->firstWhere('product_id', $own->id);
        $this->put(route('admin.partner.orders.item', [$order, $ownItem]), ['shop_status' => 'ready'])->assertNotFound();
    }

    public function test_shops_menu_lists_only_shops_marked_for_the_menu(): void
    {
        $this->get('/')->assertDontSee('All shops');
        [$shop] = $this->makeShop(['show_in_menu' => 1]);
        $this->makeShop(['name' => 'Hidden Optics', 'login_email' => 'h@hidden.test', 'email' => 'o@hidden.test']);
        $this->assertTrue($shop->show_in_menu);

        $this->get('/')->assertSee('All shops')->assertSee('Lahore Optics')->assertDontSee('Hidden Optics');

        Product::first()->update(['shop_id' => $shop->id]);
        $this->get('/shop?shop='.$shop->slug)->assertOk()->assertSee('Lahore Optics');
        $this->get('/shop?shop=all')->assertOk()->assertSee('Partner shops');
        $this->get('/shop?shop=nope')->assertNotFound();
    }

    public function test_shop_registers_on_website_and_admin_approves_or_rejects(): void
    {
        $form = ['name' => 'Pindi Optics', 'owner_name' => 'Usman', 'phone' => '03001112222', 'email' => 'usman@pindi.test', 'city' => 'Rawalpindi', 'address' => 'Saddar', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => 1];
        $this->get('/shops/register')->assertOk()->assertSee('Register your OpticShop');
        $this->post('/shops/register', $form)->assertRedirect('/shops/register');
        $shop = Shop::where('slug', 'pindi-optics')->firstOrFail();
        $this->assertSame('pending', $shop->status);
        $this->assertFalse($shop->is_active);
        Notification::assertSentOnDemand(\App\Notifications\ShopApplication::class, fn ($n, $ch, $to) => $n->event === 'received' && $to->routes['mail'] === 'usman@pindi.test');

        // cannot sign in while pending
        $this->post('/admin/login', ['email' => 'usman@pindi.test', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin())->get('/admin/shops')->assertSee('Pindi Optics')->assertSee('Request · pending');
        $this->post(route('admin.shops.request.approve', $shop))->assertSessionHas('success');
        Notification::assertSentOnDemand(\App\Notifications\ShopApplication::class, fn ($n) => $n->event === 'approved');
        auth()->logout();
        $this->post('/admin/login', ['email' => 'usman@pindi.test', 'password' => 'secret123'])->assertRedirect();
        $this->assertAuthenticated();
        auth()->logout();

        $this->actingAs($this->admin())->post(route('admin.shops.request.reject', $shop), ['reason' => 'Incomplete details'])->assertSessionHas('success');
        Notification::assertSentOnDemand(\App\Notifications\ShopApplication::class, fn ($n) => $n->event === 'rejected' && $n->shop->rejection_reason === 'Incomplete details');
        auth()->logout();
        $this->post('/admin/login', ['email' => 'usman@pindi.test', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
