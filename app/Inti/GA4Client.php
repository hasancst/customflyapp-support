<?php

namespace App\Inti;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class GA4Client
{
    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const REPORT_ENDPOINT = 'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport';

    /**
     * Ambil konfigurasi Google Analytics 4 dari tabel pengaturan.
     */
    public function getConfig(): array
    {
        try {
            $rows = DB::table('pengaturan')
                ->whereIn('kunci', [
                    'ga_aktif',
                    'ga_measurement_id',
                    'ga_stream_id',
                    'ga_property_id',
                    'ga_service_account_json',
                ])
                ->pluck('nilai', 'kunci')
                ->toArray();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $measurementId = trim((string) ($rows['ga_measurement_id'] ?? ''));
        $streamId = trim((string) ($rows['ga_stream_id'] ?? ''));
        $propertyId = trim((string) ($rows['ga_property_id'] ?? ''));
        $serviceJson = trim((string) ($rows['ga_service_account_json'] ?? ''));
        $aktif = ($rows['ga_aktif'] ?? '1') === '1';

        return [
            'aktif' => $aktif,
            'measurement_id' => $measurementId,
            'stream_id' => $streamId,
            'property_id' => $propertyId,
            'has_service_account' => $serviceJson !== '',
            'tracking_ready' => $aktif && $measurementId !== '',
            'api_ready' => $aktif && $propertyId !== '' && $serviceJson !== '',
            'service_account_json' => $serviceJson,
        ];
    }

    /**
     * Ambil ringkasan metrik GA4 Data API v1beta untuk N hari terakhir.
     */
    public function getSummaryReport(int $days = 7): array
    {
        $config = $this->getConfig();
        if (!$config['api_ready']) {
            return [
                'connected' => false,
                'reason' => $config['tracking_ready']
                    ? 'Property ID dan Service Account JSON belum dikonfigurasi untuk menarik metrik API.'
                    : 'Pelacakan GA4 belum aktif.',
            ];
        }

        $days = max(1, min(90, $days));
        $cacheKey = 'ga4_summary_' . $config['property_id'] . '_' . $days;

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($config, $days) {
            try {
                $creds = json_decode($config['service_account_json'], true);
                if (!is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
                    return [
                        'connected' => false,
                        'reason' => 'Format Service Account JSON tidak valid.',
                    ];
                }

                $token = $this->fetchAccessToken($creds);
                if (!$token) {
                    return [
                        'connected' => false,
                        'reason' => 'Gagal mendapatkan access token OAuth2 dari Google.',
                    ];
                }

                $url = sprintf(self::REPORT_ENDPOINT, urlencode($config['property_id']));
                $response = Http::withToken($token)
                    ->timeout(8)
                    ->post($url, [
                        'dateRanges' => [
                            ['startDate' => $days . 'daysAgo', 'endDate' => 'today'],
                        ],
                        'metrics' => [
                            ['name' => 'activeUsers'],
                            ['name' => 'sessions'],
                            ['name' => 'screenPageViews'],
                            ['name' => 'averageSessionDuration'],
                        ],
                    ]);

                if (!$response->successful()) {
                    return [
                        'connected' => false,
                        'reason' => 'GA4 API error HTTP ' . $response->status(),
                    ];
                }

                $values = $response->json('rows.0.metricValues') ?? [];

                return [
                    'connected' => true,
                    'days' => $days,
                    'activeUsers' => (int) ($values[0]['value'] ?? 0),
                    'sessions' => (int) ($values[1]['value'] ?? 0),
                    'pageViews' => (int) ($values[2]['value'] ?? 0),
                    'avgSessionDuration' => round((float) ($values[3]['value'] ?? 0), 1),
                    'topPages' => $this->fetchTopPages($token, $config['property_id'], $days),
                ];
            } catch (\Throwable $e) {
                return [
                    'connected' => false,
                    'reason' => 'Koneksi GA4 gagal: ' . $e->getMessage(),
                ];
            }
        });
    }

    private function fetchTopPages(string $token, string $propertyId, int $days): array
    {
        $url = sprintf(self::REPORT_ENDPOINT, urlencode($propertyId));
        $response = Http::withToken($token)
            ->timeout(8)
            ->post($url, [
                'dateRanges' => [
                    ['startDate' => $days . 'daysAgo', 'endDate' => 'today'],
                ],
                'dimensions' => [
                    ['name' => 'pagePath'],
                ],
                'metrics' => [
                    ['name' => 'screenPageViews'],
                ],
                'limit' => 5,
            ]);

        if (!$response->successful()) {
            return [];
        }

        $rows = $response->json('rows') ?? [];
        $pages = [];
        foreach ($rows as $row) {
            $pages[] = [
                'path' => (string) ($row['dimensionValues'][0]['value'] ?? '/'),
                'views' => (int) ($row['metricValues'][0]['value'] ?? 0),
            ];
        }

        return $pages;
    }

    private function fetchAccessToken(array $creds): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $unsigned = $header . '.' . $claims;
        $signature = '';
        if (!openssl_sign($unsigned, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
            return null;
        }

        $jwt = $unsigned . '.' . $this->base64UrlEncode($signature);
        $response = Http::asForm()->timeout(8)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (!$response->successful()) {
            return null;
        }

        return $response->json('access_token');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

