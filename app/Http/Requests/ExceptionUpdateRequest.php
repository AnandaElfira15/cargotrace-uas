<?php

namespace App\Http\Requests;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ExceptionStatus::class)],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
