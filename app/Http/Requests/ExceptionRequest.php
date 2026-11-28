<?php

namespace App\Http\Requests;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment && $this->user()->can('track', $shipment);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(Severity::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}
