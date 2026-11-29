@extends('admin.layout')
@section('title', 'Social links')
@section('actions')<a href="{{ route('admin.social-links.create') }}" class="a-btn-primary">+ Add social link</a>@endsection
@section('content')
<p class="mb-4 text-sm text-muted">These icons appear in the website footer, in this order. Only active links are shown.</p>
<div class="a-card overflow-x-auto">
    <table class="a-table min-w-[600px]">
        <thead><tr><th>#</th><th>Social link</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
            @forelse ($links as $l)
                <tr>
                    <td class="text-muted">{{ $l->sort_order }}</td>
                    <td class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink text-white">
                            @if ($l->logo_url)<img src="{{ $l->logo_url }}" class="size-5 object-contain" alt="">@elseif ($l->icon)<x-icon :name="$l->icon" class="size-4"/>@else<span class="text-xs font-bold">{{ mb_strtoupper(mb_substr($l->name, 0, 1)) }}</span>@endif
                        </span>
                        <div class="min-w-0"><p class="font-semibold">{{ $l->name }}</p><p class="max-w-md truncate text-xs text-muted">{{ $l->url }}</p></div>
                    </td>
                    <td><x-admin.status :status="$l->is_active ? 'active' : 'inactive'"/></td>
                    <td class="space-x-3 text-right"><a href="{{ route('admin.social-links.edit', $l) }}" class="text-xs font-semibold hover:underline">Edit</a><x-admin.delete :action="route('admin.social-links.destroy', $l)" confirm="Delete this social link?"/></td>
                </tr>
            @empty
                <x-admin.empty colspan="4"/>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
