<?php
$rotas = ['create' => '/view/usuario/create.php', 
        'cliente' => '/cliente/clienteCadastro.php',
        'inicio' => '/home/inicio.php',
        'listUser' => '/view/usuario/list_usuario.php',
        'listClient' => '/cliente/cliente_list.php'];

$page = $_GET['page'] ?? 'inicio';
$view = __DIR__ . ($rotas[$page] ?? $rotas['inicio']);

require_once __DIR__ . '/view/includes/header.php';

require_once file_exists($view) ? $view : $rotas['inicio'];

require_once __DIR__ . '/view/includes/footer.php';

// require_once file_exists($view) ? $view : $rotas['home'];