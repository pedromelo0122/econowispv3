<?php

namespace App\Exceptions\Wallet;

use RuntimeException;

class InsufficientFundsException extends RuntimeException
{
    public function __construct(string $message = 'Insufficient wallet balance for this operation.')
    {
        parent::__construct($message);
    }
}