<?php

require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../config/Database.php'; 

class UsuarioDAO{
    
    public function save(Usuario $usuario): bool 
        {
        $pdo = Database::getConnection();

        $sql = "INSERT INTO usuarios (nome, email) VALUES (:nome, :email)";
        $stmt = $pdo->prepare($sql);

        return $stmt->execute([
            ':nome'  => $usuario->getNome(),
            ':email' => $usuario->getEmail(),
        ]);   
    }
}   