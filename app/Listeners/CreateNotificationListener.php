<?php

namespace App\Listeners;

use App\Events\PartnerStatusChanged;
use App\Events\SubscriptionCreated;
use App\Events\UserRegistered;
use App\Events\ValidationCreated;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class CreateNotificationListener
{
    /**
     * Handle UserRegistered event
     */
    public function handleUserRegistered(UserRegistered $event): void
    {
        // Notificar apenas admins
        $admins = User::where('role', 'admin')->get();
        
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'user.registered',
                'title' => 'Novo Usuário Cadastrado',
                'message' => "Um novo usuário foi cadastrado: {$event->user->name} ({$event->user->email})",
                'data' => [
                    'user_id' => $event->user->id,
                    'user_name' => $event->user->name,
                    'user_email' => $event->user->email,
                ],
            ]);
        }
    }

    /**
     * Handle SubscriptionCreated event
     */
    public function handleSubscriptionCreated(SubscriptionCreated $event): void
    {
        // Notificar admin
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'subscription.created',
                'title' => 'Nova Assinatura Criada',
                'message' => "Nova assinatura criada para {$event->user->name}",
                'data' => array_merge([
                    'user_id' => $event->user->id,
                    'user_name' => $event->user->name,
                ], $event->subscriptionData),
            ]);
        }

        // Notificar o próprio usuário
        Notification::create([
            'user_id' => $event->user->id,
            'type' => 'subscription.created',
            'title' => 'Assinatura Criada com Sucesso',
            'message' => 'Sua assinatura foi criada e está ativa!',
            'data' => $event->subscriptionData,
        ]);
    }

    /**
     * Handle ValidationCreated event
     */
    public function handleValidationCreated(ValidationCreated $event): void
    {
        // Notificar admin
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'validation.created',
                'title' => 'Nova Validação Realizada',
                'message' => "{$event->user->name} validou em {$event->partner->name}",
                'data' => array_merge([
                    'user_id' => $event->user->id,
                    'user_name' => $event->user->name,
                    'partner_id' => $event->partner->id,
                    'partner_name' => $event->partner->name,
                ], $event->validationData),
            ]);
        }

        // Notificar o cliente
        Notification::create([
            'user_id' => $event->user->id,
            'type' => 'validation.created',
            'title' => 'Validação Realizada',
            'message' => "Você validou com sucesso em {$event->partner->name}",
            'data' => array_merge([
                'partner_id' => $event->partner->id,
                'partner_name' => $event->partner->name,
            ], $event->validationData),
        ]);

        // Notificar o parceiro (se tiver usuário associado)
        $partnerUser = User::where('email', $event->partner->email)->first();
        if ($partnerUser) {
            Notification::create([
                'user_id' => $partnerUser->id,
                'type' => 'validation.received',
                'title' => 'Nova Validação Recebida',
                'message' => "{$event->user->name} validou no seu estabelecimento",
                'data' => array_merge([
                    'user_id' => $event->user->id,
                    'user_name' => $event->user->name,
                    'partner_id' => $event->partner->id,
                ], $event->validationData),
            ]);
        }
    }

    /**
     * Handle PartnerStatusChanged event
     */
    public function handlePartnerStatusChanged(PartnerStatusChanged $event): void
    {
        // Notificar admin
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'partner.status.changed',
                'title' => 'Status do Parceiro Alterado',
                'message' => "Parceiro {$event->partner->name} foi " . ($event->isActive ? 'ativado' : 'inativado'),
                'data' => [
                    'partner_id' => $event->partner->id,
                    'partner_name' => $event->partner->name,
                    'is_active' => $event->isActive,
                ],
            ]);
        }

        // Notificar o parceiro (se tiver usuário associado)
        $partnerUser = User::where('email', $event->partner->email)->first();
        if ($partnerUser) {
            Notification::create([
                'user_id' => $partnerUser->id,
                'type' => 'partner.status.changed',
                'title' => 'Status do Seu Estabelecimento Alterado',
                'message' => 'Seu estabelecimento foi ' . ($event->isActive ? 'ativado' : 'inativado'),
                'data' => [
                    'partner_id' => $event->partner->id,
                    'partner_name' => $event->partner->name,
                    'is_active' => $event->isActive,
                ],
            ]);
        }
    }
}
