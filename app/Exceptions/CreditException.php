<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by CreditService. Messages are plain English and safe to show to users.
 */
class CreditException extends RuntimeException {}
