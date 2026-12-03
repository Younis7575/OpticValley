@extends('admin.layout')
@section('title', 'OpticShops')
@section('actions')<a href="{{ route('admin.shops.create') }}" class="a-btn-primary">+ Add OpticShop</a>@endsection
@section('content')
<p class="mb-4 max-w-3xl text-sm text-muted">Partner optical shops sign in at <strong>/admin/login</strong>. They can only add and edit their own products and see orders for those products. Their products appear on the website after you approve them (or straight away if "auto-approve" is on).</p>
@if ($pendingRequests)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gold/40 bg-gold/10 px-5 py-4 text-sm">
        <span><strong>{{ $pendingRequests }}</strong> new shop {{ \Illuminate\Support\Str::plural('request', $pendingRequests) }} from the website waiting for your review.</span>
        <a href="{{ route('admin.shops.index', ['status' => 'pending']) }}" class="font-semibold underline">Show requests</a>
    </div>
@endif
<div class="mb-4 flex flex-wrap items-center gap-2">
    <x-admin.search placeholder="Search shops"/>
    @foreach (['' => 'All'] + \App\Models\Shop::STATUSES as $k => $label)
        <a href="{{ route('admin.shops.index', array_filter(['status' => $k, 'q' => request('q')])) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ (string) request('status') === (string) $k ? 'bg-ink text-white' : 'bg-white ring-1 ring-line hover:ring-ink' }}">{{ $label }}</a>
    @endforeach
</div>
<div class="a-card overflow-x-auto">
    <table class="a-table min-w-[760px]">
        <thead><tr><th>Shop</th><th>Login</th><th>Products</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
            @forelse ($shops as $s)
                <tr>
                    <td class="flex items-center gap-3">
                        @if ($s->logo_url)<img src="{{ $s->logo_url }}" class="size-10 rounded-lg object-contain" alt="">@else<span class="grid size-10 place-items-center rounded-lg bg-paper text-sm font-bold">{{ mb_strtoupper(mb_substr($s->name, 0, 1)) }}</span>@endif
                        <div><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-muted">{{ collect([$s->owner_name, $s->phone, $s->city])->filter()->join(' · ') }}</p></div>
                    </td>
                    <td class="text-xs text-muted">{{ $s->users->first()?->email ?? '—' }}</td>
                    <td>
                        <a href="{{ route('admin.products.index', ['shop' => $s->id]) }}" class="font-semibold hover:underline">{{ $s->products_count }}</a>
                        @if ($s->pending_count)
                            <a href="{{ route('admin.products.index', ['shop' => $s->id, 'approval' => 'pending']) }}" class="a-badge ml-1 bg-gold/15 text-[#8a6a35]">{{ $s->pending_count }} pending</a>
                        @endif
                    </td>
                    <td>@if ($s->status === 'pending')<span class="a-badge bg-gold/15 text-[#8a6a35]">Request · pending</span>@elseif ($s->status === 'rejected')<span class="a-badge bg-red-50 text-red-700" title="{{ $s->rejection_reason }}">Rejected</span>@else<x-admin.status :status="$s->is_active ? 'active' : 'inactive'"/>@endif @if ($s->auto_approve)<span class="a-badge bg-brand-50 text-brand">Auto-approve</span>@endif</td>
                    <td class="space-x-3 whitespace-nowrap text-right">
                        @if ($s->status !== 'approved')
                            <form method="POST" action="{{ route('admin.shops.request.approve', $s) }}" class="inline" onsubmit="return confirm('Approve {{ addslashes($s->name) }}? They will be emailed and can sign in.')">@csrf<button class="text-xs font-semibold text-green-700 hover:underline">Approve</button></form>
                        @endif
                        @if ($s->status === 'pending')
                            <form method="POST" action="{{ route('admin.shops.request.reject', $s) }}" class="inline" onsubmit="const r = prompt('Reason for rejecting (optional, sent to the shop):'); if (r === null) return false; this.reason.value = r;">@csrf<input type="hidden" name="reason"><button class="text-xs font-semibold text-red-700 hover:underline">Reject</button></form>
                        @endif
                        @if ($s->pending_count)
                            <form method="POST" action="{{ route('admin.shops.approve', $s) }}" class="inline">@csrf<button class="text-xs font-semibold text-green-700 hover:underline">Approve all</button></form>
                        @endif
                        <a href="{{ route('admin.shops.edit', $s) }}" class="text-xs font-semibold hover:underline">Edit</a>
                        <x-admin.delete :action="route('admin.shops.destroy', $s)" confirm="Remove this OpticShop? Their login stops working and their products are hidden (not deleted)."/>
                    </td>
                </tr>
            @empty
                <x-admin.empty colspan="5" text="No OpticShops yet."/>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $shops->links() }}</div>
@endsection
