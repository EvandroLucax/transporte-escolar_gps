<?php
declare(strict_types=1);

final class Usuario {
    public function __construct(private PDO $db) {}

    public function perfil(int $id): ?array {
        $stmt = $this->db->prepare('SELECT u.id, u.nome, u.perfil, COALESCE(m.rota_id, p.rota_id) AS rota_id
            FROM usuarios u LEFT JOIN motoristas m ON m.id=u.motorista_id
            LEFT JOIN alunos a ON a.id=u.aluno_id LEFT JOIN pontos p ON p.id=a.ponto_id WHERE u.id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
    public function autenticar(string $email, string $senha): int {
        $stmt = $this->db->prepare('SELECT id, senha_hash FROM usuarios WHERE email=?');
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();
        // Hash de comparação para manter o mesmo trabalho quando o e-mail é desconhecido.
        $hash = $user['senha_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        return password_verify($senha, $hash) && $user ? (int)$user['id'] : 0;
    }
    public function criar(string $nome, string $email, string $senha, string $perfil, int $vinculo): void {
        if (!$nome || mb_strlen($nome)>100 || strlen($email)>190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($senha)<12 || strlen($senha)>72 || !in_array($perfil, ['gestao','motorista','aluno'], true)
            || ($perfil !== 'gestao' && !$vinculo)) {
            throw new ValidationException(['geral'=>'Confira nome, e-mail, perfil, vínculo e senha (12 a 72 bytes).']);
        }
        $stmt = $this->db->prepare('INSERT INTO usuarios (nome,email,senha_hash,perfil,motorista_id,aluno_id) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$nome,$email,password_hash($senha, PASSWORD_DEFAULT),$perfil,
            $perfil==='motorista' ? $vinculo : null,$perfil==='aluno' ? $vinculo : null]);
    }
}
