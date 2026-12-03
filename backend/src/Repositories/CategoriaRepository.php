<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Models\Categoria;
use PDO;

class CategoriaRepository extends Repository
{
    public function getAllActivos(): array
    {
        $stmt = $this->db->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre ASC");
        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = new Categoria($row);
        }
        return $rows;
    }

    public function getById(int $id): ?Categoria
    {
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE id = :id AND activo = 1 LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? new Categoria($row) : null;
    }
}