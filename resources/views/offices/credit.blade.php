@extends('layouts.dashboard')

@section('breadcrumb-items')
    <li class="inline-flex items-center">
        <a href="{{ route('offices.index') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            Monitoring Kantor
        </a>
    </li>
    <li class="inline-flex items-center">
        <a href="{{ route('offices.show', $office) }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            {{ $office->name }}
        </a>
    </li>
    <li class="inline-flex items-center">
        <div class="flex items-center">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Kredit</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 class="text-2xl font-bold text-gray-900 uppercase">MONITORING KREDIT BULANAN — {{ $office->name }}</h1>
                    @if ($office->type === 'Kantor Cabang')
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Kantor Cabang</span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Kantor Kas</span>
                    @endif
                </div>
                <p class="text-sm text-gray-600">{{ $office->address }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('offices.show', $office) }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    @if ($aos->isEmpty())
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-6 text-center">
            <p class="font-semibold">Belum ada Account Officer (AO) untuk kantor ini.</p>
            <p class="text-sm mt-1">Pastikan user dengan role <strong>AO</strong> memiliki <code>office_branch</code> yang sama dengan <strong>{{ $office->name }}</strong>.</p>
        </div>
    @else
        <!-- Filter Rentang Bulan & Download -->
        <div class="bg-white/70 backdrop-blur-md rounded-xl border border-white/60 shadow-md p-4 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-gray-900 uppercase">Grafik Interaktif Perkembangan Kredit</h2>
                <p class="text-xs text-gray-500 mt-0.5">Geser grafik ke samping jika rentang bulan panjang, dan <strong>klik titik koordinat</strong> untuk melihat analisis pertumbuhan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('offices.credit', $office) }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5">
                        <label for="from_month" class="text-xs font-semibold text-gray-700">Dari:</label>
                        <input type="month" id="from_month" name="from_month" value="{{ $fromMonth }}"
                            class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label for="to_month" class="text-xs font-semibold text-gray-700">Sampai:</label>
                        <input type="month" id="to_month" name="to_month" value="{{ $toMonth }}"
                            class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <button type="submit"
                        class="px-3.5 py-1.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">
                        Terapkan
                    </button>
                </form>
                <div class="relative">
                    <button id="downloadReportBtn" data-dropdown-toggle="downloadReportMenu" type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-lg shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Download
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div id="downloadReportMenu"
                        class="hidden z-30 w-40 bg-white rounded-lg shadow-lg border border-gray-200 divide-y divide-gray-100">
                        <ul class="py-1 text-sm text-gray-700">
                            <li>
                                <a href="{{ route('offices.credit.pdf', ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
                                    class="flex items-center gap-2 px-4 py-2 hover:bg-red-50 hover:text-red-700 font-medium">
                                    <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                    PDF (.pdf)
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('offices.credit.xls', ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
                                    class="flex items-center gap-2 px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 font-medium">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                    Excel (.xls)
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @php
            $minCanvasWidth = max(860, count($periods) * 105);
            $chartCards = [
                [
                    'id' => 'chartCustomerCount',
                    'field' => 'customer_count',
                    'title' => 'Grafik Jumlah Debitur',
                    'subtitle' => 'Perkembangan jumlah nasabah kredit aktif masing-masing Account Officer per bulan.',
                    'yAxisLabel' => 'Jumlah Debitur (Nasabah)',
                    'badgeBg' => 'bg-blue-50 text-blue-700 border-blue-200',
                ],
                [
                    'id' => 'chartBakidebet',
                    'field' => 'bakidebet',
                    'title' => 'Grafik Baki Debet (Rp)',
                    'subtitle' => 'Perkembangan total baki debet (outstanding kredit) masing-masing Account Officer per bulan.',
                    'yAxisLabel' => 'Nominal Baki Debet (Rupiah)',
                    'badgeBg' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                ],
                [
                    'id' => 'chartNpl',
                    'field' => 'npl_amount',
                    'title' => 'Grafik Nominal NPL (Rp)',
                    'subtitle' => 'Perkembangan nominal kredit bermasalah (Non-Performing Loan) masing-masing Account Officer per bulan.',
                    'yAxisLabel' => 'Nominal NPL (Rupiah)',
                    'badgeBg' => 'bg-rose-50 text-rose-700 border-rose-200',
                ],
            ];
        @endphp

        <!-- Large Scrollable Interactive Chart Cards -->
        <div class="space-y-8">
            @foreach ($chartCards as $card)
                <div class="bg-white rounded-2xl border border-gray-200 shadow-lg overflow-hidden">
                    <!-- Card Header -->
                    <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">{{ $card['title'] }}</h3>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $card['subtitle'] }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-md border font-semibold {{ $card['badgeBg'] }}">
                                Sumbu Y: {{ $card['yAxisLabel'] }}
                            </span>
                            <span class="px-2.5 py-1 rounded-md border border-gray-200 bg-white text-gray-700 font-semibold">
                                Sumbu X: Periode Bulan
                            </span>
                        </div>
                    </div>

                    <!-- Scrollable Chart Area -->
                    <div class="p-6">
                        <div class="overflow-x-auto pb-3 rounded-xl border border-gray-100 bg-slate-50/40 p-4">
                            <div style="min-width: {{ $minCanvasWidth }}px; height: 420px; position: relative;">
                                <canvas id="{{ $card['id'] }}"></canvas>
                            </div>
                        </div>

                        <!-- Coordinate Click Inspector Panel -->
                        <div id="inspector-{{ $card['field'] }}" class="mt-5 rounded-xl border border-blue-100 bg-gradient-to-r from-slate-50 to-blue-50/40 p-5 transition-all">
                            <div class="flex items-center gap-2 text-xs font-semibold text-gray-500">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                                </svg>
                                <span>Klik salah satu titik koordinat pada grafik di atas untuk melihat detail pertumbuhan dibanding bulan sebelumnya.</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const labels = @json($chartLabels ?? []);
            const rawDatasets = @json($chartDatasets ?? []);
            const palette = ['#2563eb', '#d97706', '#059669', '#dc2626', '#7c3aed', '#0891b2'];

            function formatVal(val, isCurrency, unitSuffix = '') {
                if (val === null || val === undefined || Number.isNaN(Number(val))) return '-';
                const num = Number(val);
                if (isCurrency) {
                    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
                }
                return Math.round(num).toLocaleString('id-ID') + (unitSuffix ? ' ' + unitSuffix : '');
            }

            function formatSignedDiff(diff, isCurrency, unitSuffix = '') {
                const sign = diff > 0 ? '+' : (diff < 0 ? '-' : '');
                const absNum = Math.abs(Math.round(diff)).toLocaleString('id-ID');
                if (isCurrency) {
                    return `${sign}Rp ${absNum}`;
                }
                return `${sign}${absNum}${unitSuffix ? ' ' + unitSuffix : ''}`;
            }

            function computeGrowthMeta(diff, prevVal, invertGoodBad, metricType) {
                if (diff === null) {
                    return {
                        badgeText: 'Bulan Awal / Tidak Ada Data Bulan Sebelumnya',
                        badgeClass: 'bg-gray-200 text-gray-700',
                        summaryText: 'Titik ini tidak memiliki data bulan sebelumnya untuk dibandingkan.',
                        pctText: '-',
                    };
                }

                const pct = prevVal > 0 ? ((diff / prevVal) * 100).toFixed(2) + '%' : (diff > 0 ? '+100%' : '0.00%');
                const signedPct = diff > 0 && !pct.startsWith('+') ? `+${pct}` : pct;

                if (diff === 0) {
                    return {
                        badgeText: 'Tetap / Tidak Ada Pertumbuhan (0%)',
                        badgeClass: 'bg-blue-100 text-blue-800 border border-blue-200',
                        summaryText: 'Nilai bulan ini sama persis (stabil) dibandingkan bulan sebelumnya.',
                        pctText: '0.00%',
                    };
                }

                if (!invertGoodBad) {
                    if (diff > 0) {
                        return {
                            badgeText: `Bertumbuh / Meningkat (${signedPct})`,
                            badgeClass: 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                            summaryText: metricType === 'customer_count'
                                ? 'Terjadi pertumbuhan jumlah debitur dibandingkan bulan sebelumnya.'
                                : 'Terjadi pertumbuhan baki debet dibandingkan bulan sebelumnya.',
                            pctText: signedPct,
                        };
                    } else {
                        return {
                            badgeText: `Menurun / Berkurang (${signedPct})`,
                            badgeClass: 'bg-rose-100 text-rose-800 border border-rose-300',
                            summaryText: metricType === 'customer_count'
                                ? 'Jumlah debitur berkurang dibandingkan bulan sebelumnya.'
                                : 'Baki debet menurun dibandingkan bulan sebelumnya.',
                            pctText: signedPct,
                        };
                    }
                } else {
                    // For NPL: increase is bad (red), decrease is good (green)
                    if (diff > 0) {
                        return {
                            badgeText: `NPL Naik / Meningkat (${signedPct})`,
                            badgeClass: 'bg-rose-100 text-rose-800 border border-rose-300',
                            summaryText: 'Nominal NPL mengalami kenaikan dibanding bulan sebelumnya (perlu perhatian).',
                            pctText: signedPct,
                        };
                    } else {
                        return {
                            badgeText: `NPL Turun / Membaik (${signedPct})`,
                            badgeClass: 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                            summaryText: 'Nominal NPL berhasil diturunkan dibanding bulan sebelumnya (kualitas kredit membaik).',
                            pctText: signedPct,
                        };
                    }
                }
            }

            function renderInspector(field, dsIndex, pointIndex, config) {
                const container = document.getElementById(`inspector-${field}`);
                if (!container || !rawDatasets[dsIndex]) return;

                const ds = rawDatasets[dsIndex];
                const aoColor = palette[dsIndex % palette.length];
                const monthLabel = labels[pointIndex] || '-';
                const currVal = ds[field][pointIndex];

                if (currVal === null || currVal === undefined) {
                    container.innerHTML = `
                        <div class="text-sm text-gray-600">
                            Data <strong>${ds.name}</strong> pada periode <strong>${monthLabel}</strong> belum diisi.
                        </div>
                    `;
                    return;
                }

                const hasPrevMonth = pointIndex > 0;
                const prevLabel = hasPrevMonth ? labels[pointIndex - 1] : null;
                const prevVal = hasPrevMonth ? ds[field][pointIndex - 1] : null;
                const hasValidPrev = hasPrevMonth && prevVal !== null && prevVal !== undefined;
                const momDiff = hasValidPrev ? (Number(currVal) - Number(prevVal)) : null;

                const growth = computeGrowthMeta(momDiff, hasValidPrev ? Number(prevVal) : 0, config.invertGoodBad, field);

                // Baseline (first month in selected range) comparison
                const baseLabel = labels[0] || '-';
                const baseVal = ds[field][0];
                const hasBase = pointIndex > 0 && baseVal !== null && baseVal !== undefined;
                const baseDiff = hasBase ? (Number(currVal) - Number(baseVal)) : null;

                // Comparison across all AOs in that same month
                const siblingRows = rawDatasets.map((otherDs, idx) => {
                    const v = otherDs[field][pointIndex];
                    const c = palette[idx % palette.length];
                    const isSelected = idx === dsIndex;
                    return `
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs ${isSelected ? 'bg-white shadow-sm border border-gray-300 font-bold text-gray-900' : 'bg-white/60 border border-gray-200 text-gray-600'}">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: ${c}"></span>
                            <span>${otherDs.name}:</span>
                            <span class="font-mono">${formatVal(v, config.isCurrency, config.unitSuffix)}</span>
                        </span>
                    `;
                }).join('');

                container.innerHTML = `
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 mb-4 border-b border-blue-100">
                        <div class="flex items-center gap-3">
                            <span class="w-3.5 h-3.5 rounded-full flex-shrink-0" style="background-color: ${aoColor}"></span>
                            <div>
                                <div class="text-xs uppercase tracking-wider font-bold text-gray-500">Detail Koordinat Terpilih</div>
                                <h4 class="text-base font-bold text-gray-900">${ds.name} — <span class="text-blue-700">${monthLabel}</span></h4>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold ${growth.badgeClass}">
                            ${growth.badgeText}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                        <div class="bg-white rounded-xl p-3.5 border border-gray-200 shadow-sm">
                            <div class="text-[11px] font-semibold text-gray-500 uppercase">Nilai Bulan Ini (${monthLabel})</div>
                            <div class="text-lg font-bold text-gray-900 font-mono mt-1">${formatVal(currVal, config.isCurrency, config.unitSuffix)}</div>
                        </div>

                        <div class="bg-white rounded-xl p-3.5 border border-gray-200 shadow-sm">
                            <div class="text-[11px] font-semibold text-gray-500 uppercase">Bulan Sebelumnya ${prevLabel ? '(' + prevLabel + ')' : ''}</div>
                            <div class="text-lg font-bold text-gray-700 font-mono mt-1">${hasValidPrev ? formatVal(prevVal, config.isCurrency, config.unitSuffix) : 'Tidak ada data'}</div>
                        </div>

                        <div class="bg-white rounded-xl p-3.5 border border-gray-200 shadow-sm">
                            <div class="text-[11px] font-semibold text-gray-500 uppercase">Selisih vs Bulan Lalu</div>
                            <div class="text-lg font-bold font-mono mt-1 ${momDiff === null ? 'text-gray-400' : (momDiff === 0 ? 'text-blue-600' : ((momDiff > 0 && !config.invertGoodBad) || (momDiff < 0 && config.invertGoodBad) ? 'text-emerald-600' : 'text-rose-600'))}">
                                ${momDiff !== null ? formatSignedDiff(momDiff, config.isCurrency, config.unitSuffix) : '-'}
                            </div>
                        </div>

                        <div class="bg-white rounded-xl p-3.5 border border-gray-200 shadow-sm">
                            <div class="text-[11px] font-semibold text-gray-500 uppercase">Selisih vs Awal (${baseLabel})</div>
                            <div class="text-lg font-bold font-mono mt-1 ${baseDiff === null ? 'text-gray-400' : (baseDiff === 0 ? 'text-blue-600' : ((baseDiff > 0 && !config.invertGoodBad) || (baseDiff < 0 && config.invertGoodBad) ? 'text-emerald-600' : 'text-rose-600'))}">
                                ${baseDiff !== null ? formatSignedDiff(baseDiff, config.isCurrency, config.unitSuffix) : '-'}
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-gray-600">
                        <p class="font-medium">${growth.summaryText}</p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            ${siblingRows}
                        </div>
                    </div>
                `;
            }

            function buildInteractiveChart(config) {
                const el = document.getElementById(config.canvasId);
                if (!el || typeof Chart === 'undefined') return;

                const chart = new Chart(el, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: rawDatasets.map((ds, i) => ({
                            label: ds.name,
                            data: ds[config.field],
                            borderColor: palette[i % palette.length],
                            backgroundColor: palette[i % palette.length] + '22',
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: palette[i % palette.length],
                            pointBorderWidth: 2.5,
                            pointRadius: 6,
                            pointHoverRadius: 9,
                            pointHitRadius: 16,
                            borderWidth: 3,
                            tension: 0.25,
                            spanGaps: true,
                            fill: false,
                        }))
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { top: 14, right: 24, bottom: 10, left: 10 }
                        },
                        interaction: {
                            mode: 'nearest',
                            intersect: true,
                        },
                        onHover: (event, elements) => {
                            event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                        },
                        onClick: (event, elements) => {
                            let target = elements[0];
                            if (!target) {
                                const nearest = chart.getElementsAtEventForMode(event, 'nearest', { intersect: false }, true);
                                if (nearest.length) target = nearest[0];
                            }
                            if (target) {
                                renderInspector(config.field, target.datasetIndex, target.index, config);
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'start',
                                labels: {
                                    usePointStyle: true,
                                    boxWidth: 10,
                                    padding: 18,
                                    font: { size: 12, weight: 'bold' }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { size: 12, weight: 'bold' },
                                bodyFont: { size: 12 },
                                padding: 12,
                                callbacks: {
                                    label: function (ctx) {
                                        const val = ctx.parsed.y;
                                        const ds = rawDatasets[ctx.datasetIndex];
                                        const prev = ctx.dataIndex > 0 ? ds[config.field][ctx.dataIndex - 1] : null;
                                        let line = ` ${ctx.dataset.label}: ${formatVal(val, config.isCurrency, config.unitSuffix)}`;
                                        if (prev !== null && prev !== undefined) {
                                            const d = Number(val) - Number(prev);
                                            line += ` (${formatSignedDiff(d, config.isCurrency, config.unitSuffix)} vs bln lalu)`;
                                        }
                                        return line;
                                    },
                                    footer: function () {
                                        return 'Klik titik untuk detail analisis pertumbuhan';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Periode Bulan',
                                    color: '#334155',
                                    font: { size: 12, weight: 'bold' },
                                    padding: { top: 10 }
                                },
                                grid: {
                                    color: '#e2e8f0',
                                },
                                ticks: {
                                    color: '#334155',
                                    font: { size: 11, weight: '600' },
                                    maxRotation: 0,
                                    autoSkip: false,
                                }
                            },
                            y: {
                                beginAtZero: false,
                                title: {
                                    display: true,
                                    text: config.yAxisTitle,
                                    color: '#334155',
                                    font: { size: 12, weight: 'bold' },
                                    padding: { bottom: 8 }
                                },
                                grid: {
                                    color: '#e2e8f0',
                                },
                                ticks: {
                                    color: '#334155',
                                    font: { size: 11 },
                                    callback: function (val) {
                                        return config.isCurrency
                                            ? 'Rp ' + Number(val).toLocaleString('id-ID')
                                            : Number(val).toLocaleString('id-ID');
                                    }
                                }
                            }
                        }
                    }
                });

                // Pre-select the latest filled coordinate so the inspector immediately demonstrates growth data
                for (let pIdx = labels.length - 1; pIdx >= 0; pIdx--) {
                    for (let dIdx = 0; dIdx < rawDatasets.length; dIdx++) {
                        if (rawDatasets[dIdx][config.field][pIdx] !== null && rawDatasets[dIdx][config.field][pIdx] !== undefined) {
                            renderInspector(config.field, dIdx, pIdx, config);
                            return;
                        }
                    }
                }
            }

            buildInteractiveChart({
                canvasId: 'chartCustomerCount',
                field: 'customer_count',
                yAxisTitle: 'Jumlah Debitur (Nasabah)',
                isCurrency: false,
                unitSuffix: 'Debitur',
                invertGoodBad: false,
            });

            buildInteractiveChart({
                canvasId: 'chartBakidebet',
                field: 'bakidebet',
                yAxisTitle: 'Nominal Baki Debet (Rupiah)',
                isCurrency: true,
                unitSuffix: '',
                invertGoodBad: false,
            });

            buildInteractiveChart({
                canvasId: 'chartNpl',
                field: 'npl_amount',
                yAxisTitle: 'Nominal NPL (Rupiah)',
                isCurrency: true,
                unitSuffix: '',
                invertGoodBad: true,
            });
        });
    </script>
@endsection
