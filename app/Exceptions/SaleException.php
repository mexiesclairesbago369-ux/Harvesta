<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by SaleService. Messages are plain English and safe to show to users.
 */
class SaleException extends RuntimeException {}
