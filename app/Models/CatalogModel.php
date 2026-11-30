<?php
declare(strict_types=1);
// O Model valida os dados e concentra as consultas. Views não executam SQL.
abstract class CatalogModel {
    protected PDO $db;
    protected string $table;
    protected array $columns;
    public function __construct(PDO $db) { $this->db = $db; }
    abstract public function all(): array;
    abstract protected function validate(array $input, int $id): array;
    public function find(int $id): ?array {
        $statement = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function save(array $input, int $id = 0): int {
        if ($id && !$this->find($id)) {
            throw new ValidationException(['geral' => 'Registro não encontrado. Atualize a listagem.']);
        }
        $data = $this->validate($input, $id);
        $values = array_map(fn($column) => $data[$column], $this->columns);
        if ($id) {
            $set = implode(', ', array_map(fn($column) => "$column = ?", $this->columns));
            $statement = $this->db->prepare("UPDATE {$this->table} SET $set WHERE id = ?");
            $statement->execute(array_merge($values, [$id]));
        } else {
            $fields = implode(', ', $this->columns);
            $placeholders = implode(', ', array_fill(0, count($this->columns), '?'));
            $statement = $this->db->prepare("INSERT INTO {$this->table} ($fields) VALUES ($placeholders)");
            $statement->execute($values);
            $id = (int) $this->db->lastInsertId();
        }
        return $id;
    }
    public function delete(int $id): void {
        if (!$this->find($id)) {
            throw new ValidationException(['geral' => 'Registro não encontrado.']);
        }
        $statement = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        $statement->execute([$id]);
    }
    protected function text(array $input, string $field, int $max, array &$errors): string {
        $value = trim(is_scalar($input[$field] ?? null) ? (string) $input[$field] : '');
        if ($value === '' || mb_strlen($value, 'UTF-8') > $max) {
            $errors[$field] = "Preencha este campo com até $max caracteres.";
        }
        return $value;
    }
    protected function integer(array $input, string $field, int $min, int $max, array &$errors): int {
        $raw = $input[$field] ?? null;
        $value = (is_string($raw) || is_int($raw))
            ? filter_var($raw, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => $min, 'max_range' => $max]])
            : false;
        if ($value === false) {
            $errors[$field] = "Informe um número inteiro entre $min e $max.";
        }
        return (int) $value;
    }
    protected function routeId(array $input, array &$errors): int {
        $id = positive_id($input['rota_id'] ?? null);
        $statement = $this->db->prepare('SELECT id FROM rotas WHERE id = ?');
        $statement->execute([$id]);
        if (!$id || !$statement->fetchColumn()) {
            $errors['rota_id'] = 'Selecione uma rota cadastrada.';
        }
        return $id;
    }
}
