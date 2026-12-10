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

usort($all, fn($a, $b) => strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? '')));

// Data ringkas untuk JavaScript (favorit disimpan di LocalStorage, hanya kodenya).
$data = [];
foreach ($all as $c) {
    $k = strtoupper(trim((string) ($c['kode'] ?? '')));

    if (!validCode($k)) {
        continue;
    }

    $data[$k] = [
        'nama'     => trim((string) ($c['nama'] ?? '')) ?: $k,
        'ibu_kota' => trim((string) ($c['ibu_kota'] ?? '')),
        'populasi' => (int) ($c['populasi'] ?? 0),
        'bendera'  => flagUrl($c),
    ];
}

$json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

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
    <meta name="description" content="Daftar negara favorit yang tersimpan di browser Anda.">

    <title>Negara Favorit — Info Negara</title>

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

    <h1 class="page-title">Negara favorit</h1>
    <p class="page-lead">Favorit disimpan di browser ini (LocalStorage), jadi tidak perlu login.</p>

    <?php if (empty($data)): ?>

        <div class="state-box">
            <h2>Data negara belum bisa dimuat</h2>
            <p>Periksa koneksi internet atau pengaturan API di <code>config.php</code>.</p>
            <a href="favorites.php" class="btn">Muat ulang</a>
        </div>

    <?php else: ?>

        <div class="panel">
            <div class="add-row">
                <label for="favSelect" class="visually-hidden">Pilih negara</label>
                <select id="favSelect" class="field">
                    <option value="">Pilih negara untuk ditambahkan...</option>
                    <?php foreach ($data as $k => $d): ?>
                        <option value="<?= e($k) ?>"><?= e($d['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn" id="favAdd">Tambah ke favorit</button>
            </div>
        </div>

        <div class="toolbar">
            <h2 class="toolbar-title"><span id="favCount">0</span> favorit</h2>
            <button type="button" class="btn btn-ghost" id="favClear" hidden>Hapus semua</button>
        </div>

        <div class="fav-list" id="favList"></div>

        <div class="state-box" id="favEmpty" hidden>
            <h2>Belum ada negara favorit</h2>
            <p>Tambahkan lewat kotak di atas, atau klik tombol favorit di halaman detail negara.</p>
            <a href="../index.php" class="btn">Jelajahi negara</a>
        </div>

        <script type="application/json" id="countryData"><?= $json ?></script>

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

    var list = document.getElementById("favList");
    var dataEl = document.getElementById("countryData");

    if (!list || !dataEl) return;

    var data = {};

    try {
        data = JSON.parse(dataEl.textContent);
    } catch (err) {
        data = {};
    }

    var empty = document.getElementById("favEmpty");
    var count = document.getElementById("favCount");
    var select = document.getElementById("favSelect");
    var addBtn = document.getElementById("favAdd");
    var clearBtn = document.getElementById("favClear");

    function formatNumber(n) {
        return new Intl.NumberFormat("id-ID").format(n);
    }

    function buildItem(code) {
        var d = data[code];
        if (!d) return null;

        var item = document.createElement("div");
        item.className = "fav-item";

        var link = document.createElement("a");
        link.className = "fav-link";
        link.href = "detail.php?code=" + encodeURIComponent(code);

        if (d.bendera) {
            var img = document.createElement("img");
            img.src = d.bendera;
            img.alt = "Bendera " + d.nama;
            img.loading = "lazy";
            img.addEventListener("error", function () { img.hidden = true; }, { once: true });
            link.appendChild(img);
        }

        var text = document.createElement("span");

        var name = document.createElement("strong");
        name.textContent = d.nama;

        var meta = document.createElement("small");
        var capital = d.ibu_kota || "Ibu kota tidak tersedia";
        var pop = d.populasi > 0 ? formatNumber(d.populasi) + " jiwa" : "Penduduk tidak tersedia";
        meta.textContent = capital + " · " + pop;

        text.appendChild(name);
        text.appendChild(meta);
        link.appendChild(text);

        var del = document.createElement("button");
        del.type = "button";
        del.className = "btn btn-ghost fav-remove";
        del.textContent = "Hapus";
        del.setAttribute("aria-label", "Hapus " + d.nama + " dari favorit");
        del.addEventListener("click", function () {
            remove(code);
            render();
        });

        item.appendChild(link);
        item.appendChild(del);

        return item;
    }

    function render() {
        var codes = read().filter(function (c) { return data[c]; });

        list.textContent = "";

        codes.forEach(function (code) {
            var item = buildItem(code);
            if (item) list.appendChild(item);
        });

        count.textContent = codes.length;
        empty.hidden = codes.length !== 0;
        clearBtn.hidden = codes.length === 0;
    }

    addBtn.addEventListener("click", function () {
        if (!select.value) {
            select.focus();
            return;
        }

        add(select.value);
        select.value = "";
        render();
    });

    clearBtn.addEventListener("click", function () {
        if (window.confirm("Hapus semua negara favorit?")) {
            write([]);
            render();
        }
    });

    render();
});
</script>

</body>
</html>