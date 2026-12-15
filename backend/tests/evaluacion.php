<?php
declare(strict_types=1);
use App\Config\Database;
use App\Repositories\CatalogRepository;
use App\Repositories\PropuestaRepository;
use App\Services\AsignacionService;
use App\Services\RestriccionService;
spl_autoload_register(function ($c) {
    if (str_starts_with($c, 'App\\'))
        require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($c, 4)) . '.php';
});
try {
    $periodo = filter_var($argv[1] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$periodo)
        throw new InvalidArgumentException('Periodo invalido');
    $db = Database::connect();
    $db->beginTransaction();
    $ctx = (new CatalogRepository($db))->detalle($periodo);
    $vig = (new PropuestaRepository($db))->consultar($periodo)['asignaciones'];
    $db->rollBack();
    $ctx['compromisos'] = [];
    $val = new RestriccionService();
    $audit = function (array $rows) use ($ctx, $val) {
        $errors = [];
        foreach ($rows as $i => $a) {
            try {
                $others = $rows;
                unset($others[$i]);
                $r = $val->validar($ctx, (int) $a['encuentro_id'], (int) $a['aula_id'], (int) $a['dia'], $a['inicio'], $a['fin'], array_values($others));
                if (!$r['valida'])
                    $errors[] = ['encuentro_id' => $a['encuentro_id'], 'conflictos' => $r['conflictos']];
            } catch (Throwable $e) {
                $errors[] = ['encuentro_id' => $a['encuentro_id'], 'error' => $e->getMessage()];
            }
        }return $errors;
    };
    $m = new AsignacionService();
    $times = [];
    $det = true;
    $first = null;
    for ($i = 0; $i < 10; $i++) {
        $t = hrtime(true);
        $r = $m->generar($ctx);
        $times[] = (hrtime(true) - $t) / 1e6;
        if ($first === null)
            $first = $r;
        else
            $det = $det && ($first === $r);
    }
    sort($times);
    $n = count($ctx['encuentros']);
    $rows = $first['asignaciones'];
    $rooms = array_column($ctx['aulas'], null, 'id');
    $enc = array_column($ctx['encuentros'], null, 'id');
    $students = 0;
    $capacity = 0;
    $minutes = 0;
    $scores = [];
    foreach ($rows as $a) {
        $d = RestriccionService::minutos($a['fin']) - RestriccionService::minutos($a['inicio']);
        $minutes += $d;
        $students += $d * (int) $enc[$a['encuentro_id']]['cantidad_estudiantes'];
        $capacity += $d * (int) $rooms[$a['aula_id']]['capacidad'];
        $scores[] = $a['puntuacion'];
    }
    $errors = $audit($rows);
    $actual = $audit($vig);
    $out = ['fecha' => date(DATE_ATOM), 'php' => PHP_VERSION, 'periodo' => $periodo, 'estado_periodo' => $ctx['periodo']['estado'], 'contexto_sha256' => hash('sha256', json_encode($ctx, JSON_THROW_ON_ERROR)), 'total_encuentros' => $n, 'vigentes' => count($vig), 'vigentes_unicos' => count(array_unique(array_column($vig, 'encuentro_id'))), 'conflictos_vigentes' => $actual, 'simulacion_sin_bloqueos' => ['asignadas' => count($rows), 'pendientes' => $first['pendientes'], 'cobertura_pct' => $n ? 100 * count($rows) / $n : null, 'ocupacion_ponderada_pct' => $capacity ? 100 * $students / $capacity : null, 'minutos_aula_asignados' => $minutes, 'puntuacion_media' => $scores ? array_sum($scores) / count($scores) : null, 'determinista' => $det, 'tiempos_ms' => $times, 'mediana_ms' => ($times[4] + $times[5]) / 2, 'conflictos' => $errors, 'alternativas_evaluadas' => array_sum(array_map(fn($x) => $x['detalle']['evaluadas'], $first['resultados'])), 'resultados' => $first['resultados'], 'asignaciones' => $rows]];
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit($errors || $actual || !$det ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(2);
}