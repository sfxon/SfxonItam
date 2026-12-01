<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

class ValidationException extends \RuntimeException {
    /**
     * @param array<string, string> $errors field => message
     */
    public function __construct(private readonly array $errors) {
        parent::__construct('Validation failed');
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array {
        return $this->errors;
    }
}