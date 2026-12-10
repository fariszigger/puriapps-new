<?php

use App\Http\Controllers\Api\V2\AuthController;
use App\Http\Controllers\Api\V2\CollateralController;
use App\Http\Controllers\Api\V2\CollateralPhotoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v2')->group(function () {
    // Mobile authentication (rate-limited)
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/device-tokens', [\App\Http\Controllers\Api\V2\DeviceTokenController::class, 'store']);

        // Collateral survey module
        Route::get('/collaterals', [CollateralController::class, 'index']);
        Route::post('/collaterals', [CollateralController::class, 'store']);
        Route::get('/collaterals/{collateral}', [CollateralController::class, 'show']);
        Route::patch('/collaterals/{collateral}', [CollateralController::class, 'update']);
        Route::post('/collaterals/{collateral}/photos', [CollateralPhotoController::class, 'store']);
        Route::delete('/collaterals/{collateral}/photos/{photo}', [CollateralPhotoController::class, 'destroy']);

        // Evaluation V2 routes
        Route::get('/evaluations', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'index']);
        Route::post('/evaluations', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'store']);
        Route::get('/evaluations/{evaluation}', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'show']);
        Route::post('/evaluations/{evaluation}/send', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'send']);
        Route::post('/evaluations/{evaluation}/pull-back', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'pullBack']);
        Route::post('/evaluations/{evaluation}/renew', [\App\Http\Controllers\Api\V2\EvaluationController::class, 'renew']);

        // Stage operations
        Route::get('/evaluations/{evaluation}/stages/{stage}', [\App\Http\Controllers\Api\V2\StageController::class, 'showStage']);
        Route::post('/evaluations/{evaluation}/stages/{stage}', [\App\Http\Controllers\Api\V2\StageController::class, 'saveStage']);
        Route::post('/evaluations/{evaluation}/loans', [\App\Http\Controllers\Api\V2\StageController::class, 'addLoan']);
        Route::patch('/evaluations/{evaluation}/loans/{loan}', [\App\Http\Controllers\Api\V2\StageController::class, 'updateLoan']);
        Route::delete('/evaluations/{evaluation}/loans/{loan}', [\App\Http\Controllers\Api\V2\StageController::class, 'deleteLoan']);
        Route::post('/evaluations/{evaluation}/collaterals/{collateral}', [\App\Http\Controllers\Api\V2\StageController::class, 'attachCollateral']);
        Route::patch('/evaluations/{evaluation}/collaterals/{collateral}', [\App\Http\Controllers\Api\V2\StageController::class, 'updateCollateralValue']);
        Route::delete('/evaluations/{evaluation}/collaterals/{collateral}', [\App\Http\Controllers\Api\V2\StageController::class, 'detachCollateral']);

        // Approval module
        Route::get('/approvals/queue', [\App\Http\Controllers\Api\V2\ApprovalController::class, 'queue']);
        Route::post('/evaluations/{evaluation}/approve', [\App\Http\Controllers\Api\V2\ApprovalController::class, 'approve']);
        Route::post('/evaluations/{evaluation}/reject', [\App\Http\Controllers\Api\V2\ApprovalController::class, 'reject']);
        Route::post('/evaluations/{evaluation}/return', [\App\Http\Controllers\Api\V2\ApprovalController::class, 'returnToDraft']);
        Route::post('/evaluations/{evaluation}/revoke-decision', [\App\Http\Controllers\Api\V2\ApprovalController::class, 'revokeDecision']);
    });
});
