<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    /**
     * Listar planos disponíveis (apenas ativos)
     */
    public function index(): JsonResponse
    {
        $plans = Plan::active()
            ->orderBy('amount', 'asc')
            ->get()
            ->map(function ($plan) {
                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'amount' => $plan->amount,
                    'currency' => $plan->currency,
                    'interval' => $plan->interval,
                    'interval_count' => $plan->interval_count,
                    'description' => $plan->description,
                    'features' => $plan->features,
                    'stripe_price_id' => $plan->stripe_price_id,
                ];
            });

        return response()->json([
            'data' => $plans,
        ]);
    }
}

