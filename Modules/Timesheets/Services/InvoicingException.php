<?php

namespace Modules\Timesheets\Services;

use RuntimeException;

final class InvoicingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus)
    {
        parent::__construct($message);
    }
}
