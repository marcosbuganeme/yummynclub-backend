<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SendVerificationCodeRequest;
use App\Http\Requests\Api\V1\VerifyEmailRequest;
use App\Http\Requests\Api\V1\VerifyPhoneRequest;
use App\Services\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class VerificationController extends Controller
{
    public function __construct(
        private VerificationService $verificationService
    ) {}

    /**
     * Enviar código de verificação
     */
    public function sendCode(SendVerificationCodeRequest $request): JsonResponse
    {
        $user = $request->user();
        $key = 'send_verification_code:' . $user->id . ':' . $request->type;

        // Rate limiting: máximo 3 tentativas por 15 minutos
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => "Muitas tentativas. Tente novamente em {$seconds} segundos.",
            ], 429);
        }

        RateLimiter::hit($key, 900); // 15 minutos

        try {
            if ($request->type === 'email') {
                $verification = $this->verificationService->sendEmailVerificationCode(
                    $user,
                    $request->email
                );
            } else {
                $verification = $this->verificationService->sendPhoneVerificationCode(
                    $user,
                    $request->phone
                );
            }

            return response()->json([
                'message' => 'Código de verificação enviado com sucesso',
                'expires_at' => $verification->expires_at,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Verificar código de email
     */
    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $user = $request->user();
        $key = 'verify_email:' . $user->id;

        // Rate limiting: máximo 5 tentativas por 15 minutos
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => "Muitas tentativas. Tente novamente em {$seconds} segundos.",
            ], 429);
        }

        RateLimiter::hit($key, 900);

        $verified = $this->verificationService->verifyEmailCode(
            $user,
            $request->email,
            $request->code
        );

        if (!$verified) {
            return response()->json([
                'error' => 'Código inválido ou expirado',
            ], 400);
        }

        return response()->json([
            'message' => 'Email verificado com sucesso',
        ]);
    }

    /**
     * Verificar código de telefone
     */
    public function verifyPhone(VerifyPhoneRequest $request): JsonResponse
    {
        $user = $request->user();
        $key = 'verify_phone:' . $user->id;

        // Rate limiting: máximo 5 tentativas por 15 minutos
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => "Muitas tentativas. Tente novamente em {$seconds} segundos.",
            ], 429);
        }

        RateLimiter::hit($key, 900);

        $verified = $this->verificationService->verifyPhoneCode(
            $user,
            $request->phone,
            $request->code
        );

        if (!$verified) {
            return response()->json([
                'error' => 'Código inválido ou expirado',
            ], 400);
        }

        return response()->json([
            'message' => 'Telefone verificado com sucesso',
        ]);
    }
}
