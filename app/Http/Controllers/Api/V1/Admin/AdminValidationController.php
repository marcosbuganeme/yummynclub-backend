<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Validation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminValidationController extends Controller
{
    /**
     * Listar todas as validações com filtros e paginação
     */
    public function index(Request $request): JsonResponse
    {
        $query = Validation::with(['user:id,name,email', 'partner:id,name,category']);

        // Filtro por status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filtro por usuário
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filtro por parceiro
        if ($request->has('partner_id') && $request->partner_id) {
            $query->where('partner_id', $request->partner_id);
        }

        // Filtro por tipo
        if ($request->has('type') && $request->type) {
            $query->where('validation_type', $request->type);
        }

        // Filtro por data
        if ($request->has('date_from')) {
            $query->whereDate('validated_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('validated_at', '<=', $request->date_to);
        }

        $perPage = $request->get('per_page', 15);
        $validations = $query->orderBy('validated_at', 'desc')->paginate($perPage);

        return response()->json([
            'data' => $validations->items(),
            'meta' => [
                'current_page' => $validations->currentPage(),
                'last_page' => $validations->lastPage(),
                'per_page' => $validations->perPage(),
                'total' => $validations->total(),
            ],
        ]);
    }

    /**
     * Detalhes de uma validação
     */
    public function show(string $id): JsonResponse
    {
        $validation = Validation::with(['user', 'partner'])->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $validation->id,
                'user' => [
                    'id' => $validation->user->id,
                    'name' => $validation->user->name,
                    'email' => $validation->user->email,
                ],
                'partner' => [
                    'id' => $validation->partner->id,
                    'name' => $validation->partner->name,
                    'category' => $validation->partner->category,
                ],
                'validation_type' => $validation->validation_type,
                'status' => $validation->status,
                'validated_at' => $validation->validated_at,
                'ip_address' => $validation->ip_address,
                'user_agent' => $validation->user_agent,
                'created_at' => $validation->created_at,
            ],
        ]);
    }

    /**
     * Estatísticas de validações
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'today' => Validation::whereDate('validated_at', today())->count(),
            'this_month' => Validation::whereMonth('validated_at', now()->month)
                ->whereYear('validated_at', now()->year)
                ->count(),
            'total' => Validation::count(),
            'by_status' => Validation::selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status'),
            'by_type' => Validation::selectRaw('validation_type, count(*) as count')
                ->groupBy('validation_type')
                ->get()
                ->pluck('count', 'validation_type'),
            'success_rate' => Validation::count() > 0
                ? round((Validation::where('status', 'success')->count() / Validation::count()) * 100, 2)
                : 0,
        ];

        return response()->json(['data' => $stats]);
    }
}

