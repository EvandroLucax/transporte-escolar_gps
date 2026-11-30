<?php
declare(strict_types=1);
final class HttpErro extends RuntimeException {
    public function __construct(public int $status,string $mensagem) { parent::__construct($mensagem); }
}
