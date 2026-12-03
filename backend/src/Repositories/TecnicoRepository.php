<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Models\Tecnico;
use PDO;

class TecnicoRepository extends Repository
{
    public function getAllActivos(): array
    {
        $sql = "SELECT t.id, t.usuario_id, t.especialidad, t.activo, t.created_at, t.updated_at,
                       u.codigo AS usuario_codigo, u.nombre, u.cargo, u.area
                FROM tecnicos t
                INNER JOIN usuarios u ON u.id = t.usuario_id
                WHERE t.activo = 1 AND u.activo = 1
                ORDER BY u.nombre ASC";
        $stmt = $this->db->query($sql);
        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = new Tecnico($row);
        }
        return $rows;
    }

    public function getById(int $id): ?Tecnico
    {
        $sql = "SELECT t.id, t.usuario_id, t.especialidad, t.activo, t.created_at, t.updated_at,
                       u.codigo AS usuario_codigo, u.nombre, u.cargo, u.area
                FROM tecnicos t
                INNER JOIN usuarios u ON u.id = t.usuario_id
                WHERE t.id = :id AND t.activo = 1 AND u.activo = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? new Tecnico($row) : null;
    }

    public function getConCarga(): array
    {
        $tecnicos = $this->getAllActivos();

        if (empty($tecnicos)) {
            return $tecnicos;
        }

        // Carga de tickets abiertos/en curso por técnico en una sola consulta (evita N+1)
        $ids = array_map(fn($t) => $t->id, $tecnicos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT tecnico_id, COUNT(*) AS total
                FROM tickets
                WHERE tecnico_id IN ({$placeholders})
                  AND estado IN ('ABIERTO', 'EN CURSO')
                GROUP BY tecnico_id";
        $stmt = $this->db->prepare($sql);
        foreach ($ids as $i => $id) {
            $stmt->bindValue(($i + 1), $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        $cargas = [];
        while ($row = $stmt->fetch()) {
            $cargas[(int)$row['tecnico_id']] = (int)$row['total'];
        }

        foreach ($tecnicos as $tecnico) {
            $tecnico->carga_abierta = $cargas[$tecnico->id] ?? 0;
        }

        usort($tecnicos, fn($a, $b) => $a->carga_abierta <=> $b->carga_abierta);
        return $tecnicos;
    }
}