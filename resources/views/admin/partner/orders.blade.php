@extends('admin.layout')
@section('title', 'My orders')
@section('content')
<div class="no-scrollbar mb-4 flex gap-1 overflow-x-auto text-sm">
    <a href="{{ route('admin.partner.orders.index') }}" class="shrink-0 rounded-lg px-3 py-1.5 font-semibold {{ request('status') ? 'text-muted hover:bg-white' : 'bg-ink text-white' }}">All</a>
    @foreach (\App\Models\Shop::ITEM_STATUSES as $k => $l)
        <a href="{{ route('admin.partner.orders.index', ['status' => $k]) }}" class="shrink-0 rounded-lg px-3 py-1.5 font-semibold {{ request('status') === $k ? 'bg-ink text-white' : 'text-muted hover:bg-white' }}">{{ $l }}</a>
    @endforeach
</div>
<div class="a-card overflow-x-auto">
    <table class="a-table min-w-[760px]">
        <thead><tr><th>Order</th><th>Date</th><th>Your items</th><th>Status</th><th class="text-right">Your total</th></tr></thead>
        <tbody>
            @forelse ($orders as $o)
                <tr class="cursor-pointer" onclick="location='{{ route('admin.partner.orders.show', $o) }}'">
                    <td class="font-semibold">{{ $o->order_number }} @if ($o->items->contains('shop_status', 'new'))<span class="a-badge ml-1 bg-gold/15 text-[#8a6a35]">New</span>@endif</td>
                    <td class="text-muted">{{ $o->created_at->format('d M, g:i a') }}</td>
                    <td class="text-sm">@foreach ($o->items as $i)<div>{{ $i->quantity }} × {{ $i->name }} @if ($i->variant_name)<span class="text-muted">({{ $i->variant_name }})</span>@endif</div>@endforeach</td>
                    <td><x-admin.status :status="$o->status"/></td>
                    <td class="text-right font-semibold">{{ money($o->items->sum('line_total')) }}</td>
                </tr>
            @empty
                <x-admin.empty colspan="5" text="No orders for your products yet."/>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
