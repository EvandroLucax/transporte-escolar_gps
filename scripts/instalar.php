<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $db = Database::connect();
    // A conexão já selecionou o banco de destino, inclusive se tiver outro nome.
    $schema = file_get_contents(ROOT_PATH . '/database/schema.sql');
    $inicio = strpos($schema, 'CREATE TABLE');
    if ($inicio === false) { throw new RuntimeException('Schema incompleto.'); }
    $db->exec(substr($schema, $inicio));
    // Execute cada instrução separadamente para consumir o SELECT do DDL condicional.
    $portal = preg_replace('/^--.*$/m', '', file_get_contents(ROOT_PATH . '/database/portal.sql'));
    foreach (explode(';', $portal) as $sql) {
        if (trim($sql) !== '') { $db->query($sql)->closeCursor(); }
    }
    echo "Estrutura instalada no banco selecionado.\n";
    if (in_array('--exemplos', $argv, true)) {
        $db->beginTransaction();
        foreach (['rotas', 'pontos', 'onibus'] as $tabela) {
            if ($db->query("SELECT id FROM $tabela LIMIT 1 FOR UPDATE")->fetchColumn() !== false) {
                $db->rollBack();
                echo "Os cadastros já contêm dados. Exemplos dispensados.\n";
                exit;
            }
        }
        $seed = preg_replace('/^USE transporte_escolar;\s*$/m', '', file_get_contents(ROOT_PATH . '/database/seed.sql'));
        $db->exec($seed);
        $db->commit();
        echo "Dados fictícios incluídos.\n";
    }
} catch (Throwable $erro) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    fwrite(STDERR, "Falha na instalação. Confira banco, porta e permissões. " . $erro->getCode() . "\n"); exit(1);
}
