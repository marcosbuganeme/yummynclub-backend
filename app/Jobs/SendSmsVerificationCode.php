<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSmsVerificationCode implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public User $user,
        public string $phone,
        public string $code
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // TODO: Implementar envio de SMS real (Twilio, AWS SNS, etc)
        // Por enquanto, apenas logar (em desenvolvimento)
        \Log::info('SMS verification code sent', [
            'user_id' => $this->user->id,
            'phone' => $this->phone,
            'code' => $this->code,
        ]);

        // Em produção, usar serviço de SMS:
        // $smsService->send($this->phone, "Seu código de verificação é: {$this->code}");
    }
}
