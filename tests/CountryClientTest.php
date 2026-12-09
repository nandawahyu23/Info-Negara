<?php
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/src/CountryClient.php';

/** Test 5: parser data negara (offline, memakai fixture JSON). */
class CountryClientTest extends TestCase
{
    public function test_normalize_extracts_required_fields(): void
    {
        $raw  = json_decode(file_get_contents(__DIR__ . '/fixtures/negara.json'), true);
        $data = CountryClient::normalize($raw[0]);

        $this->assertSame('Indonesia', $data['nama']);
        $this->assertSame('Jakarta', $data['ibu_kota']);
        $this->assertSame(273523621, $data['populasi']);
        $this->assertStringStartsWith('https://', $data['bendera']);
    }

    public function test_normalize_handles_missing_data(): void
    {
        $data = CountryClient::normalize(['name' => ['common' => 'Antarctica']]);
        $this->assertSame('-', $data['ibu_kota']);
        $this->assertSame(0, $data['populasi']);
    }
}
