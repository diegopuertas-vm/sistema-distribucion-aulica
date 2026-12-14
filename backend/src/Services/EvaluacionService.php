<?php
declare(strict_types=1);
namespace App\Services;
final class EvaluacionService
{
    public const PESOS = [0.4, 0.3, 0.2, 0.1];
    public function evaluar(array $e, array $a, array $c, array $grupo): array
    {
        $ed = (int) $a['edificio_id'];
        $c1 = $grupo ? count(array_filter($grupo, fn($x) => $x === $ed)) / count($grupo) : .5;
        $c2 = .5;
        if ($e['modalidad'] === 'fijo')
            $c2 = 1.;
        elseif (isset($e['inicio_preferido'])) {
            $d = abs(RestriccionService::minutos($c['inicio']) - RestriccionService::minutos($e['inicio_preferido']));
            $c2 = max(0, 1 - $d / 840);
            if (isset($e['dia_preferido']) && (int) $e['dia_preferido'] !== $c['dia'])
                $c2 = 0.;
        } elseif (isset($e['dia_preferido']))
            $c2 = (int) $e['dia_preferido'] === $c['dia'] ? 1. : 0.;
        $c3 = (int) $e['cantidad_estudiantes'] / (int) $a['capacidad'];
        $c4 = isset($e['edificio_preferido_id']) ? ((int) $e['edificio_preferido_id'] === $ed ? 1. : 0.) : .5;
        $criterios = [$c1, $c2, $c3, $c4];
        return ['puntuacion' => round(array_sum(array_map(fn($v, $w) => $v * $w, $criterios, self::PESOS)), 6), 'criterios' => $criterios];
    }
}