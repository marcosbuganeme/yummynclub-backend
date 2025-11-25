<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\PartnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function __construct(
        private PartnerService $partnerService
    ) {}

    /**
     * Listar parceiros
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'category' => $request->get('category'),
            'search' => $request->get('search'),
            'latitude' => $request->get('latitude'),
            'longitude' => $request->get('longitude'),
            'radius' => $request->get('radius', 10), // Default 10km
        ];

        $partners = $this->partnerService->listPartners($filters, 15);

        return response()->json([
            'data' => $partners->items(),
            'meta' => [
                'current_page' => $partners->currentPage(),
                'last_page' => $partners->lastPage(),
                'per_page' => $partners->perPage(),
                'total' => $partners->total(),
            ],
        ]);
    }

    /**
     * Detalhes do parceiro
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $partner = $this->partnerService->getPartnerById($id);

        if (!$partner) {
            return response()->json(['error' => 'Parceiro não encontrado'], 404);
        }

        return response()->json([
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'slug' => $partner->slug,
                'description' => $partner->description,
                'category' => $partner->category,
                'email' => $partner->email,
                'phone' => $partner->phone,
                'address' => $partner->address,
                'latitude' => $partner->latitude,
                'longitude' => $partner->longitude,
                'logo_url' => $partner->logo_url,
                'validation_rules' => $partner->validation_rules,
            ],
        ]);
    }

    /**
     * Listar categorias disponíveis
     */
    public function categories(): JsonResponse
    {
        $categories = $this->partnerService->getCategories();

        return response()->json([
            'data' => $categories,
        ]);
    }

    /**
     * Obter dados do parceiro logado
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        // Verificar se o usuário tem role de parceiro
        if ($user->role !== 'partner') {
            return response()->json([
                'error' => 'Acesso negado. Apenas parceiros podem acessar esta rota.',
            ], 403);
        }

        // Buscar parceiro pelo email do usuário
        $partner = Partner::where('email', $user->email)->first();

        if (!$partner) {
            return response()->json([
                'error' => 'Parceiro não encontrado para este usuário.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'slug' => $partner->slug,
                'description' => $partner->description,
                'category' => $partner->category,
                'email' => $partner->email,
                'phone' => $partner->phone,
                'address' => $partner->address,
                'street' => $partner->street,
                'street_number' => $partner->street_number,
                'neighborhood' => $partner->neighborhood,
                'city' => $partner->city,
                'state' => $partner->state,
                'postal_code' => $partner->postal_code,
                'complement' => $partner->complement,
                'reference_points' => $partner->reference_points,
                'formatted_address' => $partner->formatted_address,
                'place_id' => $partner->place_id,
                'latitude' => $partner->latitude,
                'longitude' => $partner->longitude,
                'qr_code' => $partner->qr_code,
                'qr_code_expires_at' => $partner->qr_code_expires_at,
                'validation_rules' => $partner->validation_rules,
                'is_active' => $partner->is_active,
                'logo_url' => $partner->logo_url,
            ],
        ]);
    }
}
