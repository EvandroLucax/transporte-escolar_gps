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
    if (stream_isatty(STDIN) && PHP_OS_FAMILY==='Windows') {
        $comando = 'powershell.exe -NoProfile -Command "$s=Read-Host ''Senha (12 a 72 bytes)'' -AsSecureString;'
            . ' [Console]::OutputEncoding=[Text.UTF8Encoding]::new($false);'
            . ' [Console]::Write(([Net.NetworkCredential]::new('''',$s)).Password)"';
        $senha = (string)shell_exec($comando);
    } else {
        $terminal=stream_isatty(STDIN);
        if ($terminal) { fwrite(STDOUT,'Senha (12 a 72 bytes): '); system('stty -echo'); }
        try { $senha=rtrim((string)fgets(STDIN),"\r\n"); }
        finally { if ($terminal) { system('stty echo'); fwrite(STDOUT,PHP_EOL); } }
    }
    (new Usuario(Database::connect()))->criar($nome,$email,$senha,$perfil,$id);
    echo "Conta criada. Entre com o e-mail e a senha escolhidos.\n";
} catch (ValidationException $e) {
    fwrite(STDERR, $e->errors['geral'] . "\n"); exit(1);
} catch (PDOException $e) {
    fwrite(STDERR, "Confira a instalação, o vínculo e se o e-mail já está cadastrado.\n"); exit(1);
}
