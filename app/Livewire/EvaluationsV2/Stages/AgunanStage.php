<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Models\CollateralV2;
use App\Models\EvaluationV2;
use App\Services\CollateralPhotoService;
use App\Services\Evaluations\AgunanStageService;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class AgunanStage extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // Search existing surveyed collaterals
    public string $search = '';

    // Pivot Market Values for attached collaterals [collateral_id => value]
    public array $pivotMarketValues = [];

    // Modal / inline form state for [+ Tambah Agunan] / Edit Agunan
    public bool $showCreateForm = false;
    public bool $showCreateModal = false; // Kept for backward compatibility
    public ?int $editing_collateral_id = null;
    public array $existing_photos = [];

    // New Collateral Form fields
    public string $new_type = 'certificate';
    public string $new_owner_name = '';
    public string $new_owner_ktp = '';
    public string $new_owner_phone = '';
    public string $new_owner_address = '';
    public string $new_proof_type = 'SHM';
    public string $new_proof_number = '';
    public ?string $new_proof_date = null;
    public string $new_allocation = '';
    public $new_market_value = 0;
    public ?float $new_liquidation_ratio = 80.0;

    // Property fields
    public string $new_property_address = '';
    public ?float $new_property_surface_area = null;
    public ?float $new_property_building_area = null;
    public string $new_peruntukan_tanah = '';
    public ?float $new_lebar_jalan = null;
    public string $new_kondisi_bangunan = '';
    public string $new_batas_utara = '';
    public string $new_batas_selatan = '';
    public string $new_batas_timur = '';
    public string $new_batas_barat = '';
    public string $new_collateral_condition = '';

    // Vehicle fields
    public string $new_vehicle_type = '';
    public string $new_vehicle_ownership_status = '';
    public string $new_vehicle_current_user = '';
    public string $new_vehicle_brand = '';
    public string $new_vehicle_model = '';
    public string $new_vehicle_plate_number = '';
    public string $new_vehicle_year = '';
    public string $new_vehicle_color = '';
    public string $new_vehicle_frame_number = '';
    public string $new_vehicle_engine_number = '';
    public ?int $new_vehicle_cc = null;

    // Location & survey info
    public string $new_location_address = '';
    public string $new_village = '';
    public string $new_district = '';
    public string $new_regency = '';
    public string $new_province = '';
    public ?float $new_latitude = null;
    public ?float $new_longitude = null;
    public ?float $new_path_distance = null;
    public ?string $new_survey_date = null;
    public string $new_notes = '';

    // Photo uploads (4 photo options)
    public $new_photo_1 = null;
    public $new_photo_2 = null;
    public $new_photo_3 = null;
    public $new_photo_4 = null;
    public $new_photos = [];

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
        $this->isReadOnly = $isReadOnly;

        $this->syncPivotValues();
        $this->new_survey_date = date('Y-m-d');
        $this->new_liquidation_ratio = 80.0;
        if ($this->evaluation->customer) {
            $this->new_owner_name = (string) $this->evaluation->customer->name;
            $this->new_owner_ktp = (string) ($this->evaluation->customer->nik ?? $this->evaluation->customer->identity_number ?? '');
            $this->new_owner_phone = (string) ($this->evaluation->customer->phone_number ?? '');
            $this->new_owner_address = (string) ($this->evaluation->customer->address ?? '');
        }
    }

    protected function syncPivotValues(): void
    {
        $this->pivotMarketValues = [];
        foreach ($this->evaluation->collaterals as $c) {
            $this->pivotMarketValues[$c->id] = (float) ($c->pivot->market_value ?? $c->market_value ?? 0);
        }
    }

    public function getSearchResultsProperty()
    {
        $term = trim($this->search);
        if (strlen($term) < 2) {
            return collect();
        }

        $attachedIds = $this->evaluation->collaterals->pluck('id')->all();

        return CollateralV2::with(['photos', 'surveyor'])
            ->whereNotIn('id', $attachedIds)
            ->where(function ($q) use ($term) {
                $q->where('owner_name', 'like', "%{$term}%")
                    ->orWhere('owner_phone', 'like', "%{$term}%")
                    ->orWhere('proof_number', 'like', "%{$term}%")
                    ->orWhere('proof_type', 'like', "%{$term}%")
                    ->orWhere('vehicle_type', 'like', "%{$term}%")
                    ->orWhere('vehicle_plate_number', 'like', "%{$term}%")
                    ->orWhere('property_address', 'like', "%{$term}%");
            })
            ->latest('id')
            ->limit(8)
            ->get();
    }

    public function attach(int $collateralId, AgunanStageService $service): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $collateral = CollateralV2::findOrFail($collateralId);

        // Pre-fill pivot market value from survey estimate
        $service->attach($this->evaluation, $collateral, (float) $collateral->market_value);

        $this->evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
        $this->syncPivotValues();
        $this->search = '';

        session()->flash('message', "Agunan {$collateral->proof_type} ({$collateral->proof_number}) berhasil dipasangkan.");
    }

    public function updateMarketValue(int $collateralId, $value, AgunanStageService $service): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $cleanValue = (float) str_replace(['.', ','], '', (string) $value);

        $collateral = $this->evaluation->collaterals->firstWhere('id', $collateralId);
        if (! $collateral) {
            $collateral = CollateralV2::find($collateralId);
        }

        if ($collateral) {
            // Update pivot valuation only; survey record in collaterals_v2 remains unchanged
            $service->updateValue($this->evaluation, $collateral, $cleanValue);

            $this->evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
            $this->syncPivotValues();

            session()->flash('message', "Nilai pasar evaluasi untuk agunan #{$collateralId} diperbarui.");
        }
    }

    public function detach(int $collateralId, AgunanStageService $service): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $collateral = CollateralV2::findOrFail($collateralId);
        $service->detach($this->evaluation, $collateral);

        $this->evaluation->unsetRelation('collaterals');
        $this->evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
        $this->syncPivotValues();

        session()->flash('message', "Agunan {$collateral->proof_type} berhasil dilepas dari evaluasi.");
    }

    public function openCreateForm(): void
    {
        $this->editing_collateral_id = null;
        $this->existing_photos = [];
        $this->reset([
            'new_proof_number',
            'new_proof_date',
            'new_allocation',
            'new_market_value',
            'new_liquidation_ratio',
            'new_owner_phone',
            'new_owner_address',
            'new_batas_utara',
            'new_batas_selatan',
            'new_batas_timur',
            'new_batas_barat',
            'new_collateral_condition',
            'new_property_address',
            'new_property_surface_area',
            'new_property_building_area',
            'new_peruntukan_tanah',
            'new_lebar_jalan',
            'new_kondisi_bangunan',
            'new_vehicle_type',
            'new_vehicle_ownership_status',
            'new_vehicle_current_user',
            'new_vehicle_brand',
            'new_vehicle_model',
            'new_vehicle_plate_number',
            'new_vehicle_year',
            'new_vehicle_color',
            'new_vehicle_frame_number',
            'new_vehicle_engine_number',
            'new_vehicle_cc',
            'new_location_address',
            'new_village',
            'new_district',
            'new_regency',
            'new_province',
            'new_latitude',
            'new_longitude',
            'new_path_distance',
            'new_notes',
            'new_photos',
            'new_photo_1',
            'new_photo_2',
            'new_photo_3',
            'new_photo_4',
        ]);

        $this->new_type = 'certificate';
        $this->new_proof_type = 'SHM';
        $this->new_liquidation_ratio = 80.0;
        $this->new_survey_date = date('Y-m-d');
        if ($this->evaluation->customer) {
            $this->new_owner_name = (string) $this->evaluation->customer->name;
            $this->new_owner_ktp = (string) ($this->evaluation->customer->nik ?? $this->evaluation->customer->identity_number ?? '');
            $this->new_owner_phone = (string) ($this->evaluation->customer->phone_number ?? '');
            $this->new_owner_address = (string) ($this->evaluation->customer->address ?? '');
        }

        $this->showCreateForm = true;
        $this->showCreateModal = true;
        $this->dispatch('init-collateral-map');
    }

    public function copyLocationFromHouse(): void
    {
        $customer = $this->evaluation->customer;
        if (!$customer || (empty($customer->latitude) && empty($customer->address))) {
            $this->dispatch('swal:modal', [
                'icon' => 'warning',
                'title' => 'Perhatian',
                'text' => 'Data lokasi atau alamat rumah nasabah belum tersedia.',
            ]);
            return;
        }

        if (!empty($customer->latitude) && !empty($customer->longitude)) {
            $this->new_latitude = (float) $customer->latitude;
            $this->new_longitude = (float) $customer->longitude;
            $this->new_path_distance = $customer->path_distance !== null ? (float) $customer->path_distance : null;
        }
        if (!empty($customer->address)) {
            $this->new_property_address = $customer->address;
            $this->new_location_address = $customer->address;
        }
        if (!empty($customer->village)) $this->new_village = $customer->village;
        if (!empty($customer->district)) $this->new_district = $customer->district;
        if (!empty($customer->regency)) $this->new_regency = $customer->regency;
        if (!empty($customer->province)) $this->new_province = $customer->province;

        if ($this->new_latitude && $this->new_longitude) {
            $this->dispatch('collateral-location-updated', [
                'lat' => $this->new_latitude,
                'lng' => $this->new_longitude,
            ]);
        }

        $this->dispatch('swal:toast', [
            'icon' => 'success',
            'title' => 'Lokasi agunan berhasil disalin dari alamat rumah nasabah',
        ]);
    }

    public function copyLocationFromBusiness(): void
    {
        if (empty($this->evaluation->business_latitude) || empty($this->evaluation->business_longitude)) {
            $this->dispatch('swal:modal', [
                'icon' => 'warning',
                'title' => 'Perhatian',
                'text' => 'Data lokasi usaha belum tersedia.',
            ]);
            return;
        }

        $this->new_latitude = (float) $this->evaluation->business_latitude;
        $this->new_longitude = (float) $this->evaluation->business_longitude;
        $this->new_path_distance = $this->evaluation->path_distance !== null ? (float) $this->evaluation->path_distance : null;

        if (!empty($this->evaluation->business_village)) $this->new_village = $this->evaluation->business_village;
        if (!empty($this->evaluation->business_district)) $this->new_district = $this->evaluation->business_district;
        if (!empty($this->evaluation->business_regency)) $this->new_regency = $this->evaluation->business_regency;
        if (!empty($this->evaluation->business_province)) $this->new_province = $this->evaluation->business_province;

        $this->dispatch('collateral-location-updated', [
            'lat' => $this->new_latitude,
            'lng' => $this->new_longitude,
        ]);

        $this->dispatch('swal:toast', [
            'icon' => 'success',
            'title' => 'Lokasi agunan berhasil disalin dari lokasi usaha',
        ]);
    }

    public function editCollateral(int $collateralId): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $collateral = CollateralV2::with('photos')->findOrFail($collateralId);

        $isAdmin = rescue(fn() => auth()->user()?->hasRole('Admin'), false);
        // Allow editing as long as officer who made evaluation and officer who surveyed match (or Admin)
        if ($this->evaluation->user_id != $collateral->surveyed_by && !$isAdmin) {
            session()->flash('error', 'Hanya dapat diedit jika petugas pembuat evaluasi dan petugas survei agunan adalah orang yang sama.');
            return;
        }

        $this->editing_collateral_id = $collateral->id;
        $this->new_type = $collateral->type;
        $this->new_owner_name = (string) $collateral->owner_name;
        $this->new_owner_ktp = (string) ($collateral->owner_ktp ?? '');
        $this->new_owner_phone = (string) ($collateral->owner_phone ?? '');
        $this->new_owner_address = (string) ($collateral->owner_address ?? '');
        $this->new_proof_type = (string) $collateral->proof_type;
        $this->new_proof_number = (string) $collateral->proof_number;
        $this->new_proof_date = $collateral->proof_date?->format('Y-m-d');
        $this->new_allocation = (string) ($collateral->allocation ?? '');
        $this->new_market_value = (float) $collateral->market_value;
        $this->new_liquidation_ratio = $collateral->liquidation_ratio !== null
            ? (float) $collateral->liquidation_ratio
            : ($collateral->type === 'vehicle' ? 50.0 : 80.0);
        $this->new_survey_date = $collateral->survey_date?->format('Y-m-d') ?: date('Y-m-d');
        $this->new_notes = (string) ($collateral->notes ?? '');
        $this->new_collateral_condition = (string) ($collateral->collateral_condition ?? '');

        $this->new_property_address = (string) ($collateral->property_address ?? '');
        $this->new_property_surface_area = $collateral->property_surface_area ? (float) $collateral->property_surface_area : null;
        $this->new_property_building_area = $collateral->property_building_area ? (float) $collateral->property_building_area : null;
        $this->new_peruntukan_tanah = (string) ($collateral->peruntukan_tanah ?? '');
        $this->new_lebar_jalan = $collateral->lebar_jalan ? (float) $collateral->lebar_jalan : null;
        $this->new_kondisi_bangunan = (string) ($collateral->kondisi_bangunan ?? '');
        $this->new_batas_utara = (string) ($collateral->batas_utara ?? '');
        $this->new_batas_selatan = (string) ($collateral->batas_selatan ?? '');
        $this->new_batas_timur = (string) ($collateral->batas_timur ?? '');
        $this->new_batas_barat = (string) ($collateral->batas_barat ?? '');

        $this->new_vehicle_type = (string) ($collateral->vehicle_type ?? '');
        $this->new_vehicle_ownership_status = (string) ($collateral->vehicle_ownership_status ?? '');
        $this->new_vehicle_current_user = (string) ($collateral->vehicle_current_user ?? '');
        $this->new_vehicle_brand = (string) ($collateral->vehicle_brand ?? '');
        $this->new_vehicle_model = (string) ($collateral->vehicle_model ?? '');
        $this->new_vehicle_plate_number = (string) ($collateral->vehicle_plate_number ?? '');
        $this->new_vehicle_year = (string) ($collateral->vehicle_year ?? '');
        $this->new_vehicle_color = (string) ($collateral->vehicle_color ?? '');
        $this->new_vehicle_frame_number = (string) ($collateral->vehicle_frame_number ?? '');
        $this->new_vehicle_engine_number = (string) ($collateral->vehicle_engine_number ?? '');
        $this->new_vehicle_cc = $collateral->vehicle_cc;

        $this->new_location_address = (string) ($collateral->location_address ?? '');
        $this->new_village = (string) ($collateral->village ?? '');
        $this->new_district = (string) ($collateral->district ?? '');
        $this->new_regency = (string) ($collateral->regency ?? '');
        $this->new_province = (string) ($collateral->province ?? '');

        $this->new_latitude = $collateral->latitude;
        $this->new_longitude = $collateral->longitude;
        $this->new_path_distance = $collateral->path_distance;

        $this->existing_photos = [];
        foreach ($collateral->photos as $idx => $photo) {
            $slot = ($photo->sort_order >= 1 && $photo->sort_order <= 4) ? (int)$photo->sort_order : ($idx + 1);
            while (isset($this->existing_photos[$slot]) && $slot <= 4) {
                $slot++;
            }
            if ($slot <= 4) {
                $this->existing_photos[$slot] = $photo->toArray();
            }
        }
        $this->new_photo_1 = null;
        $this->new_photo_2 = null;
        $this->new_photo_3 = null;
        $this->new_photo_4 = null;
        $this->new_photos = [];

        $this->showCreateForm = true;
        $this->showCreateModal = true;
        $this->dispatch('init-collateral-map');
    }

    public function closeCreateForm(): void
    {
        $this->showCreateForm = false;
        $this->showCreateModal = false;
        $this->editing_collateral_id = null;
        $this->existing_photos = [];
        $this->new_owner_phone = '';
        $this->new_owner_address = '';
        $this->new_vehicle_type = '';
        $this->new_vehicle_ownership_status = '';
        $this->new_vehicle_current_user = '';
    }

    public function deleteExistingPhoto(int $photoId, CollateralPhotoService $photoService): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $photo = \App\Models\CollateralV2Photo::findOrFail($photoId);
        if ($this->editing_collateral_id && $photo->collateral_v2_id === $this->editing_collateral_id) {
            $photoService->deletePhoto($photo);
            foreach ($this->existing_photos as $slot => $p) {
                if (($p['id'] ?? null) === $photoId) {
                    unset($this->existing_photos[$slot]);
                }
            }
            $this->evaluation->unsetRelation('collaterals');
            $this->evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
            session()->flash('message', 'Foto agunan berhasil dihapus.');
        }
    }

    public function openCreateModal(): void
    {
        $this->openCreateForm();
    }

    public function closeCreateModal(): void
    {
        $this->closeCreateForm();
    }

    public function removePhoto(int|string $slot): void
    {
        $s = (int) $slot;
        if ($s === 1 || $slot === 'new_photo_1') $this->new_photo_1 = null;
        elseif ($s === 2 || $slot === 'new_photo_2') $this->new_photo_2 = null;
        elseif ($s === 3 || $slot === 'new_photo_3') $this->new_photo_3 = null;
        elseif ($s === 4 || $slot === 'new_photo_4') $this->new_photo_4 = null;
    }

    public function updatedNewType(string $val): void
    {
        if ($val === 'vehicle') {
            $this->new_proof_type = 'BPKB';
            $this->new_liquidation_ratio = 50.0;
            $this->new_latitude = null;
            $this->new_longitude = null;
            $this->new_path_distance = null;
        } elseif ($val === 'certificate') {
            $this->new_proof_type = 'SHM';
            $this->new_liquidation_ratio = 80.0;
            $this->dispatch('init-collateral-map');
        } else {
            $this->new_proof_type = 'Lainnya';
            $this->new_liquidation_ratio = 100.0;
        }
    }

    public function updatedNewLatitude(): void
    {
        $this->recalculateCollateralDistance();
    }

    public function updatedNewLongitude(): void
    {
        $this->recalculateCollateralDistance();
    }

    protected function recalculateCollateralDistance(): void
    {
        if ($this->new_latitude !== null && $this->new_longitude !== null) {
            $officeLat = -7.487391381663846;
            $officeLon = 112.44006721604295;
            $r = 6371;
            $dLat = deg2rad($this->new_latitude - $officeLat);
            $dLon = deg2rad($this->new_longitude - $officeLon);
            $a = sin($dLat / 2) * sin($dLat / 2) +
                cos(deg2rad($officeLat)) * cos(deg2rad($this->new_latitude)) *
                sin($dLon / 2) * sin($dLon / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $this->new_path_distance = round($r * $c, 2);
        }
    }

    public function saveNewCollateral(AgunanStageService $agunanService, CollateralPhotoService $photoService): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $cleanMv = (float) str_replace(['.', ','], '', (string) $this->new_market_value);

        $rules = [
            'new_type' => 'required|in:certificate,vehicle,other',
            'new_owner_name' => 'required|string|max:255',
            'new_owner_phone' => 'required|string|max:50',
            'new_owner_address' => 'required|string|max:1000',
            'new_proof_type' => 'required|string|max:50',
            'new_proof_number' => 'required|string|max:100',
            'new_liquidation_ratio' => 'nullable|numeric|min:0|max:100',
            'new_batas_utara' => 'nullable|string|max:255',
            'new_batas_selatan' => 'nullable|string|max:255',
            'new_batas_timur' => 'nullable|string|max:255',
            'new_batas_barat' => 'nullable|string|max:255',
            'new_collateral_condition' => 'nullable|string|max:1000',
            'new_survey_date' => 'nullable|date',
            'new_latitude' => 'nullable|numeric|between:-90,90',
            'new_longitude' => 'nullable|numeric|between:-180,180',
            'new_path_distance' => 'nullable|numeric|min:0',
            'new_photo_1' => 'nullable|image|max:10240',
            'new_photo_2' => 'nullable|image|max:10240',
            'new_photo_3' => 'nullable|image|max:10240',
            'new_photo_4' => 'nullable|image|max:10240',
            'new_photos.*' => 'nullable|image|max:10240',
        ];

        if ($this->new_type === 'vehicle') {
            $rules['new_vehicle_type'] = 'required|string|max:100';
            $rules['new_vehicle_ownership_status'] = 'required|string|max:100';
            $rules['new_vehicle_current_user'] = 'required|string|max:100';
        }

        $this->validate($rules, [
            'new_owner_phone.required' => 'Nomor telepon pemilik agunan wajib diisi.',
            'new_owner_address.required' => 'Alamat pemilik agunan wajib diisi.',
            'new_vehicle_type.required' => 'Jenis kendaraan wajib diisi.',
            'new_vehicle_ownership_status.required' => 'Status kepemilikan agunan wajib diisi.',
            'new_vehicle_current_user.required' => 'Pengguna saat ini wajib diisi.',
            'new_photo_1.image' => 'File foto 1 harus berupa gambar valid (jpg, jpeg, png, webp).',
            'new_photo_2.image' => 'File foto 2 harus berupa gambar valid (jpg, jpeg, png, webp).',
            'new_photo_3.image' => 'File foto 3 harus berupa gambar valid (jpg, jpeg, png, webp).',
            'new_photo_4.image' => 'File foto 4 harus berupa gambar valid (jpg, jpeg, png, webp).',
        ]);

        // Collect uploaded photos across slots 1-4 and new_photos array
        $photosToStore = [];
        foreach ([1 => $this->new_photo_1, 2 => $this->new_photo_2, 3 => $this->new_photo_3, 4 => $this->new_photo_4] as $slot => $file) {
            if ($file) {
                $photosToStore[$slot] = $file;
            }
        }
        if (!empty($this->new_photos) && is_array($this->new_photos)) {
            $slotIdx = 1;
            foreach ($this->new_photos as $p) {
                while (isset($photosToStore[$slotIdx]) && $slotIdx <= 4) {
                    $slotIdx++;
                }
                if ($slotIdx <= 4 && $p) {
                    $photosToStore[$slotIdx] = $p;
                }
            }
        }

        $isEditing = !empty($this->editing_collateral_id);
        $collateral = null;
        if ($isEditing) {
            $collateral = CollateralV2::with('photos')->findOrFail($this->editing_collateral_id);
            $isAdmin = rescue(fn() => auth()->user()?->hasRole('Admin'), false);
            if ($this->evaluation->user_id != $collateral->surveyed_by && !$isAdmin) {
                abort(403, 'Unauthorized.');
            }
        }

        // Validate minimum 2 photos requirement across existing and new
        $totalPhotosCount = 0;
        foreach ([1, 2, 3, 4] as $s) {
            if (!empty($photosToStore[$s]) || !empty($this->existing_photos[$s])) {
                $totalPhotosCount++;
            }
        }
        if ($totalPhotosCount < 2) {
            $this->addError('photos', 'Wajib mengunggah minimal 2 foto agunan.');
            return;
        }

        $defaultRatio = ($this->new_type === 'vehicle' ? 50.0 : ($this->new_type === 'certificate' ? 80.0 : 100.0));
        $ratio = ($this->new_liquidation_ratio !== null && $this->new_liquidation_ratio > 0)
            ? (float) $this->new_liquidation_ratio
            : $defaultRatio;

        $calc = app(LoanCalculatorService::class);
        $bv = $calc->calculateCollateralBankValue($this->new_type, $cleanMv, $ratio);

        $isCert = $this->new_type === 'certificate';
        $isVeh = $this->new_type === 'vehicle';

        $data = [
            'type' => $this->new_type,
            'owner_name' => $this->new_owner_name,
            'owner_ktp' => $this->new_owner_ktp ?: null,
            'owner_phone' => $this->new_owner_phone,
            'owner_address' => $this->new_owner_address,
            'proof_type' => $this->new_proof_type,
            'proof_number' => $this->new_proof_number,
            'proof_date' => $this->new_proof_date ?: null,
            'allocation' => $this->new_allocation ?: null,
            'market_value' => $cleanMv,
            'bank_value' => $bv,
            'liquidation_ratio' => $ratio,
            'survey_date' => $this->new_survey_date ?: now()->toDateString(),
            'notes' => $this->new_notes ?: null,
            'collateral_condition' => $this->new_collateral_condition ?: null,

            'property_address' => $isCert ? ($this->new_property_address ?: null) : null,
            'property_surface_area' => $isCert ? $this->new_property_surface_area : null,
            'property_building_area' => $isCert ? $this->new_property_building_area : null,
            'peruntukan_tanah' => $isCert ? ($this->new_peruntukan_tanah ?: null) : null,
            'lebar_jalan' => $isCert ? $this->new_lebar_jalan : null,
            'kondisi_bangunan' => $isCert ? ($this->new_kondisi_bangunan ?: null) : null,
            'batas_utara' => $isCert ? ($this->new_batas_utara ?: null) : null,
            'batas_selatan' => $isCert ? ($this->new_batas_selatan ?: null) : null,
            'batas_timur' => $isCert ? ($this->new_batas_timur ?: null) : null,
            'batas_barat' => $isCert ? ($this->new_batas_barat ?: null) : null,

            'latitude' => $isCert ? $this->new_latitude : null,
            'longitude' => $isCert ? $this->new_longitude : null,
            'path_distance' => $isCert ? $this->new_path_distance : null,

            'vehicle_type' => $isVeh ? ($this->new_vehicle_type ?: null) : null,
            'vehicle_ownership_status' => $isVeh ? ($this->new_vehicle_ownership_status ?: null) : null,
            'vehicle_current_user' => $isVeh ? ($this->new_vehicle_current_user ?: null) : null,
            'vehicle_brand' => $isVeh ? ($this->new_vehicle_brand ?: null) : null,
            'vehicle_model' => $isVeh ? ($this->new_vehicle_model ?: null) : null,
            'vehicle_plate_number' => $isVeh ? ($this->new_vehicle_plate_number ?: null) : null,
            'vehicle_year' => $isVeh ? ($this->new_vehicle_year ?: null) : null,
            'vehicle_color' => $isVeh ? ($this->new_vehicle_color ?: null) : null,
            'vehicle_frame_number' => $isVeh ? ($this->new_vehicle_frame_number ?: null) : null,
            'vehicle_engine_number' => $isVeh ? ($this->new_vehicle_engine_number ?: null) : null,
            'vehicle_cc' => $isVeh ? $this->new_vehicle_cc : null,

            'location_address' => $this->new_location_address ?: null,
            'village' => $isCert ? ($this->new_village ?: null) : null,
            'district' => $isCert ? ($this->new_district ?: null) : null,
            'regency' => $isCert ? ($this->new_regency ?: null) : null,
            'province' => $isCert ? ($this->new_province ?: null) : null,
        ];

        if ($isEditing && $collateral) {
            $collateral->update($data);

            // Also update pivot bank value if attached
            $this->evaluation->collaterals()->updateExistingPivot($collateral->id, [
                'bank_value' => $calc->calculateCollateralBankValue($collateral->type, (float) ($this->pivotMarketValues[$collateral->id] ?? $cleanMv), $ratio),
            ]);

            // If replacing a photo in a slot that had an existing photo, delete old photo
            foreach ($photosToStore as $order => $uploaded) {
                if (isset($this->existing_photos[$order])) {
                    $oldPhoto = \App\Models\CollateralV2Photo::find($this->existing_photos[$order]['id']);
                    if ($oldPhoto) {
                        $photoService->deletePhoto($oldPhoto);
                    }
                }
            }
        } else {
            $data['client_uuid'] = (string) Str::uuid();
            $data['surveyed_by'] = auth()->id();
            $data['status'] = 'surveyed';
            $collateral = CollateralV2::create($data);
        }

        $kind = $collateral->type === 'vehicle' ? 'vehicle' : 'property';
        foreach ($photosToStore as $order => $uploaded) {
            $photoService->storePhoto(
                collateral: $collateral,
                file: $uploaded,
                kind: $kind,
                clientUuid: (string) Str::uuid(),
                sortOrder: (int) $order
            );
        }

        if (!$isEditing) {
            // Auto-attach to this evaluation
            $agunanService->attach($this->evaluation, $collateral, $cleanMv);
        }

        $this->evaluation->unsetRelation('collaterals');
        $this->evaluation->load(['collaterals.photos', 'collaterals.surveyor']);
        $this->syncPivotValues();
        $this->showCreateForm = false;
        $this->showCreateModal = false;
        $this->editing_collateral_id = null;
        $this->existing_photos = [];
        $this->new_owner_phone = '';
        $this->new_owner_address = '';
        $this->new_vehicle_type = '';
        $this->new_vehicle_ownership_status = '';
        $this->new_vehicle_current_user = '';
        $this->new_photo_1 = null;
        $this->new_photo_2 = null;
        $this->new_photo_3 = null;
        $this->new_photo_4 = null;
        $this->new_photos = [];

        $msg = $isEditing
            ? "Data agunan {$collateral->proof_type} ({$collateral->proof_number}) berhasil diperbarui."
            : "Agunan baru {$collateral->proof_type} ({$collateral->proof_number}) berhasil ditambahkan dan dipasangkan otomatis.";
        session()->flash('message', $msg);
    }

    public function saveAndComplete(AgunanStageService $service): void
    {
        $this->authorize('update', $this->evaluation);
        if ($this->isReadOnly) return;

        $service->complete($this->evaluation);

        $this->dispatch('stage-saved', stage: 'agunan');
        session()->flash('message', 'Tahap Agunan Kredit berhasil diselesaikan. Melanjutkan ke Scoring...');
    }

    public function autoSave(string $targetStage): void
    {
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    public function render()
    {
        $totalMarketValue = 0.0;
        $totalBankValue = 0.0;

        foreach ($this->evaluation->collaterals as $c) {
            $mv = (float) ($this->pivotMarketValues[$c->id] ?? $c->pivot->market_value ?? $c->market_value ?? 0);
            $bv = (float) ($c->pivot->bank_value ?? 0);
            $totalMarketValue += $mv;
            $totalBankValue += $bv;
        }

        $loanAmount = (float) ($this->evaluation->loan_amount ?? 0);
        $coverageRatio = $loanAmount > 0 ? ($totalBankValue / $loanAmount) * 100 : 0.0;

        return view('livewire.evaluations-v2.stages.agunan-stage', [
            'searchResults' => $this->searchResults,
            'totalMarketValue' => $totalMarketValue,
            'totalBankValue' => $totalBankValue,
            'loanAmount' => $loanAmount,
            'coverageRatio' => $coverageRatio,
        ]);
    }
}
