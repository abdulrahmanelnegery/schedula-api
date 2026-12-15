<?php

namespace App\Exceptions;

use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Exceptions\ResourceInUse;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // Domain code throws plain exceptions; this is the one place that
        // turns them into HTTP answers.
        $this->renderable(fn (BusinessRuleViolation $e) => response()->json(['message' => $e->getMessage()], 422));
        $this->renderable(fn (ResourceInUse $e) => response()->json(['message' => $e->getMessage()], 409));
    }
}
