<?php
require_once dirname(__DIR__) . '/src/CountryClient.php';
$config = require dirname(__DIR__) . '/config.php';

$client = new CountryClient($config);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perbandingan Negara - Info Negara</title>
</head>
<body>
    <h1>Perbandingan Negara</h1>
    <p>Fitur perbandingan negara akan dikembangkan oleh Anggota 2.</p>
    <a href="../index.php">Kembali ke Beranda</a>
</body>
</html>