<?php
require __DIR__ . '/../src/Services/RestriccionService.php';
use App\Services\RestriccionService;
$s = new RestriccionService();
$e = ['id' => 1, 'cantidad_estudiantes' => 30, 'tipo_aula_id' => 1, 'localidad_id' => 1, 'duracion_minutos' => 60, 'modalidad' => 'flexible', 'carrera_id' => 1, 'anio' => 1];
$a = ['id' => 1, 'capacidad' => 40, 'tipo_aula_id' => 1, 'localidad_id' => 1, 'edificio_id' => 1];
$r = ['dia' => 1, 'inicio' => '08:00', 'fin' => '12:00'];
$c = ['periodo' => ['fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-06-30'], 'encuentros' => [$e, array_replace($e, ['id' => 2])], 'aulas' => [$a], 'encuentro_franjas' => [$r + ['encuentro_id' => 1]], 'encuentro_docentes' => [['encuentro_id' => 1, 'docente_id' => 1], ['encuentro_id' => 2, 'docente_id' => 1]], 'encuentro_equipamientos' => [['encuentro_id' => 1, 'equipamiento_id' => 1, 'cantidad' => 2]], 'aula_equipamientos' => [['aula_id' => 1, 'equipamiento_id' => 1, 'cantidad' => 2]], 'horarios_edificios' => [$r + ['edificio_id' => 1]], 'disponibilidades_aulas' => [$r + ['aula_id' => 1]], 'disponibilidades_docentes' => [$r + ['docente_id' => 1]], 'bloqueos_aulas' => [], 'compromisos' => []];
function check($name, $ok)
{
    if (!$ok)
        throw new RuntimeException('FAIL ' . $name);
    echo "OK: $name\n";
}
function run($c, $i = '08:00', $f = '09:00', $dia = 1)
{
    global $s;
    return $s->validar($c, 1, 1, $dia, $i, $f);
}
function has($c, $code)
{
    return in_array($code, array_column(run($c)['conflictos'], 'codigo'), true);
}
check('válida', run($c)['valida']);
foreach (['RN-01' => ['capacidad' => 29], 'RN-07' => ['tipo_aula_id' => 2], 'LOCALIDAD' => ['localidad_id' => 2]] as $code => $change) {
    $x = $c;
    $x['aulas'][0] = array_replace($a, $change);
    check($code, has($x, $code));
}
$x = $c;
$x['aula_equipamientos'][0]['cantidad'] = 1;
check('RN-06 cantidad', has($x, 'RN-06'));
foreach (['horarios_edificios' => 'RN-08', 'disponibilidades_aulas' => 'RN-08', 'disponibilidades_docentes' => 'RN-05', 'encuentro_franjas' => 'FRANJA_SOLICITADA'] as $key => $code) {
    $x = $c;
    $x[$key] = [];
    check($key, has($x, $code));
}
$x = $c;
$x['compromisos'] = [['encuentro_id' => 2, 'aula_id' => 1, 'dia' => 1, 'inicio' => '08:30', 'fin' => '09:30']];
foreach (['RN-02', 'RN-03', 'RN-04'] as $code)
    check($code, has($x, $code));
$x['compromisos'][0]['inicio'] = '09:00';
check('intervalos contiguos', run($x)['valida']);
$x = $c;
$x['bloqueos_aulas'] = [['id' => 1, 'aula_id' => 1, 'fecha_inicio' => '2027-03-08 08:30:00', 'fecha_fin' => '2027-03-08 09:30:00']];
check('bloqueo recurrente', has($x, 'RN-08'));
$x['bloqueos_aulas'][0]['fecha_inicio'] = '2027-07-05 08:30:00';
$x['bloqueos_aulas'][0]['fecha_fin'] = '2027-07-05 09:30:00';
check('bloqueo fuera del período', run($x)['valida']);
check('duración', !run($c, '08:00', '09:30')['valida']);
check('grilla', !run($c, '08:15', '09:15')['valida']);
check('día', !run($c, '08:00', '09:00', 6)['valida']);
$x = $c;
$x['encuentros'][0]['modalidad'] = 'fijo';
check('fijo exacto', has($x, 'FRANJA_SOLICITADA'));
$x = $c;
$x['compromisos'] = [['id' => 7, 'encuentro_id' => 1, 'aula_id' => 1, 'dia' => 1, 'inicio' => '08:00', 'fin' => '09:00']];
check('duplicado', has($x, 'ENCUENTRO_OCUPADO'));
check('exclusión propia', $s->validar($x, 1, 1, 1, '08:00', '09:00', [], 7)['valida']);