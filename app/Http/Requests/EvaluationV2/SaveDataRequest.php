<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class SaveDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(?array $customData = null): array
    {
        $data = $customData ?? $this->all();
        if (empty($data)) {
            $data = request()->all();
        }

        $customerStatus = $data['customer_status'] ?? '';
        $isNasabahLama = ($customerStatus === 'Nasabah Lama');

        $entrepreneurStatus = $data['customer_entrepreneurship_status'] ?? '';
        $isEntrepreneur = ($entrepreneurStatus === 'Wirausaha');

        $employmentStatus = $data['customer_employment_status'] ?? '';
        $isEmployee = (!empty($employmentStatus) && $employmentStatus !== 'Bukan Karyawan');

        $loanType = $data['loan_type'] ?? '';
        $isMusiman = ($loanType === 'Pinjaman Musiman');
        $loanScheme = $data['loan_scheme'] ?? '';
        $isInvestasi = ($loanScheme === 'Investasi');

        $rules = [
            // Identifikasi Customer
            'customer_id' => 'required|exists:customers,id',
            'user_id' => 'required|exists:users,id',
            'customer_type' => 'required|string',
            'customer_status' => 'required|string',
            'office_branch' => 'nullable|string',

            // 1. Permohonan Pinjaman - all input mandatory including Tujuan Penggunaan Pinjaman
            'evaluation_date' => 'required|date',
            'loan_scheme' => 'required|string',
            'loan_type' => 'required|string',
            'loan_amount' => 'required|numeric|min:1',
            'loan_term_months' => 'required|integer|min:1',
            'loan_interest_rate' => 'required|numeric|gt:0',
            'loan_purpose' => 'required|string',
            'seasonal_loan_repayment_source' => $isMusiman ? 'required|string' : 'nullable|string',
            'investment_plan_cost' => $isInvestasi ? 'required|numeric|min:1' : 'nullable|numeric',
            'investment_available_funds' => $isInvestasi ? 'required|numeric|min:0' : 'nullable|numeric',
            'investment_required_funds' => 'nullable|numeric|min:0',

            // 2. Profil & Karakteristik Debitur - jumlah tanggungan default 0 but mandatory
            'customer_dependents' => 'required|integer|min:0',
            'customer_profile' => 'nullable|string',
            'customer_entrepreneurship_status' => 'required|string',
            'customer_employment_status' => 'required|string',
            'primary_income_source' => 'nullable|string',

            // 3. Sektor Ekonomi and Golongan Debitur - must be mandatory
            'economic_sector' => 'required|string',
            'economic_sector_code' => 'required|string',
            'non_bank_third_party' => 'required|string',
            'non_bank_third_party_code' => 'required|string',

            // Checklists & Guarantors
            'guarantors' => 'nullable|array',
            'guarantors.*.name' => 'required_with:guarantors|string',
            'guarantors.*.relationship' => 'nullable|string',
            'document_checklist' => 'nullable|array',

            // Customer House Address & Location (Optional / Updatable from Stage 1)
            'customer_address' => 'nullable|string',
            'customer_village' => 'nullable|string',
            'customer_district' => 'nullable|string',
            'customer_regency' => 'nullable|string',
            'customer_province' => 'nullable|string',
            'customer_latitude' => 'nullable|numeric',
            'customer_longitude' => 'nullable|numeric',
            'customer_path_distance' => 'nullable|numeric',
        ];

        // 4. Fasilitas Kredit yang pernah diterima (Nasabah Lama)
        if ($isNasabahLama) {
            $rules['previous_loans'] = 'required|array|min:1';
            $rules['previous_loans.*.loan_scheme'] = 'required|string';
            $rules['previous_loans.*.loan_type'] = 'required|string';
            $rules['previous_loans.*.loan_amount'] = 'required|numeric|min:1';
            $rules['previous_loans.*.loan_term_months'] = 'required|integer|min:1';
            $rules['previous_loans.*.loan_interest_rate'] = 'required|numeric|gt:0';
            $rules['previous_loans.*.loan_purpose'] = 'required|string';
            $rules['previous_loans.*.repayment_record'] = 'required|string';

            $prevLoans = $data['previous_loans'] ?? [];
            if (is_array($prevLoans)) {
                foreach ($prevLoans as $k => $pLoan) {
                    if (($pLoan['loan_type'] ?? '') === 'Pinjaman Musiman') {
                        $rules["previous_loans.{$k}.seasonal_loan_repayment_source"] = 'required|string';
                    } else {
                        $rules["previous_loans.{$k}.seasonal_loan_repayment_source"] = 'nullable|string';
                    }
                }
            }

            $rules['old_loan_amount'] = 'nullable|numeric';
            $rules['old_loan_term_months'] = 'nullable|integer';
            $rules['old_loan_interest_rate'] = 'nullable|numeric';
            $rules['old_loan_type'] = 'nullable|string';
            $rules['old_loan_purpose'] = 'nullable|string';
            $rules['old_seasonal_loan_repayment_source'] = 'nullable|string';
        } else {
            $rules['previous_loans'] = 'nullable|array';
            $rules['old_loan_amount'] = 'nullable|numeric';
            $rules['old_loan_term_months'] = 'nullable|integer';
            $rules['old_loan_interest_rate'] = 'nullable|numeric';
            $rules['old_loan_type'] = 'nullable|string';
            $rules['old_loan_purpose'] = 'nullable|string';
            $rules['old_seasonal_loan_repayment_source'] = 'nullable|string';
        }

        // Status Kepegawaian opened form mandatory when true, nullable when hidden
        if ($isEmployee) {
            $salaryFreq = $data['customer_company_salary_frequency'] ?? 'Bulanan';

            $rules['customer_company_name'] = 'required|string';
            $rules['customer_company_position'] = 'required|string';
            $rules['customer_company_address'] = 'required|string';
            $rules['customer_company_phone'] = 'required|string';
            $rules['customer_employee_status'] = 'required|string';
            $rules['customer_company_years'] = 'required|string';
            $rules['customer_company_sector'] = 'required|string';
            $rules['customer_company_employee_count'] = 'required|string';
            $rules['customer_company_salary_frequency'] = 'required|string';
            $rules['customer_company_payday'] = ($salaryFreq !== 'Harian') ? 'required|date' : 'nullable|date';
        } else {
            $rules['customer_company_name'] = 'nullable|string';
            $rules['customer_company_position'] = 'nullable|string';
            $rules['customer_company_address'] = 'nullable|string';
            $rules['customer_company_phone'] = 'nullable|string';
            $rules['customer_employee_status'] = 'nullable|string';
            $rules['customer_company_years'] = 'nullable|string';
            $rules['customer_company_sector'] = 'nullable|string';
            $rules['customer_company_employee_count'] = 'nullable|string';
            $rules['customer_company_salary_frequency'] = 'nullable|string';
            $rules['customer_company_payday'] = 'nullable|date';
        }

        // Status Usaha opened form mandatory when true, nullable when hidden
        if ($isEntrepreneur) {
            $legality = $data['customer_entreprenuership_legality'] ?? 'Tidak Berbadan Usaha';

            $rules['customer_entreprenuership_name'] = 'required|string';
            $rules['customer_entreprenuership_type'] = 'required|string';
            $rules['customer_entreprenuership_legality'] = 'required|string';
            $rules['customer_entreprenuership_ownership'] = 'required|string';
            $rules['customer_entreprenuership_year'] = 'required|integer|min:1900|max:' . date('Y');
            $rules['customer_entreprenuership_products'] = 'required|string';
            $rules['customer_entreprenuership_place_status'] = 'required|string';
            $rules['customer_entreprenuership_phone'] = 'required|string';
            $rules['customer_entreprenuership_employee_count'] = 'required|string';
            $rules['customer_entreprenuership_description'] = 'required|string';

            if ($legality === 'Berbadan Usaha') {
                $rules['customer_entreprenuership_tax_id'] = 'required|string';
                $rules['customer_entreprenuership_legality_id'] = 'required|string';
                $rules['customer_entreprenuership_legality_register_id'] = 'required|string';
            } else {
                $rules['customer_entreprenuership_tax_id'] = 'nullable|string';
                $rules['customer_entreprenuership_legality_id'] = 'nullable|string';
                $rules['customer_entreprenuership_legality_register_id'] = 'nullable|string';
            }

            // 5. Lokasi geotagging mandatory when status usaha is true
            $rules['business_latitude'] = 'required|numeric';
            $rules['business_longitude'] = 'required|numeric';
            $rules['business_village'] = 'nullable|string';
            $rules['business_district'] = 'nullable|string';
            $rules['business_regency'] = 'nullable|string';
            $rules['business_province'] = 'nullable|string';
            $rules['path_distance'] = 'nullable|numeric';

            $rules['business_legality_path'] = 'nullable|string';
            $rules['business_detail_1_path'] = 'nullable|string';
            $rules['business_detail_2_path'] = 'nullable|string';
            $rules['business_detail_3_path'] = 'nullable|string';
            $rules['business_location_image_path'] = 'nullable|string';
        } else {
            $rules['customer_entreprenuership_name'] = 'nullable|string';
            $rules['customer_entreprenuership_type'] = 'nullable|string';
            $rules['customer_entreprenuership_legality'] = 'nullable|string';
            $rules['customer_entreprenuership_ownership'] = 'nullable|string';
            $rules['customer_entreprenuership_year'] = 'nullable|integer';
            $rules['customer_entreprenuership_tax_id'] = 'nullable|string';
            $rules['customer_entreprenuership_legality_id'] = 'nullable|string';
            $rules['customer_entreprenuership_legality_register_id'] = 'nullable|string';
            $rules['customer_entreprenuership_description'] = 'nullable|string';
            $rules['customer_entreprenuership_products'] = 'nullable|string';
            $rules['customer_entreprenuership_place_status'] = 'nullable|string';
            $rules['customer_entreprenuership_phone'] = 'nullable|string';
            $rules['customer_entreprenuership_employee_count'] = 'nullable|string';

            // Lokasi geotagging nullable when status usaha is false/hidden
            $rules['business_latitude'] = 'nullable|numeric';
            $rules['business_longitude'] = 'nullable|numeric';
            $rules['business_village'] = 'nullable|string';
            $rules['business_district'] = 'nullable|string';
            $rules['business_regency'] = 'nullable|string';
            $rules['business_province'] = 'nullable|string';
            $rules['path_distance'] = 'nullable|numeric';

            $rules['business_legality_path'] = 'nullable|string';
            $rules['business_detail_1_path'] = 'nullable|string';
            $rules['business_detail_2_path'] = 'nullable|string';
            $rules['business_detail_3_path'] = 'nullable|string';
            $rules['business_location_image_path'] = 'nullable|string';
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'evaluation_date' => 'Tanggal Evaluasi',
            'loan_scheme' => 'Skema Pinjaman',
            'loan_type' => 'Jenis Pinjaman',
            'loan_amount' => 'Plafon Pinjaman Dimohon',
            'loan_term_months' => 'Jangka Waktu Pinjaman',
            'loan_interest_rate' => 'Suku Bunga',
            'loan_purpose' => 'Tujuan Penggunaan Pinjaman',
            'seasonal_loan_repayment_source' => 'Sumber Pembayaran Pinjaman Musiman',
            'investment_plan_cost' => 'Rencana Biaya yang Dibutuhkan',
            'investment_available_funds' => 'Dana yang Tersedia Saat Ini',
            'investment_required_funds' => 'Dana yang Dibutuhkan',

            'customer_dependents' => 'Jumlah Tanggungan',
            'customer_entrepreneurship_status' => 'Status Usaha',
            'customer_employment_status' => 'Status Kepegawaian',
            'economic_sector' => 'Sektor Ekonomi',
            'economic_sector_code' => 'Kode Sektor Ekonomi',
            'non_bank_third_party' => 'Golongan Debitur',
            'non_bank_third_party_code' => 'Kode Golongan Debitur',

            'previous_loans' => 'Fasilitas Kredit Yang Pernah Diterima',
            'previous_loans.*.loan_scheme' => 'Skema Pinjaman Sebelumnya',
            'previous_loans.*.loan_type' => 'Jenis Pinjaman Sebelumnya',
            'previous_loans.*.loan_amount' => 'Plafon Pinjaman Sebelumnya',
            'previous_loans.*.loan_term_months' => 'Jangka Waktu Pinjaman Sebelumnya',
            'previous_loans.*.loan_interest_rate' => 'Suku Bunga Pinjaman Sebelumnya',
            'previous_loans.*.loan_purpose' => 'Tujuan Penggunaan Pinjaman Sebelumnya',
            'previous_loans.*.repayment_record' => 'Catatan Pembayaran Debitur pada Pinjaman Sebelumnya',
            'previous_loans.*.seasonal_loan_repayment_source' => 'Sumber Pembayaran Musiman Pinjaman Sebelumnya',

            'customer_company_name' => 'Nama Instansi / Perusahaan',
            'customer_company_position' => 'Jabatan / Posisi',
            'customer_company_address' => 'Alamat Instansi / Perusahaan',
            'customer_company_phone' => 'Nomor Telepon Kantor',
            'customer_employee_status' => 'Status Kepegawaian',
            'customer_company_years' => 'Lama Bekerja',
            'customer_company_sector' => 'Sektor Usaha Perusahaan',
            'customer_company_employee_count' => 'Jumlah Karyawan Instansi',
            'customer_company_salary_frequency' => 'Frekuensi Pembayaran Gaji',
            'customer_company_payday' => 'Tanggal Gajian',

            'customer_entreprenuership_name' => 'Nama Tempat Usaha',
            'customer_entreprenuership_type' => 'Bidang / Jenis Usaha',
            'customer_entreprenuership_legality' => 'Legalitas Usaha',
            'customer_entreprenuership_ownership' => 'Status Kepemilikan Usaha',
            'customer_entreprenuership_year' => 'Tahun Mulai Beroperasi Usaha',
            'customer_entreprenuership_products' => 'Produk / Barang yang Dijual',
            'customer_entreprenuership_place_status' => 'Status Tempat Usaha',
            'customer_entreprenuership_phone' => 'Nomor Telepon Tempat Usaha',
            'customer_entreprenuership_employee_count' => 'Jumlah Karyawan Usaha',
            'customer_entreprenuership_description' => 'Deskripsi Singkat Aktivitas Usaha',
            'customer_entreprenuership_tax_id' => 'NPWP Badan Usaha',
            'customer_entreprenuership_legality_id' => 'NIB / SIUP',
            'customer_entreprenuership_legality_register_id' => 'TDP / Akta Pendirian',

            'business_latitude' => 'Titik Koordinat Latitude Usaha',
            'business_longitude' => 'Titik Koordinat Longitude Usaha',

            'customer_address' => 'Alamat Rumah Debitur',
            'customer_village' => 'Desa / Kelurahan Rumah Debitur',
            'customer_district' => 'Kecamatan Rumah Debitur',
            'customer_regency' => 'Kabupaten / Kota Rumah Debitur',
            'customer_province' => 'Provinsi Rumah Debitur',
            'customer_latitude' => 'Titik Koordinat Latitude Rumah Debitur',
            'customer_longitude' => 'Titik Koordinat Longitude Rumah Debitur',
            'customer_path_distance' => 'Jarak Rumah dari Kantor',
        ];
    }

    public function messages(): array
    {
        return [
            // 1. Permohonan Pinjaman
            'evaluation_date.required' => 'Tanggal evaluasi wajib diisi.',
            'loan_scheme.required' => 'Skema pinjaman wajib dipilih.',
            'loan_type.required' => 'Jenis pinjaman wajib dipilih.',
            'loan_amount.required' => 'plafond pinjaman tidak boleh 0 atau kosong',
            'loan_amount.min' => 'plafond pinjaman tidak boleh 0 atau kosong',
            'loan_term_months.required' => 'jangka waktu pinjaman tidak boleh 0 atau kosong',
            'loan_term_months.min' => 'jangka waktu pinjaman tidak boleh 0 atau kosong',
            'loan_interest_rate.required' => 'suku bunga tidak boleh 0 atau kosong',
            'loan_interest_rate.gt' => 'suku bunga tidak boleh 0 atau kosong',
            'loan_purpose.required' => 'tujuan penggunaan tidak boleh kosong',
            'seasonal_loan_repayment_source.required' => 'Sumber pembayaran pinjaman musiman wajib diisi.',
            'investment_plan_cost.required' => 'rencana biaya yang dibutuhkan tidak boleh 0 atau kosong',
            'investment_plan_cost.min' => 'rencana biaya yang dibutuhkan tidak boleh 0 atau kosong',
            'investment_available_funds.required' => 'dana yang tersedia saat ini tidak boleh kosong',

            // 2. Profil & Karakteristik
            'customer_dependents.required' => 'Jumlah tanggungan wajib diisi (minimal 0).',
            'customer_dependents.min' => 'Jumlah tanggungan minimal 0 orang.',
            'customer_entrepreneurship_status.required' => 'status wirausaha atau status kepegawaian harus dipilih minimal salah satu',
            'customer_employment_status.required' => 'status wirausaha atau status kepegawaian harus dipilih minimal salah satu',

            // 3. Sektor Ekonomi & Golongan Debitur (OJK)
            'economic_sector.required' => 'sektor ekonomi tidak boleh kosong',
            'economic_sector_code.required' => 'sektor ekonomi tidak boleh kosong',
            'non_bank_third_party.required' => 'golongan debitur tidak boleh kosong',
            'non_bank_third_party_code.required' => 'golongan debitur tidak boleh kosong',

            // 4. Fasilitas Kredit Sebelumnya
            'previous_loans.required' => 'Fasilitas kredit yang pernah diterima wajib diisi minimal 1 pinjaman untuk Nasabah Lama.',
            'previous_loans.min' => 'Fasilitas kredit yang pernah diterima wajib diisi minimal 1 pinjaman untuk Nasabah Lama.',
            'previous_loans.*.loan_scheme.required' => 'Skema pinjaman sebelumnya wajib dipilih.',
            'previous_loans.*.loan_type.required' => 'Jenis pinjaman sebelumnya wajib dipilih.',
            'previous_loans.*.loan_amount.required' => 'Plafon pinjaman sebelumnya wajib diisi.',
            'previous_loans.*.loan_amount.min' => 'Plafon pinjaman sebelumnya harus lebih dari 0.',
            'previous_loans.*.loan_term_months.required' => 'Jangka waktu pinjaman sebelumnya wajib diisi.',
            'previous_loans.*.loan_term_months.min' => 'Jangka waktu pinjaman sebelumnya minimal 1 bulan.',
            'previous_loans.*.loan_interest_rate.required' => 'Suku bunga pinjaman sebelumnya wajib diisi.',
            'previous_loans.*.loan_interest_rate.gt' => 'Suku bunga pinjaman sebelumnya harus lebih dari 0%.',
            'previous_loans.*.loan_purpose.required' => 'Tujuan penggunaan pinjaman sebelumnya wajib diisi.',
            'previous_loans.*.seasonal_loan_repayment_source.required' => 'Sumber pembayaran pinjaman musiman sebelumnya wajib diisi.',

            // Data Kepegawaian (when TRUE)
            'customer_company_name.required' => 'Nama instansi / perusahaan wajib diisi.',
            'customer_company_position.required' => 'Jabatan / posisi wajib diisi.',
            'customer_company_address.required' => 'Alamat instansi / perusahaan wajib diisi.',
            'customer_company_phone.required' => 'Nomor telepon kantor wajib diisi.',
            'customer_employee_status.required' => 'Status kepegawaian wajib dipilih.',
            'customer_company_years.required' => 'Lama bekerja wajib diisi.',
            'customer_company_sector.required' => 'Sektor usaha perusahaan wajib diisi.',
            'customer_company_employee_count.required' => 'Jumlah karyawan instansi wajib diisi.',
            'customer_company_salary_frequency.required' => 'Frekuensi pembayaran gaji wajib dipilih.',
            'customer_company_payday.required' => 'Tanggal gajian wajib diisi.',

            // Detail Usaha (when TRUE)
            'customer_entreprenuership_name.required' => 'Nama tempat usaha wajib diisi.',
            'customer_entreprenuership_type.required' => 'Bidang / jenis usaha wajib diisi.',
            'customer_entreprenuership_legality.required' => 'Legalitas usaha wajib dipilih.',
            'customer_entreprenuership_ownership.required' => 'Status kepemilikan usaha wajib dipilih.',
            'customer_entreprenuership_year.required' => 'Tahun mulai beroperasi usaha wajib diisi.',
            'customer_entreprenuership_year.min' => 'Tahun mulai beroperasi minimal tahun 1900.',
            'customer_entreprenuership_year.max' => 'Tahun mulai beroperasi tidak boleh melebihi tahun saat ini.',
            'customer_entreprenuership_products.required' => 'Produk / barang yang dijual wajib diisi.',
            'customer_entreprenuership_place_status.required' => 'Status tempat usaha wajib dipilih.',
            'customer_entreprenuership_phone.required' => 'Nomor telepon tempat usaha wajib diisi.',
            'customer_entreprenuership_employee_count.required' => 'Jumlah karyawan usaha wajib diisi.',
            'customer_entreprenuership_description.required' => 'Deskripsi singkat aktivitas usaha wajib diisi.',
            'customer_entreprenuership_tax_id.required' => 'NPWP badan usaha wajib diisi untuk usaha yang berbadan usaha.',
            'customer_entreprenuership_legality_id.required' => 'NIB / SIUP wajib diisi untuk usaha yang berbadan usaha.',
            'customer_entreprenuership_legality_register_id.required' => 'TDP / Akta pendirian wajib diisi untuk usaha yang berbadan usaha.',

            // 5. Geotagging
            'business_latitude.required' => 'Titik koordinat latitude tempat usaha wajib diisi dengan memilih titik pada peta atau GPS.',
            'business_longitude.required' => 'Titik koordinat longitude tempat usaha wajib diisi dengan memilih titik pada peta atau GPS.',
        ];
    }
}
