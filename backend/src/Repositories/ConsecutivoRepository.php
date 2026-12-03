<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use PDO;

class ConsecutivoRepository extends Repository
{
    public function lockAndIncrement(int $anio): int
    {
        // Bloqueo de fila para evitar carreras en la generación del consecutivo
        $stmt = $this->db->prepare("SELECT ultimo_valor FROM consecutivos_anuales WHERE anio = :anio FOR UPDATE");
        $stmt->bindValue(':anio', $anio, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if ($row === false) {
            // Insertar año si no existe
            $insert = $this->db->prepare("INSERT INTO consecutivos_anuales (anio, ultimo_valor) VALUES (:anio, 1)");
            $insert->bindValue(':anio', $anio, PDO::PARAM_INT);
            $insert->execute();
            return 1;
        }

        $nuevoValor = (int)$row['ultimo_valor'] + 1;

        $update = $this->db->prepare("UPDATE consecutivos_anuales SET ultimo_valor = :valor WHERE anio = :anio");
        $update->bindValue(':valor', $nuevoValor, PDO::PARAM_INT);
        $update->bindValue(':anio', $anio, PDO::PARAM_INT);
        $update->execute();

        return $nuevoValor;
    }
}