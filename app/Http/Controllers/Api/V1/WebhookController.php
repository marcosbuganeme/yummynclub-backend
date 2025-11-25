<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierController;

class WebhookController extends CashierController
{
    /**
     * Handle Stripe webhook events
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                config('services.stripe.webhook_secret')
            );
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Processar eventos do Cashier primeiro
        $response = parent::handleWebhook($request);

        // Processar eventos customizados
        switch ($event->type) {
            case 'payment_intent.succeeded':
                $this->handlePaymentSucceeded($event->data->object);
                break;
            case 'payment_intent.payment_failed':
                $this->handlePaymentFailed($event->data->object);
                break;
            case 'customer.subscription.created':
                $this->handleSubscriptionCreated($event->data->object);
                break;
            case 'customer.subscription.updated':
                $this->handleSubscriptionUpdated($event->data->object);
                break;
            case 'customer.subscription.deleted':
                $this->handleSubscriptionDeleted($event->data->object);
                break;
            case 'invoice.payment_succeeded':
                $this->handleInvoicePaymentSucceeded($event->data->object);
                break;
            case 'invoice.payment_failed':
                $this->handleInvoicePaymentFailed($event->data->object);
                break;
        }

        return response()->json(['received' => true]);
    }

    /**
     * Handle payment intent succeeded
     */
    protected function handlePaymentSucceeded($paymentIntent): void
    {
        // Lógica customizada quando pagamento é bem-sucedido
        \Log::info('Payment succeeded', ['payment_intent_id' => $paymentIntent->id]);
    }

    /**
     * Handle payment intent failed
     */
    protected function handlePaymentFailed($paymentIntent): void
    {
        // Lógica customizada quando pagamento falha
        \Log::warning('Payment failed', ['payment_intent_id' => $paymentIntent->id]);
    }

    /**
     * Handle subscription created
     */
    protected function handleSubscriptionCreated($subscription): void
    {
        \Log::info('Subscription created', ['subscription_id' => $subscription->id]);
    }

    /**
     * Handle subscription updated
     */
    protected function handleSubscriptionUpdated($subscription): void
    {
        \Log::info('Subscription updated', ['subscription_id' => $subscription->id]);
    }

    /**
     * Handle subscription deleted
     */
    protected function handleSubscriptionDeleted($subscription): void
    {
        \Log::info('Subscription deleted', ['subscription_id' => $subscription->id]);
    }

    /**
     * Handle invoice payment succeeded
     */
    protected function handleInvoicePaymentSucceeded($invoice): void
    {
        \Log::info('Invoice payment succeeded', ['invoice_id' => $invoice->id]);
    }

    /**
     * Handle invoice payment failed
     */
    protected function handleInvoicePaymentFailed($invoice): void
    {
        \Log::warning('Invoice payment failed', ['invoice_id' => $invoice->id]);
    }
}
