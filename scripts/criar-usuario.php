<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
function ler(string $campo): string {
    fwrite(STDOUT, $campo . ': ');
    return trim((string)fgets(STDIN));
}
try {
    $perfil = ler('Perfil (gestao, motorista ou aluno)');
    $id = $perfil === 'gestao' ? 0 : positive_id(ler('ID do cadastro do motorista ou aluno'));
    $nome = ler('Nome de exibição');
    $email = ler('E-mail para entrar');
    fwrite(STDOUT, "Senha (12 a 72 bytes, entrada visível neste terminal): ");
    $senha = rtrim((string)fgets(STDIN), "\r\n");
    (new Usuario(Database::connect()))->criar($nome,$email,$senha,$perfil,$id);
    echo "Conta criada. Entre com o e-mail e a senha escolhidos.\n";
} catch (ValidationException $e) {
    fwrite(STDERR, $e->errors['geral'] . "\n"); exit(1);
} catch (PDOException $e) {
    fwrite(STDERR, "Confira a instalação, o vínculo e se o e-mail já está cadastrado.\n"); exit(1);
}
