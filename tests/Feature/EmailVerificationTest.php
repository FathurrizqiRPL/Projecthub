<?php

use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('user must register and verify an email after changing the temporary password', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create([
        'email' => null,
        'must_change_password' => true,
    ]);

    $this->actingAs($user)
        ->put(route('password.change.update'), [
            'password' => 'New-password123',
            'password_confirmation' => 'New-password123',
        ])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();

    $this->get(route('dashboard'))
        ->assertRedirect(route('email.setup'));

    $this->get(route('email.setup'))
        ->assertOk()
        ->assertSee('Daftarkan email Anda');

    $this->post(route('email.setup.store'), [
        'email' => 'member@example.com',
    ])->assertRedirect(route('email.setup'));

    expect($user->fresh()->email)->toBe('member@example.com');

    $code = null;

    Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });

    expect($code)->toMatch('/^\d{6}$/');

    $this->post(route('email.setup.verify'), [
        'code' => '000000',
    ])->assertSessionHasErrors('code');

    $this->post(route('email.setup.verify'), [
        'code' => $code,
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->email_verified_at)->not->toBeNull();

    $this->get(route('email.setup'))
        ->assertRedirect(route('dashboard'));
});

test('email verification code expires after ten minutes and sending is rate limited', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create([
        'must_change_password' => false,
    ]);

    $this->actingAs($user)
        ->post(route('email.setup.store'), [
            'email' => $user->email,
        ])
        ->assertRedirect(route('email.setup'));

    $this->post(route('email.setup.resend'))
        ->assertSessionHasErrors('email');

    $this->travel(11)->minutes();

    $this->post(route('email.setup.verify'), [
        'code' => '123456',
    ])->assertSessionHasErrors('code');
});
