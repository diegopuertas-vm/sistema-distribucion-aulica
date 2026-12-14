<?php
declare(strict_types=1);
namespace App\Services;
use PDO;
use App\Repositories\CatalogRepository;
final class AdministracionService
{
    public function __construct(private PDO $db)
    {
    }
    private function query(string $sql, array $args): array
    {
        $q = $this->db->prepare($sql);
        $q->execute($args);
        return $q->fetchAll();
    }
    private function audit(int $id, int $uid, string $op, array $detail): void
    {
        $q = $this->db->prepare('INSERT INTO historial_asignaciones(asignacion_id,usuario_id,operacion,detalle) VALUES (?,?,?,?)');
        $q->execute([$id, $uid, $op, json_encode($detail, JSON_THROW_ON_ERROR)]);
    }
    public function ejecutar(int $periodo, int $uid, string $op, array $body): array
    {
        $this->db->beginTransaction();
        try {
            $p = $this->query('SELECT * FROM periodos_academicos WHERE id=? FOR UPDATE', [$periodo])[0] ?? null;
            if (!$p || ($op === 'publicar' ? $p['estado'] !== 'confirmado' : $p['estado'] !== 'abierto'))
                throw new \DomainException('Estado del período incompatible', 409);
            $ctx = (new CatalogRepository($this->db))->detalle($periodo);
            $rows = $this->query("SELECT a.* FROM asignaciones a JOIN propuestas p ON p.id=a.propuesta_id WHERE p.periodo_id=? AND a.estado IN ('propuesta','aprobada','confirmada')", [$periodo]);
            $ctx['compromisos'] = $rows;
            $val = new RestriccionService();
            $check = function (array $a) use ($ctx, $val) {
                $r = $val->validar($ctx, (int) $a['encuentro_id'], (int) $a['aula_id'], (int) $a['dia'], $a['inicio'], $a['fin'], [], (int) $a['id']);
                if (!$r['valida'])
                    throw new \DomainException(json_encode($r, JSON_UNESCAPED_UNICODE), 409);
            };
            if (in_array($op, ['confirmar', 'publicar'], true)) {
                if (!$rows || count($rows) !== count($ctx['encuentros']))
                    throw new \DomainException('Existen encuentros sin asignación', 409);
                foreach ($rows as $a) {
                    if ($a['estado'] !== ($op === 'confirmar' ? 'aprobada' : 'confirmada'))
                        throw new \DomainException('Existen asignaciones no aprobadas o no confirmadas', 409);
                    $check($a);
                }
                foreach ($rows as $a) {
                    if ($op === 'confirmar') {
                        $q = $this->db->prepare("UPDATE asignaciones SET estado='confirmada' WHERE id=?");
                        $q->execute([$a['id']]);
                    }
                    $this->audit((int) $a['id'], $uid, $op, ['anterior' => $a, 'estado' => $op === 'confirmar' ? 'confirmada' : 'publicada']);
                }
                $q = $this->db->prepare('UPDATE periodos_academicos SET estado=? WHERE id=?');
                $q->execute([$op === 'confirmar' ? 'confirmado' : 'publicado', $periodo]);
                $out = ['cantidad' => count($rows)];
            } else {
                $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $a = array_column($rows, null, 'id')[$id] ?? null;
                if (!$a || !in_array($a['estado'], ['propuesta', 'aprobada'], true))
                    throw new \DomainException('Asignación no vigente', 409);
                $b = $a;
                if ($op === 'aprobar') {
                    if ($a['estado'] !== 'propuesta')
                        throw new \DomainException('No es una propuesta', 409);
                    $check($a);
                    $b['estado'] = 'aprobada';
                } elseif ($op === 'rechazar') {
                    $b['estado'] = 'rechazada';
                } elseif ($op === 'modificar') {
                    foreach (['aula_id', 'dia'] as $k) {
                        $b[$k] = filter_var($body[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        if ($b[$k] === false)
                            throw new \InvalidArgumentException($k);
                    }
                    foreach (['inicio', 'fin'] as $k) {
                        if (!is_string($body[$k] ?? null))
                            throw new \InvalidArgumentException($k);
                        $b[$k] = $body[$k];
                    }
                    $check($b);
                    $e = array_column($ctx['encuentros'], null, 'id')[$a['encuentro_id']];
                    $rooms = array_column($ctx['aulas'], null, 'id');
                    $group = [];
                    $enc = array_column($ctx['encuentros'], null, 'id');
                    foreach ($rows as $r) {
                        $o = $enc[$r['encuentro_id']];
                        if ($r['id'] != $id && $o['carrera_id'] == $e['carrera_id'] && $o['anio'] == $e['anio'])
                            $group[] = (int) $rooms[$r['aula_id']]['edificio_id'];
                    }
                    $b['puntuacion'] = (new EvaluacionService())->evaluar($e, $rooms[$b['aula_id']], $b, $group)['puntuacion'];
                    $b['estado'] = 'propuesta';
                } else
                    throw new \InvalidArgumentException('Operación inválida');
                $q = $this->db->prepare('UPDATE asignaciones SET aula_id=?,dia=?,inicio=?,fin=?,puntuacion=?,estado=? WHERE id=?');
                $q->execute([$b['aula_id'], $b['dia'], $b['inicio'], $b['fin'], $b['puntuacion'], $b['estado'], $id]);
                $this->audit((int) $id, $uid, $op, ['anterior' => $a, 'nuevo' => $b]);
                $out = $b;
            }
            $this->db->commit();
            return $out;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function historial(int $periodo): array
    {
        return $this->query('SELECT h.*,u.nombre AS usuario FROM historial_asignaciones h JOIN usuarios u ON u.id=h.usuario_id JOIN asignaciones a ON a.id=h.asignacion_id JOIN propuestas p ON p.id=a.propuesta_id WHERE p.periodo_id=? ORDER BY h.id DESC', [$periodo]);
    }
}