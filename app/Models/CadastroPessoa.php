<?php
declare(strict_types=1);

abstract class CadastroPessoa extends CatalogModel {
    protected function telefone(array $input, array &$errors): string {
        $valor = $this->text($input, 'telefone', 25, $errors);
        if (!preg_match('/^[+0-9 ().-]+$/', $valor) || !preg_match('/^\d{10,15}$/', preg_replace('/\D/', '', $valor))) {
            $errors['telefone'] = 'Informe um telefone com DDD (10 a 15 dígitos).';
        }
        return $valor;
    }
}
