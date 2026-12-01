<?php

namespace App\Http\Requests;

use App\Models\ApprovalDelegation;
use Illuminate\Foundation\Http\FormRequest;

class StoreApprovalDelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ApprovalDelegation::class) ?? false;
    }

    public function rules(): array
    {
        // Kelayakan penerima (kantor/grup, status, bukan diri sendiri) diputuskan di
        // ApprovalDelegationService agar hanya ada satu tempat aturannya.
        return [
            'delegate_id' => ['required', 'integer'],
            'start_date'  => ['required', 'date', 'after_or_equal:today'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'reason'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'delegate_id.required'       => 'Pilih penerima delegasi.',
            'delegate_id.integer'        => 'Penerima delegasi tidak valid.',
            'start_date.required'        => 'Tanggal mulai wajib diisi.',
            'start_date.date'            => 'Tanggal mulai tidak valid.',
            'start_date.after_or_equal'  => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.required'          => 'Tanggal selesai wajib diisi.',
            'end_date.date'              => 'Tanggal selesai tidak valid.',
            'end_date.after_or_equal'    => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'reason.max'                 => 'Alasan maksimal 255 karakter.',
        ];
    }
}
