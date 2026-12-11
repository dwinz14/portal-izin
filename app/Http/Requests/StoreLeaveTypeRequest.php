<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\GuardsDayCountMode;

class StoreLeaveTypeRequest extends FormRequest
{
    use GuardsDayCountMode;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:leave_types,name'],
            'quota' => ['required', 'integer', 'min:0'],
            'gender' => ['nullable', 'in:L,P'],
            'min_years' => ['required', 'integer', 'min:0'],
            'advance_notice_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['boolean'],
            'is_annual_leave' => ['boolean'],
            'counts_calendar_days' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis cuti wajib diisi.',
            'name.unique' => 'Nama jenis cuti sudah terdaftar.',
            'quota.required' => 'Kuota wajib diisi.',
            'quota.min' => 'Kuota tidak boleh negatif.',
            'advance_notice_days.required' => 'Batas pengajuan wajib diisi (isi 0 jika tanpa aturan mendadak).',
            'advance_notice_days.integer' => 'Batas pengajuan harus berupa angka bulat.',
            'advance_notice_days.min' => 'Batas pengajuan tidak boleh negatif.',
            'advance_notice_days.max' => 'Batas pengajuan maksimal 365 hari.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalisasi nama sebelum validasi
        if ($this->has('name')) {
            $this->merge([
                'name' => strtolower(strip_tags(trim($this->name))),
            ]);
        }
    }
}
