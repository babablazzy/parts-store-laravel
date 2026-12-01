<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The payment gateway could not be reached or refused the request. The message is safe to show customers.
 */
class PaymentGatewayException extends RuntimeException {}
