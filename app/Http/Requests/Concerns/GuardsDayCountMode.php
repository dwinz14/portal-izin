<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;

/** Cuti tahunan kuotanya dikurangi cuti bersama (basis hari kerja), jadi tidak boleh menghitung semua hari kalender. */
trait GuardsDayCountMode
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->boolean('counts_calendar_days') && $this->boolean('is_annual_leave')) {
                $validator->errors()->add(
                    'counts_calendar_days',
                    'Cuti tahunan tidak dapat menghitung semua hari kalender, karena kuotanya sudah dikurangi cuti bersama.'
                );
            }
        });
    }
}
