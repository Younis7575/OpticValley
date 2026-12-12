@extends('admin.layout')
@section('title', 'Order '.$order->order_number)
@section('actions')<a href="{{ route('admin.partner.orders.index') }}" class="a-btn-outline">← My orders</a>@endsection
@section('content')
<div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_300px]">
    <section class="a-card divide-y divide-line">
        @foreach ($items as $item)
            <div class="flex flex-wrap items-start gap-4 p-5">
                <img src="{{ $item->product?->image_url ?? asset('images/placeholder.svg') }}" alt="" class="size-16 rounded-xl bg-paper object-cover">
                <div class="min-w-0 flex-1 text-sm">
                    <p class="font-semibold">{{ $item->name }}</p>
                    <p class="text-xs text-muted">SKU {{ $item->sku }} @if ($item->variant_name)· Colour: <strong class="text-ink">{{ $item->variant_name }}</strong>@endif</p>
                    @if ($item->lens_name)<p class="mt-1 text-xs"><strong>Lens:</strong> {{ $item->lens_name }}</p>@endif
                    @if ($item->prescription)
                        <div class="mt-2 rounded-lg bg-paper p-2 text-xs">@foreach ($item->prescription as $k => $v)@if ($v !== null && $v !== '')<span class="mr-3"><strong>{{ strtoupper(str_replace('_', ' ', $k)) }}</strong> {{ is_array($v) ? implode(' / ', $v) : (preg_match('/_(sph|cyl|add)$/', $k) ? rx_power($v) : $v) }}</span>@endif @endforeach</div>
                    @endif
                    <p class="mt-1">{{ $item->quantity }} × {{ money($item->unit_price) }} = <strong>{{ money($item->line_total) }}</strong></p>
                </div>
                <form method="POST" action="{{ route('admin.partner.orders.item', [$order, $item]) }}" class="flex items-center gap-2">
                    @csrf @method('PUT')
                    <select name="shop_status" class="a-input !w-auto !py-2 text-xs">
                        @foreach (\App\Models\Shop::ITEM_STATUSES as $k => $l)<option value="{{ $k }}" @selected($item->shop_status === $k)>{{ $l }}</option>@endforeach
                    </select>
                    <button class="a-btn-primary !py-2 text-xs">Update</button>
                </form>
            </div>
        @endforeach
    </section>
    <aside class="a-card space-y-2 p-5 text-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-muted">Order</p>
        <p><strong>{{ $order->order_number }}</strong> · {{ $order->created_at->format('d M Y, g:i a') }}</p>
        <p>Order status: <x-admin.status :status="$order->status"/></p>
        <p>Customer: {{ $order->customer_name }}</p>
        <p>City: {{ $order->shipping_city }}</p>
        <p class="pt-2 text-xs text-muted">OpticValley handles payment and delivery to the customer. Prepare the items and set their status; our team will contact you for pickup.</p>
    </aside>
</div>
@endsection
