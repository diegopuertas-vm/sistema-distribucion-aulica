<?php
declare(strict_types=1);
use App\Config\Database;
use App\Controllers\CatalogController;
use App\Repositories\CatalogRepository;
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file))
            require $file;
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
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        respond(403, ['success' => false, 'error' => 'API de desarrollo local']);
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== (($_GET['route'] ?? '') === 'generar' ? 'POST' : 'GET')) {
        header('Allow: ' . (($_GET['route'] ?? '') === 'generar' ? 'POST' : 'GET'));
        respond(405, ['success' => false, 'error' => 'Método no permitido']);
        return;
    }
    $route = $_GET['route'] ?? 'health';
    $periodo = filter_var($_GET['periodo'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_string($route) || $periodo === false) {
        respond(400, ['success' => false, 'error' => 'Parámetros inválidos']);
        return;
    }
    $db = Database::connect();
    if ($route === 'health') {
        $db->query('SELECT 1');
        respond(200, ['success' => true, 'data' => ['database' => 'ok']]);
        return;
    }
    if ($route === 'generar') {
        if (($_SERVER['HTTP_X_AULERO_DEV'] ?? '') !== '1') {
            respond(403, ['success' => false, 'error' => 'Falta cabecera de desarrollo']);
            return;
        }
        respond(201, ['success' => true, 'data' => (new App\Repositories\PropuestaRepository($db))->generar($periodo)]);
        return;
    }
    if ($route === 'propuestas') {
        respond(200, ['success' => true, 'data' => (new App\Repositories\PropuestaRepository($db))->consultar($periodo)]);
        return;
    }
    if ($route === 'validar') {
        $ids = [];
        foreach (['encuentro', 'aula', 'dia'] as $key) {
            $ids[$key] = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($ids[$key] === false)
                throw new InvalidArgumentException('Parámetro inválido: ' . $key);
        }
        foreach (['inicio', 'fin'] as $key)
            if (!is_string($_GET[$key] ?? null))
                throw new InvalidArgumentException('Falta horario');
        $ctx = (new CatalogRepository($db))->detalle($periodo);
        $data = (new App\Services\RestriccionService())->validar($ctx, $ids['encuentro'], $ids['aula'], $ids['dia'], $_GET['inicio'], $_GET['fin']);
        respond(200, ['success' => true, 'data' => $data]);
        return;
    }
    $data = (new CatalogController(new CatalogRepository($db)))->handle($route, $periodo);
    if ($data === null) {
        respond(404, ['success' => false, 'error' => 'Ruta inexistente']);
        return;
    }
    respond(200, ['success' => true, 'data' => $data]);
} catch (InvalidArgumentException $e) {
    respond(400, ['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['success' => false, 'error' => 'Error interno; revisar registro de PHP']);
}