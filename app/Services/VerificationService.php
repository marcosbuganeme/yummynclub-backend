<?php

namespace App\Services;

use App\Models\User;
use App\Models\EmailVerification;
use App\Models\PhoneVerification;

class VerificationService
{
    /**
     * Gerar código de verificação de 6 dígitos
     */
    private function generateCode(): string
    {
        return str_pad((string) rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Enviar código de verificação por email
     */
    public function sendEmailVerificationCode(User $user, string $email): EmailVerification
    {
        // Invalidar códigos anteriores não verificados
        EmailVerification::where('user_id', $user->id)
            ->where('email', $email)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()->subMinute()]);

        $code = $this->generateCode();
        $expiresAt = now()->addMinutes(10); // Código expira em 10 minutos

        $verification = EmailVerification::create([
            'user_id' => $user->id,
            'email' => $email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'ip_address' => request()->ip(),
        ]);

        // Enviar email (disparar job)
        \App\Jobs\SendEmailVerificationCode::dispatch($user, $email, $code);

        return $verification;
    }

    /**
     * Enviar código de verificação por SMS
     */
    public function sendPhoneVerificationCode(User $user, string $phone): PhoneVerification
    {
        // Invalidar códigos anteriores não verificados
        PhoneVerification::where('user_id', $user->id)
            ->where('phone', $phone)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()->subMinute()]);

        $code = $this->generateCode();
        $expiresAt = now()->addMinutes(10); // Código expira em 10 minutos

        $verification = PhoneVerification::create([
            'user_id' => $user->id,
            'phone' => $phone,
            'code' => $code,
            'expires_at' => $expiresAt,
            'ip_address' => request()->ip(),
        ]);

        // Enviar SMS (disparar job)
        \App\Jobs\SendSmsVerificationCode::dispatch($user, $phone, $code);

        return $verification;
    }

    /**
     * Verificar código de email
     */
    public function verifyEmailCode(User $user, string $email, string $code): bool
    {
        $verification = EmailVerification::where('user_id', $user->id)
            ->where('email', $email)
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$verification || !$verification->isValid($code)) {
            return false;
        }

        $verification->markAsVerified();
        $user->update(['email_verified_at' => now()]);

        return true;
    }

    /**
     * Verificar código de telefone
     */
    public function verifyPhoneCode(User $user, string $phone, string $code): bool
    {
        $verification = PhoneVerification::where('user_id', $user->id)
            ->where('phone', $phone)
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$verification || !$verification->isValid($code)) {
            if ($verification) {
                $verification->incrementAttempts();
            }
            return false;
        }

        $verification->markAsVerified();
        $user->update(['phone_verified_at' => now()]);

        return true;
    }
}
