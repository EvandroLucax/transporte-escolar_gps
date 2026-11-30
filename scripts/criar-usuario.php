<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

function ler(string $campo): string {
    fwrite(STDOUT, $campo . ': ');
    return trim((string)fgets(STDIN));
}
function senha_terminal(bool $terminal): string {
    if (!$terminal) { return rtrim((string)fgets(STDIN), "\r\n"); }
    fwrite(STDOUT, 'Senha (12 a 72 bytes): ');
    if (PHP_OS_FAMILY === 'Windows') {
        $script = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [Text.UTF8Encoding]::new($false)
$segredo = [Security.SecureString]::new()
while ($true) {
    $tecla = [Console]::ReadKey($true)
    if ($tecla.Key -eq 'Enter') { break }
    if ($tecla.Key -eq 'Backspace') {
        if ($segredo.Length) { $segredo.RemoveAt($segredo.Length - 1) }
    } elseif (-not [char]::IsControl($tecla.KeyChar)) {
        $segredo.AppendChar($tecla.KeyChar)
    }
}
[Console]::Write(([Net.NetworkCredential]::new('', $segredo)).Password)
POWERSHELL;
        $cmd = base64_encode(mb_convert_encoding($script,'UTF-16LE','UTF-8'));
        $senha = shell_exec('powershell.exe -NoProfile -EncodedCommand ' . $cmd);
        fwrite(STDOUT,PHP_EOL);
        return (string)$senha;
    }
    system('stty -echo', $status);
    if ($status!==0) { throw new RuntimeException('Não foi possível ocultar a senha no terminal.'); }
    try { return rtrim((string)fgets(STDIN),"\r\n"); }
    finally { system('stty echo'); fwrite(STDOUT,PHP_EOL); }
}
try {
    $terminal = stream_isatty(STDIN);
    $perfil = ler('Perfil (gestao, motorista ou aluno)');
    $id = $perfil === 'gestao' ? 0 : positive_id(ler('ID do cadastro do motorista ou aluno'));
    $nome = ler('Nome de exibição');
    $email = ler('E-mail para entrar');
    (new Usuario(Database::connect()))->criar($nome,$email,senha_terminal($terminal),$perfil,$id);
    echo "Conta criada. Entre com o e-mail e a senha escolhidos.\n";
} catch (ValidationException $e) {
    fwrite(STDERR, $e->errors['geral'] . "\n"); exit(1);
} catch (PDOException $e) {
    fwrite(STDERR, "Confira a instalação, o vínculo e se o e-mail já está cadastrado.\n"); exit(1);
}
