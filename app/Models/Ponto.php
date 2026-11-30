<?php
declare(strict_types=1);
final class Ponto extends CatalogModel {
    protected string $table = 'pontos';
    protected array $columns = ['nome', 'referencia', 'ordem', 'rota_id'];
    public function all(): array {
        return $this->db->query('SELECT p.*, r.nome AS rota_nome FROM pontos p
            JOIN rotas r ON r.id = p.rota_id ORDER BY r.nome, p.ordem')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function forRoute(int $routeId): array {
        $statement = $this->db->prepare('SELECT * FROM pontos WHERE rota_id = ? ORDER BY ordem, id');
        $statement->execute([$routeId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    protected function validate(array $input, int $id): array {
        $errors = [];
        $nome = $this->text($input, 'nome', 100, $errors);
        $referencia = trim(is_scalar($input['referencia'] ?? null) ? (string) $input['referencia'] : '');
        if (mb_strlen($referencia, 'UTF-8') > 160) {
            $errors['referencia'] = 'Use até 160 caracteres.';
        }
        $ordem = $this->integer($input, 'ordem', 1, 99, $errors);
        $rota = $this->routeId($input, $errors);
        $statement = $this->db->prepare('SELECT id FROM pontos WHERE rota_id = ? AND ordem = ? AND id <> ?');
        $statement->execute([$rota, $ordem, $id]);
        if ($statement->fetchColumn()) { $errors['ordem'] = 'Esta ordem já está em uso na rota.'; }
        if ($errors) { throw new ValidationException($errors); }
        return ['nome' => $nome, 'referencia' => $referencia, 'ordem' => $ordem, 'rota_id' => $rota];
    }
}
