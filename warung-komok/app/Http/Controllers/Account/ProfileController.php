<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        Gate::authorize('view', $request->user());

        return response()->view('account.profile', ['user' => $request->user()])
            ->header('Cache-Control', 'no-store, private');
    }
}
