<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /** An old or ended login is no fault of ours. */
    protected $dontReport = [
        \League\OAuth2\Server\Exception\OAuthServerException::class,
        \Laravel\Passport\Exceptions\OAuthServerException::class,
    ];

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
        $this->reportable(function (Throwable $e) {
            \App\Support\Alert::error($e);
        });
    }
}
