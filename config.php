<?php

require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createUnsafeImmutable(__DIR__);
$dotenv->safeLoad();

return [
    'base_url' => getenv('COUNTRIES_API_URL')
        ?: 'https://api.restcountries.com/countries/v5',

    'api_key' => getenv('COUNTRIES_API_KEY') ?: '',

    'timeout' => 15,
];