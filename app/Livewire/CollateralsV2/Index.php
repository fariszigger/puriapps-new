<?php

namespace App\Livewire\CollateralsV2;

use App\Models\CollateralV2;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    public string $search = '';
    public string $typeFilter = '';
    public int $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'typeFilter' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $collateral = CollateralV2::findOrFail($id);
        $this->authorize('delete', $collateral);

        $collateral->delete();
        session()->flash('success', 'Data agunan berhasil dihapus.');
    }

    public function render()
    {
        $this->authorize('viewAny', CollateralV2::class);

        $query = CollateralV2::with(['surveyor', 'photos']);

        if (!empty($this->search)) {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('owner_name', 'like', "%{$s}%")
                    ->orWhere('proof_number', 'like', "%{$s}%")
                    ->orWhere('location_address', 'like', "%{$s}%")
                    ->orWhere('village', 'like', "%{$s}%")
                    ->orWhere('district', 'like', "%{$s}%")
                    ->orWhere('regency', 'like', "%{$s}%")
                    ->orWhere('vehicle_plate_number', 'like', "%{$s}%")
                    ->orWhereHas('surveyor', function ($sq) use ($s) {
                        $sq->where('name', 'like', "%{$s}%");
                    });
            });
        }

        if (!empty($this->typeFilter)) {
            $query->where('type', $this->typeFilter);
        }

        $collaterals = $query->orderBy('id', 'desc')->paginate($this->perPage);

        return view('livewire.collaterals-v2.index', [
            'collaterals' => $collaterals,
        ])->layout('layouts.dashboard', ['title' => 'Survei Agunan']);
    }
}
