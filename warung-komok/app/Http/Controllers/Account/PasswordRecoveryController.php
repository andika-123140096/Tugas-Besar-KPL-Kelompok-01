<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\CreateStaffRequest;
use App\Http\Requests\Account\FindRecoveryAccountRequest;
use App\Http\Requests\Account\IssuePasswordLinkRequest;
use App\Models\User;
use App\Services\PasswordRecovery;
use App\UserRole;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PasswordRecoveryController extends Controller
{
    public function index(FindRecoveryAccountRequest $request): Response
    {
        $username = $request->validated('username');
        $role = $request->routeIs('owner.*') ? UserRole::Staf : UserRole::Pembeli;
        $target = is_string($username) && $username !== '' ? User::query()->where('role', $role)->where('username', $username)->first() : null;

        return response()->view('recovery.search', ['target' => $target, 'searched' => is_string($username) && $username !== '', 'staff' => $role === UserRole::Staf])
            ->header('Cache-Control', 'no-store, private');
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return response()->view('recovery.create-staff');
    }

    public function store(CreateStaffRequest $request, PasswordRecovery $recovery): Response
    {
        try {
            $issued = $recovery->createStaff($request->user(), $request->safe()->only(['full_name', 'username', 'phone']), $request->ip());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return response()->view('recovery.link', $issued, 201);
    }

    public function confirm(Request $request, User $user): Response
    {
        Gate::authorize('manage', $user);

        return response()->view('recovery.confirm', ['target' => $user]);
    }

    public function issue(IssuePasswordLinkRequest $request, User $user, PasswordRecovery $recovery): Response
    {
        return response()->view('recovery.link', $recovery->issue($request->user(), $user, $request->ip(), $request->validated('confirmed_phone')));
    }
}
