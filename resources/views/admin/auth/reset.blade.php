@extends('admin.auth._shell')
@section('title', 'New password')
@section('content')
<form method="POST" action="{{ route('admin.password.reset') }}" class="space-y-5">
    @csrf
    <div><h1 class="font-display text-3xl">Set a new password</h1><p class="mt-1 text-sm text-muted">Code verified. Choose a new password for your account.</p></div>
    <div><label class="a-label" for="password">New password</label><input id="password" type="password" name="password" required autofocus autocomplete="new-password" class="a-input !py-3"><p class="mt-1 text-[11px] text-muted">At least 8 characters with letters and numbers.</p>@error('password')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
    <div><label class="a-label" for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="a-input !py-3"></div>
    <button class="a-btn-primary w-full !py-3">Save new password</button>
</form>
@endsection
