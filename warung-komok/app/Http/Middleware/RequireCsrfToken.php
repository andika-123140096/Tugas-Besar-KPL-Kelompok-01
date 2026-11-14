<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class RequireCsrfToken extends PreventRequestForgery
{
    /** SR-09 requires a matching token even when Sec-Fetch-Site is same-origin. */
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}
