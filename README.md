# 🌍 Info Negara (REST Client PHP)

Aplikasi REST Client sederhana untuk menampilkan **nama, ibu kota, populasi, dan bendera** negara
dari [REST Countries API](https://restcountries.com) (gratis, **tanpa API Key**).

## Struktur
```
Info-Negara/
├── .github/
│   └── workflows/
│       └── php-test.yml          # workflow GitHub Actions
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       ├── app.js
│       └── favorites.js
├── pages/                        # fitur tambahan
│   ├── compare.php
│   ├── detail.php
│   ├── favorites.php
│   └── statistics.php
├── src/
│   └── CountryClient.php         # REST client
├── tests/
│   ├── fixtures/
│   │   └── negara.json
│   ├── ApiResponseTest.php
│   ├── ConfigTest.php
│   ├── CountryClientTest.php
│   └── FileTypeTest.php
├── .env.example
├── .gitignore
├── composer.json
├── phpunit.xml
├── config.php
├── index.php
└── README.md
```

## Menjalankan
```bash
composer install
php -S localhost:8000      # buka http://localhost:8000
vendor/bin/phpunit         # jalankan test
```

## Alur Developer (menambah fitur)
1. `git checkout main && git pull origin main`
2. `git checkout -b feature/nama-fitur`
3. Buat file fitur di folder `pages/` (contoh: `pages/benua.php`). Gunakan `pages/detail.php` sebagai contoh:
   - `require_once __DIR__ . '/../src/CountryClient.php';`
   - `$config = require __DIR__ . '/../config.php';`
   - Tulis HTML lengkap (`<!doctype html>`, `<head>`, `<body>`)
4. Fitur otomatis muncul sebagai tombol menu di `index.php` dan **otomatis dites** (file ada, sintaks valid, ada HTML).
5. Jika fitur butuh data baru dari API, tambahkan method di `CountryClient` (koordinasi dengan Maintainer) dan tulis test-nya di `tests/`.
6. `git add . && git commit -m "feat: ..." && git push origin feature/nama-fitur`
7. Buat Pull Request (`Closes #n`), minta review Maintainer.

## Test Case
| # | Test | File |
|---|------|------|
| 1 | File proyek ada | `FileTypeTest::test_files_exist` |
| 2 | Sintaks PHP valid (`php -l`) | `FileTypeTest::test_php_files_have_valid_syntax` |
| 3 | File halaman berisi HTML | `FileTypeTest::test_page_files_contain_html_tags` |
| 4 | Konfigurasi: base URL valid & API key dari env | `ConfigTest` |
| 5 | Parser data negara (nama, ibu kota, populasi, bendera) | `CountryClientTest` |
| 6 | Response code API = 200 | `ApiResponseTest::test_response_code_is_200` |
| 7 | Response API = JSON valid & field lengkap | `ApiResponseTest::test_response_is_valid_json_with_required_fields` |

## GitHub Secret (opsional)
REST Countries tidak butuh API key. Jika nanti memakai API lain yang butuh key:
`Settings → Secrets and variables → Actions → New repository secret` dengan nama `COUNTRIES_API_KEY`.
Workflow sudah meneruskannya sebagai environment variable; `config.php` membacanya lewat `getenv()`.
