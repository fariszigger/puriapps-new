<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollateralV2 extends Model
{
    use HasFactory;

    protected $table = 'collaterals_v2';

    protected $guarded = ['id'];

    protected $casts = [
        'survey_date' => 'date',
        'proof_date' => 'date',
        'market_value' => 'float',
        'bank_value' => 'float',
        'liquidation_ratio' => 'float',
        'property_surface_area' => 'float',
        'property_building_area' => 'float',
        'lebar_jalan' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'path_distance' => 'float',
        'tax_average_source_value' => 'float',
        'value_according_to_rule' => 'float',
        'value_according_to_liquidation' => 'float',
        'tax_final_value' => 'float',
        'vehicle_cc' => 'integer',
    ];

    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyed_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CollateralV2Photo::class, 'collateral_v2_id')->orderBy('sort_order');
    }

    public function evaluations(): BelongsToMany
    {
        return $this->belongsToMany(EvaluationV2::class, 'collateral_evaluation_v2', 'collateral_v2_id', 'evaluation_v2_id')
            ->withPivot(['market_value', 'bank_value'])
            ->withTimestamps();
    }

    public function getMarketValueAttribute($value)
    {
        return $this->pivot?->market_value ?? $value;
    }

    public function getBankValueAttribute($value)
    {
        return $this->pivot?->bank_value ?? $value;
    }

    public function getPropertyImage1Attribute()
    {
        return $this->photos->where('type', 'property_image_1')->first()?->path
            ?? $this->photos->values()->get(0)?->path;
    }

    public function getPropertyImage2Attribute()
    {
        return $this->photos->where('type', 'property_image_2')->first()?->path
            ?? $this->photos->values()->get(1)?->path;
    }

    public function getPropertyImage3Attribute()
    {
        return $this->photos->where('type', 'property_image_3')->first()?->path
            ?? $this->photos->values()->get(2)?->path;
    }

    public function getPropertyImage4Attribute()
    {
        return $this->photos->where('type', 'property_image_4')->first()?->path
            ?? $this->photos->values()->get(3)?->path;
    }

    public function getVehicleImage1Attribute()
    {
        return $this->photos->where('type', 'vehicle_image_1')->first()?->path
            ?? $this->photos->values()->get(0)?->path;
    }

    public function getVehicleImage2Attribute()
    {
        return $this->photos->where('type', 'vehicle_image_2')->first()?->path
            ?? $this->photos->values()->get(1)?->path;
    }

    public function getVehicleImage3Attribute()
    {
        return $this->photos->where('type', 'vehicle_image_3')->first()?->path
            ?? $this->photos->values()->get(2)?->path;
    }

    public function getVehicleImage4Attribute()
    {
        return $this->photos->where('type', 'vehicle_image_4')->first()?->path
            ?? $this->photos->values()->get(3)?->path;
    }
}
