<?php
declare(strict_types=1);
namespace App\Middleware;
use PDO;
final class Auth
{
    public function __construct(private PDO $db)
    {
    }
    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        session_name('AULEROSESSID');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => dirname($_SERVER['SCRIPT_NAME']) . '/']);
        session_start();
    }
    public function login(string $correo, string $password): array
    {
        $q = $this->db->prepare('SELECT u.*,r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.correo=? AND u.activo=1');
        $q->execute([$correo]);
        $u = $q->fetch();
        if (!$u || !password_verify($password, $u['password_hash']))
            throw new \DomainException('Credenciales inválidas', 401);
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $u['id'], 'csrf' => bin2hex(random_bytes(32))];
        return $this->user();
    }
    public function user(): array
    {
        $q = $this->db->prepare('SELECT u.id,u.nombre,u.correo,r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=? AND u.activo=1');
        $q->execute([$_SESSION['uid'] ?? 0]);
        $u = $q->fetch();
        if (!$u)
            throw new \DomainException('Autenticación requerida', 401);
        return $u + ['csrf' => $_SESSION['csrf']];
    }
    public static function csrf(): void
    {
        if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))
            throw new \DomainException('CSRF inválido', 403);
    }
    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}