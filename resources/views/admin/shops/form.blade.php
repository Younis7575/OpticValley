@extends('admin.layout')
@section('title', $shop->exists ? 'Edit OpticShop' : 'Add OpticShop')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $shop->exists ? route('admin.shops.update', $shop) : route('admin.shops.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_300px]">
    @csrf @if ($shop->exists) @method('PUT') @endif
    <div class="space-y-6">
        <section class="a-card space-y-4 p-6">
            <h2 class="font-bold">Shop details</h2>
            <x-admin.field name="name" label="Shop name" :value="$shop->name" required/>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="owner_name" label="Owner / contact person" :value="$shop->owner_name"/>
                <x-admin.field name="phone" label="Phone / WhatsApp" :value="$shop->phone"/>
                <x-admin.field name="email" type="email" label="Order notification email" :value="$shop->email" help="New-order emails for their products go here."/>
                <x-admin.field name="city" label="City" :value="$shop->city"/>
            </div>
            <x-admin.field name="address" label="Address" :value="$shop->address"/>
            <x-admin.field name="notes" type="textarea" rows="3" label="Internal notes" :value="$shop->notes" help="Only visible to OpticValley admins (commission, agreement, etc.)."/>
        </section>
        <section class="a-card space-y-4 p-6">
            <h2 class="font-bold">Shop login</h2>
            <p class="text-xs text-muted">The shop signs in at <strong>{{ url('/admin/login') }}</strong> with these details.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="login_name" label="Login name" :value="$login?->name ?? $shop->owner_name" required/>
                <x-admin.field name="login_email" type="email" label="Login email" :value="$login?->email" required/>
            </div>
            <x-admin.field name="password" type="password" :label="$shop->exists ? 'New password' : 'Password'" :required="! $shop->exists" :help="$shop->exists ? 'Leave empty to keep the current password.' : 'At least 8 characters. Share it with the shop privately.'"/>
        </section>
    </div>
    <aside class="space-y-6">
        <section class="a-card space-y-4 p-5">
            <x-admin.toggle name="is_active" label="Active" :checked="$shop->is_active" help="Turning off blocks their login and hides their products."/>
            <x-admin.toggle name="auto_approve" label="Auto-approve products" :checked="$shop->auto_approve" help="Off = you review each new product before it goes live."/>
            <x-admin.toggle name="show_in_menu" label="Show in Shops menu" :checked="$shop->show_in_menu" help="Adds this shop to the Shops dropdown in the website header."/>
            <button class="a-btn-primary w-full">Save</button>
        </section>
        <section class="a-card p-5"><x-admin.image name="logo" label="Shop logo" :current="$shop->logo_url" help="PNG, JPG or WebP, max 2 MB."/></section>
    </aside>
</form>
@endsection
