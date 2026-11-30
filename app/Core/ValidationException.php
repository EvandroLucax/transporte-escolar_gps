<?php
declare(strict_types=1);
final class ValidationException extends RuntimeException {
    public array $errors;
    public function __construct(array $errors) {
        parent::__construct('Revise os campos indicados.');
        $this->errors = $errors;
    }
}
