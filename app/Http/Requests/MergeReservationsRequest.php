<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MergeReservationsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'target_reservation_id' => ['required', 'ulid'],
            'source_reservation_ids' => ['required', 'list', 'min:1', 'max:20'],
            'source_reservation_ids.*' => ['required', 'ulid', 'distinct:ignore_case', 'different:target_reservation_id'],
            'description' => ['nullable', 'string', 'max:16383'],
            'preview_token' => [$this->routeIs('reservations.mergeReservations') ? 'required' : 'nullable', 'string', 'size:64'],
        ];
    }
}
