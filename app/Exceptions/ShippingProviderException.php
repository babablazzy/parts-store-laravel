<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A carrier rejected a request or could not be used. The message is safe to show staff.
 */
class ShippingProviderException extends RuntimeException {}
