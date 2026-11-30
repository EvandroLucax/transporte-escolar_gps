<?php
declare(strict_types=1);
final class Onibus extends CatalogModel {
    protected string $table = 'onibus';
    protected array $columns = ['codigo', 'capacidade', 'rota_id'];
    public function all(): array {
        return $this->db->query('SELECT o.*, r.nome AS rota_nome FROM onibus o
            JOIN rotas r ON r.id = o.rota_id ORDER BY o.codigo')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function forRoute(int $routeId): array {
        $statement = $this->db->prepare('SELECT o.* FROM onibus o LEFT JOIN veiculos v ON v.id=o.id
            WHERE o.rota_id=? AND (v.id IS NULL OR v.situacao=\'Ativo\') ORDER BY o.codigo,o.id');
        $statement->execute([$routeId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    protected function validate(array $input, int $id): array {
        $errors = [];
        $codigo = $this->text($input, 'codigo', 30, $errors);
        $capacidade = $this->integer($input, 'capacidade', 1, 100, $errors);
        $rota = $this->routeId($input, $errors);
        $statement = $this->db->prepare('SELECT id FROM onibus WHERE codigo = ? AND id <> ?');
        $statement->execute([$codigo, $id]);
        if ($statement->fetchColumn()) { $errors['codigo'] = 'Já existe um ônibus com este código.'; }
        if ($errors) { throw new ValidationException($errors); }
        return ['codigo' => $codigo, 'capacidade' => $capacidade, 'rota_id' => $rota];
    }
}
