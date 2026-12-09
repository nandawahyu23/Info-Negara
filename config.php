
<?php

require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

return [
    'base_url' => $_ENV['COUNTRIES_API_URL']
        ?? getenv('COUNTRIES_API_URL')
        ?: 'https://api.restcountries.com/countries/v5',

    'api_key' => $_ENV['COUNTRIES_API_KEY']
        ?? getenv('COUNTRIES_API_KEY')
        ?: '',

    'timeout' => 15,
];
