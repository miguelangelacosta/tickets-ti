<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Models\Usuario;
use PDO;

class UsuarioRepository extends Repository
{
    public function getByCodigo(string $codigo): ?Usuario
    {
        $sql = "SELECT * FROM usuarios WHERE codigo = :codigo LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? new Usuario($row) : null;
    }

    public function getActivos(): array
    {
        $stmt = $this->db->query("SELECT * FROM usuarios WHERE activo = 1 ORDER BY nombre ASC");
        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = new Usuario($row);
        }
        return $rows;
    }
}