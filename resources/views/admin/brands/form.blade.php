@extends('admin.layout')
@section('title', $brand->exists ? 'Edit brand' : 'Add brand')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" class="grid max-w-4xl gap-6 lg:grid-cols-[1fr_280px]">
    @csrf @if ($brand->exists) @method('PUT') @endif
    <div class="a-card space-y-4 p-6" x-data="slugger(@js(old('slug', $brand->slug)), {{ $brand->exists ? 'true' : 'false' }})">
        <x-admin.field name="name" label="Name" :value="$brand->name" required x-on:input="fromName($event.target.value)"/>
        <div><label class="a-label">URL slug</label><input name="slug" x-model="slug" @input="locked = true" class="a-input"></div>
        <x-admin.field name="description" type="textarea" rows="3" label="Description" :value="$brand->description"/>
        <x-admin.toggle name="is_active" label="Active" :checked="$brand->is_active"/>
        <x-admin.toggle name="is_featured" label="Featured on homepage" :checked="$brand->is_featured"/>
        @php $picked = collect(old('categories', $brand->exists ? $brand->categories->pluck('id')->all() : []))->map(fn ($v) => (int) $v); @endphp
        <div>
            <span class="a-label">Show in filter for categories <span class="font-normal text-muted">(optional)</span></span>
            <div class="max-h-72 space-y-3 overflow-y-auto rounded-xl border border-line p-4">
                @foreach ($categoryTree as $parent)
                    <div>
                        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="categories[]" value="{{ $parent->id }}" @checked($picked->contains($parent->id))> {{ $parent->name }}</label>
                        @if ($parent->children->isNotEmpty())
                            <div class="mt-1.5 grid gap-1.5 pl-6 sm:grid-cols-2">
                                @foreach ($parent->children as $child)
                                    <label class="flex items-center gap-2 text-sm text-ink-2"><input type="checkbox" name="categories[]" value="{{ $child->id }}" @checked($picked->contains($child->id))> {{ $child->name }}</label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="a-help">Ticked categories (and their subcategories) list this brand in the Brand filter. Leave all empty to show it wherever it has products.</p>
        </div>
        <button class="a-btn-primary">Save</button>
    </div>
    <div class="a-card p-5"><x-admin.image name="logo" label="Logo" :current="$brand->logo_url"/></div>
</form>
@endsection
