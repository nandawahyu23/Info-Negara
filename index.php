<?php

require_once __DIR__ . '/src/CountryClient.php';

$config = require __DIR__ . '/config.php';

$client = new CountryClient($config);
$countries = $client->getAll();

if (!is_array($countries)) {
    $countries = [];
}

$q = trim((string) ($_GET['q'] ?? ''));

// Fungsi keamanan HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Membersihkan data kosong.
function displayValue($value): string
{
    $text = trim((string) $value);

    if ($text === '' || in_array(strtoupper($text), ['N/A', 'NULL', '-'], true)) {
        return 'Tidak tersedia';
    }

    return $text;
}

// Kode negara harus 2 huruf (ISO alpha-2).
function validCode($code): bool
{
    return (bool) preg_match('/^[A-Z]{2}$/', strtoupper(trim((string) $code)));
}

// URL bendera: utamakan dari API, cadangan dari flagcdn.
function flagUrl(array $c): string
{
    $flag = trim((string) ($c['bendera'] ?? ''));

    if ($flag !== '') {
        return $flag;
    }

    $code = strtolower(trim((string) ($c['kode'] ?? '')));

    return validCode($code) ? 'https://flagcdn.com/w320/' . $code . '.png' : '';
}

// Angka ringkas: 1,4 miliar / 38 juta / 12 ribu.
function ringkas(int $n): string
{
    $fmt = function (float $v): string {
        return rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    };

    if ($n >= 1000000000) return $fmt($n / 1000000000) . ' miliar';
    if ($n >= 1000000)    return $fmt($n / 1000000) . ' juta';
    if ($n >= 1000)       return $fmt($n / 1000) . ' ribu';

    return number_format($n, 0, ',', '.');
}

// Samakan huruf besar/kecil dan aksen untuk pencarian.
function normalisasi($teks): string
{
    $teks = mb_strtolower(trim((string) $teks), 'UTF-8');

    if (class_exists('Normalizer')) {
        $teks = Normalizer::normalize($teks, Normalizer::FORM_D);
        $teks = preg_replace('/\p{Mn}/u', '', $teks);
    }

    return $teks;
}

// Urutkan A–Z.
usort($countries, fn($a, $b) => strcasecmp(
    (string) ($a['nama'] ?? ''),
    (string) ($b['nama'] ?? '')
));

$totalCountries = count($countries);
$populations    = array_map(fn($c) => (int) ($c['populasi'] ?? 0), $countries);
$maxPop         = $populations ? max($populations) : 0;
$totalPop       = array_sum($populations);

// Pencarian di sisi server (tetap jalan walau JavaScript bermasalah).
$shown = $countries;

if ($q !== '') {
    $kunci = normalisasi($q);

    $shown = array_values(array_filter($countries, function ($c) use ($kunci) {
        return strpos(normalisasi($c['nama'] ?? ''), $kunci) !== false
            || strpos(normalisasi($c['ibu_kota'] ?? ''), $kunci) !== false;
    }));
}

// Bendera acak untuk dinding bendera di hero.
$heroPool = array_values(array_filter(
    $countries,
    fn($c) => flagUrl($c) !== '' && validCode($c['kode'] ?? '')
));
shuffle($heroPool);
$heroFlags = array_slice($heroPool, 0, 9);

// Menu tambahan otomatis dari folder pages.
$menu = [];

foreach (glob(__DIR__ . '/pages/*.php') ?: [] as $file) {
    if (basename($file) !== 'detail.php') {
        $menu[] = basename($file);
    }
}

// Cache CSS dan JS.
$cssFile = __DIR__ . '/assets/css/style.css';
$jsFile  = __DIR__ . '/assets/js/app.js';

$cssVersion = file_exists($cssFile) ? filemtime($cssFile) : time();
$jsVersion  = file_exists($jsFile) ? filemtime($jsFile) : time();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Cari ibu kota, jumlah penduduk, dan bendera negara di seluruh dunia.">
    <meta name="color-scheme" content="light dark">

    <title>Info Negara — Ibu kota, penduduk, dan bendera</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css?v=<?= $cssVersion ?>">
</head>

<body>

<a class="skip-link" href="#negara">Lewati ke daftar negara</a>

<header class="site-header">
    <div class="header-inner">

        <a href="index.php" class="brand" aria-label="Info Negara, beranda">
            <svg class="brand-mark" viewBox="0 0 32 32" width="30" height="30" aria-hidden="true">
                <circle cx="16" cy="16" r="14" fill="none" stroke="currentColor" stroke-width="2"/>
                <ellipse cx="16" cy="16" rx="6" ry="14" fill="none" stroke="currentColor" stroke-width="2"/>
                <path d="M2 16h28M5 9h22M5 23h22" fill="none" stroke="currentColor" stroke-width="2"/>
            </svg>
            <span class="brand-name">Info Negara</span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="index.php" class="nav-link is-active" aria-current="page">Beranda</a>

            <?php foreach ($menu as $m): ?>
                <a href="pages/<?= e($m) ?>" class="nav-link">
                    <?= e(ucfirst(str_replace(['-', '_', '.php'], [' ', ' ', ''], $m))) ?>
                </a>
            <?php endforeach; ?>
        </nav>

    </div>
</header>


<main>

    <!-- HERO -->
    <section class="hero">
        <div class="wrap hero-grid">

            <div class="hero-copy">
                <h1>Kenali setiap negara di dunia dalam satu pencarian.</h1>

                <p class="lead">
                    Lihat ibu kota, jumlah penduduk, dan bendera dari
                    <?= $totalCountries > 0 ? e($totalCountries) : 'berbagai' ?> negara.
                </p>

                <form action="index.php#negara" method="GET" class="search" id="searchForm" role="search">
                    <label for="searchInput" class="visually-hidden">Cari negara atau ibu kota</label>

                    <svg class="search-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/>
                        <path d="M15.5 15.5L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>

                    <input
                        type="search"
                        name="q"
                        id="searchInput"
                        placeholder="Cari negara atau ibu kota"
                        value="<?= e($q) ?>"
                        autocomplete="off"
                    >

                    <kbd class="search-hint" aria-hidden="true">/</kbd>

                    <button type="submit" class="search-button">Cari</button>
                </form>

                <p class="source-note">
                    Data dari REST Countries API
                    <?php if ($totalPop > 0): ?>
                        &middot; total penduduk tercatat <?= e(ringkas((int) $totalPop)) ?> jiwa
                    <?php endif; ?>
                </p>
            </div>

            <?php if (!empty($heroFlags)): ?>
                <div class="flag-wall" aria-label="Contoh bendera negara">
                    <?php foreach ($heroFlags as $i => $h): ?>
                        <a
                            class="wall-tile"
                            style="--i: <?= (int) $i ?>"
                            href="pages/detail.php?code=<?= urlencode(strtoupper((string) $h['kode'])) ?>"
                            title="<?= e($h['nama'] ?? '') ?>"
                        >
                            <img
                                src="<?= e(flagUrl($h)) ?>"
                                alt="Bendera <?= e($h['nama'] ?? '') ?>"
                                data-flag="hide"
                                loading="eager"
                            >
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>


    <!-- DAFTAR NEGARA -->
    <section class="wrap countries" id="negara">

        <?php if (empty($countries)): ?>

            <div class="state-box">
                <h2>Data negara belum bisa dimuat</h2>
                <p>
                    API tidak mengirim data. Periksa koneksi internet atau
                    pengaturan API di <code>config.php</code>, lalu muat ulang halaman.
                </p>
                <a href="index.php" class="btn">Muat ulang</a>
            </div>

        <?php else: ?>

            <div class="toolbar">
                <h2 class="toolbar-title">
                    <span id="countryCount"><?= e(count($shown)) ?></span> negara
                </h2>
            </div>

            <div class="country-grid" id="countryGrid">

                <?php foreach ($shown as $index => $c): ?>
                    <?php
                    $nama     = displayValue($c['nama'] ?? null);
                    $kode     = strtoupper(trim((string) ($c['kode'] ?? '')));
                    $ibuKota  = displayValue($c['ibu_kota'] ?? null);
                    $populasi = (int) ($c['populasi'] ?? 0);
                    $bendera  = flagUrl($c);
                    $isValid  = validCode($kode);
                    $ratio    = ($populasi > 1 && $maxPop > 1)
                        ? min(1, log10($populasi) / log10($maxPop))
                        : 0;
                    $tag      = $isValid ? 'a' : 'div';
                    ?>

                    <<?= $tag ?>
                        class="card"
                        data-country-card
                        data-index="<?= (int) $index ?>"
                        data-name="<?= e($nama) ?>"
                        data-capital="<?= e($ibuKota === 'Tidak tersedia' ? '' : $ibuKota) ?>"
                        data-pop="<?= $populasi ?>"
                        <?php if ($isValid): ?>
                            href="pages/detail.php?code=<?= urlencode($kode) ?>"
                        <?php endif; ?>
                    >

                        <div class="flag-panel">
                            <?php if ($bendera !== ''): ?>
                                <img
                                    src="<?= e($bendera) ?>"
                                    alt="Bendera <?= e($nama) ?>"
                                    class="country-flag"
                                    data-flag="fallback"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="flag-fallback">Bendera tidak tersedia</div>
                            <?php endif; ?>

                            <?php if ($isValid): ?>
                                <span class="code-chip"><?= e($kode) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h3><?= e($nama) ?></h3>

                            <dl class="facts-mini">
                                <div>
                                    <dt>Ibu kota</dt>
                                    <dd><?= e($ibuKota) ?></dd>
                                </div>
                                <div>
                                    <dt>Penduduk</dt>
                                    <dd title="<?= $populasi > 0 ? e(number_format($populasi, 0, ',', '.')) . ' jiwa' : '' ?>">
                                        <?= $populasi > 0 ? e(ringkas($populasi)) : 'Tidak tersedia' ?>
                                    </dd>
                                </div>
                            </dl>

                            <div
                                class="pop-bar"
                                style="--pop: <?= number_format($ratio, 3, '.', '') ?>"
                                title="Perbandingan jumlah penduduk dengan negara terpadat (skala logaritmik)"
                                aria-hidden="true"
                            ><span></span></div>
                        </div>

                    </<?= $tag ?>>

                <?php endforeach; ?>

            </div>

            <div class="state-box" id="noResults" <?= empty($shown) ? '' : 'hidden' ?>>
                <h2>Negara tidak ditemukan</h2>
                <p>Coba nama lain, atau cari lewat ibu kotanya.</p>
                <button type="button" class="btn" id="resetSearch">Tampilkan semua negara</button>
            </div>

        <?php endif; ?>

    </section>

</main>


<footer class="site-footer">
    <div class="wrap footer-inner">
        <a href="index.php" class="footer-brand">Info Negara</a>
        <p>Informasi negara dari REST Countries API.</p>
        <span>&copy; <?= date('Y') ?> Info Negara</span>
    </div>
</footer>

<script src="assets/js/app.js?v=<?= $jsVersion ?>" defer></script>

</body>
</html>