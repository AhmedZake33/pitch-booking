<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidBookingException extends RuntimeException
{
    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withErrors(['slots' => $this->getMessage()]);
    }
}
