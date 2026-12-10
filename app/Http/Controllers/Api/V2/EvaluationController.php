<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\EvaluationV2;
use App\Services\Evaluations\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    /**
     * Get paginated evaluations list scoped by user permission
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->cannot('viewAny', EvaluationV2::class)) {
            abort(403);
        }

        $term = trim($request->query('search', ''));
        $status = $request->query('status');

        $query = EvaluationV2::with(['customer', 'user', 'collaterals'])
            ->when(!$user->can('view all data'), fn($q) => $q->where('user_id', $user->id))
            ->when($status, fn($q) => $q->where('approval_status', $status))
            ->when($term, function ($query, $term) {
                $query->where(function ($q) use ($term) {
                    $q->where('application_id', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$term}%"));
                });
            })
            ->latest('id');

        $perPage = (int) $request->query('per_page', 15);
        $paginated = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => \App\Http\Resources\V2\EvaluationListResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Store new draft evaluation
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->cannot('create', EvaluationV2::class)) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'user_id' => 'required|exists:users,id',
            'loan_amount' => 'nullable|numeric|min:0',
            'loan_term_months' => 'nullable|integer|min:1',
            'loan_interest_rate' => 'nullable|numeric|min:0',
            'loan_scheme' => 'nullable|string',
            'loan_type' => 'nullable|string',
        ]);

        $count = EvaluationV2::whereDate('created_at', now()->toDateString())->count() + 1;
        $appId = sprintf('BPRPURI/%s/%04d', now()->format('Ymd'), $count);

        $evaluation = EvaluationV2::create(array_merge([
            'application_id' => $appId,
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'stage_completed_at' => [],
            'stage_warnings' => [],
            'stage_summaries' => [],
        ], $validated));

        activity()
            ->performedOn($evaluation)
            ->causedBy($user)
            ->log('Draft evaluation created via API');

        return response()->json([
            'status' => 'success',
            'message' => 'Draft evaluasi baru berhasil dibuat.',
            'data' => $evaluation->load(['customer', 'user']),
        ], 201);
    }

    /**
     * Show single evaluation
     */
    public function show(Request $request, EvaluationV2 $evaluation): JsonResponse
    {
        if ($request->user()->cannot('view', $evaluation)) {
            abort(403);
        }

        $evaluation->load([
            'customer',
            'user',
            'approvalUser',
            'loans',
            'guarantors',
            'customAssets',
            'collaterals.photos',
            'cashflow',
            'balanceSheet',
            'scores',
            'reviews.reviewer',
            'renewedFrom',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $evaluation,
        ]);
    }

    /**
     * Submit evaluation for supervisor approval (draft -> pending)
     */
    public function send(Request $request, EvaluationV2 $evaluation, SubmissionService $service): JsonResponse
    {
        $updated = $service->send($evaluation, $request->user());

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi berhasil dikirim untuk persetujuan supervisor.',
            'data' => $updated,
        ]);
    }

    /**
     * Pull back pending evaluation to draft
     */
    public function pullBack(Request $request, EvaluationV2 $evaluation, SubmissionService $service): JsonResponse
    {
        $updated = $service->pullBack($evaluation, $request->user());

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi berhasil ditarik kembali ke draft.',
            'data' => $updated,
        ]);
    }

    /**
     * Renew an approved evaluation (Loan Renewal)
     */
    public function renew(Request $request, EvaluationV2 $evaluation, \App\Services\Evaluations\RenewalService $service): JsonResponse
    {
        $user = $request->user();
        if ($user->cannot('renew', $evaluation)) {
            abort(403, 'Evaluasi ini tidak memenuhi syarat untuk perpanjangan pinjaman.');
        }

        $newEvaluation = $service->renew($evaluation, $user);

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi perpanjangan pinjaman berhasil dibuat.',
            'data' => $newEvaluation->load(['customer', 'user', 'loans', 'collaterals']),
        ], 201);
    }
}
