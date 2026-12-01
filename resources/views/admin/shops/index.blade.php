@extends('admin.layout')
@section('title', 'OpticShops')
@section('actions')<a href="{{ route('admin.shops.create') }}" class="a-btn-primary">+ Add OpticShop</a>@endsection
@section('content')
<p class="mb-4 max-w-3xl text-sm text-muted">Partner optical shops sign in at <strong>/admin/login</strong>. They can only add and edit their own products and see orders for those products. Their products appear on the website after you approve them (or straight away if "auto-approve" is on).</p>
<div class="mb-4"><x-admin.search placeholder="Search shops"/></div>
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
                    <td><x-admin.status :status="$s->is_active ? 'active' : 'inactive'"/> @if ($s->auto_approve)<span class="a-badge bg-brand-50 text-brand">Auto-approve</span>@endif</td>
                    <td class="space-x-3 whitespace-nowrap text-right">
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
