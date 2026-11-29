<?php

declare(strict_types=1);

namespace App\Ai;

use RuntimeException;

/** The person has used their AI allowance: today's tokens, or their plan's credits for the month. */
final class AiLimitReached extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? __('You have used today\'s AI allowance. It starts again at midnight.'));
    }
}
