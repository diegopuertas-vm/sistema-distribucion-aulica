<?php
declare(strict_types=1);
use App\Config\Database;
use App\Middleware\Auth;
use App\Repositories\CatalogRepository;
use App\Repositories\PropuestaRepository;
use App\Services\AdministracionService;
spl_autoload_register(function ($c) {
    if (str_starts_with($c, 'App\\')) {
        $f = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($c, 4)) . '.php';
        if (is_file($f))
            require $f;
    }
});
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
try {
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true))
        throw new DomainException('Solo acceso local', 403);
    $route = $_GET['route'] ?? 'health';
    $periodo = filter_var($_GET['periodo'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_string($route) || !$periodo)
        throw new InvalidArgumentException('Parámetros inválidos');
    $writes = ['login', 'logout', 'generar', 'recalcular', 'aprobar', 'rechazar', 'modificar', 'confirmar', 'publicar'];
    $method = in_array($route, $writes, true) ? 'POST' : 'GET';
    if ($_SERVER['REQUEST_METHOD'] !== $method)
        throw new DomainException('Método no permitido', 405);
    $db = Database::connect();
    $repo = new CatalogRepository($db);
    $prop = new PropuestaRepository($db);
    $admin = new AdministracionService($db);
    if ($route === 'health') {
        $db->query('SELECT 1');
        $data = ['database' => 'ok'];
    } elseif ($route === 'aulero') {
        $q = $db->prepare("SELECT a.id,a.dia,a.inicio,a.fin,au.nombre AS aula,ed.nombre AS edificio,mat.nombre AS asignatura,ca.nombre AS carrera,ac.numero AS anio FROM asignaciones a JOIN propuestas p ON p.id=a.propuesta_id JOIN periodos_academicos pe ON pe.id=p.periodo_id JOIN aulas au ON au.id=a.aula_id JOIN edificios ed ON ed.id=au.edificio_id JOIN encuentros en ON en.id=a.encuentro_id JOIN solicitudes s ON s.id=en.solicitud_id JOIN comisiones co ON co.id=s.comision_id JOIN asignaturas mat ON mat.id=co.asignatura_id JOIN anios_carrera ac ON ac.id=mat.anio_id JOIN carreras ca ON ca.id=ac.carrera_id WHERE pe.id=? AND pe.estado='publicado' AND a.estado='confirmada' ORDER BY a.dia,a.inicio");
        $q->execute([$periodo]);
        $data = $q->fetchAll();
    } else {
        Auth::start();
        $auth = new Auth($db);
        $body = [];
        if ($method === 'POST') {
            if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json'))
                throw new DomainException('Se requiere JSON', 415);
            $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($body))
                throw new InvalidArgumentException('JSON inválido');
        }
        if ($route === 'login') {
            if (!is_string($body['correo'] ?? null) || !is_string($body['password'] ?? null))
                throw new InvalidArgumentException('Credenciales requeridas');
            $data = $auth->login($body['correo'], $body['password']);
        } else {
            $u = $auth->user();
            $uid = (int) $u['id'];
            $rol = $u['rol'];
            if ($method === 'POST')
                Auth::csrf();
            if ($route === 'me')
                $data = $u;
            elseif ($route === 'logout') {
                Auth::logout();
                $data = [];
            } elseif ($rol === 'administrador') {
                if (in_array($route, ['generar', 'recalcular'], true))
                    $data = $prop->generar($periodo, $uid);
                elseif (in_array($route, ['aprobar', 'rechazar', 'modificar', 'confirmar', 'publicar'], true))
                    $data = $admin->ejecutar($periodo, $uid, $route, $body);
                elseif ($route === 'historial')
                    $data = $admin->historial($periodo);
                elseif ($route === 'propuestas')
                    $data = $prop->consultar($periodo);
                elseif ($route === 'validar') {
                    $data = (new App\Services\RestriccionService())->validar($repo->detalle($periodo), (int) ($_GET['encuentro'] ?? 0), (int) ($_GET['aula'] ?? 0), (int) ($_GET['dia'] ?? 0), (string) ($_GET['inicio'] ?? ''), (string) ($_GET['fin'] ?? ''));
                } else {
                    $data = (new App\Controllers\CatalogController($repo))->handle($route, $periodo);
                    if ($data === null)
                        throw new DomainException('Ruta inexistente', 404);
                }
            } elseif ($rol === 'coordinador' && $route === 'encuentros') {
                $q = $db->prepare('SELECT carrera_id FROM usuario_carreras WHERE usuario_id=?');
                $q->execute([$uid]);
                $ids = $q->fetchAll(PDO::FETCH_COLUMN);
                $data = array_values(array_filter($repo->encuentros($periodo), fn($e) => in_array($e['carrera_id'], $ids)));
            } elseif ($route === 'aulas' && in_array($rol, ['coordinador', 'responsable_espacios'], true)) {
                $data = $repo->aulas();
                if ($rol === 'responsable_espacios') {
                    $q = $db->prepare('SELECT edificio_id FROM usuario_edificios WHERE usuario_id=?');
                    $q->execute([$uid]);
                    $ids = $q->fetchAll(PDO::FETCH_COLUMN);
                    $data = array_values(array_filter($data, fn($a) => in_array($a['edificio_id'], $ids)));
                }
            } elseif ($route === 'periodos' && in_array($rol, ['coordinador', 'responsable_espacios'], true))
                $data = $repo->periodos();
            else
                throw new DomainException('Permiso insuficiente', 403);
        }
    }
    respond(200, ['success' => true, 'data' => $data]);
} catch (DomainException $e) {
    respond($e->getCode() ?: 409, ['success' => false, 'error' => $e->getMessage()]);
} catch (InvalidArgumentException | JsonException $e) {
    respond(400, ['success' => false, 'error' => 'Entrada inválida: ' . $e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['success' => false, 'error' => 'Error interno']);
}