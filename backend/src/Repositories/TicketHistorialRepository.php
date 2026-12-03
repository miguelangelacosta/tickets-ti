<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use PDO;

class TicketHistorialRepository extends Repository
{
    public function insert(array $data): int
    {
        $sql = "INSERT INTO ticket_historial (ticket_numero, fecha_hora, estado_anterior, estado_nuevo,
                                             observacion, tecnico_id, tipo_cambio, created_at)
                VALUES (:ticket_numero, :fecha_hora, :estado_anterior, :estado_nuevo,
                        :observacion, :tecnico_id, :tipo_cambio, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ticket_numero', $data['ticket_numero'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_hora', $data['fecha_hora'] ?? date('Y-m-d H:i:s'), PDO::PARAM_STR);
        $stmt->bindValue(':estado_anterior', $data['estado_anterior'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':estado_nuevo', $data['estado_nuevo'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':observacion', $data['observacion'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':tecnico_id', $data['tecnico_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':tipo_cambio', $data['tipo_cambio'], PDO::PARAM_STR);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }
}