<?php
declare(strict_types=1);

final class Aluno extends CadastroPessoa {
    protected string $table = 'alunos';
    protected array $columns = ['nome','matricula','escola','turma','responsavel','telefone','ponto_id'];
    public function all(): array {
        return $this->db->query('SELECT a.*, p.nome AS ponto_nome, r.nome AS rota_nome FROM alunos a
            JOIN pontos p ON p.id=a.ponto_id JOIN rotas r ON r.id=p.rota_id ORDER BY a.nome,a.id')->fetchAll();
    }
    public function find(int $id): ?array {
        $stmt=$this->db->prepare('SELECT a.*, p.rota_id FROM alunos a JOIN pontos p ON p.id=a.ponto_id WHERE a.id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
    protected function validate(array $input, int $id): array {
        $errors=[];
        $data=[];
        foreach (['nome'=>100,'matricula'=>40,'escola'=>100,'turma'=>80] as $field=>$max) {
            $data[$field]=$this->text($input,$field,$max,$errors);
        }
        $data['responsavel']=trim((string)($input['responsavel'] ?? ''));
        if (mb_strlen($data['responsavel'])>100) { $errors['responsavel']='Use até 100 caracteres.'; }
        $data['telefone']=$this->telefone($input,$errors);
        $rota=$this->routeId($input,$errors);
        $data['ponto_id']=positive_id($input['ponto_id'] ?? null);
        $ponto=(new Ponto($this->db))->find($data['ponto_id']);
        if (!$ponto || (int)$ponto['rota_id']!==$rota) { $errors['ponto_id']='Escolha um ponto da rota selecionada.'; }
        if ($errors) { throw new ValidationException($errors); }
        return $data;
    }
}
