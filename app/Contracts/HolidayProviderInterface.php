<?php

namespace App\Contracts;

interface HolidayProviderInterface
{
    /**
     * Ambil daftar hari libur untuk satu tahun dari sumber eksternal.
     *
     * @return array<int, array{date: string|null, name: string, type: string|null}>
     *
     * @throws \App\Exceptions\HolidayProviderException Jika gagal mengambil/membaca data.
     */
    public function fetch(int $year): array;
}
