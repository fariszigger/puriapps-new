<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvaluationV2\ApproveRequest;
use App\Http\Requests\EvaluationV2\RejectRequest;
use App\Http\Requests\EvaluationV2\ReturnRequest;
use App\Models\EvaluationV2;
use App\Services\Evaluations\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    /**
     * Get pending evaluations queue for supervisor
     */
    public function queue(Request $request): JsonResponse
    {
        if ($request->user()->cannot('view evaluations') || $request->user()->cannot('approve evaluations')) {
            abort(403, 'Akses terbatas untuk supervisor / komite kredit.');
        }

        $term = trim($request->query('search', ''));

        $query = EvaluationV2::with(['customer', 'user', 'collaterals'])
            ->where('approval_status', 'pending')
            ->when($term, function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('application_id', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$term}%"));
                });
            })
            ->latest('submitted_at');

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
     * Approve pending evaluation
     */
    public function approve(ApproveRequest $request, EvaluationV2 $evaluation, ApprovalService $service): JsonResponse
    {
        $updated = $service->approve($evaluation, $request->user(), $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi pinjaman berhasil disetujui.',
            'data' => $updated,
        ]);
    }

    /**
     * Reject pending evaluation
     */
    public function reject(RejectRequest $request, EvaluationV2 $evaluation, ApprovalService $service): JsonResponse
    {
        $updated = $service->reject($evaluation, $request->user(), $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi pinjaman telah ditolak.',
            'data' => $updated,
        ]);
    }

    /**
     * Return pending evaluation back to draft for AO corrections
     */
    public function returnToDraft(ReturnRequest $request, EvaluationV2 $evaluation, ApprovalService $service): JsonResponse
    {
        $note = (string) $request->input('approval_note');
        $updated = $service->returnToDraft($evaluation, $request->user(), $note);

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluasi telah dikembalikan ke status draft untuk perbaikan AO.',
            'data' => $updated,
        ]);
    }

    /**
     * Revoke decision within 24 hours back to pending
     */
    public function revokeDecision(Request $request, EvaluationV2 $evaluation, ApprovalService $service): JsonResponse
    {
        $updated = $service->revokeDecision($evaluation, $request->user());

        return response()->json([
            'status' => 'success',
            'message' => 'Keputusan evaluasi berhasil dibatalkan. Status kembali ke pending.',
            'data' => $updated,
        ]);
    }
}
