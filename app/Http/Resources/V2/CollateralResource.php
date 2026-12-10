<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollateralResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'type' => $this->type,
            'owner_name' => $this->owner_name,
            'owner_ktp' => $this->owner_ktp,

            // Proof
            'proof_type' => $this->proof_type,
            'proof_number' => $this->proof_number,
            'proof_number_2' => $this->proof_number_2,
            'proof_date' => $this->proof_date?->format('Y-m-d'),
            'allocation' => $this->allocation,

            // Valuation
            'market_value' => (float) $this->market_value,
            'bank_value' => (float) $this->bank_value,

            // Pivot values when attached to an evaluation
            'pivot' => $this->whenPivotLoaded('collateral_evaluation_v2', function () {
                return [
                    'market_value' => (float) $this->pivot->market_value,
                    'bank_value' => (float) $this->pivot->bank_value,
                ];
            }),

            // Vehicle Specifics
            'vehicle_brand' => $this->vehicle_brand,
            'vehicle_model' => $this->vehicle_model,
            'vehicle_plate_number' => $this->vehicle_plate_number,
            'vehicle_year' => $this->vehicle_year,
            'vehicle_color' => $this->vehicle_color,
            'vehicle_frame_number' => $this->vehicle_frame_number,
            'vehicle_engine_number' => $this->vehicle_engine_number,
            'vehicle_cc' => $this->vehicle_cc,

            // Property Specifics
            'property_address' => $this->property_address,
            'property_surface_area' => $this->property_surface_area ? (float) $this->property_surface_area : null,
            'property_building_area' => $this->property_building_area ? (float) $this->property_building_area : null,
            'peruntukan_tanah' => $this->peruntukan_tanah,
            'lebar_jalan' => $this->lebar_jalan ? (float) $this->lebar_jalan : null,
            'kondisi_bangunan' => $this->kondisi_bangunan,
            'material_pondasi' => $this->material_pondasi,
            'material_tembok' => $this->material_tembok,
            'material_atap' => $this->material_atap,
            'material_kusen' => $this->material_kusen,
            'material_daun_pintu' => $this->material_daun_pintu,

            // Geolocation & Address
            'latitude' => $this->latitude ? (float) $this->latitude : null,
            'longitude' => $this->longitude ? (float) $this->longitude : null,
            'location_address' => $this->location_address,
            'village' => $this->village,
            'district' => $this->district,
            'regency' => $this->regency,
            'province' => $this->province,
            'path_distance' => $this->path_distance ? (float) $this->path_distance : null,
            'location_image' => $this->location_image,

            // Tax Valuation
            'tax_approach_method' => $this->tax_approach_method,
            'tax_valuation_sources' => $this->tax_valuation_sources,
            'tax_average_source_value' => (float) $this->tax_average_source_value,
            'value_according_to_rule' => (float) $this->value_according_to_rule,
            'value_according_to_liquidation' => (float) $this->value_according_to_liquidation,
            'tax_final_value' => (float) $this->tax_final_value,
            'notes' => $this->notes,

            // Survey Metadata
            'surveyor' => $this->surveyor ? [
                'id' => $this->surveyor->id,
                'name' => $this->surveyor->name,
            ] : null,
            'survey_date' => $this->survey_date?->format('Y-m-d'),
            'status' => $this->status,

            'photos' => $this->whenLoaded('photos', function () {
                return $this->photos->map(function ($photo) {
                    return [
                        'id' => $photo->id,
                        'client_uuid' => $photo->client_uuid,
                        'kind' => $photo->kind,
                        'path' => $photo->path,
                        'thumbnail_path' => $photo->thumbnail_path,
                        'sort_order' => $photo->sort_order,
                    ];
                });
            }),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
