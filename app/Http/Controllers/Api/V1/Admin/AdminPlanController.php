<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CreatePlanRequest;
use App\Http\Requests\Api\V1\Admin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPlanController extends Controller
{
    /**
     * Listar todos os planos
     */
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query();

        // Filtro por status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Busca por nome
        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $plans = $query->orderBy('amount', 'asc')->get();

        return response()->json([
            'data' => $plans->map(function ($plan) {
                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'amount' => $plan->amount,
                    'currency' => $plan->currency,
                    'interval' => $plan->interval,
                    'interval_count' => $plan->interval_count,
                    'stripe_price_id' => $plan->stripe_price_id,
                    'stripe_product_id' => $plan->stripe_product_id,
                    'features' => $plan->features,
                    'is_active' => $plan->is_active,
                    'created_at' => $plan->created_at,
                    'updated_at' => $plan->updated_at,
                ];
            }),
        ]);
    }

    /**
     * Detalhes de um plano
     */
    public function show(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'amount' => $plan->amount,
                'currency' => $plan->currency,
                'interval' => $plan->interval,
                'interval_count' => $plan->interval_count,
                'stripe_price_id' => $plan->stripe_price_id,
                'stripe_product_id' => $plan->stripe_product_id,
                'features' => $plan->features,
                'is_active' => $plan->is_active,
                'created_at' => $plan->created_at,
                'updated_at' => $plan->updated_at,
                'subscriptions_count' => $plan->subscriptions()->count(),
            ],
        ]);
    }

    /**
     * Criar novo plano
     */
    public function store(CreatePlanRequest $request): JsonResponse
    {
        $plan = Plan::create([
            'name' => $request->name,
            'description' => $request->description,
            'amount' => $request->amount * 100, // Converter para centavos
            'currency' => strtoupper($request->currency),
            'interval' => $request->interval,
            'interval_count' => $request->interval_count,
            'stripe_price_id' => $request->stripe_price_id,
            'features' => $request->features ?? [],
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'message' => 'Plano criado com sucesso.',
            'data' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'amount' => $plan->amount,
                'currency' => $plan->currency,
                'is_active' => $plan->is_active,
                'created_at' => $plan->created_at,
            ],
        ], 201);
    }

    /**
     * Atualizar plano
     */
    public function update(UpdatePlanRequest $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        $updateData = $request->only(['name', 'description', 'currency', 'interval', 'interval_count', 'stripe_price_id', 'features', 'is_active']);

        // Converter amount para centavos se fornecido
        if ($request->has('amount')) {
            $updateData['amount'] = $request->amount * 100;
        }

        // Converter currency para maiúsculas se fornecido
        if (isset($updateData['currency'])) {
            $updateData['currency'] = strtoupper($updateData['currency']);
        }

        $plan->update($updateData);

        return response()->json([
            'message' => 'Plano atualizado com sucesso.',
            'data' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'amount' => $plan->amount,
                'currency' => $plan->currency,
                'is_active' => $plan->is_active,
                'updated_at' => $plan->updated_at,
            ],
        ]);
    }

    /**
     * Deletar plano (soft delete)
     */
    public function destroy(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $plan->delete();

        return response()->json([
            'message' => 'Plano deletado com sucesso.',
        ]);
    }

    /**
     * Ativar/Desativar plano
     */
    public function toggleStatus(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $plan->is_active = !$plan->is_active;
        $plan->save();

        $message = $plan->is_active ? 'Plano ativado com sucesso.' : 'Plano desativado com sucesso.';

        return response()->json([
            'message' => $message,
            'data' => [
                'id' => $plan->id,
                'is_active' => $plan->is_active,
            ],
        ]);
    }
}

