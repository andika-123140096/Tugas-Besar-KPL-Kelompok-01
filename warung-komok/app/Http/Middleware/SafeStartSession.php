<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

class SafeStartSession extends StartSession
{
    /** Never persist a bearer link as the previous URL in the database session. */
    protected function storeCurrentUrl(Request $request, $session): void
    {
        if (! $request->is('reset/*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
