<?php

namespace Tests\Feature;

use App\Notifications\PasswordOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminPasswordOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_with_email_code(): void
    {
        $this->seedStore();
        Notification::fake();
        $admin = $this->admin();
        $this->get('/admin/login')->assertSee('Forgot password?');

        $this->post('/admin/forgot-password', ['email' => $admin->email])->assertRedirect('/admin/forgot-password/code');
        $code = null;
        Notification::assertSentTo($admin, PasswordOtp::class, function ($n) use (&$code) { $code = $n->code; return true; });

        $this->get('/admin/forgot-password/new')->assertRedirect('/admin/forgot-password'); // not verified yet
        $this->post('/admin/forgot-password/code', ['otp' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('otp');
        $this->post('/admin/forgot-password/code', ['otp' => $code])->assertRedirect('/admin/forgot-password/new');
        $this->post('/admin/forgot-password/new', ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertRedirect('/admin/login');
        $this->assertTrue(Hash::check('newpass123', $admin->fresh()->password));

        // code is single-use
        $this->post('/admin/forgot-password/code', ['otp' => $code])->assertRedirect('/admin/forgot-password');
    }

    public function test_unknown_email_gets_same_response_and_no_mail(): void
    {
        $this->seedStore();
        Notification::fake();
        $this->post('/admin/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect('/admin/forgot-password/code');
        Notification::assertNothingSent();
    }
}
