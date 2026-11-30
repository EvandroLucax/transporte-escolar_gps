<?php
declare(strict_types=1);
final class Rota extends CatalogModel {
    protected string $table = 'rotas';
    protected array $columns = ['nome', 'regiao', 'duracao_min'];
    public function all(): array {
        return $this->db->query('SELECT r.*,
            (SELECT COUNT(*) FROM pontos p WHERE p.rota_id = r.id) AS total_pontos,
            (SELECT COUNT(*) FROM onibus o WHERE o.rota_id = r.id) AS total_onibus
            FROM rotas r ORDER BY r.nome')->fetchAll(PDO::FETCH_ASSOC);
    }
    protected function validate(array $input, int $id): array {
        $errors = [];
        $nome = $this->text($input, 'nome', 100, $errors);
        $regiao = $this->text($input, 'regiao', 80, $errors);
        $duracao = $this->integer($input, 'duracao_min', 1, 180, $errors);
        if ($errors) { throw new ValidationException($errors); }
        return ['nome' => $nome, 'regiao' => $regiao, 'duracao_min' => $duracao];
    }
    public function delete(int $id): void {
        $statement = $this->db->prepare('SELECT
            (SELECT COUNT(*) FROM pontos WHERE rota_id = ?) +
            (SELECT COUNT(*) FROM onibus WHERE rota_id = ?)');
        $statement->execute([$id, $id]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new ValidationException(['geral' => 'Esta rota possui pontos ou ônibus. Remova ou transfira esses vínculos antes de excluir.']);
        }
        parent::delete($id);
    }
}
