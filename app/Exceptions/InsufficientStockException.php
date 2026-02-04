<?php

// app/Exceptions/InsufficientStockException.php

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    public function render()
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 422);
    }
}
