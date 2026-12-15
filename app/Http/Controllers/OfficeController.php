<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\OfficeAoReport;
use App\Models\OfficeExpenseType;
use App\Models\OfficeFinancialReport;
use App\Models\OfficeSavingProduct;
use App\Models\OfficeSavingReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OfficeController extends Controller
{
    public const STANDARD_REVENUE_ITEMS = [
        'Pendapatan Bunga',
        'Pendapatan Lainnya',
    ];

    public const STANDARD_COST_ITEMS = [
        'Beban Bunga Tabungan',
        'Beban Bunga Deposito',
        'Beban Non Bunga',
    ];

    public const DEFAULT_EXPENSE_TYPES = [
        'Biaya Sewa Gedung',
        'Biaya Listrik',
        'Biaya Air',
        'Biaya keamanan',
        'Biaya rumah tangga kantor',
        'Biaya BBM',
        'Biaya tenaga kebersihan dan umum',
        'Biaya Telepon',
        'Biaya Reklame',
    ];

    private const MONTH_NAMES_UPPER = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
    ];

    private const MONTH_NAMES_TITLE = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request)
    {
        $query = Office::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && in_array($request->type, Office::TYPES, true)) {
            $query->where('type', $request->type);
        }

        $offices = $query->orderBy('type')->orderBy('name')->paginate(10)->withQueryString();

        return view('offices.index', compact('offices'));
    }

    public function create()
    {
        return view('offices.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Office::TYPES)],
            'address' => ['required', 'string'],
        ]);

        Office::create($validated);

        return redirect()->route('offices.index')
            ->with('success', 'Data kantor berhasil ditambahkan.');
    }

    public function edit(Office $office)
    {
        return view('offices.edit', compact('office'));
    }

    public function update(Request $request, Office $office)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Office::TYPES)],
            'address' => ['required', 'string'],
        ]);

        $office->update($validated);

        return redirect()->route('offices.index')
            ->with('success', 'Data kantor berhasil diperbarui.');
    }

    public function destroy(Office $office)
    {
        $office->delete();

        return redirect()->route('offices.index')
            ->with('success', 'Data kantor berhasil dihapus.');
    }

    public function show(Office $office)
    {
        return view('offices.show', compact('office'));
    }

    private function ensureDefaultSavingProducts(Office $office)
    {
        $products = OfficeSavingProduct::where('office_id', $office->id)
            ->orderBy('name')
            ->get();

        if ($products->isEmpty()) {
            foreach (['Simade', 'Tarensa', 'Deposito'] as $defaultName) {
                OfficeSavingProduct::firstOrCreate([
                    'office_id' => $office->id,
                    'name' => $defaultName,
                ]);
            }
            $products = OfficeSavingProduct::where('office_id', $office->id)
                ->orderBy('name')
                ->get();
        }

        return $products;
    }

    public function inputIndex(Request $request, Office $office)
    {
        $year = (int) $request->input('year', now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = now()->year;
        }

        $products = $this->ensureDefaultSavingProducts($office);
        $expenseTypes = $this->ensureDefaultExpenseTypes($office);

        $creditMonths = OfficeAoReport::where('office_id', $office->id)
            ->where('year', $year)
            ->pluck('month')
            ->unique()
            ->flip();

        $savingMonths = OfficeSavingReport::where('office_id', $office->id)
            ->where('year', $year)
            ->pluck('month')
            ->unique()
            ->flip();

        $revenueMonths = OfficeFinancialReport::where('office_id', $office->id)
            ->where('category', 'revenue')
            ->where('year', $year)
            ->pluck('month')
            ->unique()
            ->flip();

        $costMonths = OfficeFinancialReport::where('office_id', $office->id)
            ->where('category', 'cost')
            ->where('year', $year)
            ->pluck('month')
            ->unique()
            ->flip();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $hasCredit = $creditMonths->has($m);
            $hasSaving = $savingMonths->has($m);
            $hasRevenue = $revenueMonths->has($m);
            $hasCost = $costMonths->has($m);

            $filledCount = ($hasCredit ? 1 : 0) + ($hasSaving ? 1 : 0) + ($hasRevenue ? 1 : 0) + ($hasCost ? 1 : 0);
            if ($filledCount === 4) {
                $status = 'complete';
                $statusLabel = 'Sudah Diisi';
            } elseif ($filledCount > 0) {
                $status = 'partial';
                $statusLabel = 'Sudah Diisi (Sebagian)';
            } else {
                $status = 'empty';
                $statusLabel = 'Belum Diisi';
            }

            $months[] = [
                'month' => $m,
                'name' => self::MONTH_NAMES_TITLE[$m],
                'status' => $status,
                'status_label' => $statusLabel,
                'has_credit' => $hasCredit,
                'has_saving' => $hasSaving,
                'has_revenue' => $hasRevenue,
                'has_cost' => $hasCost,
            ];
        }

        $minDbYear = collect([
            OfficeAoReport::where('office_id', $office->id)->min('year'),
            OfficeSavingReport::where('office_id', $office->id)->min('year'),
            OfficeFinancialReport::where('office_id', $office->id)->min('year'),
        ])->filter()->min();

        $maxDbYear = collect([
            OfficeAoReport::where('office_id', $office->id)->max('year'),
            OfficeSavingReport::where('office_id', $office->id)->max('year'),
            OfficeFinancialReport::where('office_id', $office->id)->max('year'),
        ])->filter()->max();

        $minYear = min(array_filter([2024, now()->year - 3, $year, $minDbYear]));
        $maxYear = max(array_filter([now()->year + 5, $year + 1, $maxDbYear]));

        return view('offices.input-index', compact('office', 'year', 'minYear', 'maxYear', 'months', 'products', 'expenseTypes'));
    }

    private function ensureDefaultExpenseTypes(Office $office)
    {
        $types = OfficeExpenseType::where('office_id', $office->id)
            ->orderBy('id')
            ->get();

        if ($types->isEmpty()) {
            foreach (self::DEFAULT_EXPENSE_TYPES as $defaultName) {
                OfficeExpenseType::firstOrCreate([
                    'office_id' => $office->id,
                    'name' => $defaultName,
                ]);
            }
            $types = OfficeExpenseType::where('office_id', $office->id)
                ->orderBy('id')
                ->get();
        }

        return $types;
    }

    public function storeExpenseType(Request $request, Office $office)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        OfficeExpenseType::firstOrCreate([
            'office_id' => $office->id,
            'name' => trim($validated['name']),
        ]);

        return redirect()->back()
            ->with('success', 'Jenis beban berhasil ditambahkan.');
    }

    public function destroyExpenseType(Office $office, OfficeExpenseType $expenseType)
    {
        if ($expenseType->office_id !== $office->id) {
            abort(404);
        }

        $expenseType->delete();

        return redirect()->back()
            ->with('success', 'Jenis beban berhasil dihapus.');
    }

    public function inputForm(Office $office, int $year, int $month)
    {
        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
            abort(404);
        }

        $monthName = self::MONTH_NAMES_TITLE[$month];
        $monthNames = self::MONTH_NAMES_TITLE;
        $aos = $office->accountOfficers();
        $products = $this->ensureDefaultSavingProducts($office);
        $expenseTypes = $this->ensureDefaultExpenseTypes($office);

        $creditData = OfficeAoReport::where('office_id', $office->id)
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->keyBy('user_id');

        $savingData = OfficeSavingReport::where('office_id', $office->id)
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->keyBy('product_name');

        $financialItems = OfficeFinancialReport::where('office_id', $office->id)
            ->where('year', $year)
            ->where('month', $month)
            ->orderBy('id')
            ->get();

        $pendapatanBunga = 0.0;
        $bebanBungaTabungan = 0.0;
        $bebanBungaDeposito = 0.0;
        $gajiKaryawan = 0.0;
        $expenseMap = [];

        foreach ($financialItems as $item) {
            $name = trim((string) $item->item_name);
            $amt = (float) $item->amount;
            if ($item->category === 'revenue') {
                $pendapatanBunga += $amt;
            } elseif ($item->category === 'cost') {
                if (strcasecmp($name, 'Beban Bunga Tabungan') === 0) {
                    $bebanBungaTabungan += $amt;
                } elseif (strcasecmp($name, 'Beban Bunga Deposito') === 0) {
                    $bebanBungaDeposito += $amt;
                } elseif (strcasecmp($name, 'Gaji Karyawan') === 0) {
                    $gajiKaryawan += $amt;
                } else {
                    $key = strtolower($name);
                    $expenseMap[$key] = ($expenseMap[$key] ?? 0.0) + $amt;
                }
            }
        }

        $hasAnyData = $creditData->isNotEmpty() || $savingData->isNotEmpty() || $financialItems->isNotEmpty();

        return view('offices.input-form', compact(
            'office', 'year', 'month', 'monthName', 'monthNames',
            'aos', 'products', 'expenseTypes', 'creditData', 'savingData',
            'pendapatanBunga', 'bebanBungaTabungan', 'bebanBungaDeposito',
            'gajiKaryawan', 'expenseMap', 'hasAnyData'
        ));
    }

    public function storeMonthlyInput(Request $request, Office $office, int $year, int $month)
    {
        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
            abort(404);
        }

        $validated = $request->validate([
            'credit' => ['nullable', 'array'],
            'credit.*.customer_count' => ['nullable', 'integer', 'min:0'],
            'credit.*.bakidebet' => ['nullable', 'numeric', 'min:0'],
            'credit.*.npl_amount' => ['nullable', 'numeric', 'min:0'],

            'saving' => ['nullable', 'array'],
            'saving.*.product_name' => ['required_with:saving', 'string', 'max:100'],
            'saving.*.account_count' => ['nullable', 'integer', 'min:0'],
            'saving.*.amount' => ['nullable', 'numeric', 'min:0'],

            'pendapatan_bunga' => ['nullable', 'numeric', 'min:0'],
            'beban_bunga_tabungan' => ['nullable', 'numeric', 'min:0'],
            'beban_bunga_deposito' => ['nullable', 'numeric', 'min:0'],
            'gaji_karyawan' => ['nullable', 'numeric', 'min:0'],
            'expenses' => ['nullable', 'array'],
            'expenses.*.item_name' => ['nullable', 'string', 'max:255'],
            'expenses.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validAoIds = $office->accountOfficers()->pluck('id')->all();

        DB::transaction(function () use ($validated, $office, $year, $month, $validAoIds) {
            // 1. Credit per AO
            $creditInput = $validated['credit'] ?? [];
            $existingCreditCount = OfficeAoReport::where('office_id', $office->id)
                ->where('year', $year)
                ->where('month', $month)
                ->count();

            $anyCreditValue = collect($creditInput)->contains(function ($row) {
                return ((int) ($row['customer_count'] ?? 0)) > 0
                    || ((float) ($row['bakidebet'] ?? 0)) > 0
                    || ((float) ($row['npl_amount'] ?? 0)) > 0;
            });

            if ($anyCreditValue || $existingCreditCount > 0) {
                foreach ($creditInput as $aoId => $row) {
                    if (!in_array((int) $aoId, $validAoIds, true)) {
                        continue;
                    }
                    OfficeAoReport::updateOrCreate(
                        [
                            'office_id' => $office->id,
                            'user_id' => (int) $aoId,
                            'year' => $year,
                            'month' => $month,
                        ],
                        [
                            'customer_count' => (int) ($row['customer_count'] ?? 0),
                            'bakidebet' => (float) ($row['bakidebet'] ?? 0),
                            'npl_amount' => (float) ($row['npl_amount'] ?? 0),
                        ]
                    );
                }
            }

            // 2. Saving per Product
            $savingInput = $validated['saving'] ?? [];
            foreach ($savingInput as $row) {
                $prodName = trim((string) ($row['product_name'] ?? ''));
                if ($prodName === '') {
                    continue;
                }

                $accCount = (int) ($row['account_count'] ?? 0);
                $amt = (float) ($row['amount'] ?? 0);

                $exists = OfficeSavingReport::where('office_id', $office->id)
                    ->where('product_name', $prodName)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->exists();

                if ($accCount > 0 || $amt > 0 || $exists) {
                    OfficeSavingProduct::firstOrCreate([
                        'office_id' => $office->id,
                        'name' => $prodName,
                    ]);

                    OfficeSavingReport::updateOrCreate(
                        [
                            'office_id' => $office->id,
                            'product_name' => $prodName,
                            'year' => $year,
                            'month' => $month,
                        ],
                        [
                            'account_count' => $accCount,
                            'amount' => $amt,
                        ]
                    );
                }
            }

            // 3. Pendapatan & Beban (replace month entries cleanly)
            OfficeFinancialReport::where('office_id', $office->id)
                ->where('year', $year)
                ->where('month', $month)
                ->delete();

            if ((float) ($validated['pendapatan_bunga'] ?? 0) > 0) {
                OfficeFinancialReport::create([
                    'office_id' => $office->id,
                    'category' => 'revenue',
                    'year' => $year,
                    'month' => $month,
                    'item_name' => 'Pendapatan Bunga',
                    'amount' => (float) $validated['pendapatan_bunga'],
                ]);
            }

            foreach ([
                'Beban Bunga Tabungan' => (float) ($validated['beban_bunga_tabungan'] ?? 0),
                'Beban Bunga Deposito' => (float) ($validated['beban_bunga_deposito'] ?? 0),
                'Gaji Karyawan' => (float) ($validated['gaji_karyawan'] ?? 0),
            ] as $stdCostName => $amt) {
                if ($amt > 0) {
                    OfficeFinancialReport::create([
                        'office_id' => $office->id,
                        'category' => 'cost',
                        'year' => $year,
                        'month' => $month,
                        'item_name' => $stdCostName,
                        'amount' => $amt,
                    ]);
                }
            }

            foreach (($validated['expenses'] ?? []) as $row) {
                $name = trim((string) ($row['item_name'] ?? ''));
                $amt = (float) ($row['amount'] ?? 0);
                if ($name !== '' && $amt > 0) {
                    OfficeExpenseType::firstOrCreate([
                        'office_id' => $office->id,
                        'name' => $name,
                    ]);
                    OfficeFinancialReport::create([
                        'office_id' => $office->id,
                        'category' => 'cost',
                        'year' => $year,
                        'month' => $month,
                        'item_name' => $name,
                        'amount' => $amt,
                    ]);
                }
            }
        });

        $monthLabel = self::MONTH_NAMES_TITLE[$month];

        return redirect()->route('offices.input.index', ['office' => $office, 'year' => $year])
            ->with('success', "Data bulan {$monthLabel} {$year} berhasil disimpan.");
    }

    public function destroyMonthlyInput(Office $office, int $year, int $month)
    {
        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
            abort(404);
        }

        DB::transaction(function () use ($office, $year, $month) {
            OfficeAoReport::where('office_id', $office->id)->where('year', $year)->where('month', $month)->delete();
            OfficeSavingReport::where('office_id', $office->id)->where('year', $year)->where('month', $month)->delete();
            OfficeFinancialReport::where('office_id', $office->id)->where('year', $year)->where('month', $month)->delete();
        });

        $monthLabel = self::MONTH_NAMES_TITLE[$month];

        return redirect()->route('offices.input.index', ['office' => $office, 'year' => $year])
            ->with('success', "Seluruh data bulan {$monthLabel} {$year} berhasil dihapus.");
    }

    public function storeSavingProduct(Request $request, Office $office)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        OfficeSavingProduct::firstOrCreate([
            'office_id' => $office->id,
            'name' => trim($validated['name']),
        ]);

        return redirect()->back()
            ->with('success', 'Jenis saving berhasil ditambahkan.');
    }

    public function destroySavingProduct(Office $office, OfficeSavingProduct $product)
    {
        if ($product->office_id !== $office->id) {
            abort(404);
        }

        $product->delete();

        return redirect()->back()
            ->with('success', 'Jenis saving berhasil dihapus.');
    }

    private function buildMonthRangePeriods(string $fromInput, string $toInput, Carbon $fallbackStart, Carbon $fallbackEnd, bool $shortDecBaseline = false): array
    {
        try {
            $start = Carbon::createFromFormat('Y-m', $fromInput)->startOfMonth();
        } catch (\Throwable $e) {
            $start = $fallbackStart->copy()->startOfMonth();
        }

        try {
            $end = Carbon::createFromFormat('Y-m', $toInput)->startOfMonth();
        } catch (\Throwable $e) {
            $end = $fallbackEnd->copy()->startOfMonth();
        }

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $fromMonth = $start->format('Y-m');
        $toMonth = $end->format('Y-m');

        $periods = [];
        $cursor = $start->copy();
        $idx = 0;
        while ($cursor->lte($end) && $idx < 36) {
            $m = (int) $cursor->month;
            $y = (int) $cursor->year;
            $label = ($shortDecBaseline && $idx === 0 && $m === 12)
                ? "DES {$y}"
                : self::MONTH_NAMES_UPPER[$m] . " {$y}";

            $periods[] = [
                'year' => $y,
                'month' => $m,
                'label' => $label,
                'is_baseline' => $idx === 0,
            ];
            $cursor->addMonth();
            $idx++;
        }

        return [$fromMonth, $toMonth, $periods];
    }

    private function prepareCreditData(Request $request, Office $office): array
    {
        $year = (int) $request->input('year', now()->year);
        $prevYear = $year - 1;
        $monthNames = self::MONTH_NAMES_UPPER;

        [$fromMonth, $toMonth, $periods] = $this->buildMonthRangePeriods(
            (string) $request->input('from_month', "{$prevYear}-12"),
            (string) $request->input('to_month', "{$year}-12"),
            Carbon::create($prevYear, 12, 1),
            Carbon::create($year, 12, 1),
            true
        );

        $aos = $office->accountOfficers();

        $reports = OfficeAoReport::where('office_id', $office->id)
            ->where(function ($q) use ($periods) {
                foreach ($periods as $p) {
                    $q->orWhere(function ($q2) use ($p) {
                        $q2->where('year', $p['year'])->where('month', $p['month']);
                    });
                }
            })
            ->get()
            ->keyBy(fn ($r) => "{$r->year}-{$r->month}-{$r->user_id}");

        $chartLabels = collect($periods)->pluck('label')->values();
        $chartDatasets = $aos->map(function ($ao) use ($periods, $reports) {
            $cust = [];
            $baki = [];
            $npl = [];
            $hasData = [];
            foreach ($periods as $p) {
                $r = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}");
                $hasData[] = $r !== null;
                $cust[] = $r ? (int) $r->customer_count : null;
                $baki[] = $r ? (float) $r->bakidebet : null;
                $npl[] = $r ? (float) $r->npl_amount : null;
            }
            return [
                'id' => $ao->id,
                'name' => $ao->name,
                'has_data' => $hasData,
                'customer_count' => $cust,
                'bakidebet' => $baki,
                'npl_amount' => $npl,
            ];
        })->values();

        return compact(
            'office', 'aos', 'year', 'prevYear', 'periods', 'reports', 'monthNames',
            'fromMonth', 'toMonth', 'chartLabels', 'chartDatasets'
        );
    }

    public function credit(Request $request, Office $office)
    {
        return view('offices.credit', $this->prepareCreditData($request, $office));
    }

    public function creditPdf(Request $request, Office $office)
    {
        $data = $this->prepareCreditData($request, $office);
        $data['isPdf'] = true;
        $filename = 'monitoring-kredit-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.pdf";

        return Pdf::loadView('offices.credit-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function creditXls(Request $request, Office $office)
    {
        $data = $this->prepareCreditData($request, $office);
        $filename = 'monitoring-kredit-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.xls";
        $html = view('offices.credit-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function prepareSavingData(Request $request, Office $office): array
    {
        $year = (int) $request->input('year', now()->year);

        [$fromMonth, $toMonth, $periods] = $this->buildMonthRangePeriods(
            (string) $request->input('from_month', "{$year}-01"),
            (string) $request->input('to_month', "{$year}-12"),
            Carbon::create($year, 1, 1),
            Carbon::create($year, 12, 1),
            false
        );

        $products = $this->ensureDefaultSavingProducts($office);
        $expenseTypes = $this->ensureDefaultExpenseTypes($office);

        $reports = OfficeSavingReport::where('office_id', $office->id)
            ->where(function ($q) use ($periods) {
                foreach ($periods as $p) {
                    $q->orWhere(function ($q2) use ($p) {
                        $q2->where('year', $p['year'])->where('month', $p['month']);
                    });
                }
            })
            ->get()
            ->keyBy(fn ($r) => "{$r->year}-{$r->month}-{$r->product_name}");

        $chartLabels = collect($periods)->pluck('label')->values();
        $chartDatasets = $products->map(function ($prod) use ($periods, $reports) {
            $counts = [];
            $amounts = [];
            foreach ($periods as $p) {
                $r = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}");
                $counts[] = $r ? (int) $r->account_count : null;
                $amounts[] = $r ? (float) $r->amount : null;
            }
            return [
                'name' => $prod->name,
                'account_count' => $counts,
                'amount' => $amounts,
            ];
        })->values();

        $totalCounts = [];
        $totalAmounts = [];
        foreach ($periods as $p) {
            $monthTotalCount = 0;
            $monthTotalAmount = 0.0;
            $hasAnyInMonth = false;
            foreach ($products as $prod) {
                $r = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}");
                if ($r !== null) {
                    $hasAnyInMonth = true;
                    $monthTotalCount += (int) $r->account_count;
                    $monthTotalAmount += (float) $r->amount;
                }
            }
            $totalCounts[] = $hasAnyInMonth ? $monthTotalCount : null;
            $totalAmounts[] = $hasAnyInMonth ? $monthTotalAmount : null;
        }

        $totalSavingSeries = [
            [
                'name' => 'Total Saldo Simpanan',
                'account_count' => $totalCounts,
                'amount' => $totalAmounts,
            ],
        ];

        return compact('office', 'products', 'year', 'periods', 'reports', 'fromMonth', 'toMonth', 'chartLabels', 'chartDatasets', 'totalSavingSeries');
    }

    public function saving(Request $request, Office $office)
    {
        return view('offices.saving', $this->prepareSavingData($request, $office));
    }

    public function savingPdf(Request $request, Office $office)
    {
        $data = $this->prepareSavingData($request, $office);
        $data['isPdf'] = true;
        $filename = 'monitoring-saving-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.pdf";

        return Pdf::loadView('offices.saving-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function savingXls(Request $request, Office $office)
    {
        $data = $this->prepareSavingData($request, $office);
        $filename = 'monitoring-saving-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.xls";
        $html = view('offices.saving-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function prepareFinancialData(Request $request, Office $office, string $category, string $title): array
    {
        $year = (int) $request->input('year', now()->year);

        [$fromMonth, $toMonth, $periods] = $this->buildMonthRangePeriods(
            (string) $request->input('from_month', "{$year}-01"),
            (string) $request->input('to_month', "{$year}-12"),
            Carbon::create($year, 1, 1),
            Carbon::create($year, 12, 1),
            false
        );

        $items = OfficeFinancialReport::where('office_id', $office->id)
            ->where('category', $category)
            ->where(function ($q) use ($periods) {
                foreach ($periods as $p) {
                    $q->orWhere(function ($q2) use ($p) {
                        $q2->where('year', $p['year'])->where('month', $p['month']);
                    });
                }
            })
            ->orderBy('year')
            ->orderBy('month')
            ->orderBy('id')
            ->get();

        $standardItems = $category === 'revenue' ? self::STANDARD_REVENUE_ITEMS : self::STANDARD_COST_ITEMS;
        $distinctItemNames = collect($standardItems)
            ->merge($items->pluck('item_name'))
            ->unique(fn ($v) => strtolower(trim($v)))
            ->values();

        $groupedMatrix = [];
        foreach ($distinctItemNames as $itemName) {
            $groupedMatrix[$itemName] = [];
            foreach ($periods as $p) {
                $key = "{$p['year']}-{$p['month']}";
                $sum = $items->filter(function ($it) use ($p, $itemName) {
                    return $it->year === $p['year']
                        && $it->month === $p['month']
                        && strcasecmp(trim($it->item_name), trim($itemName)) === 0;
                })->sum('amount');
                $groupedMatrix[$itemName][$key] = (float) $sum;
            }
        }

        return compact('office', 'category', 'title', 'year', 'periods', 'items', 'distinctItemNames', 'groupedMatrix', 'fromMonth', 'toMonth');
    }

    private function prepareCombinedFinancialData(Request $request, Office $office): array
    {
        $year = (int) $request->input('year', now()->year);

        [$fromMonth, $toMonth, $periods] = $this->buildMonthRangePeriods(
            (string) $request->input('from_month', "{$year}-01"),
            (string) $request->input('to_month', "{$year}-12"),
            Carbon::create($year, 1, 1),
            Carbon::create($year, 12, 1),
            false
        );

        $expenseTypes = $this->ensureDefaultExpenseTypes($office);
        $yearsInPeriods = collect($periods)->pluck('year')->unique()->values()->all();

        $allItems = OfficeFinancialReport::where('office_id', $office->id)
            ->whereIn('year', $yearsInPeriods)
            ->orderBy('year')
            ->orderBy('month')
            ->orderBy('id')
            ->get();

        // Build monthly values per year-month
        $monthlyByYm = [];
        $expenseMatrix = [];
        foreach ($expenseTypes as $et) {
            $expenseMatrix[$et->name] = [];
        }

        foreach ($yearsInPeriods as $y) {
            for ($m = 1; $m <= 12; $m++) {
                $ym = "{$y}-{$m}";
                $rows = $allItems->filter(fn ($it) => $it->year === $y && $it->month === $m);

                $pendBunga = 0.0;
                $bebanTab = 0.0;
                $bebanDep = 0.0;
                $gaji = 0.0;
                $biayaLain = 0.0;

                foreach ($rows as $row) {
                    $name = trim((string) $row->item_name);
                    $amt = (float) $row->amount;
                    if ($row->category === 'revenue') {
                        $pendBunga += $amt;
                    } elseif ($row->category === 'cost') {
                        if (strcasecmp($name, 'Beban Bunga Tabungan') === 0) {
                            $bebanTab += $amt;
                        } elseif (strcasecmp($name, 'Beban Bunga Deposito') === 0) {
                            $bebanDep += $amt;
                        } elseif (strcasecmp($name, 'Gaji Karyawan') === 0) {
                            $gaji += $amt;
                        } else {
                            $biayaLain += $amt;
                            if (!isset($expenseMatrix[$name])) {
                                $expenseMatrix[$name] = [];
                            }
                            $expenseMatrix[$name][$ym] = ($expenseMatrix[$name][$ym] ?? 0.0) + $amt;
                        }
                    }
                }

                $pendBersih = $pendBunga - $bebanTab - $bebanDep;
                $totBebanBulanan = $gaji + $biayaLain;
                $labaBulanan = $pendBersih - $totBebanBulanan;

                $monthlyByYm[$ym] = [
                    'pendapatan_bunga' => $pendBunga,
                    'beban_bunga_tabungan' => $bebanTab,
                    'beban_bunga_deposito' => $bebanDep,
                    'pendapatan_bunga_bersih' => $pendBersih,
                    'gaji_karyawan' => $gaji,
                    'biaya_lain_lain' => $biayaLain,
                    'total_beban_bulanan' => $totBebanBulanan,
                    'laba_rugi_bulanan' => $labaBulanan,
                ];
            }
        }

        // Build YTD accumulative values per year-month (reset each January)
        $accumByYm = [];
        foreach ($yearsInPeriods as $y) {
            $accPendBunga = 0.0;
            $accBebanTab = 0.0;
            $accBebanDep = 0.0;
            $accBebanNonDpk = 0.0;

            for ($m = 1; $m <= 12; $m++) {
                $ym = "{$y}-{$m}";
                $cur = $monthlyByYm[$ym];
                $accPendBunga += $cur['pendapatan_bunga'];
                $accBebanTab += $cur['beban_bunga_tabungan'];
                $accBebanDep += $cur['beban_bunga_deposito'];
                $accPendBersih = $accPendBunga - $accBebanTab - $accBebanDep;
                $accBebanNonDpk += $cur['total_beban_bulanan'];
                $accLaba = $accPendBersih - $accBebanNonDpk;

                $accumByYm[$ym] = [
                    'pendapatan_bunga' => $accPendBunga,
                    'beban_bunga_tabungan' => $accBebanTab,
                    'beban_bunga_deposito' => $accBebanDep,
                    'pendapatan_bunga_bersih' => $accPendBersih,
                    'total_beban_akumulatif' => $accBebanNonDpk,
                    'laba_rugi_akumulatif' => $accLaba,
                ];
            }
        }

        $expenseNames = array_keys($expenseMatrix);

        return compact(
            'office', 'year', 'periods', 'fromMonth', 'toMonth',
            'monthlyByYm', 'accumByYm', 'expenseNames', 'expenseMatrix'
        );
    }

    public function financial(Request $request, Office $office)
    {
        return view('offices.financial-combined', $this->prepareCombinedFinancialData($request, $office));
    }

    public function financialPdf(Request $request, Office $office)
    {
        $data = $this->prepareCombinedFinancialData($request, $office);
        $data['isPdf'] = true;
        $filename = 'pendapatan-pengeluaran-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.pdf";

        return Pdf::loadView('offices.financial-combined-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function financialXls(Request $request, Office $office)
    {
        $data = $this->prepareCombinedFinancialData($request, $office);
        $filename = 'pendapatan-pengeluaran-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.xls";
        $html = view('offices.financial-combined-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function revenue(Request $request, Office $office)
    {
        return view('offices.financial', $this->prepareFinancialData($request, $office, 'revenue', 'Revenue (Pendapatan)'));
    }

    public function revenuePdf(Request $request, Office $office)
    {
        $data = $this->prepareFinancialData($request, $office, 'revenue', 'Revenue (Pendapatan)');
        $data['isPdf'] = true;
        $filename = 'monitoring-revenue-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.pdf";

        return Pdf::loadView('offices.financial-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function revenueXls(Request $request, Office $office)
    {
        $data = $this->prepareFinancialData($request, $office, 'revenue', 'Revenue (Pendapatan)');
        $filename = 'monitoring-revenue-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.xls";
        $html = view('offices.financial-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function cost(Request $request, Office $office)
    {
        return view('offices.financial', $this->prepareFinancialData($request, $office, 'cost', 'Cost (Biaya)'));
    }

    public function costPdf(Request $request, Office $office)
    {
        $data = $this->prepareFinancialData($request, $office, 'cost', 'Cost (Biaya)');
        $data['isPdf'] = true;
        $filename = 'monitoring-cost-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.pdf";

        return Pdf::loadView('offices.financial-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function costXls(Request $request, Office $office)
    {
        $data = $this->prepareFinancialData($request, $office, 'cost', 'Cost (Biaya)');
        $filename = 'monitoring-cost-' . Str::slug($office->name) . "-{$data['fromMonth']}-to-{$data['toMonth']}.xls";
        $html = view('offices.financial-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function summarizeFinancialItems($collection): array
    {
        $pendapatanBunga = 0.0;
        $pendapatanLainnya = 0.0;
        $bebanBungaTabungan = 0.0;
        $bebanBungaDeposito = 0.0;
        $bebanNonBunga = 0.0;

        foreach ($collection as $item) {
            $name = trim((string) $item->item_name);
            $amt = (float) $item->amount;
            if ($item->category === 'revenue') {
                if (stripos($name, 'Pendapatan Bunga') !== false) {
                    $pendapatanBunga += $amt;
                } else {
                    $pendapatanLainnya += $amt;
                }
            } elseif ($item->category === 'cost') {
                if (stripos($name, 'Beban Bunga Tabungan') !== false) {
                    $bebanBungaTabungan += $amt;
                } elseif (stripos($name, 'Beban Bunga Deposito') !== false) {
                    $bebanBungaDeposito += $amt;
                } else {
                    $bebanNonBunga += $amt;
                }
            }
        }

        $totalRevenue = $pendapatanBunga + $pendapatanLainnya;
        $totalBebanBunga = $bebanBungaTabungan + $bebanBungaDeposito;
        $pendapatanBungaBersih = $pendapatanBunga - $totalBebanBunga;
        $totalCost = $totalBebanBunga + $bebanNonBunga;
        $net = $totalRevenue - $totalCost;

        return [
            'pendapatan_bunga' => $pendapatanBunga,
            'pendapatan_lainnya' => $pendapatanLainnya,
            'beban_bunga_tabungan' => $bebanBungaTabungan,
            'beban_bunga_deposito' => $bebanBungaDeposito,
            'total_beban_bunga' => $totalBebanBunga,
            'pendapatan_bunga_bersih' => $pendapatanBungaBersih,
            'beban_non_bunga' => $bebanNonBunga,
            'total_revenue' => $totalRevenue,
            'total_cost' => $totalCost,
            'net' => $net,
        ];
    }

    private function prepareSummaryData(Request $request, Office $office): array
    {
        $currInput = $request->input('curr_month', now()->format('Y-m'));
        $compInput = $request->input('comp_month', now()->subYear()->format('Y') . '-12');

        try {
            $currDate = Carbon::createFromFormat('Y-m', $currInput)->startOfMonth();
        } catch (\Throwable $e) {
            $currDate = now()->startOfMonth();
        }

        try {
            $compDate = Carbon::createFromFormat('Y-m', $compInput)->startOfMonth();
        } catch (\Throwable $e) {
            $compDate = now()->subYear()->month(12)->startOfMonth();
        }

        $currMonth = $currDate->format('Y-m');
        $compMonth = $compDate->format('Y-m');

        $currLabel = self::MONTH_NAMES_TITLE[$currDate->month] . ' ' . $currDate->year;
        $compLabel = self::MONTH_NAMES_TITLE[$compDate->month] . ' ' . $compDate->year;
        $currEndDateTitle = $currDate->copy()->endOfMonth()->day . ' ' . $currLabel;
        $compEndDateTitle = $compDate->copy()->endOfMonth()->day . ' ' . $compLabel;
        $currShort = strtoupper(substr(self::MONTH_NAMES_TITLE[$currDate->month], 0, 3)) . ' ' . $currDate->year;
        $compShort = strtoupper(substr(self::MONTH_NAMES_TITLE[$compDate->month], 0, 3)) . ' ' . $compDate->year;

        $aos = $office->accountOfficers();
        $headUser = $office->headOfOffice();
        $signCity = trim(str_ireplace(['Kantor Kas', 'Kantor Cabang'], '', $office->name)) ?: $office->name;
        $products = $this->ensureDefaultSavingProducts($office);
        $expenseTypes = $this->ensureDefaultExpenseTypes($office);

        $creditCurr = OfficeAoReport::where('office_id', $office->id)
            ->where('year', $currDate->year)->where('month', $currDate->month)
            ->get()->keyBy('user_id');
        $creditComp = OfficeAoReport::where('office_id', $office->id)
            ->where('year', $compDate->year)->where('month', $compDate->month)
            ->get()->keyBy('user_id');

        $savingCurr = OfficeSavingReport::where('office_id', $office->id)
            ->where('year', $currDate->year)->where('month', $currDate->month)
            ->get()->keyBy('product_name');
        $savingComp = OfficeSavingReport::where('office_id', $office->id)
            ->where('year', $compDate->year)->where('month', $compDate->month)
            ->get()->keyBy('product_name');

        // Accumulative (YTD) up to selected month
        $finCurr = OfficeFinancialReport::where('office_id', $office->id)
            ->where('year', $currDate->year)->where('month', '<=', $currDate->month)
            ->get();
        $finComp = OfficeFinancialReport::where('office_id', $office->id)
            ->where('year', $compDate->year)->where('month', '<=', $compDate->month)
            ->get();

        $pnlCurr = $this->summarizeFinancialItems($finCurr);
        $pnlComp = $this->summarizeFinancialItems($finComp);

        $revCurr = $pnlCurr['total_revenue'];
        $revComp = $pnlComp['total_revenue'];
        $costCurr = $pnlCurr['total_cost'];
        $costComp = $pnlComp['total_cost'];
        $netCurr = $pnlCurr['net'];
        $netComp = $pnlComp['net'];

        return compact(
            'office', 'aos', 'headUser', 'signCity', 'products',
            'currMonth', 'compMonth', 'currLabel', 'compLabel', 'currEndDateTitle', 'compEndDateTitle', 'currShort', 'compShort',
            'creditCurr', 'creditComp', 'savingCurr', 'savingComp',
            'pnlCurr', 'pnlComp',
            'revCurr', 'revComp', 'costCurr', 'costComp', 'netCurr', 'netComp'
        );
    }

    public function summary(Request $request, Office $office)
    {
        return view('offices.summary', $this->prepareSummaryData($request, $office));
    }

    public function summaryPdf(Request $request, Office $office)
    {
        $data = $this->prepareSummaryData($request, $office);
        $filename = 'laporan-kinerja-' . Str::slug($office->name) . "-{$data['currMonth']}.pdf";

        return Pdf::loadView('offices.summary-export', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function summaryXls(Request $request, Office $office)
    {
        $data = $this->prepareSummaryData($request, $office);
        $filename = 'laporan-kinerja-' . Str::slug($office->name) . "-{$data['currMonth']}.xls";
        $html = view('offices.summary-export', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
