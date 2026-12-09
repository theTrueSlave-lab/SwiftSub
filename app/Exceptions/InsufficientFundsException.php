<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientFundsException extends RuntimeException
{
    public static function need(float $required, float $available): self
    {
        return new self(
            sprintf('Insufficient balance. You need ₦%s but your wallet has ₦%s. Fund your wallet and try again.',
                number_format($required, 2), number_format($available, 2))
        );
    }
}
