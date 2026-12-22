<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportController;

Route::controller(\App\Http\Controllers\AuthController::class)->group(function () {
    Route::get('/login', 'index')->name('login')->middleware('guest');
    Route::post('/login', 'login')->name('login.post')->middleware('guest');
    Route::get('/captcha-refresh', 'refreshCaptcha')->name('captcha.refresh');
    Route::post('/logout', 'logout')->name('logout');
});

Route::middleware(['authentication'])->group(function () {
    Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard/stats', [\App\Http\Controllers\DashboardController::class, 'stats'])->name('dashboard.stats');

    Route::get('/customers/export-xls', [App\Http\Controllers\CustomerController::class, 'exportXls'])->name('customers.export-xls');
    Route::get('/customers/export-pdf', [App\Http\Controllers\CustomerController::class, 'exportPdf'])->name('customers.export-pdf');
    Route::get('/customers/{customer}/print', [App\Http\Controllers\CustomerController::class, 'print'])->name('customers.print');
    Route::resource('customers', \App\Http\Controllers\CustomerController::class);
    Route::get('/evaluations/{evaluation}/print', [App\Http\Controllers\EvaluationController::class, 'print'])->name('evaluations.print');
    Route::post('/evaluations/{evaluation}/approval', [\App\Http\Controllers\EvaluationController::class, 'processApproval'])->name('evaluations.approval');
    Route::post('/evaluations/{evaluation}/send', [\App\Http\Controllers\EvaluationController::class, 'sendForApproval'])->name('evaluations.send');
    Route::post('/evaluations/{evaluation}/revoke', [\App\Http\Controllers\EvaluationController::class, 'revokeApproval'])->name('evaluations.revoke');
    Route::resource('evaluations', \App\Http\Controllers\EvaluationController::class);
    Route::get('/geocoding/reverse', [\App\Http\Controllers\GeocodingController::class, 'reverse'])->name('geocoding.reverse');
    Route::get('/geocoding/search', [\App\Http\Controllers\GeocodingController::class, 'search'])->name('geocoding.search');

    Route::get('/global-map', [\App\Http\Controllers\MapController::class, 'index'])->name('map.index');

    // Warning Letters
    Route::resource('warning-letters', App\Http\Controllers\WarningLetterController::class);

    // Credit Disbursements
    Route::get('/credit-disbursements/print', [App\Http\Controllers\CreditDisbursementController::class, 'print'])->name('credit-disbursements.print');
    Route::get('/credit-disbursements/export', [App\Http\Controllers\CreditDisbursementController::class, 'export'])->name('credit-disbursements.export');
    Route::get('/credit-disbursements/analytics', [App\Http\Controllers\CreditDisbursementController::class, 'analytics'])->name('credit-disbursements.analytics');
    Route::resource('credit-disbursements', App\Http\Controllers\CreditDisbursementController::class);
    
    // Collection History
    Route::get('/collection-history', [App\Http\Controllers\CollectionHistoryController::class, 'index'])->name('collection-history.index');
    Route::get('/collection-history/{customer}/print', [App\Http\Controllers\CollectionHistoryController::class, 'print'])->name('collection-history.print');

    Route::get('/calendar', [\App\Http\Controllers\CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/toggle-promise/{customerVisit}', [\App\Http\Controllers\CalendarController::class, 'togglePromise'])->name('calendar.toggle-promise');
    Route::post('/calendar/payday-action/{creditDisbursement}', [\App\Http\Controllers\CalendarController::class, 'paydayAction'])->name('calendar.payday-action');
    Route::get('/calendar/recap', [\App\Http\Controllers\CalendarController::class, 'recap'])->name('calendar.recap');

    Route::get('/reports/performance', [ReportController::class, 'performance'])->name('reports.performance');
    Route::get('/reports/performance/recap', [ReportController::class, 'recap'])->name('reports.performance-recap');
    Route::get('/reports/performance/summary', [ReportController::class, 'summary'])->name('reports.performance-summary');
    Route::get('/reports/performance/export-xls', [ReportController::class, 'exportXls'])->name('reports.performance-export-xls');
    Route::get('/reports/performance/{user}/detail', [ReportController::class, 'detail'])->name('reports.performance-detail');

    Route::get('/customer-visits/manual/create', [\App\Http\Controllers\CustomerVisitController::class, 'createManual'])->name('customer-visits.manual.create');
    Route::post('/customer-visits/manual', [\App\Http\Controllers\CustomerVisitController::class, 'storeManual'])->name('customer-visits.manual.store');
    Route::get('/customer-visits/count/{customerId}', [\App\Http\Controllers\CustomerVisitController::class, 'count'])->name('customer-visits.count');
    Route::get('/customer-visits/{id}/report', [\App\Http\Controllers\CustomerVisitController::class, 'report'])->name('customer-visits.report');
    Route::resource('customer-visits', \App\Http\Controllers\CustomerVisitController::class);

    Route::controller(\App\Http\Controllers\ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
    });

    // Evaluation V2 - Standalone Collateral Survey Routes
    Route::prefix('v2/collaterals')->name('v2.collaterals.')->group(function () {
        Route::get('/', \App\Livewire\CollateralsV2\Index::class)->name('index');
        Route::get('/create', \App\Livewire\CollateralsV2\Form::class)->name('create');
        Route::get('/{id}/edit', \App\Livewire\CollateralsV2\Form::class)->name('edit');
    });

    // Evaluation V2 - Evaluation Lifecycle Routes
    Route::prefix('v2/evaluations')->name('v2.evaluations.')->group(function () {
        Route::get('/customers/search', function (\Illuminate\Http\Request $request) {
            $q = trim($request->query('q', ''));
            if (strlen($q) < 1) {
                return response()->json([]);
            }
            $customers = \App\Models\Customer::query()
                ->where('name', 'like', "%{$q}%")
                ->orWhere('identity_number', 'like', "%{$q}%")
                ->orWhere('phone_number', 'like', "%{$q}%")
                ->orderBy('name')
                ->limit(15)
                ->get(['id', 'name', 'identity_number', 'phone_number', 'address']);

            return response()->json($customers);
        })->name('customers.search');

        Route::get('/approvals/queue', \App\Livewire\EvaluationsV2\Approvals\Queue::class)->name('approvals.queue');
        Route::get('/approvals/pipeline', \App\Livewire\EvaluationsV2\Approvals\Pipeline::class)->name('approvals.pipeline');
        Route::get('/', \App\Livewire\EvaluationsV2\Index::class)->name('index');
        Route::get('/create', \App\Livewire\EvaluationsV2\Create::class)->name('create');
        Route::get('/{evaluation}', \App\Livewire\EvaluationsV2\Show::class)->name('show');
        Route::get('/{evaluation}/print', \App\Livewire\EvaluationsV2\PrintView::class)->name('print');
    });

    // Admin only routes
    Route::middleware(['admin'])->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class);
        Route::resource('roles', \App\Http\Controllers\RoleController::class);
        Route::resource('gps-trackers', \App\Http\Controllers\GpsTrackerController::class);
        Route::post('/evaluations/{evaluation}/restore', [\App\Http\Controllers\EvaluationController::class, 'restore'])->name('evaluations.restore');
        Route::post('/customers/{customer}/restore', [\App\Http\Controllers\CustomerController::class, 'restore'])->name('customers.restore');
    });

    Route::middleware(['role:Admin|Direksi|Kepala Kantor Kas'])->group(function () {
        Route::resource('offices', \App\Http\Controllers\OfficeController::class);

        // Unified Monthly Input (Add / Edit Data Bulanan)
        Route::get('/offices/{office}/input', [\App\Http\Controllers\OfficeController::class, 'inputIndex'])->name('offices.input.index');
        Route::get('/offices/{office}/input/{year}/{month}', [\App\Http\Controllers\OfficeController::class, 'inputForm'])
            ->whereNumber(['year', 'month'])
            ->name('offices.input.form');
        Route::post('/offices/{office}/input/{year}/{month}', [\App\Http\Controllers\OfficeController::class, 'storeMonthlyInput'])
            ->whereNumber(['year', 'month'])
            ->name('offices.input.store');
        Route::delete('/offices/{office}/input/{year}/{month}', [\App\Http\Controllers\OfficeController::class, 'destroyMonthlyInput'])
            ->whereNumber(['year', 'month'])
            ->name('offices.input.destroy');

        // Saving Product Types & Expense Types Management
        Route::post('/offices/{office}/saving-products', [\App\Http\Controllers\OfficeController::class, 'storeSavingProduct'])->name('offices.saving.products.store');
        Route::delete('/offices/{office}/saving-products/{product}', [\App\Http\Controllers\OfficeController::class, 'destroySavingProduct'])->name('offices.saving.products.destroy');
        Route::post('/offices/{office}/expense-types', [\App\Http\Controllers\OfficeController::class, 'storeExpenseType'])->name('offices.expense.types.store');
        Route::delete('/offices/{office}/expense-types/{expenseType}', [\App\Http\Controllers\OfficeController::class, 'destroyExpenseType'])->name('offices.expense.types.destroy');

        // Read-only Result Views & Exports
        Route::get('/offices/{office}/credit', [\App\Http\Controllers\OfficeController::class, 'credit'])->name('offices.credit');
        Route::get('/offices/{office}/credit/pdf', [\App\Http\Controllers\OfficeController::class, 'creditPdf'])->name('offices.credit.pdf');
        Route::get('/offices/{office}/credit/xls', [\App\Http\Controllers\OfficeController::class, 'creditXls'])->name('offices.credit.xls');

        Route::get('/offices/{office}/saving', [\App\Http\Controllers\OfficeController::class, 'saving'])->name('offices.saving');
        Route::get('/offices/{office}/saving/pdf', [\App\Http\Controllers\OfficeController::class, 'savingPdf'])->name('offices.saving.pdf');
        Route::get('/offices/{office}/saving/xls', [\App\Http\Controllers\OfficeController::class, 'savingXls'])->name('offices.saving.xls');

        Route::get('/offices/{office}/pendapatan-pengeluaran', [\App\Http\Controllers\OfficeController::class, 'financial'])->name('offices.financial');
        Route::get('/offices/{office}/pendapatan-pengeluaran/pdf', [\App\Http\Controllers\OfficeController::class, 'financialPdf'])->name('offices.financial.pdf');
        Route::get('/offices/{office}/pendapatan-pengeluaran/xls', [\App\Http\Controllers\OfficeController::class, 'financialXls'])->name('offices.financial.xls');

        Route::get('/offices/{office}/revenue', [\App\Http\Controllers\OfficeController::class, 'revenue'])->name('offices.revenue');
        Route::get('/offices/{office}/revenue/pdf', [\App\Http\Controllers\OfficeController::class, 'revenuePdf'])->name('offices.revenue.pdf');
        Route::get('/offices/{office}/revenue/xls', [\App\Http\Controllers\OfficeController::class, 'revenueXls'])->name('offices.revenue.xls');

        Route::get('/offices/{office}/cost', [\App\Http\Controllers\OfficeController::class, 'cost'])->name('offices.cost');
        Route::get('/offices/{office}/cost/pdf', [\App\Http\Controllers\OfficeController::class, 'costPdf'])->name('offices.cost.pdf');
        Route::get('/offices/{office}/cost/xls', [\App\Http\Controllers\OfficeController::class, 'costXls'])->name('offices.cost.xls');

        Route::get('/offices/{office}/summary', [\App\Http\Controllers\OfficeController::class, 'summary'])->name('offices.summary');
        Route::get('/offices/{office}/summary/pdf', [\App\Http\Controllers\OfficeController::class, 'summaryPdf'])->name('offices.summary.pdf');
        Route::get('/offices/{office}/summary/xls', [\App\Http\Controllers\OfficeController::class, 'summaryXls'])->name('offices.summary.xls');
    });
});

Route::get('/media/customers/{type}/{filename}', [\App\Http\Controllers\MediaController::class, 'serveCustomerMedia'])
    ->name('media.customers');

Route::get('/media/evaluations/{type}/{filename}', [\App\Http\Controllers\MediaController::class, 'serveEvaluationMedia'])
    ->where('filename', '.*')
    ->name('media.evaluations');

Route::get('/media/collaterals/{collateral}/{filename}', [\App\Http\Controllers\CollateralMediaController::class, 'serve'])
    ->where('filename', '.*')
    ->name('media.collaterals');

Route::get('/media/customer-visits/{type}/{filename}', [\App\Http\Controllers\MediaController::class, 'serveCustomerVisitMedia'])
    ->name('media.customer-visits');

Route::get('/fix-permissions', function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    
    $p = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'view performance reports', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::findByName('Admin')->givePermissionTo($p);
    \Spatie\Permission\Models\Role::findByName('Kabag')->givePermissionTo($p);
    \Spatie\Permission\Models\Role::findByName('Direksi')->givePermissionTo($p);

    $pRestoreCustomers = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'restore customers', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::findByName('Admin')->givePermissionTo($pRestoreCustomers);
    
    return 'Permissions fixed and cache cleared successfully! You can refresh your dashboard now.';
});
