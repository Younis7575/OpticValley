@extends('admin.layout')
@section('title', $link->exists ? 'Edit social link' : 'Add social link')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $link->exists ? route('admin.social-links.update', $link) : route('admin.social-links.store') }}" class="grid max-w-4xl gap-6 lg:grid-cols-[1fr_280px]">
    @csrf @if ($link->exists) @method('PUT') @endif
    <div class="a-card space-y-4 p-6">
        <x-admin.field name="name" label="Name" :value="$link->name" required placeholder="e.g. Instagram, WhatsApp, LinkedIn"/>
        <x-admin.field name="url" type="url" label="Link" :value="$link->url" required placeholder="https://"/>
        <x-admin.field name="sort_order" type="number" label="Display order" :value="$link->sort_order" help="Lower numbers show first."/>
        <x-admin.toggle name="is_active" label="Show on website" :checked="$link->is_active"/>
        <button class="a-btn-primary">Save</button>
    </div>
    <div class="a-card p-5"><x-admin.image name="logo" label="Logo" :current="$link->logo_url" help="Square PNG, JPG or WebP, max 1 MB. A white or light logo looks best on the dark footer. Leave empty for Instagram, Facebook, TikTok or YouTube to use the built-in icon."/></div>
</form>
@endsection
