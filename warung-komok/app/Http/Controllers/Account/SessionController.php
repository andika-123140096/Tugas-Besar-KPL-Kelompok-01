<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ConfirmPasswordRequest;
use App\Services\AccountSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SessionController extends Controller
{
    public function index(Request $request, AccountSessions $sessions): Response
    {
        return response()->view('account.sessions', ['sessions' => $sessions->listing($request->user(), $request->session()->getId())])->header('Cache-Control', 'no-store, private');
    }

    public function destroy(ConfirmPasswordRequest $request, string $handle, AccountSessions $sessions): RedirectResponse
    {
        $sessions->revoke($request->user(), $request->validated('current_password'), $request->session()->getId(), $handle, $request->ip());

        return redirect()->route('account.sessions.index')->with('status', 'Sesi lain berhasil diakhiri.');
    }

    public function destroyOthers(ConfirmPasswordRequest $request, AccountSessions $sessions): RedirectResponse
    {
        $count = $sessions->revoke($request->user(), $request->validated('current_password'), $request->session()->getId(), null, $request->ip());

        return redirect()->route('account.sessions.index')->with('status', $count > 0 ? 'Semua sesi lain berhasil diakhiri.' : 'Tidak ada sesi lain yang perlu diakhiri.');
    }
}
