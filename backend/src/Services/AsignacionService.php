<?php
declare(strict_types=1);
namespace App\Services;
final class AsignacionService
{
    public function generar(array $ctx): array
    {
        $val = new RestriccionService();
        $ev = new EvaluacionService();
        $enc = array_column($ctx['encuentros'], null, 'id');
        $aulas = array_column($ctx['aulas'], null, 'id');
        $grupo = fn($e) => $e['carrera_id'] . ':' . $e['anio'];
        $grupos = [];
        $ocupados = [];
        $provisionales = [];
        $resultados = [];
        foreach ($ctx['compromisos'] as $c) {
            $ocupados[$c['encuentro_id']] = true;
            $grupos[$grupo($enc[$c['encuentro_id']])][] = (int) $aulas[$c['aula_id']]['edificio_id'];
        }
        $pend = array_diff_key($enc, $ocupados);
        $especiales = [];
        foreach ($aulas as $a)
            if (!empty($a['especializado']))
                $especiales[$a['tipo_aula_id']] = true;
        while ($pend) {
            $prioridad = fn($e) => isset($especiales[$e['tipo_aula_id']]) ? 1 : ((int) $e['cantidad_estudiantes'] >= 60 ? 2 : (isset($grupos[$grupo($e)]) ? 3 : 4));
            uasort($pend, fn($a, $b) => [$prioridad($a), $a['modalidad'] === 'fijo' ? 0 : 1, -(int) $a['cantidad_estudiantes'], (int) $a['id']] <=> [$prioridad($b), $b['modalidad'] === 'fijo' ? 0 : 1, -(int) $b['cantidad_estudiantes'], (int) $b['id']]);
            $e = reset($pend);
            $id = (int) $e['id'];
            unset($pend[$id]);
            $validas = [];
            $motivos = [];
            $vistos = [];
            $evaluadas = 0;
            foreach ($ctx['encuentro_franjas'] as $f) {
                if ((int) $f['encuentro_id'] !== $id)
                    continue;
                $ini = RestriccionService::minutos($f['inicio']);
                $lim = RestriccionService::minutos($f['fin']);
                $dur = (int) $e['duracion_minutos'];
                for ($t = $ini; $t + $dur <= $lim; $t += 30) {
                    if ($e['modalidad'] === 'fijo' && ($t !== $ini || $t + $dur !== $lim))
                        break;
                    foreach ($aulas as $a) {
                        $c = ['encuentro_id' => $id, 'aula_id' => (int) $a['id'], 'dia' => (int) $f['dia'], 'inicio' => sprintf('%02d:%02d', intdiv($t, 60), $t % 60), 'fin' => sprintf('%02d:%02d', intdiv($t + $dur, 60), ($t + $dur) % 60)];
                        $key = implode(':', $c);
                        if (isset($vistos[$key]))
                            continue;
                        $vistos[$key] = true;
                        $evaluadas++;
                        $r = $val->validar($ctx, $id, $c['aula_id'], $c['dia'], $c['inicio'], $c['fin'], $provisionales);
                        if (!$r['valida']) {
                            foreach (array_unique(array_column($r['conflictos'], 'codigo')) as $code)
                                $motivos[$code] = ($motivos[$code] ?? 0) + 1;
                            continue;
                        }
                        $validas[] = $c + $ev->evaluar($e, $a, $c, $grupos[$grupo($e)] ?? []);
                    }
                }
            }
            usort($validas, fn($a, $b) => [-$a['puntuacion'], $a['dia'], $a['inicio'], $a['aula_id']] <=> [-$b['puntuacion'], $b['dia'], $b['inicio'], $b['aula_id']]);
            if ($validas) {
                $mejor = $validas[0];
                $provisionales[] = $mejor;
                $grupos[$grupo($e)][] = (int) $aulas[$mejor['aula_id']]['edificio_id'];
            }
            $resultados[] = ['encuentro_id' => $id, 'estado' => $validas ? 'asignado' : 'sin_alternativa', 'detalle' => ['evaluadas' => $evaluadas, 'validas' => count($validas), 'conflictos' => $motivos, 'seleccion' => $validas[0] ?? null, 'alternativas' => array_slice($validas, 1, 5), 'nota' => 'Alternativas válidas al momento de evaluar; requieren revalidación.']];
        }
        return ['asignaciones' => $provisionales, 'resultados' => $resultados, 'conservadas' => count($ocupados), 'asignadas' => count($provisionales), 'pendientes' => count($resultados) - count($provisionales)];
    }
}