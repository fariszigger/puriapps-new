<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use HasFactory;

    public const TYPES = [
        'Kantor Kas',
        'Kantor Cabang',
    ];

    protected $fillable = [
        'name',
        'type',
        'address',
    ];

    public function aoReports()
    {
        return $this->hasMany(OfficeAoReport::class);
    }

    public function accountOfficers()
    {
        return User::role('AO')
            ->where('office_branch', $this->name)
            ->orderBy('name')
            ->get();
    }

    public function headOfOffice(): ?User
    {
        $roleNames = \Spatie\Permission\Models\Role::whereIn('name', [
            'Kepala Kantor Kas',
            'Kepala Kantor Cabang',
        ])->pluck('name')->all();

        if (empty($roleNames)) {
            return null;
        }

        return User::role($roleNames)
            ->where('office_branch', $this->name)
            ->first();
    }
}
