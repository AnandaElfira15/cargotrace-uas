<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('location')?->id;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('locations', 'name')->where('country', $this->input('country'))->ignore($id)],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'country_code' => ['nullable', 'string', 'size:2', 'alpha', 'uppercase'],
            'continent' => ['nullable', 'string', 'max:32'],
            'timezone' => ['nullable', 'timezone'],
            'type' => ['required', Rule::in(Location::TYPES)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
