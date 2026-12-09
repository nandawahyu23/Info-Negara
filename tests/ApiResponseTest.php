
<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/src/CountryClient.php';

class ApiResponseTest extends TestCase
{
    private function getClient(): CountryClient
    {
        return new CountryClient(
            require dirname(__DIR__) . '/config.php'
        );
    }

    /**
     * Test koneksi API sungguhan.
     */
    public function test_response_code_is_200(): void
    {
        $client = $this->getClient();

        $res = $client->request(
            '/codes.alpha_2/ID'
        );

        if ($res['status'] === 0) {
            $this->markTestSkipped(
                'API tidak dapat dijangkau (offline).'
            );
        }

        $this->assertSame(
            200,
            $res['status'],
            'Response code harus 200!'
        );
    }

    /**
     * Test JSON menggunakan fixture lokal.
     */
    public function test_response_is_valid_json_with_required_fields(): void
    {
        $fixture = dirname(__DIR__) . '/tests/fixtures/negara.json';

        $this->assertFileExists(
            $fixture,
            'File fixture negara.json tidak ditemukan!'
        );

        $body = file_get_contents($fixture);

        $json = json_decode($body, true);

        $this->assertSame(
            JSON_ERROR_NONE,
            json_last_error(),
            'Response bukan JSON valid!'
        );

        $this->assertIsArray($json);
        $this->assertNotEmpty($json);

        $country = CountryClient::normalize($json[0]);

        $this->assertSame('Indonesia', $country['nama']);

        $this->assertSame('Jakarta', $country['ibu_kota']);

        $this->assertGreaterThan(
            0,
            $country['populasi']
        );

        $this->assertNotEmpty($country['bendera']);

        $this->assertSame('ID', $country['kode']);
    }
}
