<?php

namespace App\Services\Evaluations;

use App\Services\SlikCalculatorService;
use Carbon\Carbon;

class SlikJsonImportService
{
    public function __construct(
        protected SlikCalculatorService $calculator
    ) {}

    /**
     * Parse raw SLIK JSON/TXT content and extract active loans.
     *
     * Rules applied:
     * 1. In-memory parsing only, nothing written to disk.
     * 2. Ignore if bakiDebet is 0 or less.
     * 3. Field mappings:
     *    - Nama Bank: ljkKet / ljk
     *    - Plafon Awal: plafonAwal / plafon
     *    - Baki Debet: bakiDebet
     *    - Kolektibilitas: kualitas / kualitasKet
     *    - Suku Bunga: sukuBungaImbalan
     *    - Metode Bunga: jenisSukuBungaImbalanKet
     *    - Tgl Realisasi: tanggalMulai (YYYYMMDD)
     *    - Tgl Jatuh Tempo: tanggalJatuhTempo (YYYYMMDD)
     *    - Jangka Waktu: difference in months between tanggalJatuhTempo and tanggalMulai
     * 4. Option for jenisSukuBungaImbalanKet: "Margin", "Suku Bunga Fixed" -> Flat
     * 5. Default metode bunga is Flat if no option is suitable
     */
    public function parseJson(string $rawContent): array
    {
        $clean = trim($rawContent);
        // Remove UTF-8 BOM if present
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean);

        if (empty($clean)) {
            return [
                'success' => false,
                'error' => 'File atau teks kosong. Silakan unggah atau tempel file SLIK.',
                'total_facilities' => 0,
                'ignored_zero_baki_debet' => 0,
                'active_loans' => [],
            ];
        }

        $data = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            return [
                'success' => false,
                'error' => 'Format file tidak valid. Pastikan file berformat JSON SLIK / iDeb yang valid: ' . json_last_error_msg(),
                'total_facilities' => 0,
                'ignored_zero_baki_debet' => 0,
                'active_loans' => [],
            ];
        }

        $facilities = $this->extractFacilities($data);

        if (empty($facilities)) {
            return [
                'success' => false,
                'error' => 'Tidak ditemukan data fasilitas kredit / pembiayaan dalam file SLIK ini.',
                'total_facilities' => 0,
                'ignored_zero_baki_debet' => 0,
                'active_loans' => [],
            ];
        }

        $activeLoans = [];
        $ignoredZeroCount = 0;

        foreach ($facilities as $item) {
            if (!is_array($item)) {
                continue;
            }

            // Rule 2: Ignore if bakiDebet is 0 or less
            $rawBaki = (string) ($item['bakiDebet'] ?? '0');
            $bakiDebet = (float) str_replace(['.', ','], '', $rawBaki);

            if ($bakiDebet <= 0) {
                $ignoredZeroCount++;
                continue;
            }

            // Rule 3: Nama Bank / Lembaga
            $bankName = trim((string) ($item['ljkKet'] ?? $item['ljk'] ?? ''));
            if ($bankName === '') {
                $bankName = 'Bank / Lembaga Lain';
            }

            // Rule 3: Plafon Awal
            $rawPlafon = (string) ($item['plafonAwal'] ?? $item['plafon'] ?? 0);
            $originalAmount = (float) str_replace(['.', ','], '', $rawPlafon);

            // Outstanding balance
            $outstandingBalance = $bakiDebet;

            // Rule 3: Kolektibilitas
            $kolektibilitas = $this->parseCollectibility(
                (string) ($item['kualitas'] ?? ''),
                (string) ($item['kualitasKet'] ?? '')
            );

            // Rule 3: Suku Bunga
            $rawRate = (string) ($item['sukuBungaImbalan'] ?? 0);
            $interestRate = (float) str_replace(',', '.', $rawRate);

            // Rules 4 & 5: Metode Bunga
            $interestMethod = $this->parseInterestMethod(
                (string) ($item['jenisSukuBungaImbalanKet'] ?? '')
            );

            // Rule 3: Tgl Realisasi & Jatuh Tempo
            $realizationDate = $this->parseDate((string) ($item['tanggalMulai'] ?? $item['tanggalAkadAwal'] ?? ''));
            $maturityDate = $this->parseDate((string) ($item['tanggalJatuhTempo'] ?? $item['tanggalAkadAkhir'] ?? ''));

            // Rule 3: Jangka Waktu from difference between jatuh tempo and realisasi
            $termMonths = 0;
            if ($realizationDate && $maturityDate) {
                $termMonths = $this->calculator->calculateTenorMonths($realizationDate, $maturityDate) ?? 0;
            }

            // Calculate installment automatically
            $installment = 0.0;
            if ($originalAmount > 0 && $termMonths > 0) {
                $installment = $this->calculator->calculateInstallment(
                    $originalAmount,
                    $outstandingBalance,
                    $interestRate,
                    $termMonths,
                    $interestMethod
                );
            }

            $activeLoans[] = [
                'bank_name' => $bankName,
                'original_amount' => $originalAmount,
                'outstanding_balance' => $outstandingBalance,
                'collectibility' => $kolektibilitas,
                'interest_rate' => $interestRate,
                'interest_method' => $interestMethod,
                'realization_date' => $realizationDate,
                'maturity_date' => $maturityDate,
                'term_months' => $termMonths,
                'installment_amount' => $installment,
                'is_verified' => true,
            ];
        }

        return [
            'success' => true,
            'total_facilities' => count($facilities),
            'ignored_zero_baki_debet' => $ignoredZeroCount,
            'active_loans' => $activeLoans,
        ];
    }

    /**
     * Extract facility items from various possible JSON structures.
     */
    protected function extractFacilities(array $data): array
    {
        // 1. Standard iDeb structure: individual.fasilitas.kreditPembiayan
        if (!empty($data['individual']['fasilitas']['kreditPembiayan']) && is_array($data['individual']['fasilitas']['kreditPembiayan'])) {
            return $data['individual']['fasilitas']['kreditPembiayan'];
        }

        // 2. Alternative spelling: kreditPembiayaan
        if (!empty($data['individual']['fasilitas']['kreditPembiayaan']) && is_array($data['individual']['fasilitas']['kreditPembiayaan'])) {
            return $data['individual']['fasilitas']['kreditPembiayaan'];
        }

        // 3. Direct fasilitas node
        if (!empty($data['fasilitas']['kreditPembiayan']) && is_array($data['fasilitas']['kreditPembiayan'])) {
            return $data['fasilitas']['kreditPembiayan'];
        }
        if (!empty($data['fasilitas']['kreditPembiayaan']) && is_array($data['fasilitas']['kreditPembiayaan'])) {
            return $data['fasilitas']['kreditPembiayaan'];
        }

        // 4. Direct kreditPembiayan / kreditPembiayaan root
        if (!empty($data['kreditPembiayan']) && is_array($data['kreditPembiayan'])) {
            return $data['kreditPembiayan'];
        }
        if (!empty($data['kreditPembiayaan']) && is_array($data['kreditPembiayaan'])) {
            return $data['kreditPembiayaan'];
        }

        // 5. If data is directly an indexed array of facilities
        if (array_is_list($data) && !empty($data) && is_array($data[0]) && (isset($data[0]['bakiDebet']) || isset($data[0]['ljkKet']))) {
            return $data;
        }

        // 6. Fallback recursive search
        return $this->searchFacilitiesRecursively($data);
    }

    protected function searchFacilitiesRecursively(array $arr): array
    {
        foreach ($arr as $key => $value) {
            if (is_array($value)) {
                if (array_is_list($value) && !empty($value) && is_array($value[0])) {
                    if (isset($value[0]['bakiDebet']) || isset($value[0]['ljkKet']) || isset($value[0]['plafonAwal'])) {
                        return $value;
                    }
                }
                $found = $this->searchFacilitiesRecursively($value);
                if (!empty($found)) {
                    return $found;
                }
            }
        }
        return [];
    }

    /**
     * Parse collectibility into system values: Lancar, DPK, Kurang Lancar, Diragukan, Macet.
     */
    public function parseCollectibility(string $kualitas, string $kualitasKet = ''): string
    {
        $k = trim($kualitas);
        $ket = strtolower(trim($kualitasKet));

        if ($k === '1' || (str_contains($ket, 'lancar') && !str_contains($ket, 'kurang'))) {
            return 'Lancar';
        }
        if ($k === '2' || str_contains($ket, 'dpk') || str_contains($ket, 'perhatian khusus')) {
            return 'DPK';
        }
        if ($k === '3' || str_contains($ket, 'kurang lancar')) {
            return 'Kurang Lancar';
        }
        if ($k === '4' || str_contains($ket, 'diragukan')) {
            return 'Diragukan';
        }
        if ($k === '5' || str_contains($ket, 'macet')) {
            return 'Macet';
        }

        return 'Lancar';
    }

    /**
     * Rules 4 & 5:
     * - option for jenis suku bunga imbalan from json is "Margin", "Suku Bunga Fixed" -> Flat
     * - if no option is suitable with jenis sukubunga imbalan, make default Flat
     */
    public function parseInterestMethod(?string $methodKet): string
    {
        if (empty($methodKet)) {
            return 'Flat';
        }

        $m = strtolower(trim($methodKet));

        if (str_contains($m, 'anuitas')) {
            return 'Anuitas';
        }
        if (str_contains($m, 'efektif') || str_contains($m, 'floating')) {
            return 'Efektif';
        }
        if (str_contains($m, 'margin') || str_contains($m, 'fixed') || str_contains($m, 'flat')) {
            return 'Flat';
        }

        return 'Flat';
    }

    /**
     * Parse dates in YYYYMMDD or standard format into Y-m-d.
     */
    public function parseDate(?string $dateStr): ?string
    {
        if (empty($dateStr)) {
            return null;
        }

        $clean = trim((string) $dateStr);

        // Standard 8 digits: YYYYMMDD (e.g. 20220708)
        if (strlen($clean) === 8 && ctype_digit($clean)) {
            $y = (int) substr($clean, 0, 4);
            $m = (int) substr($clean, 4, 2);
            $d = (int) substr($clean, 6, 2);

            if (checkdate($m, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $m, $d);
            }
        }

        try {
            return Carbon::parse($clean)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
