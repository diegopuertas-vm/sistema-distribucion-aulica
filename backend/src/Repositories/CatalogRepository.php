<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
final class CatalogRepository
{
    public function __construct(private PDO $db)
    {
    }
    public function periodos(): array
    {
        return $this->db->query('SELECT * FROM periodos_academicos ORDER BY id')->fetchAll();
    }
    public function aulas(): array
    {
        return $this->db->query('SELECT a.*, e.nombre AS edificio, e.localidad_id, t.nombre AS tipo, t.especializado FROM aulas a JOIN edificios e ON e.id=a.edificio_id JOIN tipos_aula t ON t.id=a.tipo_aula_id WHERE a.activo=1 AND e.activo=1 ORDER BY a.id')->fetchAll();
    }
    public function encuentros(int $periodo): array
    {
        $q = $this->db->prepare('SELECT en.*, s.periodo_id,s.localidad_id,s.cantidad_estudiantes,c.id AS comision_id, a.nombre AS asignatura, ac.carrera_id,ac.numero AS anio FROM encuentros en JOIN solicitudes s ON s.id=en.solicitud_id JOIN comisiones c ON c.id=s.comision_id JOIN asignaturas a ON a.id=c.asignatura_id JOIN anios_carrera ac ON ac.id=a.anio_id WHERE s.periodo_id=? ORDER BY en.id');
        $q->execute([$periodo]);
        return $q->fetchAll();
    }
    public function detalle(int $periodo): array
    {
        $q = $this->db->prepare('SELECT * FROM periodos_academicos WHERE id=?');
        $q->execute([$periodo]);
        $p = $q->fetch();
        if (!$p)
            throw new \InvalidArgumentException('Período inexistente');
        $data = ['periodo' => $p, 'encuentros' => $this->encuentros($periodo), 'aulas' => $this->aulas()];
        foreach (['encuentro_franjas', 'encuentro_docentes', 'encuentro_equipamientos'] as $table) {
            $q = $this->db->prepare("SELECT x.* FROM $table x JOIN encuentros e ON e.id=x.encuentro_id JOIN solicitudes s ON s.id=e.solicitud_id WHERE s.periodo_id=?");
            $q->execute([$periodo]);
            $data[$table] = $q->fetchAll();
        }
        foreach (['horarios_edificios', 'disponibilidades_aulas', 'disponibilidades_docentes'] as $table) {
            $q = $this->db->prepare("SELECT * FROM $table WHERE periodo_id=?");
            $q->execute([$periodo]);
            $data[$table] = $q->fetchAll();
        }
        foreach (['aula_equipamientos', 'bloqueos_aulas'] as $table)
            $data[$table] = $this->db->query("SELECT * FROM $table")->fetchAll();
        $q = $this->db->prepare("SELECT a.* FROM asignaciones a JOIN encuentros e ON e.id=a.encuentro_id JOIN solicitudes s ON s.id=e.solicitud_id WHERE s.periodo_id=? AND a.estado IN ('aprobada','confirmada')");
        $q->execute([$periodo]);
        $data['compromisos'] = $q->fetchAll();
        return $data;
    }
}