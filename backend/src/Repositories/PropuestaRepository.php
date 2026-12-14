<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
use App\Services\AsignacionService;
final class PropuestaRepository
{
    public function __construct(private PDO $db)
    {
    }
    public function generar(int $periodo, int $uid): array
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT estado FROM periodos_academicos WHERE id=? FOR UPDATE');
            $q->execute([$periodo]);
            $estado = $q->fetchColumn();
            if ($estado !== 'abierto')
                throw new \InvalidArgumentException('Período inexistente o no abierto');
            $r = (new AsignacionService())->generar((new CatalogRepository($this->db))->detalle($periodo));
            $q = $this->db->prepare("INSERT INTO historial_asignaciones(asignacion_id,usuario_id,operacion,detalle) SELECT a.id,?,'recalcular',JSON_OBJECT('anterior','propuesta','nuevo','reemplazada') FROM asignaciones a JOIN propuestas p ON p.id=a.propuesta_id WHERE p.periodo_id=? AND a.estado='propuesta'");
            $q->execute([$uid, $periodo]);
            $q = $this->db->prepare("UPDATE asignaciones a JOIN propuestas p ON p.id=a.propuesta_id SET a.estado='reemplazada' WHERE p.periodo_id=? AND a.estado='propuesta'");
            $q->execute([$periodo]);
            $q = $this->db->prepare("UPDATE propuestas SET estado='reemplazada' WHERE periodo_id=? AND estado='generada'");
            $q->execute([$periodo]);
            $q = $this->db->prepare('INSERT INTO propuestas(periodo_id,usuario_id,parametros) VALUES (?,?,?)');
            $q->execute([$periodo, $uid, json_encode(['algoritmo' => 'greedy-v1', 'pesos' => [.4, .3, .2, .1], 'umbral_grande' => 60], JSON_THROW_ON_ERROR)]);
            $id = (int) $this->db->lastInsertId();
            $q = $this->db->prepare('INSERT INTO asignaciones(propuesta_id,encuentro_id,aula_id,dia,inicio,fin,puntuacion) VALUES (?,?,?,?,?,?,?)');
            foreach ($r['asignaciones'] as $a)
                $q->execute([$id, $a['encuentro_id'], $a['aula_id'], $a['dia'], $a['inicio'], $a['fin'], $a['puntuacion']]);
            $q = $this->db->prepare('INSERT INTO resultados_encuentros(propuesta_id,encuentro_id,estado,detalle) VALUES (?,?,?,?)');
            foreach ($r['resultados'] as $x)
                $q->execute([$id, $x['encuentro_id'], $x['estado'], json_encode($x['detalle'], JSON_THROW_ON_ERROR)]);
            $this->db->commit();
            return ['propuesta_id' => $id] + $r;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function consultar(int $periodo): array
    {
        $q = $this->db->prepare('SELECT * FROM propuestas WHERE periodo_id=? ORDER BY id DESC LIMIT 1');
        $q->execute([$periodo]);
        $p = $q->fetch();
        $q = $this->db->prepare("SELECT a.* FROM asignaciones a JOIN propuestas p ON p.id=a.propuesta_id WHERE p.periodo_id=? AND a.estado IN ('propuesta','aprobada','confirmada') ORDER BY a.encuentro_id");
        $q->execute([$periodo]);
        $a = $q->fetchAll();
        $r = [];
        if ($p) {
            $q = $this->db->prepare('SELECT * FROM resultados_encuentros WHERE propuesta_id=? ORDER BY id');
            $q->execute([$p['id']]);
            $r = $q->fetchAll();
            foreach ($r as &$x)
                $x['detalle'] = json_decode($x['detalle'], true, 512, JSON_THROW_ON_ERROR);
            unset($x);
        }
        return ['propuesta' => $p ?: null, 'asignaciones' => $a, 'resultados' => $r];
    }
}