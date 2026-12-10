<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvaluationV2\StoreCollateralRequest;
use App\Http\Requests\EvaluationV2\UpdateCollateralRequest;
use App\Http\Resources\V2\CollateralListResource;
use App\Http\Resources\V2\CollateralResource;
use App\Models\CollateralV2;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CollateralController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected LoanCalculatorService $calculator
    ) {}

    /**
     * Paginated list of collaterals with search.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CollateralV2::class);

        $perPage = (int) $request->input('per_page', 20);
        $search = $request->input('search');

        $query = CollateralV2::with(['surveyor']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('owner_name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('proof_number', 'like', "%{$search}%")
                    ->orWhere('location_address', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%")
                    ->orWhere('regency', 'like', "%{$search}%")
                    ->orWhereHas('surveyor', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $collaterals = $query->orderBy('id', 'desc')->paginate($perPage);

        return CollateralListResource::collection($collaterals);
    }

    /**
     * Store collateral survey record (idempotent on client_uuid).
     */
    public function store(StoreCollateralRequest $request): JsonResponse
    {
        $this->authorize('create', CollateralV2::class);

        $validated = $request->validated();

        if (!empty($validated['client_uuid'])) {
            $existing = CollateralV2::where('client_uuid', $validated['client_uuid'])->first();
            if ($existing) {
                $existing->load(['surveyor', 'photos']);
                return (new CollateralResource($existing))
                    ->response()
                    ->setStatusCode(200);
            }
        }

        $user = $request->user();
        $validated['surveyed_by'] = $user->id;
        $validated['survey_date'] = $validated['survey_date'] ?? now()->toDateString();
        $validated['status'] = $validated['status'] ?? 'surveyed';

        $marketValue = (float) ($validated['market_value'] ?? 0);
        if ($marketValue > 0) {
            $validated['bank_value'] = $this->calculator->calculateCollateralBankValue(
                $validated['type'],
                $marketValue
            );
        }

        $collateral = CollateralV2::create($validated);
        $collateral->load(['surveyor', 'photos']);

        return (new CollateralResource($collateral))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show single collateral details.
     */
    public function show(CollateralV2 $collateral): CollateralResource
    {
        $this->authorize('view', $collateral);

        $collateral->load(['surveyor', 'photos']);

        return new CollateralResource($collateral);
    }

    /**
     * Update collateral survey record.
     */
    public function update(UpdateCollateralRequest $request, CollateralV2 $collateral): CollateralResource
    {
        $this->authorize('update', $collateral);

        $validated = $request->validated();

        $type = $validated['type'] ?? $collateral->type;
        if (array_key_exists('market_value', $validated) && !array_key_exists('bank_value', $validated)) {
            $mv = (float) $validated['market_value'];
            $validated['bank_value'] = $this->calculator->calculateCollateralBankValue($type, $mv);
        }

        $collateral->update($validated);
        $collateral->load(['surveyor', 'photos']);

        return new CollateralResource($collateral);
    }
}
