
<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/src/CountryClient.php';

$config = require __DIR__ . '/config.php';
$client = new CountryClient($config);

echo '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Pemeriksaan API</title>
<style>
body {
    background: #f1f5f9;
    color: #172b43;
    font-family: Arial, sans-serif;
    padding: 30px;
}
pre {
    background: white;
    color: #172b43;
    padding: 20px;
    border-radius: 10px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
h2 { color: #1769aa; }
</style>
</head>
<body>
<h2>PEMERIKSAAN REST COUNTRIES API</h2>
<pre>';

$result = $client->request(
    '/alpha/ID?fields=' . CountryClient::FIELDS
);

echo "HTTP STATUS: " . $result['status'] . "\n\n";

echo "RESPONS API:\n";
echo htmlspecialchars(substr($result['body'], 0, 2000));

echo "\n\nHASIL NORMALISASI:\n";

$data = json_decode($result['body'], true);

if (is_array($data)) {
    if (isset($data[0])) {
        $data = $data[0];
    }

    if (isset($data['name'])) {
        print_r(CountryClient::normalize($data));
    } else {
        echo "Data negara tidak ditemukan.";
    }
} else {
    echo "JSON tidak valid: " . json_last_error_msg();
}

echo "\n\nJUMLAH NEGARA:\n";
echo count($client->getAll());

echo '</pre></body></html>';
