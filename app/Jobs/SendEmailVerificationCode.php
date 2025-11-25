<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendEmailVerificationCode implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public User $user,
        public string $email,
        public string $code
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // TODO: Implementar envio de email real
        // Por enquanto, apenas logar (em desenvolvimento)
        \Log::info('Email verification code sent', [
            'user_id' => $this->user->id,
            'email' => $this->email,
            'code' => $this->code,
        ]);

        // Em produção, usar:
        // Mail::to($this->email)->send(new VerificationCodeMail($this->code));
    }
}
