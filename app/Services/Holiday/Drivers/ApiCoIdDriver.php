<?php

namespace App\Services\Holiday\Drivers;

use App\Contracts\HolidayProviderInterface;
use App\Exceptions\HolidayProviderException;
use Illuminate\Support\Facades\Http;

/**
 * Driver untuk api.co.id — https://docs.api.co.id/products/indonesian-holidays/
 */
class ApiCoIdDriver implements HolidayProviderInterface
{
    public function __construct(private array $config) {}

    public function fetch(int $year): array
    {
        $baseUrl = rtrim($this->config['url'] ?? 'https://use.api.co.id', '/');
        $key = $this->config['key'] ?? '';
        $timeout = (int) ($this->config['timeout'] ?? 15);

        if ($key === '') {
            throw new HolidayProviderException(
                'HOLIDAY_API_COID_KEY belum diisi di .env.'
            );
        }

        $items = [];
        $page = 1;
        $totalPage = 1;

        // Ambil seluruh data berdasarkan tahun dan pagination.
        do {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders(['x-api-co-id' => $key])
                    ->get("{$baseUrl}/holidays/indonesia/", [
                        'year' => $year,
                        'page' => $page,
                    ]);
            } catch (\Throwable $e) {
                throw new HolidayProviderException(
                    'Gagal terhubung ke api.co.id: ' . $e->getMessage(),
                    0,
                    $e
                );
            }

            if ($response->failed()) {
                throw new HolidayProviderException(
                    'api.co.id merespons dengan status ' . $response->status() . '.'
                );
            }

            $body = $response->json();

            if (! ($body['is_success'] ?? false)) {
                throw new HolidayProviderException(
                    'api.co.id: ' . ($body['message'] ?? 'Gagal mengambil data.')
                );
            }

            $items = array_merge($items, $body['data'] ?? []);

            $totalPage = (int) ($body['paging']['total_page'] ?? 1);

            $page++;
        } while ($page <= $totalPage && $page <= 20);

        // Filter hanya Public Holiday dan Joint Holiday.
        $items = collect($items)->filter(fn($item) => in_array(
            $item['type'] ?? '',
            ['Public Holiday', 'Joint Holiday'],
            true
        ));

        if ($items->isEmpty()) {
            throw new HolidayProviderException(
                "Tidak ada data hari libur dari api.co.id untuk tahun {$year}."
            );
        }

        // Mapping vocabulary api.co.id ke vocabulary internal aplikasi.
        return $items->map(fn($item) => [
            'date' => $item['date'] ?? null,
            'name' => trim((string) ($item['name'] ?? '')),
            'type' => ($item['type'] ?? '') === 'Joint Holiday'
                ? 'joint_leave'
                : 'national_holiday',
        ])->values()->all();
    }
}
