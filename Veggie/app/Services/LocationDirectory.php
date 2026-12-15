<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LocationDirectory
{
    public function provinces(string $version): array
    {
        return $this->fetch($version, 'p/');
    }

    public function districts(string $province): array
    {
        return $this->fetch('v1', 'p/' . $province, 'districts');
    }

    public function wards(string $version, string $parent): array
    {
        $path = ($version === 'v1' ? 'd/' : 'p/') . $parent;

        return $this->fetch($version, $path, 'wards');
    }

    private function fetch(string $version, string $path, ?string $children = null): array
    {
        $key = 'location-directory:' . $version . ':' . $path . ':' . ($children ?? 'list');

        return Cache::remember($key, now()->addDay(), function () use ($version, $path, $children) {
            try {
                $response = Http::acceptJson()->timeout(8)->get(
                    'https://provinces.open-api.vn/api/' . $version . '/' . $path,
                    $children ? ['depth' => 2] : []
                )->throw();
                $result = $children ? $response->json($children) : $response->json();
                if (!is_array($result) || !array_is_list($result)) {
                    throw new \UnexpectedValueException('Invalid location directory response.');
                }

                return array_map(fn ($item) => [
                    'code' => (string) $item['code'],
                    'name' => $item['name'],
                ], $result);
            } catch (\Throwable $exception) {
                Log::warning('Location directory request failed', [
                    'version' => $version,
                    'operation' => $children ?? 'provinces',
                    'exception' => get_class($exception),
                ]);
                throw new HttpException(503, 'Không thể tải dữ liệu địa phương. Vui lòng thử lại.', $exception);
            }
        });
    }
}
