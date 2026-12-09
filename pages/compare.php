<?php

require_once __DIR__ . '/../src/CountryClient.php';

$config = require __DIR__ . '/../config.php';

$client = new CountryClient($config);
$all    = $client->getAll();
$all    = is_array($all) ? $all : [];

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

// Urutkan A–Z untuk daftar pilihan.
usort($all, fn($a, $b) => strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? '')));

// Index berdasarkan kode negara.
$byCode = [];
foreach ($all as $c) {
    $k = strtoupper(trim((string) ($c['kode'] ?? '')));
    if (validCode($k)) {
        $byCode[$k] = $c;
    }
}

// Kode yang dipilih dari URL: ?codes[]=ID&codes[]=MY
$codes = array_map(
    fn($c) => strtoupper(trim((string) $c)),
    (array) ($_GET['codes'] ?? [])
);
$codes = array_values(array_unique(array_filter($codes, 'validCode')));

$selected = [];
foreach ($codes as $k) {
    if (isset($byCode[$k])) {
        $selected[$k] = $byCode[$k];
    }
}

$maxPop = 0;
foreach ($selected as $c) {
    $maxPop = max($maxPop, (int) ($c['populasi'] ?? 0));
}

// Baris tambahan hanya muncul bila datanya ada di API.
$extraLabels = [
    'region'    => 'Wilayah',
    'benua'     => 'Benua',
    'subregion' => 'Subwilayah',
    'luas'      => 'Luas (km²)',
];

$extraRows = [];
foreach ($extraLabels as $key => $label) {
    $has = false;
    foreach ($selected as $c) {
        if (isset($c[$key]) && !is_array($c[$key]) && trim((string) $c[$key]) !== '') {
            $has = true;
            break;
        }
    }
    if ($has) {
        $extraRows[$key] = $label;
    }
}

// Menu otomatis dari folder pages.
$menu = [];
foreach (glob(__DIR__ . '/*.php') ?: [] as $file) {
    if (basename($file) !== 'detail.php') {
        $menu[] = basename($file);
    }
}
$current = basename(__FILE__);

$cssFile    = __DIR__ . '/../assets/css/style.css';
$cssVersion = file_exists($cssFile) ? filemtime($cssFile) : time();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="Bandingkan ibu kota, jumlah penduduk, dan bendera beberapa negara.">

    <title>Bandingkan Negara — Info Negara</title>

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
                <a href="<?= e($m) ?>" class="nav-link<?= $m === $current ? ' is-active' : '' ?>"<?= $m === $current ? ' aria-current="page"' : '' ?>>
                    <?= e(ucfirst(str_replace(['-', '_', '.php'], [' ', ' ', ''], $m))) ?>
                </a>
            <?php endforeach; ?>
        </nav>

    </div>
</header>


<main class="wrap page-pad">

    <a href="../index.php" class="crumb">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Semua negara
    </a>

    <h1 class="page-title">Bandingkan negara</h1>
    <p class="page-lead">Pilih dua negara atau lebih, lalu klik Bandingkan.</p>

    <?php if (empty($byCode)): ?>

        <div class="state-box">
            <h2>Data negara belum bisa dimuat</h2>
            <p>Periksa koneksi internet atau pengaturan API di <code>config.php</code>.</p>
            <a href="compare.php" class="btn">Muat ulang</a>
        </div>

    <?php else: ?>

        <form method="GET" action="compare.php" class="panel" id="compareForm">

            <input type="search" id="pickSearch" class="field" placeholder="Cari negara di daftar..." autocomplete="off">

            <div class="pick-grid" id="pickGrid">
                <?php foreach ($byCode as $k => $c): ?>
                    <?php $n = displayValue($c['nama'] ?? null); ?>
                    <label class="pick" data-name="<?= e(mb_strtolower($n, 'UTF-8')) ?>">
                        <input type="checkbox" name="codes[]" value="<?= e($k) ?>" <?= isset($selected[$k]) ? 'checked' : '' ?>>
                        <span><?= e($n) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="panel-actions">
                <span class="muted"><span id="pickCount"><?= count($selected) ?></span> negara dipilih</span>
                <button type="submit" class="btn">Bandingkan</button>
                <a href="compare.php" class="btn btn-ghost">Reset</a>
            </div>

        </form>

        <?php if (!empty($codes) && count($selected) < 2): ?>
            <div class="state-box">
                <h2>Pilih minimal dua negara</h2>
                <p>Centang satu negara lagi untuk mulai membandingkan.</p>
            </div>
        <?php endif; ?>

        <?php if (count($selected) >= 2): ?>

            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th scope="col"></th>
                            <?php foreach ($selected as $k => $c): ?>
                                <th scope="col">
                                    <a href="detail.php?code=<?= urlencode($k) ?>" class="tbl-country">
                                        <?php $f = flagUrl($c); ?>
                                        <?php if ($f !== ''): ?>
                                            <img src="<?= e($f) ?>" alt="Bendera <?= e(displayValue($c['nama'] ?? null)) ?>" loading="lazy" data-flag="fallback">
                                        <?php endif; ?>
                                        <strong><?= e(displayValue($c['nama'] ?? null)) ?></strong>
                                    </a>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Kode negara</th>
                            <?php foreach ($selected as $k => $c): ?>
                                <td><?= e($k) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Ibu kota</th>
                            <?php foreach ($selected as $c): ?>
                                <td><?= e(displayValue($c['ibu_kota'] ?? null)) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Penduduk</th>
                            <?php foreach ($selected as $c): ?>
                                <?php
                                $p     = (int) ($c['populasi'] ?? 0);
                                $width = ($maxPop > 0) ? round($p / $maxPop * 100, 1) : 0;
                                ?>
                                <td>
                                    <?php if ($p > 0): ?>
                                        <strong><?= e(ringkas($p)) ?> jiwa</strong>
                                        <small class="muted"><?= e(number_format($p, 0, ',', '.')) ?> orang</small>
                                        <div class="bar"><span style="width: <?= $width ?>%"></span></div>
                                    <?php else: ?>
                                        Tidak tersedia
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <?php foreach ($extraRows as $key => $label): ?>
                            <tr>
                                <th scope="row"><?= e($label) ?></th>
                                <?php foreach ($selected as $c): ?>
                                    <?php
                                    $v = $c[$key] ?? '';
                                    if ($key === 'luas' && is_numeric($v)) {
                                        $v = number_format((float) $v, 0, ',', '.');
                                    }
                                    ?>
                                    <td><?= e(displayValue($v)) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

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

<script src="../assets/js/app.js" defer></script>
<script>
    // Cari di daftar pilihan + hitung jumlah yang dicentang.
    (function () {
        var search = document.getElementById("pickSearch");
        var grid = document.getElementById("pickGrid");
        var count = document.getElementById("pickCount");
        if (!search || !grid) return;

        search.addEventListener("input", function () {
            var q = search.value.toLowerCase().trim();
            grid.querySelectorAll(".pick").forEach(function (el) {
                el.hidden = q !== "" && el.dataset.name.indexOf(q) === -1;
            });
        });

        grid.addEventListener("change", function () {
            count.textContent = grid.querySelectorAll("input:checked").length;
        });
    })();
</script>

</body>
</html>