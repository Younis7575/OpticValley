<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A partner shop's view of orders that contain its products (only its own lines). */
class PartnerOrderController extends Controller
{
    private function shopId(Request $request): int
    {
        return $request->user()->shop_id ?? abort(403, 'This section is for OpticShop partners.');
    }

    public function index(Request $request)
    {
        $shopId = $this->shopId($request);
        $orders = Order::whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
            ->with(['items' => fn ($q) => $q->where('shop_id', $shopId)])
            ->when($request->query('status'), fn ($q, $s) => $q->whereHas('items', fn ($i) => $i->where('shop_id', $shopId)->where('shop_status', $s)))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.partner.orders', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        $shopId = $this->shopId($request);
        $items = $order->items()->where('shop_id', $shopId)->with('product.primaryImage')->get();
        abort_if($items->isEmpty(), 404);

        return view('admin.partner.order', compact('order', 'items'));
    }

    public function update(Request $request, Order $order, OrderItem $item)
    {
        abort_unless($item->order_id === $order->id && $item->shop_id === $this->shopId($request), 404);
        $item->update($request->validate(['shop_status' => ['required', Rule::in(array_keys(Shop::ITEM_STATUSES))]]));

        return back()->with('success', 'Item status updated.');
    }
}
