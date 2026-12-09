<?php
declare(strict_types=1);

final class Categoria
{
    private PDO $db;
    public function __construct() { $this->db = Database::connection(); }
    public function all(): array { return $this->db->query('SELECT c.*, COUNT(p.id) AS productos FROM categorias c LEFT JOIN productos p ON p.categoria_id=c.id GROUP BY c.id ORDER BY c.nombre')->fetchAll(); }
}
