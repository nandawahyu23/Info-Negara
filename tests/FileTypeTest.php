<?php
use PHPUnit\Framework\TestCase;

/**
 * Test 1-3: file ada, sintaks PHP valid, ada HTML.
 * Fitur baru dari anggota otomatis ikut dites selama
 * disimpan di folder pages/ (tidak perlu edit file ini).
 */
class FileTypeTest extends TestCase
{
    private function projectFiles(): array
    {
        $root  = dirname(__DIR__);
        $files = [$root . '/index.php', $root . '/config.php', $root . '/src/CountryClient.php'];
        foreach (glob($root . '/pages/*.php') as $page) {
            $files[] = $page;
        }
        return $files;
    }

    public function test_files_exist(): void
    {
        foreach ($this->projectFiles() as $file) {
            $this->assertFileExists($file, "File $file tidak ditemukan!");
        }
    }

    public function test_php_files_have_valid_syntax(): void
    {
        foreach ($this->projectFiles() as $file) {
            $output = [];
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
            $this->assertSame(0, $code, "Syntax error di $file: " . implode(' ', $output));
        }
    }

    public function test_page_files_contain_html_tags(): void
    {
        $root  = dirname(__DIR__);
        $pages = array_merge([$root . '/index.php'], glob($root . '/pages/*.php'));
        foreach ($pages as $file) {
            $this->assertMatchesRegularExpression(
                '/<html|<head|<body|<div|<p|<span/i',
                file_get_contents($file),
                "File $file bukan HTML yang valid!"
            );
        }
    }
}
