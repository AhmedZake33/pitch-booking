<?php

namespace App\Exceptions;

use RuntimeException;

/** The Paymob gateway refused the call, or the call never completed. */
class PaymobException extends RuntimeException {}
