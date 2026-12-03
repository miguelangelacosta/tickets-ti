<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Models\Ticket;
use App\Models\TicketHistorial;
use PDO;

class TicketRepository extends Repository
{
    public function getAll(array $filtros = []): array
    {
        $page     = $filtros['page'] ?? 1;
        $perPage  = $filtros['per_page'] ?? 10;
        $offset   = ($page - 1) * $perPage;

        $selectCols = "t.numero, t.usuario_codigo, t.categoria_id, t.tecnico_id, t.estado, t.prioridad,
                       t.titulo, t.descripcion, t.fecha_creacion, t.fecha_limite_sla,
                       t.fecha_cierre, t.solucion, t.created_at, t.updated_at,
                       u.nombre AS usuario_nombre, u.cargo AS usuario_cargo, u.area AS usuario_area,
                       c.nombre AS categoria_nombre,
                       tec.id AS tecnico_id_rel, tec.especialidad AS tecnico_especialidad,
                       u2.nombre AS tecnico_nombre";

        $fromClause = "FROM tickets t
                 INNER JOIN usuarios u ON u.codigo = t.usuario_codigo
                 INNER JOIN categorias c ON c.id = t.categoria_id
                 LEFT JOIN tecnicos tec ON tec.id = t.tecnico_id
                 LEFT JOIN usuarios u2 ON u2.id = tec.usuario_id";

        $whereParts = ["WHERE 1=1"];
        $params = [];

        if (!empty($filtros['estado'])) {
            $whereParts[] = "t.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }
        if (!empty($filtros['prioridad'])) {
            $whereParts[] = "t.prioridad = :prioridad";
            $params[':prioridad'] = $filtros['prioridad'];
        }
        if (!empty($filtros['tecnico_id'])) {
            $whereParts[] = "t.tecnico_id = :tecnico_id";
            $params[':tecnico_id'] = (int)$filtros['tecnico_id'];
        }
        if (!empty($filtros['tecnico'])) {
            $whereParts[] = "(u2.nombre LIKE :tecnico OR u2.codigo LIKE :tecnico)";
            $params[':tecnico'] = '%' . $filtros['tecnico'] . '%';
        }
        if (!empty($filtros['usuario_codigo'])) {
            $whereParts[] = "t.usuario_codigo = :usuario_codigo";
            $params[':usuario_codigo'] = $filtros['usuario_codigo'];
        }
        if (!empty($filtros['q'])) {
            $whereParts[] = "(t.titulo LIKE :q OR t.descripcion LIKE :q OR u.nombre LIKE :q)";
            $params[':q'] = '%' . $filtros['q'] . '%';
        }
        if (!empty($filtros['vencido'])) {
            $whereParts[] = "t.estado != 'CERRADO' AND t.fecha_limite_sla < NOW()";
        }
        if (!empty($filtros['por_vencer'])) {
            // Umbral dinámico: 25% del SLA total según prioridad
            // Alta (4h) -> 1 hora, Media (24h) -> 6 horas, Baja (72h) -> 18 horas
            $whereParts[] = "t.estado != 'CERRADO' AND t.fecha_limite_sla >= NOW() AND t.fecha_limite_sla <= DATE_ADD(NOW(), INTERVAL
                CASE t.prioridad
                    WHEN 'Alta'  THEN 1
                    WHEN 'Media' THEN 6
                    WHEN 'Baja'  THEN 18
                END HOUR)";
        }

        $whereClause = implode(" AND ", $whereParts);

        $sql = "SELECT $selectCols $fromClause $whereClause
                ORDER BY t.fecha_creacion DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();

        $tickets = [];
        while ($row = $stmt->fetch()) {
            $tickets[] = new Ticket($row);
        }

        $countSql = "SELECT COUNT(*) $fromClause $whereClause";
        $stmtCount = $this->db->prepare($countSql);
        foreach ($params as $key => $val) {
            $stmtCount->bindValue($key, $val);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        return [
            'data' => $tickets,
            'total' => $total,
        ];
    }

    public function getByNumero(string $numero): ?Ticket
    {
        $sql = "SELECT t.numero, t.usuario_codigo, t.categoria_id, t.tecnico_id, t.estado, t.prioridad,
                       t.titulo, t.descripcion, t.fecha_creacion, t.fecha_limite_sla,
                       t.fecha_cierre, t.solucion, t.created_at, t.updated_at,
                       u.nombre AS usuario_nombre, u.cargo AS usuario_cargo, u.area AS usuario_area,
                       c.nombre AS categoria_nombre,
                       tec.id AS tecnico_id_rel, tec.especialidad AS tecnico_especialidad,
                       u2.nombre AS tecnico_nombre
                 FROM tickets t
                 INNER JOIN usuarios u ON u.codigo = t.usuario_codigo
                 INNER JOIN categorias c ON c.id = t.categoria_id
                 LEFT JOIN tecnicos tec ON tec.id = t.tecnico_id
                 LEFT JOIN usuarios u2 ON u2.id = tec.usuario_id
                 WHERE t.numero = :numero
                 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? new Ticket($row) : null;
    }

    public function getHistorial(string $numero): array
    {
        $sql = "SELECT h.*, u.nombre AS tecnico_nombre
                FROM ticket_historial h
                LEFT JOIN tecnicos t ON t.id = h.tecnico_id
                LEFT JOIN usuarios u ON u.id = t.usuario_id
                WHERE h.ticket_numero = :numero
                ORDER BY h.fecha_hora ASC, h.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();

        $historial = [];
        while ($row = $stmt->fetch()) {
            $historial[] = new TicketHistorial($row);
        }
        return $historial;
    }

    public function countAbiertosPorTecnico(int $tecnicoId): int
    {
        $sql = "SELECT COUNT(*) AS total FROM tickets
                WHERE tecnico_id = :tecnico_id
                  AND estado IN ('ABIERTO', 'EN CURSO')";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tecnico_id', $tecnicoId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function countAbiertosEnCurso(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM tickets WHERE estado IN ('ABIERTO','EN CURSO')");
        return (int)$stmt->fetchColumn();
    }

    public function countPorEstado(string $estado): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tickets WHERE estado = :estado");
        $stmt->bindValue(':estado', $estado, PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function countPorPrioridad(string $prioridad): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tickets WHERE prioridad = :prioridad");
        $stmt->bindValue(':prioridad', $prioridad, PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function countVencidos(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM tickets WHERE estado != 'CERRADO' AND fecha_limite_sla < NOW()");
        return (int)$stmt->fetchColumn();
    }

    public function insert(array $data): string
    {
        $sql = "INSERT INTO tickets (numero, usuario_codigo, categoria_id, tecnico_id, estado, prioridad,
                                         titulo, descripcion, fecha_creacion, fecha_limite_sla, created_at, updated_at)
                VALUES (:numero, :usuario_codigo, :categoria_id, :tecnico_id, :estado, :prioridad,
                        :titulo, :descripcion, :fecha_creacion, :fecha_limite_sla, NOW(), NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':numero', $data['numero'], PDO::PARAM_STR);
        $stmt->bindValue(':usuario_codigo', $data['usuario_codigo'], PDO::PARAM_STR);
        $stmt->bindValue(':categoria_id', $data['categoria_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tecnico_id', $data['tecnico_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado'], PDO::PARAM_STR);
        $stmt->bindValue(':prioridad', $data['prioridad'], PDO::PARAM_STR);
        $stmt->bindValue(':titulo', $data['titulo'], PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $data['descripcion'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_creacion', $data['fecha_creacion'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_limite_sla', $data['fecha_limite_sla'], PDO::PARAM_STR);
        $stmt->execute();
        return $data['numero'];
    }

    public function updateEstado(string $numero, string $estado, ?string $solucion, ?string $fechaCierre): void
    {
        $sql = "UPDATE tickets SET estado = :estado, solucion = :solucion, fecha_cierre = :fecha_cierre, updated_at = NOW()
                WHERE numero = :numero";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':estado', $estado, PDO::PARAM_STR);
        $stmt->bindValue(':solucion', $solucion, PDO::PARAM_STR);
        $stmt->bindValue(':fecha_cierre', $fechaCierre, PDO::PARAM_STR);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function updateTecnico(string $numero, ?int $tecnicoId): void
    {
        $sql = "UPDATE tickets SET tecnico_id = :tecnico_id, updated_at = NOW() WHERE numero = :numero";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tecnico_id', $tecnicoId, PDO::PARAM_INT);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function getVencidos(): array
    {
        $sql = "SELECT t.*, u.nombre AS usuario_nombre
                FROM tickets t
                INNER JOIN usuarios u ON u.codigo = t.usuario_codigo
                WHERE t.estado != 'CERRADO' AND t.fecha_limite_sla < NOW()
                ORDER BY t.fecha_limite_sla ASC";
        $stmt = $this->db->query($sql);
        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = new Ticket($row);
        }
        return $rows;
    }

    public function getPorVencer(): array
    {
        // Umbral dinámico: 25% del SLA total según prioridad
        // Alta (4h) -> 1 hora, Media (24h) -> 6 horas, Baja (72h) -> 18 horas
        $sql = "SELECT t.*, u.nombre AS usuario_nombre
                FROM tickets t
                INNER JOIN usuarios u ON u.codigo = t.usuario_codigo
                WHERE t.estado != 'CERRADO'
                  AND t.fecha_limite_sla >= NOW()
                  AND t.fecha_limite_sla <= DATE_ADD(NOW(), INTERVAL
                      CASE t.prioridad
                          WHEN 'Alta'  THEN 1
                          WHEN 'Media' THEN 6
                          WHEN 'Baja'  THEN 18
                      END HOUR)
                ORDER BY t.fecha_limite_sla ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = new Ticket($row);
        }
        return $rows;
    }

    public function getCategoriaById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE id = :id AND activo = 1 LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? $row : null;
    }

    public function update(string $numero, array $data): void
    {
        $sets = [];
        $params = [];

        if (isset($data['titulo'])) {
            $sets[] = "titulo = :titulo";
            $params[':titulo'] = $data['titulo'];
        }
        if (isset($data['descripcion'])) {
            $sets[] = "descripcion = :descripcion";
            $params[':descripcion'] = $data['descripcion'];
        }
        if (isset($data['prioridad'])) {
            $sets[] = "prioridad = :prioridad";
            $params[':prioridad'] = $data['prioridad'];
        }
        if (isset($data['categoria_id'])) {
            $sets[] = "categoria_id = :categoria_id";
            $params[':categoria_id'] = $data['categoria_id'];
        }

        if (empty($sets)) {
            return;
        }

        $sets[] = "updated_at = NOW()";
        $params[':numero'] = $numero;

        $sql = "UPDATE tickets SET " . implode(', ', $sets) . " WHERE numero = :numero";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
    }

    public function delete(string $numero): void
    {
        $stmt = $this->db->prepare("DELETE FROM tickets WHERE numero = :numero");
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
    }
}
