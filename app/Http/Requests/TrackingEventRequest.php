<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment && $this->user()->can('track', $shipment);
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::in(TrackingService::allowedTypes())],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:1000'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }
}
