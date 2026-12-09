
<?php

/**
 * REST Client untuk REST Countries API v5.
 *
 * Fitur:
 * - Mengambil seluruh negara dengan pagination.
 * - Mengambil detail negara berdasarkan kode ISO alpha-2.
 * - Mengirim API Key dari config.php (.env).
 * - Normalisasi data API v5 dan v3.
 * - Fallback URL bendera melalui Flag CDN resmi.
 * - Membersihkan data kosong dan N/A.
 * - Kompatibel dengan PHP 8.5.
 */

class CountryClient
{
    public const FIELDS =
        'names.common,codes.alpha_2,capitals,population,flag.url_png,flag.url_svg';

    private array $config;

    private const DEFAULT_URL =
        'https://api.restcountries.com/countries/v5';

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Mengirim GET request ke REST Countries API.
     */
    public function request(string $path): array
    {
        $baseUrl = rtrim(
            $this->config['base_url'] ?? self::DEFAULT_URL,
            '/'
        );

        $path = ltrim($path, '/');

        if ($path === '' || str_starts_with($path, '?')) {
            $url = $baseUrl . $path;
        } else {
            $url = $baseUrl . '/' . $path;
        }

        // Header request.
        $headers = [
            'Accept: application/json',
            'User-Agent: Info-Negara/1.0'
        ];

        // Mengambil API Key dari config.php.
        $apiKey = trim($this->config['api_key'] ?? '');

        if ($apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => $this->config['timeout'] ?? 15,
                'ignore_errors' => true,
                'follow_location' => 1,
                'max_redirects' => 10,
                'protocol_version' => 1.1
            ]
        ]);

        $body = @file_get_contents($url, false, $context);

        // Membaca status HTTP.
        $status = 0;

        if (function_exists('http_get_last_response_headers')) {
            $responseHeaders =
                http_get_last_response_headers() ?: [];
        } else {
            // Kompatibilitas PHP versi lama.
            $responseHeaders = $http_response_header ?? [];
        }

        foreach ($responseHeaders as $header) {
            if (preg_match(
                '#^HTTP/\S+\s+(\d{3})#',
                $header,
                $matches
            )) {
                $status = (int) $matches[1];
            }
        }

        return [
            'status' => $status,
            'body' => $body === false ? '' : $body
        ];
    }

    /**
     * Mengambil seluruh negara menggunakan pagination.
     */
    public function getAll(): array
    {
        $countries = [];

        $offset = 0;
        $limit = 100;

        do {
            $query = http_build_query([
                'limit' => $limit,
                'offset' => $offset,
                'response_fields' => self::FIELDS
            ]);

            $res = $this->request('?' . $query);

            if ($res['status'] !== 200) {
                return [];
            }

            $response = json_decode($res['body'], true);

            if (!is_array($response)) {
                return [];
            }

            // Memastikan respons API berhasil.
            $objects = $response['data']['objects'] ?? null;

            if (!is_array($objects)) {
                return [];
            }

            // Normalisasi setiap negara.
            foreach ($objects as $country) {
                if (is_array($country)) {
                    $countries[] = self::normalize($country);
                }
            }

            // Membaca metadata pagination.
            $meta = $response['data']['meta'] ?? [];

            $more = $meta['more'] ?? false;

            $count = count($objects);

            // Menghentikan pagination jika tidak ada data.
            if (!$more || $count === 0) {
                break;
            }

            $offset += $count;

        } while ($offset < 10000);

        // Mengurutkan negara A-Z.
        usort(
            $countries,
            fn($a, $b) => strcasecmp(
                $a['nama'],
                $b['nama']
            )
        );

        return $countries;
    }

    /**
     * Mengambil satu negara berdasarkan kode ISO alpha-2.
     *
     * Contoh: ID = Indonesia.
     */
    public function getByCode(string $code): ?array
    {
        $code = strtoupper(
            preg_replace('/[^a-zA-Z]/', '', $code)
        );

        if (strlen($code) !== 2) {
            return null;
        }

        $query = http_build_query([
            'response_fields' => self::FIELDS
        ]);

        $res = $this->request(
            'codes.alpha_2/' .
            rawurlencode($code) .
            '?' . $query
        );

        if ($res['status'] !== 200) {
            return null;
        }

        $response = json_decode($res['body'], true);

        if (!is_array($response)) {
            return null;
        }

        $objects = $response['data']['objects'] ?? [];

        if (!isset($objects[0]) || !is_array($objects[0])) {
            return null;
        }

        return self::normalize($objects[0]);
    }

    /**
     * Membersihkan nilai kosong.
     */
    private static function cleanValue(
        mixed $value,
        string $default = '-'
    ): string {
        if (!is_string($value) && !is_numeric($value)) {
            return $default;
        }

        $value = trim((string) $value);

        if (
            $value === '' ||
            strtoupper($value) === 'N/A' ||
            strtoupper($value) === 'NULL' ||
            $value === '-'
        ) {
            return $default;
        }

        return $value;
    }

    /**
     * Normalisasi data negara.
     * Mendukung format API v5 dan v3.
     */
    public static function normalize(array $raw): array
    {
        // Nama negara.
        $nama = self::cleanValue(
            $raw['names']['common']
                ?? $raw['name']['common']
                ?? null
        );

        // Kode negara.
        $kode = strtoupper(
            self::cleanValue(
                $raw['codes']['alpha_2']
                    ?? $raw['cca2']
                    ?? null,
                ''
            )
        );

        // Ibu kota.
        $ibuKota = '-';

        $capital = $raw['capitals'][0]
            ?? $raw['capital'][0]
            ?? null;

        if (is_array($capital)) {
            $ibuKota = self::cleanValue(
                $capital['name'] ?? null
            );
        } elseif (is_string($capital)) {
            $ibuKota = self::cleanValue($capital);
        }

        // Bendera dari API.
        $bendera = self::cleanValue(
            $raw['flag']['url_png']
                ?? $raw['flag']['url_svg']
                ?? $raw['flags']['png']
                ?? null,
            ''
        );

        // Fallback bendera menggunakan kode ISO.
        // Menggunakan Flag CDN resmi REST Countries.
        if ($bendera === '' && $kode !== '') {
            $bendera = sprintf(
                'https://flags.restcountries.com/v5/w320/%s.png',
                strtolower($kode)
            );
        }

        // Populasi.
        $populasi = $raw['population'] ?? 0;

        if (!is_numeric($populasi)) {
            $populasi = 0;
        }

        return [
            'kode' => $kode,
            'nama' => $nama,
            'ibu_kota' => $ibuKota,
            'populasi' => (int) $populasi,
            'bendera' => $bendera
        ];
    }
}
