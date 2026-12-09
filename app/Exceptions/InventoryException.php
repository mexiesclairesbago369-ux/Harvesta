<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by InventoryService. Messages are plain English and safe to show to users.
 */
class InventoryException extends RuntimeException {}
