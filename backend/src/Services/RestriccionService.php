<?php
declare(strict_types=1);
namespace App\Services;
use DateTimeImmutable;
use InvalidArgumentException;
final class RestriccionService
{
    public static function minutos(string $hora): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::00)?$/D', $hora, $m))
            throw new InvalidArgumentException('Hora inválida');
        return (int) $m[1] * 60 + (int) $m[2];
    }
    public static function superpone(int $a, int $b, int $c, int $d): bool
    {
        return $a < $d && $c < $b;
    }
    private function buscar(array $rows, int $id): array
    {
        foreach ($rows as $r)
            if ((int) $r['id'] === $id)
                return $r;
        throw new InvalidArgumentException('Identificador inexistente: ' . $id);
    }
    private function filas(array $rows, string $key, int $id): array
    {
        return array_values(array_filter($rows, fn($r) => (int) $r[$key] === $id));
    }
    private function cubre(array $rows, int $dia, int $inicio, int $fin): bool
    {
        // Cada bloque debe estar cubierto; admite intervalos contiguos.
        for ($t = $inicio; $t < $fin; $t += 30) {
            $ok = false;
            foreach ($rows as $r)
                if ((int) $r['dia'] === $dia && self::minutos($r['inicio']) <= $t && self::minutos($r['fin']) >= $t + 30) {
                    $ok = true;
                    break;
                }
            if (!$ok)
                return false;
        }
        return true;
    }
    public function validar(array $ctx, int $encuentroId, int $aulaId, int $dia, string $inicio, string $fin, array $provisionales = [], ?int $excluirAsignacionId = null): array
    {
        $e = $this->buscar($ctx['encuentros'], $encuentroId);
        $a = $this->buscar($ctx['aulas'], $aulaId);
        $i = self::minutos($inicio);
        $f = self::minutos($fin);
        $errores = [];
        $add = function (string $codigo, string $mensaje, array $detalle = []) use (&$errores) {
            $errores[] = compact('codigo', 'mensaje', 'detalle');
        };
        if ($dia < 1 || $dia > 5 || $i < 480 || $f > 1320 || $i >= $f || $i % 30 || $f % 30 || $f - $i !== (int) $e['duracion_minutos']) {
            $add('HORARIO_INVALIDO', 'Día, límites, duración o grilla inválidos');
            return ['valida' => false, 'conflictos' => $errores];
        }
        if ((int) $a['capacidad'] < (int) $e['cantidad_estudiantes'])
            $add('RN-01', 'Capacidad insuficiente');
        if ((int) $a['tipo_aula_id'] !== (int) $e['tipo_aula_id'])
            $add('RN-07', 'Tipo de aula incompatible');
        if ((int) $a['localidad_id'] !== (int) $e['localidad_id'])
            $add('LOCALIDAD', 'Localidad incompatible');
        $franjas = $this->filas($ctx['encuentro_franjas'], 'encuentro_id', $encuentroId);
        $ok = false;
        foreach ($franjas as $r) {
            if ((int) $r['dia'] !== $dia)
                continue;
            $x = self::minutos($r['inicio']);
            $y = self::minutos($r['fin']);
            if ($e['modalidad'] === 'fijo' ? ($i === $x && $f === $y) : ($i >= $x && $f <= $y)) {
                $ok = true;
                break;
            }
        }
        if (!$ok)
            $add('FRANJA_SOLICITADA', 'Horario fuera de las franjas admitidas');
        $stock = [];
        foreach ($this->filas($ctx['aula_equipamientos'], 'aula_id', $aulaId) as $r)
            $stock[$r['equipamiento_id']] = (int) $r['cantidad'];
        foreach ($this->filas($ctx['encuentro_equipamientos'], 'encuentro_id', $encuentroId) as $r)
            if (($stock[$r['equipamiento_id']] ?? 0) < (int) $r['cantidad'])
                $add('RN-06', 'Equipamiento insuficiente', ['equipamiento_id' => (int) $r['equipamiento_id']]);
        if (!$this->cubre($this->filas($ctx['horarios_edificios'], 'edificio_id', (int) $a['edificio_id']), $dia, $i, $f))
            $add('RN-08', 'Edificio no disponible');
        if (!$this->cubre($this->filas($ctx['disponibilidades_aulas'], 'aula_id', $aulaId), $dia, $i, $f))
            $add('RN-08', 'Aula no disponible');
        $p = $ctx['periodo'];
        $fecha = new DateTimeImmutable($p['fecha_inicio']);
        $limite = new DateTimeImmutable($p['fecha_fin']);
        $fecha = $fecha->modify('+' . (($dia - (int) $fecha->format('N') + 7) % 7) . ' days');
        foreach ($this->filas($ctx['bloqueos_aulas'], 'aula_id', $aulaId) as $r) {
            $bi = new DateTimeImmutable($r['fecha_inicio']);
            $bf = new DateTimeImmutable($r['fecha_fin']);
            for ($d = $fecha; $d <= $limite; $d = $d->modify('+7 days')) {
                if ($d->modify('+' . $i . ' minutes') < $bf && $bi < $d->modify('+' . $f . ' minutes')) {
                    $add('RN-08', 'Bloqueo durante el período', ['bloqueo_id' => $r['id']]);
                    break;
                }
            }
        }
        $docentes = array_map('intval', array_column($this->filas($ctx['encuentro_docentes'], 'encuentro_id', $encuentroId), 'docente_id'));
        if (!$docentes)
            $add('RN-05', 'Encuentro sin docente registrado');
        foreach ($docentes as $id)
            if (!$this->cubre($this->filas($ctx['disponibilidades_docentes'], 'docente_id', $id), $dia, $i, $f))
                $add('RN-05', 'Docente no disponible', ['docente_id' => $id]);
        foreach (array_merge($ctx['compromisos'], $provisionales) as $r) {
            if ($excluirAsignacionId !== null && isset($r['id']) && (int) $r['id'] === $excluirAsignacionId)
                continue;
            if ((int) $r['encuentro_id'] === $encuentroId) {
                $add('ENCUENTRO_OCUPADO', 'Encuentro ya comprometido');
                continue;
            }
            if ((int) $r['dia'] !== $dia || !self::superpone($i, $f, self::minutos($r['inicio']), self::minutos($r['fin'])))
                continue;
            $otro = $this->buscar($ctx['encuentros'], (int) $r['encuentro_id']);
            $detalle = ['encuentro_id' => (int) $r['encuentro_id']];
            if ((int) $r['aula_id'] === $aulaId)
                $add('RN-02', 'Aula ocupada', $detalle);
            if ((int) $otro['carrera_id'] === (int) $e['carrera_id'] && (int) $otro['anio'] === (int) $e['anio'])
                $add('RN-03', 'Superposición académica', $detalle);
            $otros = array_map('intval', array_column($this->filas($ctx['encuentro_docentes'], 'encuentro_id', (int) $otro['id']), 'docente_id'));
            if (array_intersect($docentes, $otros))
                $add('RN-04', 'Superposición docente', $detalle);
        }
        return ['valida' => !$errores, 'conflictos' => $errores];
    }
}