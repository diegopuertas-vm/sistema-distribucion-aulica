<?php
if (PHP_SAPI !== 'cli')
    exit;
require dirname(__DIR__) . '/src/Config/Database.php';
if ($argc !== 4 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL) || strlen($argv[2]) < 12 || !in_array($argv[3], ['administrador', 'coordinador', 'responsable_espacios', 'consultante'], true)) {
    exit("Uso: php crear_usuario.php correo clave_de_12_caracteres rol\n");
}
$db = App\Config\Database::connect();
$q = $db->prepare('INSERT INTO usuarios(rol_id,nombre,correo,password_hash) SELECT id,?,?,? FROM roles WHERE nombre=?');
$q->execute([$argv[3], $argv[1], password_hash($argv[2], PASSWORD_DEFAULT), $argv[3]]);
echo 'Usuario creado: ' . $db->lastInsertId() . PHP_EOL;