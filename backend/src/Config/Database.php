<?php
declare(strict_types=1);
namespace App\Config;
use PDO;
final class Database
{
    public static function connect(): PDO
    {
        $c = require dirname(__DIR__, 2) . '/config.local.php';
        return new PDO($c['dsn'], $c['user'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
}