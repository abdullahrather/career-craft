<?php

declare(strict_types=1);

namespace App\Billing;

use RuntimeException;

/** A code that can't be redeemed; the message says why, for the person. */
final class CodeRefused extends RuntimeException {}
