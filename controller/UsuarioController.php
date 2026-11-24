<?php
// Exibe erros caso algo quebre no backend
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../dao/UsuarioDAO.php';

class UsuarioController
{
    public function store(): void
    {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // 1. Validação básica de preenchimento
        if (empty($nome) || empty($email)) {
            header('Location: ../index.php?page=create&erro=campos_obrigatorios');
            exit;
        }

        // 2. Monta o objeto Usuario
        $usuario = new Usuario($nome, $email);
        
        // 3. Salva através do DAO
        $dao = new UsuarioDAO();
        $sucesso = $dao->save($usuario);

        // 4. Redireciona de volta para a tela do index.php
        if ($sucesso) {
            header('Location: ../index.php?page=create&msg=sucesso');
        } else {
            header('Location: ../index.php?page=create&erro=falha_ao_salvar');
        }
        exit;
    }
}

// 5. Executa automaticamente se a requisição veio via formulário (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new UsuarioController())->store();
}