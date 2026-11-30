<?php
declare(strict_types=1);

final class Sala {
    public function __construct(private PDO $db) {}
    public function rotas(array $user): array {
        if ($user['perfil']==='gestao') { return (new Rota($this->db))->all(); }
        $rota=(new Rota($this->db))->find((int)$user['rota_id']);
        return $rota ? [$rota] : [];
    }
    public function mensagens(int $rota): array {
        $s=$this->db->prepare('SELECT m.texto,m.criada_em,m.fixada,u.nome,u.perfil FROM mensagens m
            JOIN usuarios u ON u.id=m.usuario_id WHERE rota_id=? ORDER BY m.fixada DESC,m.id');
        $s->execute([$rota]);
        return $s->fetchAll();
    }
    public function publicar(array $user,int $rota,string $texto,bool $fixar): void {
        $texto=trim($texto);
        if ($texto==='' || mb_strlen($texto)>1000) { throw new ValidationException(['texto'=>'Escreva de 1 a 1.000 caracteres.']); }
        $this->db->beginTransaction();
        try {
            $s=$this->db->prepare('SELECT id FROM rotas WHERE id=? FOR UPDATE');
            $s->execute([$rota]);
            $atual=(new Usuario($this->db))->perfil((int)$user['id']);
            if (!$s->fetchColumn() || !$atual || ($atual['perfil']!=='gestao' && (int)$atual['rota_id']!==$rota)
                || ($fixar && $atual['perfil']==='aluno')) { throw new HttpErro(403,'Você não pode publicar nesta sala com essas opções.'); }
            if ($fixar) {
                $this->db->prepare('UPDATE mensagens SET fixada=NULL WHERE rota_id=? AND fixada=1')->execute([$rota]);
            }
            $this->db->prepare('INSERT INTO mensagens (rota_id,usuario_id,texto,fixada) VALUES (?,?,?,?)')
                ->execute([$rota,$user['id'],$texto,$fixar ? 1 : null]);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
}
