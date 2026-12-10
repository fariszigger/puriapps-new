<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvaluationV2\StoreCollateralPhotoRequest;
use App\Models\CollateralV2;
use App\Models\CollateralV2Photo;
use App\Services\CollateralPhotoService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class CollateralPhotoController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected CollateralPhotoService $photoService
    ) {}

    /**
     * Store single photo for collateral (idempotent on client_uuid).
     */
    public function store(StoreCollateralPhotoRequest $request, CollateralV2 $collateral): JsonResponse
    {
        $this->authorize('update', $collateral);

        $validated = $request->validated();
        $clientUuid = $validated['client_uuid'] ?? null;
        $kind = $validated['kind'] ?? ($collateral->type === 'vehicle' ? 'vehicle' : 'property');
        $sortOrder = (int) ($validated['sort_order'] ?? ($collateral->photos()->count() + 1));

        $photo = $this->photoService->storePhoto(
            collateral: $collateral,
            file: $request->file('photo'),
            kind: $kind,
            clientUuid: $clientUuid,
            sortOrder: $sortOrder
        );

        $statusCode = ($clientUuid && $photo->wasRecentlyCreated === false) ? 200 : 201;

        return response()->json([
            'data' => [
                'id' => $photo->id,
                'collateral_v2_id' => $photo->collateral_v2_id,
                'client_uuid' => $photo->client_uuid,
                'kind' => $photo->kind,
                'path' => $photo->path,
                'thumbnail_path' => $photo->thumbnail_path,
                'sort_order' => $photo->sort_order,
                'created_at' => $photo->created_at?->toISOString(),
            ],
        ], $statusCode);
    }

    /**
     * Delete photo from collateral.
     */
    public function destroy(CollateralV2 $collateral, CollateralV2Photo $photo): JsonResponse
    {
        $this->authorize('update', $collateral);

        if ($photo->collateral_v2_id !== $collateral->id) {
            abort(404);
        }

        $this->photoService->deletePhoto($photo);

        return response()->json([
            'message' => 'Foto berhasil dihapus.',
        ]);
    }
}
