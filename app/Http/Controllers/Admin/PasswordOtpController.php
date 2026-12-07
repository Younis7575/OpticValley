<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PasswordOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

/**
 * Forgot password for staff and OpticShop partners: email → 6-digit code → new password.
 * The page never says whether an email is registered.
 */
class PasswordOtpController extends Controller
{
    private const TTL = 600;       // code valid for 10 minutes

    private const MAX_TRIES = 5;   // wrong codes before it must be re-sent

    private function key(string $email): string
    {
        return 'pw-otp:'.sha1(strtolower(trim($email)));
    }

    public function show()
    {
        return view('admin.auth.forgot');
    }

    public function send(Request $request)
    {
        $email = strtolower(trim($request->validate(['email' => 'required|email|max:190'])['email']));
        $user = User::where('email', $email)->first();
        if ($user && ($user->isAdmin() || $user->shop_id)) {
            $code = (string) random_int(100000, 999999);
            Cache::put($this->key($email), ['hash' => Hash::make($code), 'tries' => 0, 'user' => $user->id], self::TTL);
            try {
                $user->notify(new PasswordOtp($code));
            } catch (\Throwable $e) {
                Log::warning('Password OTP email failed: '.$e->getMessage());
            }
        }
        $request->session()->put('pw_otp_email', $email);
        $request->session()->forget('pw_otp_user');

        return redirect()->route('admin.password.verify')->with('success', 'Code sent. Check your inbox (and spam folder).');
    }

    public function verifyForm(Request $request)
    {
        $email = $request->session()->get('pw_otp_email');

        return $email ? view('admin.auth.otp', ['email' => $email]) : redirect()->route('admin.password.request');
    }

    public function verify(Request $request)
    {
        $email = $request->session()->get('pw_otp_email');
        if (! $email) {
            return redirect()->route('admin.password.request');
        }
        $otp = $request->validate(['otp' => 'required|digits:6'])['otp'];
        $data = Cache::get($this->key($email));
        if (! $data || $data['tries'] >= self::MAX_TRIES) {
            Cache::forget($this->key($email));

            return back()->withErrors(['otp' => 'This code has expired. Please send a new code.']);
        }
        if (! Hash::check($otp, $data['hash'])) {
            $data['tries']++;
            Cache::put($this->key($email), $data, self::TTL);

            return back()->withErrors(['otp' => 'That code is not correct.']);
        }
        Cache::forget($this->key($email));
        $request->session()->put('pw_otp_user', ['id' => $data['user'], 'at' => now()->timestamp]);

        return redirect()->route('admin.password.reset');
    }

    public function resetForm(Request $request)
    {
        return $this->verifiedUser($request) ? view('admin.auth.reset') : redirect()->route('admin.password.request');
    }

    public function reset(Request $request)
    {
        $user = $this->verifiedUser($request);
        if (! $user) {
            return redirect()->route('admin.password.request')->withErrors(['email' => 'Your session expired. Please start again.']);
        }
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        $user->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
        $request->session()->forget(['pw_otp_user', 'pw_otp_email']);
        ActivityLog::record('auth.password_reset', $user, 'Reset password with email code');

        return redirect()->route('admin.login')->with('success', 'Password changed. You can now sign in with your new password.');
    }

    private function verifiedUser(Request $request): ?User
    {
        $v = $request->session()->get('pw_otp_user');

        return $v && now()->timestamp - $v['at'] < self::TTL ? User::find($v['id']) : null;
    }
}
