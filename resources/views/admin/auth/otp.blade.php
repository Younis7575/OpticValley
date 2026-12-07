@extends('admin.auth._shell')
@section('title', 'Enter code')
@section('content')
<form method="POST" action="{{ route('admin.password.verify') }}" class="space-y-5">
    @csrf
    <div><h1 class="font-display text-3xl">Enter the code</h1><p class="mt-1 text-sm text-muted">If an account exists for <strong class="text-ink">{{ $email }}</strong>, we have emailed a 6-digit code. It expires in 10 minutes.</p></div>
    <div><label class="a-label" for="otp">6-digit code</label><input id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="••••••" class="a-input !py-3 text-center font-mono text-2xl tracking-[0.5em]">@error('otp')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
    <button class="a-btn-primary w-full !py-3">Verify code</button>
</form>
<form method="POST" action="{{ route('admin.password.request') }}" class="mt-4 text-center text-sm text-muted">
    @csrf<input type="hidden" name="email" value="{{ $email }}">
    Didn't get it? <button class="font-semibold text-ink underline underline-offset-4">Send a new code</button> · <a href="{{ route('admin.login') }}" class="font-semibold text-ink underline underline-offset-4">Sign in</a>
</form>
@endsection
