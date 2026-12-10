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

// Wilayah/benua sebuah negara.
function regionOf(array $c): string
{
    $r = trim((string) ($c['benua'] ?? ''));

    if ($r === '') {
        $r = trim((string) ($c['region'] ?? ''));
    }

    return $r !== '' ? $r : 'Lainnya';
}

// ---------- Statistik per wilayah (seluruh dunia) ----------

$regions  = [];   // nama => ['jumlah' => n, 'populasi' => n]
$worldPop = 0;

foreach ($all as $c) {
    $r = regionOf($c);
    $p = (int) ($c['populasi'] ?? 0);

    if (!isset($regions[$r])) {
        $regions[$r] = ['jumlah' => 0, 'populasi' => 0];
    }

    $regions[$r]['jumlah']++;
    $regions[$r]['populasi'] += $p;
    $worldPop += $p;
}

ksort($regions);

// ---------- Filter ----------

$region = trim((string) ($_GET['region'] ?? ''));

if ($region !== '' && !isset($regions[$region])) {
    $region = '';
}

$filtered = array_values(array_filter(
    $all,
    fn($c) => $region === '' || regionOf($c) === $region
));

// Urutkan dari penduduk terbanyak.
usort($filtered, fn($a, $b) => ((int) ($b['populasi'] ?? 0)) <=> ((int) ($a['populasi'] ?? 0)));

$count    = count($filtered);
$totalPop = array_sum(array_map(fn($c) => (int) ($c['populasi'] ?? 0), $filtered));
$avgPop   = $count > 0 ? (int) round($totalPop / $count) : 0;
$share    = $worldPop > 0 ? $totalPop / $worldPop * 100 : 0;

$withPop  = array_values(array_filter($filtered, fn($c) => (int) ($c['populasi'] ?? 0) > 0));
$biggest  = $withPop ? $withPop[0] : null;
$smallest = $withPop ? $withPop[count($withPop) - 1] : null;

$top      = array_slice($filtered, 0, 10);
$topMax   = $top ? max(1, (int) ($top[0]['populasi'] ?? 0)) : 1;
$maxRegionPop = $regions ? max(1, max(array_column($regions, 'populasi'))) : 1;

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

$label = $region !== '' ? $region : 'Seluruh dunia';

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="Statistik jumlah negara dan penduduk, dengan filter wilayah atau benua.">

    <title>Statistik Negara — Info Negara</title>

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

    <h1 class="page-title">Statistik negara</h1>
    <p class="page-lead">Filter berdasarkan wilayah atau benua untuk melihat jumlah negara dan penduduknya.</p>

    <?php if (empty($all)): ?>

        <div class="state-box">
            <h2>Data negara belum bisa dimuat</h2>
            <p>Periksa koneksi internet atau pengaturan API di <code>config.php</code>.</p>
            <a href="statistics.php" class="btn">Muat ulang</a>
        </div>

    <?php else: ?>

        <!-- FILTER -->
        <nav class="chips" aria-label="Filter wilayah">
            <a href="statistics.php" class="chip<?= $region === '' ? ' is-active' : '' ?>">
                Semua <span><?= e(count($all)) ?></span>
            </a>

            <?php foreach ($regions as $name => $r): ?>
                <a href="statistics.php?region=<?= urlencode($name) ?>" class="chip<?= $region === $name ? ' is-active' : '' ?>">
                    <?= e($name) ?> <span><?= e($r['jumlah']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- RINGKASAN -->
        <section aria-label="Ringkasan <?= e($label) ?>">
            <div class="stat-grid">
                <div class="stat">
                    <small>Jumlah negara</small>
                    <strong><?= e(number_format($count, 0, ',', '.')) ?></strong>
                    <span><?= e($label) ?></span>
                </div>

                <div class="stat">
                    <small>Total penduduk</small>
                    <strong><?= e(ringkas($totalPop)) ?></strong>
                    <span><?= e(number_format($totalPop, 0, ',', '.')) ?> jiwa</span>
                </div>

                <div class="stat">
                    <small>Rata-rata per negara</small>
                    <strong><?= e(ringkas($avgPop)) ?></strong>
                    <span>jiwa</span>
                </div>

                <div class="stat">
                    <small>Porsi penduduk dunia</small>
                    <strong><?= e(number_format($share, 1, ',', '.')) ?>%</strong>
                    <span>dari data yang tercatat</span>
                </div>

                <?php if ($biggest): ?>
                    <div class="stat">
                        <small>Terpadat penduduknya</small>
                        <strong><?= e(displayValue($biggest['nama'] ?? null)) ?></strong>
                        <span><?= e(ringkas((int) $biggest['populasi'])) ?> jiwa</span>
                    </div>
                <?php endif; ?>

                <?php if ($smallest): ?>
                    <div class="stat">
                        <small>Paling sedikit penduduknya</small>
                        <strong><?= e(displayValue($smallest['nama'] ?? null)) ?></strong>
                        <span><?= e(ringkas((int) $smallest['populasi'])) ?> jiwa</span>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- PER WILAYAH -->
        <section class="block" aria-labelledby="by-region">
            <h2 id="by-region">Perbandingan wilayah</h2>

            <div class="table-wrap">
                <table class="tbl tbl-left">
                    <thead>
                        <tr>
                            <th scope="col">Wilayah</th>
                            <th scope="col">Negara</th>
                            <th scope="col">Penduduk</th>
                            <th scope="col" class="col-bar"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($regions as $name => $r): ?>
                            <tr<?= $region === $name ? ' class="row-active"' : '' ?>>
                                <th scope="row">
                                    <a href="statistics.php?region=<?= urlencode($name) ?>"><?= e($name) ?></a>
                                </th>
                                <td><?= e($r['jumlah']) ?></td>
                                <td><?= e(ringkas((int) $r['populasi'])) ?></td>
                                <td class="col-bar">
                                    <div class="bar"><span style="width: <?= round($r['populasi'] / $maxRegionPop * 100, 1) ?>%"></span></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 10 TERPADAT -->
        <section class="block" aria-labelledby="top-title">
            <h2 id="top-title">10 negara terpadat — <?= e($label) ?></h2>

            <?php if (empty($top)): ?>
                <p class="muted">Tidak ada negara pada filter ini.</p>
            <?php else: ?>
                <ol class="rank">
                    <?php foreach ($top as $i => $c): ?>
                        <?php
                        $p = (int) ($c['populasi'] ?? 0);
                        $f = flagUrl($c);
                        $k = strtoupper(trim((string) ($c['kode'] ?? '')));
                        ?>
                        <li>
                            <span class="rank-no"><?= $i + 1 ?></span>

                            <?php if ($f !== ''): ?>
                                <img src="<?= e($f) ?>" alt="" loading="lazy" data-flag="hide-mini">
                            <?php endif; ?>

                            <div class="rank-main">
                                <?php if (validCode($k)): ?>
                                    <a href="detail.php?code=<?= urlencode($k) ?>"><strong><?= e(displayValue($c['nama'] ?? null)) ?></strong></a>
                                <?php else: ?>
                                    <strong><?= e(displayValue($c['nama'] ?? null)) ?></strong>
                                <?php endif; ?>
                                <div class="bar"><span style="width: <?= round($p / $topMax * 100, 1) ?>%"></span></div>
                            </div>

                            <span class="rank-val"><?= e(ringkas($p)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <!-- DAFTAR NEGARA PADA FILTER -->
        <section class="block" aria-labelledby="list-title">
            <h2 id="list-title">Negara di <?= e($label) ?></h2>

            <div class="mini-grid">
                <?php foreach ($filtered as $c): ?>
                    <?php $k = strtoupper(trim((string) ($c['kode'] ?? ''))); ?>
                    <?php if (!validCode($k)) continue; ?>
                    <a class="mini" href="detail.php?code=<?= urlencode($k) ?>">
                        <span class="mini-flag">
                            <?php if (flagUrl($c) !== ''): ?>
                                <img src="<?= e(flagUrl($c)) ?>" alt="" loading="lazy" data-flag="hide-mini">
                            <?php endif; ?>
                        </span>
                        <span>
                            <strong><?= e(displayValue($c['nama'] ?? null)) ?></strong>
                            <small><?= e(displayValue($c['ibu_kota'] ?? null)) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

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

</body>
</html>