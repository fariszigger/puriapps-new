<?php

namespace App\Http\Requests\EvaluationV2;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollateralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_uuid' => 'nullable|uuid',
            'type' => 'required|string|in:certificate,vehicle,deposit',
            'owner_name' => 'required|string|max:255',
            'owner_ktp' => 'nullable|string|max:50',

            // Ownership & Proof
            'proof_type' => 'nullable|string|max:100',
            'proof_number' => 'nullable|string|max:100',
            'proof_number_2' => 'nullable|string|max:100',
            'proof_date' => 'nullable|date',
            'allocation' => 'nullable|string|max:255',

            // Valuations
            'market_value' => 'nullable|numeric|min:0',
            'bank_value' => 'nullable|numeric|min:0',

            // Vehicle Specifics
            'vehicle_brand' => 'nullable|string|max:100',
            'vehicle_model' => 'nullable|string|max:100',
            'vehicle_plate_number' => 'nullable|string|max:50',
            'vehicle_year' => 'nullable|string|max:10',
            'vehicle_color' => 'nullable|string|max:50',
            'vehicle_frame_number' => 'nullable|string|max:100',
            'vehicle_engine_number' => 'nullable|string|max:100',
            'vehicle_cc' => 'nullable|integer',

            // Property / Certificate Specifics
            'property_address' => 'nullable|string',
            'property_surface_area' => 'nullable|numeric|min:0',
            'property_building_area' => 'nullable|numeric|min:0',
            'peruntukan_tanah' => 'nullable|string|max:255',
            'lebar_jalan' => 'nullable|numeric|min:0',
            'kondisi_bangunan' => 'nullable|string|max:255',
            'material_pondasi' => 'nullable|string|max:255',
            'material_tembok' => 'nullable|string|max:255',
            'material_atap' => 'nullable|string|max:255',
            'material_kusen' => 'nullable|string|max:255',
            'material_daun_pintu' => 'nullable|string|max:255',

            // Geolocation & Address
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_address' => 'nullable|string',
            'village' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'regency' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'path_distance' => 'nullable|numeric|min:0',
            'location_image' => 'nullable|string',

            // Tax Valuation
            'tax_approach_method' => 'nullable|string|max:255',
            'tax_valuation_sources' => 'nullable|string',
            'tax_average_source_value' => 'nullable|numeric|min:0',
            'value_according_to_rule' => 'nullable|numeric|min:0',
            'value_according_to_liquidation' => 'nullable|numeric|min:0',
            'tax_final_value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',

            // Survey Metadata
            'survey_date' => 'nullable|date',
            'status' => 'nullable|string|in:draft,surveyed',
        ];
    }
}
