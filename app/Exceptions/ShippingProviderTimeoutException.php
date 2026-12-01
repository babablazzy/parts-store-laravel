<?php

namespace App\Exceptions;

/**
 * The carrier did not answer in time, so it is unknown whether the request took effect.
 * Shipment creation must not be retried blindly after this.
 */
class ShippingProviderTimeoutException extends ShippingProviderException {}
