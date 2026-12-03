<?php

namespace App\Exceptions;

use RuntimeException;

/** Error API dengan kode mesin, sesuai format error di docs/04 (Kontrak API). */
class ApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 422,
        public readonly array $fields = [],
    ) {
        parent::__construct($message);
    }
}
