<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CreditDisbursement;
use App\Models\CreditDisbursementPayment;
use App\Models\CustomerVisit;
use App\Models\User;
use App\Models\WarningLetter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CalendarController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isAO = !$user->can('view all data');
        $selectedAoCode = !$isAO ? trim((string) request('ao_code', '')) : '';
        $selectedAoCode = $selectedAoCode !== '' ? $selectedAoCode : null;

        $aoOptions = !$isAO
            ? User::role('AO')
                ->whereNotNull('code')
                ->where('code', '!=', '')
                ->orderBy('code')
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $dobEvents = $this->getDobEvents($isAO, $user, $selectedAoCode);
        $visitEvents = $this->getVisitEvents($isAO, $user, $selectedAoCode);
        $janjiBayarEvents = $this->getJanjiBayarEvents($isAO, $user, $selectedAoCode);
        $warningLetterEvents = $this->getWarningLetterEvents($isAO, $user, $selectedAoCode);
        $paydayEvents = $this->getPaydayEvents($isAO, $user, $selectedAoCode);

        $today = Carbon::today();
        $allEvents = collect(array_merge($dobEvents, $visitEvents, $janjiBayarEvents, $warningLetterEvents, $paydayEvents));

        $thisMonthEvents = $this->filterThisMonthEvents($allEvents, $today);
        $next7Events = $this->filterNext7DayEvents($allEvents, $today);
        $recapVisits = $this->getRecapVisits($isAO, $user, $today, $selectedAoCode);

        return view('calendar.index', [
            'dobEvents' => $dobEvents,
            'visitEvents' => $visitEvents,
            'janjiBayarEvents' => $janjiBayarEvents,
            'warningLetterEvents' => $warningLetterEvents,
            'paydayEvents' => $paydayEvents,
            'thisMonthEvents' => $thisMonthEvents,
            'next7Events' => $next7Events,
            'todayDate' => $today->format('Y-m-d'),
            'recapVisits' => $recapVisits,
            'isAO' => $isAO,
            'aoOptions' => $aoOptions,
            'selectedAoCode' => $selectedAoCode,
        ]);
    }

    private function applyAoFilter($query, bool $isAO, $user, ?string $aoCode = null): void
    {
        if ($isAO) {
            $query->where('user_id', $user->id);
        } elseif ($aoCode) {
            $query->whereHas('user', function ($q) use ($aoCode) {
                $q->where('code', $aoCode);
            });
        }
    }

    private function getDobEvents(bool $isAO, $user, ?string $aoCode = null): array
    {
        $query = Customer::with('user:id,name,code')
            ->select('id', 'name', 'dob', 'spouse_name', 'spouse_dob', 'user_id')
            ->whereNotNull('dob');

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        $customers = $query->get();
        $events = [];

        foreach ($customers as $customer) {
            $aoCodeValue = $customer->user->code ?? $customer->user->name ?? '-';
            if ($customer->dob) {
                $events[] = [
                    'id' => 'dob-' . $customer->id,
                    'type' => 'dob',
                    'date' => $customer->dob,
                    'month_day' => Carbon::parse($customer->dob)->format('m-d'),
                    'name' => $customer->name,
                    'label' => 'Ulang Tahun - ' . $customer->name,
                    'ao_code' => $aoCodeValue,
                    'customer_id' => $customer->id,
                ];
            }
            if ($customer->spouse_dob) {
                $events[] = [
                    'id' => 'dob-spouse-' . $customer->id,
                    'type' => 'dob',
                    'date' => $customer->spouse_dob,
                    'month_day' => Carbon::parse($customer->spouse_dob)->format('m-d'),
                    'name' => $customer->spouse_name ?? 'Pasangan ' . $customer->name,
                    'label' => 'Ulang Tahun Pasangan - ' . ($customer->spouse_name ?? $customer->name),
                    'ao_code' => $aoCodeValue,
                    'customer_id' => $customer->id,
                ];
            }
        }

        return $events;
    }

    private function getVisitEvents(bool $isAO, $user, ?string $aoCode = null): array
    {
        $query = CustomerVisit::with(['customer:id,name', 'user:id,name,code'])
            ->select('id', 'customer_id', 'user_id', 'created_at', 'kolektibilitas', 'ketemu_dengan');

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        $visits = $query->get();
        $events = [];

        foreach ($visits as $visit) {
            $events[] = [
                'id' => 'visit-' . $visit->id,
                'type' => 'visit',
                'date' => $visit->created_at->format('Y-m-d'),
                'name' => $visit->customer->name ?? '-',
                'label' => 'Kunjungan - ' . ($visit->customer->name ?? '-'),
                'kolektibilitas' => $visit->kolektibilitas,
                'ao_code' => $visit->user->code ?? $visit->user->name ?? '-',
                'visit_id' => $visit->id,
            ];
        }

        return $events;
    }

    private function getJanjiBayarEvents(bool $isAO, $user, ?string $aoCode = null): array
    {
        $query = CustomerVisit::with(['customer:id,name', 'user:id,name,code'])
            ->select('id', 'customer_id', 'user_id', 'tanggal_janji_bayar', 'jumlah_bayar', 'jumlah_pembayaran', 'janji_bayar_fulfilled', 'created_at')
            ->whereNotNull('tanggal_janji_bayar')
            ->where('janji_bayar_fulfilled', false)
            ->where('janji_bayar_tidak_bayar', false);

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        $janjiBayarVisits = $query->get();
        $events = [];

        foreach ($janjiBayarVisits as $jb) {
            $events[] = [
                'id' => 'janji-' . $jb->id,
                'type' => 'janji_bayar',
                'date' => $jb->tanggal_janji_bayar,
                'name' => $jb->customer->name ?? '-',
                'label' => 'Janji Bayar - ' . ($jb->customer->name ?? '-'),
                'jumlah' => $jb->jumlah_pembayaran ?? $jb->jumlah_bayar,
                'ao_code' => $jb->user->code ?? $jb->user->name ?? '-',
                'visit_id' => $jb->id,
            ];
        }

        return $events;
    }

    private function getWarningLetterEvents(bool $isAO, $user, ?string $aoCode = null): array
    {
        $query = WarningLetter::with(['customer:id,name', 'user:id,name,code'])
            ->select('id', 'customer_id', 'user_id', 'letter_date', 'type')
            ->whereIn('type', ['sp1', 'sp2']);

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        $letters = $query->get();
        $events = [];

        foreach ($letters as $letter) {
            $followUpDate = $letter->letter_date->addDays(21);
            $typeLabel = $letter->type === 'sp1' ? 'SP-1' : 'SP-2';
            
            $events[] = [
                'id' => 'sp-' . $letter->id,
                'type' => 'sp',
                'date' => $followUpDate->format('Y-m-d'),
                'name' => $letter->customer->name ?? '-',
                'label' => 'Follow up ' . $typeLabel . ' - ' . ($letter->customer->name ?? '-'),
                'ao_code' => $letter->user->code ?? $letter->user->name ?? '-',
                'letter_id' => $letter->id,
                'letter_type' => $letter->type,
            ];
        }

        return $events;
    }

    private function getPaydayEvents(bool $isAO, $user, ?string $aoCode = null): array
    {
        $query = CreditDisbursement::with(['user:id,name,code', 'payments'])
            ->whereIn('status', ['aktif', 'Aktif', 'active', 'Active']);

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        $disbursements = $query->get();
        $customerNames = $disbursements->pluck('customer_name')
            ->filter()
            ->map(fn ($name) => mb_strtolower(trim($name)))
            ->unique()
            ->values();

        $phonesByName = $customerNames->isNotEmpty()
            ? Customer::whereNotNull('phone_number')
                ->where('phone_number', '!=', '')
                ->whereIn(DB::raw('LOWER(TRIM(name))'), $customerNames->all())
                ->get(['name', 'phone_number'])
                ->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->name)) => $c->phone_number])
            : collect();

        $events = [];

        foreach ($disbursements as $d) {
            $payDay = $d->disbursement_date->day;
            $paymentsByPeriod = $d->payments->keyBy(fn ($p) => $p->period_year . '-' . $p->period_month);
            $phoneNumber = $phonesByName->get(mb_strtolower(trim((string) $d->customer_name)));

            // Generate payday events for 12 months around current date
            for ($i = -1; $i <= 12; $i++) {
                $month = Carbon::now()->addMonths($i);
                $periodKey = $month->year . '-' . $month->month;
                $payment = $paymentsByPeriod->get($periodKey);

                if ($payment && $payment->status === 'paid') {
                    continue;
                }

                $isRescheduled = $payment && $payment->status === 'rescheduled' && $payment->promised_date;
                $paydayDate = $isRescheduled
                    ? Carbon::parse($payment->promised_date)
                    : $month->copy()->day(min($payDay, $month->daysInMonth));

                $events[] = [
                    'id' => 'payday-' . $d->id . '-' . $month->format('Y-m'),
                    'type' => 'payday',
                    'date' => $paydayDate->format('Y-m-d'),
                    'name' => $d->customer_name,
                    'label' => ($isRescheduled ? 'Janji Bayar (Jadwal) - ' : 'Jadwal Bayar - ') . $d->customer_name,
                    'angsuran' => ($isRescheduled && $payment->paid_amount !== null) ? $payment->paid_amount : $d->angsuran,
                    'ao_code' => $d->user->code ?? $d->user->name ?? '-',
                    'nomor_spk' => $d->nomor_spk,
                    'phone_number' => $phoneNumber,
                    'credit_disbursement_id' => $d->id,
                    'period_year' => $month->year,
                    'period_month' => $month->month,
                    'rescheduled' => $isRescheduled,
                ];
            }
        }

        return $events;
    }

    private function filterThisMonthEvents($allEvents, Carbon $today)
    {
        $currentMonth = $today->format('m');

        return $allEvents->filter(function ($event) use ($today, $currentMonth) {
            if ($event['type'] === 'dob') {
                return Carbon::parse($event['date'])->format('m') === $currentMonth;
            }
            $eventDate = Carbon::parse($event['date']);
            return $eventDate->month === $today->month && $eventDate->year === $today->year;
        })->sortBy(function ($event) {
            return Carbon::parse($event['date'])->format('d');
        })->values();
    }

    private function filterNext7DayEvents($allEvents, Carbon $today)
    {
        $next7 = $today->copy()->addDays(7);

        return $allEvents->filter(function ($event) use ($today, $next7) {
            if ($event['type'] === 'dob') {
                $dobThisYear = Carbon::parse($event['date'])->setYear($today->year);
                return $dobThisYear->between($today, $next7);
            }
            $eventDate = Carbon::parse($event['date']);
            return $eventDate->between($today, $next7);
        })->sort(function ($a, $b) use ($today) {
            $dateA = $a['type'] === 'dob' ? Carbon::parse($a['date'])->setYear($today->year)->format('Y-m-d') : $a['date'];
            $dateB = $b['type'] === 'dob' ? Carbon::parse($b['date'])->setYear($today->year)->format('Y-m-d') : $b['date'];
            
            if ($dateA != $dateB) {
                return strcmp($dateA, $dateB);
            }
            
            $priority = [
                'janji_bayar' => 1,
                'payday' => 2,
                'sp' => 3,
                'visit' => 4,
                'dob' => 5
            ];
            
            $pA = $priority[$a['type']] ?? 9;
            $pB = $priority[$b['type']] ?? 9;
            
            return $pA <=> $pB;
        })->values();
    }

    private function getRecapVisits(bool $isAO, $user, Carbon $today, ?string $aoCode = null)
    {
        $query = CustomerVisit::with(['customer:id,name', 'user:id,name,code'])
            ->whereMonth('created_at', $today->month)
            ->whereYear('created_at', $today->year);

        $this->applyAoFilter($query, $isAO, $user, $aoCode);

        return $query->orderBy('created_at', 'asc')->get();
    }

    public function togglePromise(CustomerVisit $customerVisit)
    {
        // Handle "Tidak Bayar" action
        if (request()->has('tidak_bayar') && request()->tidak_bayar) {
            $customerVisit->update([
                'janji_bayar_tidak_bayar' => true,
                'janji_bayar_tidak_bayar_reason' => request()->tidak_bayar_reason,
                'janji_bayar_tidak_bayar_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'tidak_bayar' => true,
                'message' => 'Janji bayar ditandai tidak bayar.',
            ]);
        }

        // If a new date is provided, it's a reschedule, not a fulfillment
        if (request()->has('tanggal_janji_baru') && request()->tanggal_janji_baru) {
            $customerVisit->update([
                'tanggal_janji_bayar' => request()->tanggal_janji_baru,
                'jumlah_pembayaran' => request()->has('jumlah_pembayaran') ? request()->jumlah_pembayaran : $customerVisit->jumlah_pembayaran,
                'janji_bayar_fulfilled' => false,
                'janji_bayar_fulfilled_at' => null,
                'jumlah_bayar_fulfilled' => null,
            ]);

            return response()->json([
                'success' => true,
                'rescheduled' => true,
                'message' => 'Janji bayar berhasil dijadwalkan ulang.',
            ]);
        }

        $fulfilled = !$customerVisit->janji_bayar_fulfilled;

        $updateData = [
            'janji_bayar_fulfilled' => $fulfilled,
            'janji_bayar_fulfilled_at' => $fulfilled ? now() : null,
        ];

        // Save jumlah_bayar_fulfilled if provided during fulfillment
        if ($fulfilled && request()->has('jumlah_pembayaran')) {
            $updateData['jumlah_bayar_fulfilled'] = request()->jumlah_pembayaran;
        } else {
            $updateData['jumlah_bayar_fulfilled'] = null;
        }

        $customerVisit->update($updateData);

        return response()->json([
            'success' => true,
            'fulfilled' => $fulfilled,
            'message' => $fulfilled ? 'Janji bayar ditandai lunas.' : 'Janji bayar dibatalkan.',
        ]);
    }

    public function paydayAction(CreditDisbursement $creditDisbursement)
    {
        $user = auth()->user();
        if (!$user || !$user->can('view all data')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah jadwal bayar.',
            ], 403);
        }

        $validated = request()->validate([
            'action' => 'required|in:paid_month,lunas,reschedule',
            'period_year' => 'required_unless:action,lunas|integer|min:2000|max:2100',
            'period_month' => 'required_unless:action,lunas|integer|min:1|max:12',
            'promised_date' => 'required_if:action,reschedule|nullable|date',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        if ($validated['action'] === 'lunas') {
            $creditDisbursement->update(['status' => 'lunas']);

            return response()->json([
                'success' => true,
                'action' => 'lunas',
                'message' => 'Kredit ditandai lunas dan dihapus dari jadwal bayar.',
            ]);
        }

        if ($validated['action'] === 'paid_month') {
            CreditDisbursementPayment::updateOrCreate(
                [
                    'credit_disbursement_id' => $creditDisbursement->id,
                    'period_year' => $validated['period_year'],
                    'period_month' => $validated['period_month'],
                ],
                [
                    'status' => 'paid',
                    'promised_date' => null,
                    'paid_amount' => $validated['paid_amount'] ?? $creditDisbursement->angsuran,
                    'paid_at' => now(),
                    'updated_by' => $user->id,
                ]
            );

            return response()->json([
                'success' => true,
                'action' => 'paid_month',
                'message' => 'Angsuran bulan ini ditandai sudah bayar.',
            ]);
        }

        CreditDisbursementPayment::updateOrCreate(
            [
                'credit_disbursement_id' => $creditDisbursement->id,
                'period_year' => $validated['period_year'],
                'period_month' => $validated['period_month'],
            ],
            [
                'status' => 'rescheduled',
                'promised_date' => $validated['promised_date'],
                'paid_amount' => $validated['paid_amount'] ?? $creditDisbursement->angsuran,
                'paid_at' => null,
                'updated_by' => $user->id,
            ]
        );

        return response()->json([
            'success' => true,
            'action' => 'reschedule',
            'message' => 'Jadwal janji bayar berhasil diperbarui.',
        ]);
    }

    public function recap()
    {
        $user = auth()->user();
        $isAO = !$user->can('view all data');
        $selectedAoCode = !$isAO ? trim((string) request('ao_code', '')) : '';
        $selectedAoCode = $selectedAoCode !== '' ? $selectedAoCode : null;

        $month = request('month', now()->month);
        $year = request('year', now()->year);

        $query = CustomerVisit::with(['customer:id,name', 'user:id,name,code'])
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        $this->applyAoFilter($query, $isAO, $user, $selectedAoCode);

        $visits = $query->orderBy('created_at', 'asc')->get();

        // Group by user, then by date
        $recapData = $visits->groupBy(function ($visit) {
            return $visit->user_id;
        })->map(function ($userVisits) {
            $user = $userVisits->first()->user;
            return [
                'user' => $user,
                'dates' => $userVisits->groupBy(function ($visit) {
                    return $visit->created_at->format('Y-m-d');
                })->map(function ($dateVisits) {
                    return $dateVisits->map(function ($visit) {
                        return [
                            'id' => $visit->id,
                            'customer_name' => $visit->customer->name ?? '-',
                            'kolektibilitas' => $visit->kolektibilitas,
                            'ketemu_dengan' => $visit->ketemu_dengan,
                            'hasil_penagihan' => $visit->hasil_penagihan,
                            'jumlah_bayar' => $visit->jumlah_bayar,
                            'tanggal_janji_bayar' => $visit->tanggal_janji_bayar,
                            'jumlah_pembayaran' => $visit->jumlah_pembayaran,
                            'janji_bayar_fulfilled' => $visit->janji_bayar_fulfilled,
                            'janji_bayar_fulfilled_at' => $visit->janji_bayar_fulfilled_at,
                            'jumlah_bayar_fulfilled' => $visit->jumlah_bayar_fulfilled,
                            'time' => $visit->created_at->format('H:i'),
                        ];
                    });
                }),
            ];
        });

        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');

        return view('calendar.recap', [
            'recapData' => $recapData,
            'month' => $month,
            'year' => $year,
            'monthName' => $monthName,
            'isAO' => $isAO,
        ]);
    }
}
