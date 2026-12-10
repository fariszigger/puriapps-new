<?php

namespace App\Livewire\CollateralsV2;

use App\Models\CollateralV2;
use App\Models\CollateralV2Photo;
use App\Services\CollateralPhotoService;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads, AuthorizesRequests;

    public ?CollateralV2 $collateral = null;
    public bool $isEdit = false;

    // Form fields
    public string $type = 'certificate';
    public string $owner_name = '';
    public string $owner_ktp = '';
    public string $owner_phone = '';
    public string $owner_address = '';
    public string $proof_type = 'SHM';
    public string $proof_number = '';
    public string $proof_number_2 = '';
    public ?string $proof_date = null;
    public string $allocation = '';

    public $market_value = 0;
    public $bank_value = 0;
    public ?float $liquidation_ratio = 80.0;

    // Vehicle fields
    public string $vehicle_type = '';
    public string $vehicle_ownership_status = '';
    public string $vehicle_current_user = '';
    public string $vehicle_brand = '';
    public string $vehicle_model = '';
    public string $vehicle_plate_number = '';
    public string $vehicle_year = '';
    public string $vehicle_color = '';
    public string $vehicle_frame_number = '';
    public string $vehicle_engine_number = '';
    public ?int $vehicle_cc = null;

    // Property fields
    public string $property_address = '';
    public ?float $property_surface_area = null;
    public ?float $property_building_area = null;
    public string $peruntukan_tanah = '';
    public ?float $lebar_jalan = null;
    public string $kondisi_bangunan = '';
    public string $batas_utara = '';
    public string $batas_selatan = '';
    public string $batas_timur = '';
    public string $batas_barat = '';
    public string $collateral_condition = '';
    public string $material_pondasi = '';
    public string $material_tembok = '';
    public string $material_atap = '';
    public string $material_kusen = '';
    public string $material_daun_pintu = '';

    // Location
    public ?float $latitude = null;
    public ?float $longitude = null;
    public string $location_address = '';
    public string $village = '';
    public string $district = '';
    public string $regency = '';
    public string $province = '';

    public ?string $survey_date = null;
    public string $notes = '';

    // Photo uploads
    public $photos = [];
    public array $existingPhotos = [];

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->collateral = CollateralV2::with('photos')->findOrFail($id);
            $this->authorize('update', $this->collateral);
            $this->isEdit = true;

            $this->type = $this->collateral->type;
            $this->owner_name = (string) $this->collateral->owner_name;
            $this->owner_ktp = (string) $this->collateral->owner_ktp;
            $this->owner_phone = (string) $this->collateral->owner_phone;
            $this->owner_address = (string) $this->collateral->owner_address;
            $this->proof_type = (string) $this->collateral->proof_type;
            $this->proof_number = (string) $this->collateral->proof_number;
            $this->proof_number_2 = (string) $this->collateral->proof_number_2;
            $this->proof_date = $this->collateral->proof_date?->format('Y-m-d');
            $this->allocation = (string) $this->collateral->allocation;

            $this->market_value = (float) $this->collateral->market_value;
            $this->bank_value = (float) $this->collateral->bank_value;
            $this->liquidation_ratio = $this->collateral->liquidation_ratio !== null
                ? (float) $this->collateral->liquidation_ratio
                : ($this->collateral->type === 'vehicle' ? 50.0 : 80.0);

            $this->vehicle_type = (string) $this->collateral->vehicle_type;
            $this->vehicle_ownership_status = (string) $this->collateral->vehicle_ownership_status;
            $this->vehicle_current_user = (string) $this->collateral->vehicle_current_user;
            $this->vehicle_brand = (string) $this->collateral->vehicle_brand;
            $this->vehicle_model = (string) $this->collateral->vehicle_model;
            $this->vehicle_plate_number = (string) $this->collateral->vehicle_plate_number;
            $this->vehicle_year = (string) $this->collateral->vehicle_year;
            $this->vehicle_color = (string) $this->collateral->vehicle_color;
            $this->vehicle_frame_number = (string) $this->collateral->vehicle_frame_number;
            $this->vehicle_engine_number = (string) $this->collateral->vehicle_engine_number;
            $this->vehicle_cc = $this->collateral->vehicle_cc;

            $this->property_address = (string) $this->collateral->property_address;
            $this->property_surface_area = $this->collateral->property_surface_area;
            $this->property_building_area = $this->collateral->property_building_area;
            $this->peruntukan_tanah = (string) $this->collateral->peruntukan_tanah;
            $this->lebar_jalan = $this->collateral->lebar_jalan;
            $this->kondisi_bangunan = (string) $this->collateral->kondisi_bangunan;
            $this->batas_utara = (string) $this->collateral->batas_utara;
            $this->batas_selatan = (string) $this->collateral->batas_selatan;
            $this->batas_timur = (string) $this->collateral->batas_timur;
            $this->batas_barat = (string) $this->collateral->batas_barat;
            $this->collateral_condition = (string) $this->collateral->collateral_condition;
            $this->material_pondasi = (string) $this->collateral->material_pondasi;
            $this->material_tembok = (string) $this->collateral->material_tembok;
            $this->material_atap = (string) $this->collateral->material_atap;
            $this->material_kusen = (string) $this->collateral->material_kusen;
            $this->material_daun_pintu = (string) $this->collateral->material_daun_pintu;

            $this->latitude = $this->collateral->latitude;
            $this->longitude = $this->collateral->longitude;
            $this->location_address = (string) $this->collateral->location_address;
            $this->village = (string) $this->collateral->village;
            $this->district = (string) $this->collateral->district;
            $this->regency = (string) $this->collateral->regency;
            $this->province = (string) $this->collateral->province;

            $this->survey_date = $this->collateral->survey_date?->format('Y-m-d');
            $this->notes = (string) $this->collateral->notes;

            $this->loadExistingPhotos();
        } else {
            $this->authorize('create', CollateralV2::class);
            $this->survey_date = now()->toDateString();
            $this->proof_type = 'SHM';
        }
    }

    protected function loadExistingPhotos(): void
    {
        if ($this->collateral) {
            $this->existingPhotos = $this->collateral->photos()->get()->toArray();
        }
    }

    public function updatedType(): void
    {
        if ($this->type === 'vehicle' && $this->proof_type === 'SHM') {
            $this->proof_type = 'BPKB';
        } elseif ($this->type === 'certificate' && $this->proof_type === 'BPKB') {
            $this->proof_type = 'SHM';
        } elseif ($this->type === 'deposit') {
            $this->proof_type = 'Bilyet';
        }

        $this->recalculateBankValue();
    }

    public function updatedMarketValue(): void
    {
        $this->recalculateBankValue();
    }

    public function updatedLiquidationRatio(): void
    {
        $this->recalculateBankValue();
    }

    protected function recalculateBankValue(): void
    {
        $calculator = app(LoanCalculatorService::class);
        $mv = (float) str_replace(['.', ','], '', (string) $this->market_value);
        $ratio = ($this->liquidation_ratio !== null && $this->liquidation_ratio > 0)
            ? (float) $this->liquidation_ratio
            : ($this->type === 'vehicle' ? 50.0 : 80.0);
        $this->bank_value = $calculator->calculateCollateralBankValue($this->type, $mv, $ratio);
    }

    public function deletePhoto(int $photoId): void
    {
        $photo = CollateralV2Photo::findOrFail($photoId);
        if ($this->collateral && $photo->collateral_v2_id === $this->collateral->id) {
            $this->authorize('update', $this->collateral);
            app(CollateralPhotoService::class)->deletePhoto($photo);
            $this->loadExistingPhotos();
            session()->flash('photo_success', 'Foto berhasil dihapus.');
        }
    }

    public function save()
    {
        $rules = [
            'type' => 'required|in:certificate,vehicle,deposit',
            'owner_name' => 'required|string|max:255',
            'owner_phone' => 'required|string|max:50',
            'owner_address' => 'required|string|max:1000',
            'market_value' => 'required|numeric|min:0',
            'liquidation_ratio' => 'nullable|numeric|min:0|max:100',
            'survey_date' => 'required|date',
            'photos.*' => 'nullable|image|max:20480',
        ];

        if ($this->type === 'vehicle') {
            $rules['vehicle_type'] = 'required|string|max:100';
            $rules['vehicle_ownership_status'] = 'required|string|max:100';
            $rules['vehicle_current_user'] = 'required|string|max:100';
        }

        $this->validate($rules);

        $mv = (float) str_replace(['.', ','], '', (string) $this->market_value);
        $ratio = ($this->liquidation_ratio !== null && $this->liquidation_ratio > 0)
            ? (float) $this->liquidation_ratio
            : ($this->type === 'vehicle' ? 50.0 : 80.0);

        $calculator = app(LoanCalculatorService::class);
        $bv = $calculator->calculateCollateralBankValue($this->type, $mv, $ratio);

        $data = [
            'type' => $this->type,
            'owner_name' => $this->owner_name,
            'owner_ktp' => $this->owner_ktp ?: null,
            'owner_phone' => $this->owner_phone,
            'owner_address' => $this->owner_address,
            'proof_type' => $this->proof_type ?: null,
            'proof_number' => $this->proof_number ?: null,
            'proof_number_2' => $this->proof_number_2 ?: null,
            'proof_date' => $this->proof_date ?: null,
            'allocation' => $this->allocation ?: null,
            'market_value' => $mv,
            'bank_value' => $bv,
            'liquidation_ratio' => $ratio,

            'vehicle_type' => $this->type === 'vehicle' ? ($this->vehicle_type ?: null) : null,
            'vehicle_ownership_status' => $this->type === 'vehicle' ? ($this->vehicle_ownership_status ?: null) : null,
            'vehicle_current_user' => $this->type === 'vehicle' ? ($this->vehicle_current_user ?: null) : null,
            'vehicle_brand' => $this->vehicle_brand ?: null,
            'vehicle_model' => $this->vehicle_model ?: null,
            'vehicle_plate_number' => $this->vehicle_plate_number ?: null,
            'vehicle_year' => $this->vehicle_year ?: null,
            'vehicle_color' => $this->vehicle_color ?: null,
            'vehicle_frame_number' => $this->vehicle_frame_number ?: null,
            'vehicle_engine_number' => $this->vehicle_engine_number ?: null,
            'vehicle_cc' => $this->vehicle_cc ?: null,

            'property_address' => $this->property_address ?: null,
            'property_surface_area' => $this->property_surface_area ?: null,
            'property_building_area' => $this->property_building_area ?: null,
            'peruntukan_tanah' => $this->peruntukan_tanah ?: null,
            'lebar_jalan' => $this->lebar_jalan ?: null,
            'kondisi_bangunan' => $this->kondisi_bangunan ?: null,
            'batas_utara' => $this->batas_utara ?: null,
            'batas_selatan' => $this->batas_selatan ?: null,
            'batas_timur' => $this->batas_timur ?: null,
            'batas_barat' => $this->batas_barat ?: null,
            'collateral_condition' => $this->collateral_condition ?: null,
            'material_pondasi' => $this->material_pondasi ?: null,
            'material_tembok' => $this->material_tembok ?: null,
            'material_atap' => $this->material_atap ?: null,
            'material_kusen' => $this->material_kusen ?: null,
            'material_daun_pintu' => $this->material_daun_pintu ?: null,

            'latitude' => $this->latitude ?: null,
            'longitude' => $this->longitude ?: null,
            'location_address' => $this->location_address ?: null,
            'village' => $this->village ?: null,
            'district' => $this->district ?: null,
            'regency' => $this->regency ?: null,
            'province' => $this->province ?: null,

            'survey_date' => $this->survey_date,
            'notes' => $this->notes ?: null,
            'status' => 'surveyed',
        ];

        if ($this->isEdit && $this->collateral) {
            $this->authorize('update', $this->collateral);
            $this->collateral->update($data);
            $collateral = $this->collateral;
        } else {
            $this->authorize('create', CollateralV2::class);
            $data['client_uuid'] = (string) Str::uuid();
            $data['surveyed_by'] = auth()->id();
            $collateral = CollateralV2::create($data);
        }

        // Handle uploaded photos
        if (!empty($this->photos)) {
            $photoService = app(CollateralPhotoService::class);
            $kind = $collateral->type === 'vehicle' ? 'vehicle' : 'property';
            $nextOrder = $collateral->photos()->count();

            foreach ($this->photos as $uploadedFile) {
                $nextOrder++;
                $photoService->storePhoto(
                    collateral: $collateral,
                    file: $uploadedFile,
                    kind: $kind,
                    clientUuid: (string) Str::uuid(),
                    sortOrder: $nextOrder
                );
            }
        }

        session()->flash('success', 'Data survei agunan berhasil disimpan.');
        return redirect()->route('v2.collaterals.index');
    }

    public function render()
    {
        return view('livewire.collaterals-v2.form')
            ->layout('layouts.dashboard', [
                'title' => $this->isEdit ? 'Edit Survei Agunan' : 'Tambah Survei Agunan Baru',
            ]);
    }
}
