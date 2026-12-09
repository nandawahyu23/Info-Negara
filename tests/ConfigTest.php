<?php
use PHPUnit\Framework\TestCase;

/** Test 4: konfigurasi API valid (URL tidak boleh kosong, key tidak ditulis di kode). */
class ConfigTest extends TestCase
{
    public function test_base_url_not_empty_and_valid(): void
    {
        $config = require dirname(__DIR__) . '/config.php';
        $this->assertNotEmpty($config['base_url'], 'base_url tidak boleh kosong!');
        $this->assertNotFalse(filter_var($config['base_url'], FILTER_VALIDATE_URL), 'base_url bukan URL valid!');
    }

    public function test_api_key_is_not_hardcoded(): void
    {
        $source = file_get_contents(dirname(__DIR__) . '/config.php');
        $this->assertStringContainsString("getenv('COUNTRIES_API_KEY')", $source,
            'API Key harus dibaca dari environment/GitHub Secret, bukan ditulis langsung.');
    }
}
