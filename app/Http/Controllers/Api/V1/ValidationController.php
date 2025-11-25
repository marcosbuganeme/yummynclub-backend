<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateValidationRequest;
use App\Services\ValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ValidationController extends Controller
{
    public function __construct(
        private ValidationService $validationService
    ) {}

    /**
     * Criar validação
     */
    public function store(CreateValidationRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $ipAddress = $request->ip();
            $userAgent = $request->userAgent();

            $validation = match ($request->validation_type) {
                'qr_code' => $this->validationService->validateByQrCode(
                    $user,
                    $request->qr_code,
                    $ipAddress,
                    $userAgent
                ),
                'totp' => $this->validationService->validateByTotp(
                    $user,
                    $request->partner_id,
                    $request->totp_code,
                    $ipAddress,
                    $userAgent
                ),
                default => throw new \Exception('Tipo de validação não suportado'),
            };

            return response()->json([
                'message' => 'Validação realizada com sucesso',
                'data' => [
                    'id' => $validation->id,
                    'partner_id' => $validation->partner_id,
                    'validation_type' => $validation->validation_type,
                    'status' => $validation->status,
                    'validated_at' => $validation->validated_at,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Listar validações do usuário
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->validations()
            ->with('partner:id,name,category');

        // Filtro por status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filtro por parceiro
        if ($request->has('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        // Filtro por data (desde)
        if ($request->has('date_from')) {
            $query->whereDate('validated_at', '>=', $request->date_from);
        }

        // Filtro por data (até)
        if ($request->has('date_to')) {
            $query->whereDate('validated_at', '<=', $request->date_to);
        }

        // Filtro por tipo de validação
        if ($request->has('validation_type')) {
            $query->where('validation_type', $request->validation_type);
        }

        $validations = $query
            ->orderBy('validated_at', 'desc')
            ->paginate(15);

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
}
