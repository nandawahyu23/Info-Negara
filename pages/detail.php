<?php

require_once __DIR__ . '/../src/CountryClient.php';

$config = require __DIR__ . '/../config.php';

$client  = new CountryClient($config);
$code    = strtoupper(trim((string) ($_GET['code'] ?? '')));
$country = $code !== '' ? $client->getByCode($code) : null;

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function displayValue($value): string
{
    $text = trim((string) $value);

    if ($text === '' || in_array(strtoupper($text), ['N/A', 'NULL', '-'], true)) {
        return 'Tidak tersedia';
    }

    return $text;
}

function validCode($code): bool
{
    return (bool) preg_match('/^[A-Z]{2}$/', strtoupper(trim((string) $code)));
}

function flagUrl(array $c): string
{
    $flag = trim((string) ($c['bendera'] ?? ''));

    if ($flag !== '') {
        return $flag;
    }

    $kode = strtolower(trim((string) ($c['kode'] ?? '')));

    return validCode($kode) ? 'https://flagcdn.com/w320/' . $kode . '.png' : '';
}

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

// Menu tambahan otomatis dari folder pages (sama seperti beranda).
$menu = [];

foreach (glob(__DIR__ . '/*.php') ?: [] as $file) {
    if (basename($file) !== 'detail.php') {
        $menu[] = basename($file);
    }
}

$cssFile    = __DIR__ . '/../assets/css/style.css';
$cssVersion = file_exists($cssFile) ? filemtime($cssFile) : time();

$jsFile    = __DIR__ . '/../assets/js/app.js';
$jsVersion = file_exists($jsFile) ? filemtime($jsFile) : time();

// Data negara.
$nama = $kode = $ibuKota = '';
$populasi = 0;
$bendera = '';
$extras = [];
$others = [];

if ($country) {
    $nama     = displayValue($country['nama'] ?? null);
    $kode     = strtoupper(trim((string) ($country['kode'] ?? $code)));
    $ibuKota  = displayValue($country['ibu_kota'] ?? null);
    $populasi = (int) ($country['populasi'] ?? 0);
    $bendera  = flagUrl($country);

    // Data tambahan hanya ditampilkan bila ada di respons API.
    $extraLabels = [
        'benua'      => 'Benua',
        'region'     => 'Wilayah',
        'subregion'  => 'Subwilayah',
        'luas'       => 'Luas (km²)',
        'bahasa'     => 'Bahasa',
        'mata_uang'  => 'Mata uang',
        'zona_waktu' => 'Zona waktu',
    ];

    foreach ($extraLabels as $key => $label) {
        if (!array_key_exists($key, $country)) {
            continue;
        }

        $raw = $country[$key];

        if (is_array($raw)) {
            $raw = implode(', ', array_map('strval', $raw));
        } elseif ($key === 'luas' && is_numeric($raw)) {
            $raw = number_format((float) $raw, 0, ',', '.');
        }

        $value = displayValue($raw);

        if ($value !== 'Tidak tersedia') {
            $extras[$label] = $value;
        }
    }

    // Beberapa negara lain untuk dijelajahi.
    $all = $client->getAll();

    if (is_array($all)) {
        $all = array_values(array_filter(
            $all,
            fn($c) => strtoupper((string) ($c['kode'] ?? '')) !== $kode
                && validCode($c['kode'] ?? '')
                && flagUrl($c) !== ''
        ));
        shuffle($all);
        $others = array_slice($all, 0, 4);
    }
}

$pageTitle = $country ? $nama . ' — Info Negara' : 'Negara tidak ditemukan — Info Negara';
$mapsUrl   = ($country && $ibuKota !== 'Tidak tersedia')
    ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($ibuKota . ', ' . $nama)
    : '';

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="<?= $country ? e("Ibu kota, jumlah penduduk, dan bendera $nama.") : 'Negara tidak ditemukan.' ?>">

    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $cssVersion ?>">
</head>

<body>

<header class="site-header">
    <div class="header-inner">

        <a href="../index.php" class="brand" aria-label="Info Negara, beranda">
            <svg class="brand-mark" viewBox="0 0 32 32" width="30" height="30" aria-hidden="true">
                <circle cx="16" cy="16" r="14" fill="none" stroke="currentColor" stroke-width="2"/>
                <ellipse cx="16" cy="16" rx="6" ry="14" fill="none" stroke="currentColor" stroke-width="2"/>
                <path d="M2 16h28M5 9h22M5 23h22" fill="none" stroke="currentColor" stroke-width="2"/>
            </svg>
            <span class="brand-name">Info Negara</span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="../index.php" class="nav-link">Beranda</a>

            <?php foreach ($menu as $m): ?>
                <a href="<?= e($m) ?>" class="nav-link">
                    <?= e(ucfirst(str_replace(['-', '_', '.php'], [' ', ' ', ''], $m))) ?>
                </a>
            <?php endforeach; ?>
        </nav>

    </div>
</header>


<main class="wrap">

    <a href="../index.php" class="crumb">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Semua negara
    </a>

    <?php if (!$country): ?>

        <div class="state-box">
            <h1 style="font-family:var(--font-display);font-size:1.6rem;color:var(--ink);margin-bottom:8px">
                Negara tidak ditemukan
            </h1>
            <p>
                Kode negara
                <?= $code !== '' ? '<strong>' . e($code) . '</strong>' : 'pada alamat ini' ?>
                tidak ada di data. Kembali ke daftar untuk memilih negara lain.
            </p>
            <a href="../index.php" class="btn">Lihat semua negara</a>
        </div>

    <?php else: ?>

        <article class="detail">

            <div class="detail-flag">
                <?php if ($bendera !== ''): ?>
                    <img
                        src="<?= e($bendera) ?>"
                        alt="Bendera <?= e($nama) ?>"
                        data-flag="fallback"
                    >
                <?php else: ?>
                    <div class="flag-fallback">Bendera tidak tersedia</div>
                <?php endif; ?>
            </div>

            <div class="detail-info">

                <div class="detail-title">
                    <h1><?= e($nama) ?></h1>
                    <?php if (validCode($kode)): ?>
                        <span class="code-chip"><?= e($kode) ?></span>
                    <?php endif; ?>
                </div>

                <dl class="facts">
                    <div class="fact-row">
                        <dt>Ibu kota</dt>
                        <dd><?= e($ibuKota) ?></dd>
                    </div>

                    <div class="fact-row">
                        <dt>Penduduk</dt>
                        <dd>
                            <?php if ($populasi > 0): ?>
                                <?= e(ringkas($populasi)) ?> jiwa
                                <small><?= e(number_format($populasi, 0, ',', '.')) ?> orang</small>
                            <?php else: ?>
                                Tidak tersedia
                            <?php endif; ?>
                        </dd>
                    </div>

                    <?php foreach ($extras as $label => $value): ?>
                        <div class="fact-row">
                            <dt><?= e($label) ?></dt>
                            <dd><?= e($value) ?></dd>
                        </div>
                    <?php endforeach; ?>

                    <div class="fact-row">
                        <dt>Kode negara</dt>
                        <dd><?= e(displayValue($kode)) ?></dd>
                    </div>
                </dl>

                <div class="detail-actions">
                    <?php if (validCode($kode)): ?>
                        <button type="button" class="btn btn-ghost" id="favToggle" data-fav-toggle="<?= e($kode) ?>" aria-pressed="false">
                            ☆ Tambah ke favorit
                        </button>
                    <?php endif; ?>

                    <?php if ($mapsUrl !== ''): ?>
                        <a href="<?= e($mapsUrl) ?>" class="btn" target="_blank" rel="noopener noreferrer">
                            Lihat <?= e($ibuKota) ?> di peta
                        </a>
                    <?php endif; ?>

                    <a href="../index.php" class="btn btn-ghost">Cari negara lain</a>
                </div>

            </div>

        </article>

        <?php if (!empty($others)): ?>
            <section class="more" aria-labelledby="more-title">
                <h2 id="more-title">Negara lainnya</h2>

                <div class="mini-grid">
                    <?php foreach ($others as $o): ?>
                        <a class="mini" href="detail.php?code=<?= urlencode(strtoupper((string) $o['kode'])) ?>">
                            <span class="mini-flag">
                                <img
                                    src="<?= e(flagUrl($o)) ?>"
                                    alt=""
                                    loading="lazy"
                                    data-flag="hide-mini"
                                >
                            </span>
                            <span>
                                <strong><?= e(displayValue($o['nama'] ?? null)) ?></strong>
                                <small><?= e(displayValue($o['ibu_kota'] ?? null)) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    <?php endif; ?>

</main>


<footer class="site-footer">
    <div class="wrap footer-inner">
        <a href="../index.php" class="footer-brand">Info Negara</a>
        <p>Informasi negara dari REST Countries API.</p>
        <span>&copy; <?= date('Y') ?> Info Negara</span>
    </div>
</footer>

<script src="../assets/js/app.js?v=<?= $jsVersion ?>" defer></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    var KEY = "infoNegara.favorites";

    function read() {
        try {
            var list = JSON.parse(localStorage.getItem(KEY) || "[]");
            if (!Array.isArray(list)) return [];

            return list.filter(function (code) {
                return /^[A-Z]{2}$/.test(code);
            });
        } catch (err) {
            return [];
        }
    }

    function write(list) {
        try {
            localStorage.setItem(KEY, JSON.stringify(list));
        } catch (err) {}
    }

    function has(code) {
        return read().indexOf(code) !== -1;
    }

    function add(code) {
        var list = read();

        if (list.indexOf(code) === -1) {
            list.push(code);
            write(list);
        }
    }

    function remove(code) {
        write(read().filter(function (c) { return c !== code; }));
    }

    var btn = document.getElementById("favToggle");
    if (!btn) return;

    var code = btn.dataset.favToggle;

    function paint() {
        var on = has(code);

        btn.textContent = on ? "★ Hapus dari favorit" : "☆ Tambah ke favorit";
        btn.setAttribute("aria-pressed", on ? "true" : "false");
    }

    btn.addEventListener("click", function () {
        if (has(code)) {
            remove(code);
        } else {
            add(code);
        }

        paint();
    });

    paint();
});
</script>

</body>
</html>