<?php

namespace App\Exceptions;

use RuntimeException;

/** User-facing business rule failure (stock, coupon, cart, order state). Message is safe to display. */
class ShopException extends RuntimeException
{
}
