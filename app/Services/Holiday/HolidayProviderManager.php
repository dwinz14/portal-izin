<?php

namespace App\Services\Holiday;

use App\Contracts\HolidayProviderInterface;
use App\Services\Holiday\Drivers\ApiCoIdDriver;
use InvalidArgumentException;

class HolidayProviderManager
{
    /** Cache driver yang sudah diinstansiasi agar tidak dibuat ulang. */
    private array $resolved = [];

    public function driver(?string $name = null): HolidayProviderInterface
    {
        $name ??= config('holiday.default', 'api_co_id');

        if (! isset($this->resolved[$name])) {
            $this->resolved[$name] = $this->resolve($name);
        }

        return $this->resolved[$name];
    }

    public function fetch(int $year): array
    {
        return $this->driver()->fetch($year);
    }

    private function resolve(string $name): HolidayProviderInterface
    {
        $config = config("holiday.drivers.{$name}", []);

        return match ($name) {
            'api_co_id' => new ApiCoIdDriver($config),
            // Tambahkan case baru di sini kalau suatu saat ganti/nambah provider lain
            default => throw new InvalidArgumentException(
                "Holiday provider [{$name}] tidak didukung. Pilihan: api_co_id."
            ),
        };
    }
}
