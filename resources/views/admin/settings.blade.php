@extends('admin.layout')
@section('title', 'Settings')
@section('content')
<div class="grid gap-6 lg:grid-cols-[220px_1fr]">
    <nav class="flex gap-1 overflow-x-auto lg:flex-col">
        @foreach ($groups as $key => [$label])<a href="{{ route('admin.settings.edit', $key) }}" class="shrink-0 rounded-lg px-3 py-2 text-sm font-semibold {{ $group === $key ? 'bg-ink text-white' : 'text-ink-2 hover:bg-white' }}">{{ $label }}</a>@endforeach
    </nav>
    <form method="POST" action="{{ route('admin.settings.update', $group) }}" class="a-card max-w-3xl space-y-5 p-6">
        @csrf @method('PUT')
        <h2 class="text-lg font-bold">{{ $groups[$group][0] }}</h2>
        @foreach ($groups[$group][1] as $key => $f)
            @if ($f[1] === 'product')
                <x-admin.field :name="$key" type="select" :label="$f[0]" :value="$values[$key] ?? ''" :help="$f[3] ?? null" :options="collect(['' => '— Automatic (featured products) —'])->union(\App\Models\Product::where('is_active', true)->orderBy('name')->pluck('name', 'sku'))"/>
            @elseif ($f[1] === 'toggle')
                <x-admin.toggle :name="$key" :label="$f[0]" :checked="($values[$key] ?? '0') === '1'" :help="$f[3] ?? null"/>
            @else
                <x-admin.field :name="$key" :type="$f[1]" :label="$f[0]" :value="$values[$key] ?? ''" :help="$f[3] ?? null" :rows="3" step="any"/>
            @endif
        @endforeach
        <button class="a-btn-primary">Save settings</button>
    </form>
    @if (str_contains($groups[$group][0], 'social'))
        @php $links = \App\Models\SocialLink::orderBy('sort_order')->orderBy('id')->get(); @endphp
        <div class="a-card max-w-3xl p-6 lg:col-start-2">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div><h2 class="text-lg font-bold">Social media links</h2><p class="text-xs text-muted">Shown in the website footer, in this order. Only active links appear.</p></div>
                <a href="{{ route('admin.social-links.create') }}" class="a-btn-primary shrink-0">+ Add social link</a>
            </div>
            <div class="divide-y divide-line">
                @forelse ($links as $l)
                    <div class="flex items-center gap-3 py-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink text-white">
                            @if ($l->logo_url)<img src="{{ $l->logo_url }}" class="size-5 object-contain" alt="">@elseif ($l->icon)<x-icon :name="$l->icon" class="size-4"/>@else<span class="text-xs font-bold">{{ mb_strtoupper(mb_substr($l->name, 0, 1)) }}</span>@endif
                        </span>
                        <div class="min-w-0 flex-1"><p class="font-semibold">{{ $l->name }} @unless ($l->is_active)<span class="a-badge ml-1">Hidden</span>@endunless</p><p class="truncate text-xs text-muted">{{ $l->url }}</p></div>
                        <a href="{{ route('admin.social-links.edit', $l) }}" class="text-xs font-semibold hover:underline">Edit</a>
                        <x-admin.delete :action="route('admin.social-links.destroy', $l)" confirm="Delete this social link?"/>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-muted">No social links yet.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
