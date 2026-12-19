<?php
// Tidak mem-boot Laravel, hanya baca .env mentah
require __DIR__ . '/../vendor/autoload.php';

$root = realpath(__DIR__ . '/..');

// Muat .env secara manual
$dotenv = Dotenv\Dotenv::createImmutable($root);
$dotenv->safeLoad(); // tidak error jika var hilang

header('Content-Type: text/plain; charset=UTF-8');
echo "BASE_PATH = {$root}\n";
echo "APP_KEY   = " . ($_ENV['APP_KEY'] ?? '(null)') . "\n";
echo "APP_ENV   = " . ($_ENV['APP_ENV'] ?? '(null)') . "\n";
echo "DB_CONN   = " . ($_ENV['DB_CONNECTION'] ?? '(null)') . "\n";
echo "DB_FILE   = " . ($_ENV['DB_DATABASE'] ?? '(null)') . "\n";
