<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\BlockCustomerRequest;
use App\Http\Requests\Account\DeleteStaffRequest;
use App\Http\Requests\Account\ListAccountsRequest;
use App\Http\Requests\Account\UnblockCustomerRequest;
use App\Models\User;
use App\Services\AccountAdministration;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AccountAdministrationController extends Controller
{
    public function index(ListAccountsRequest $request, AccountAdministration $administration): Response
    {
        $staff = $request->routeIs('owner.*');

        return response()->view('administration.index', ['accounts' => $administration->listing($staff ? UserRole::Staf : UserRole::Pembeli, $request->validated()), 'staff' => $staff])
            ->header('Cache-Control', 'no-store, private');
    }

    public function show(User $user): Response
    {
        Gate::authorize('manage', $user);

        return response()->view('administration.show', ['target' => $user])->header('Cache-Control', 'no-store, private');
    }

    public function confirmBlock(User $user): Response
    {
        Gate::authorize('block', $user);

        return response()->view('administration.block', ['target' => $user])->header('Cache-Control', 'no-store, private');
    }

    public function block(BlockCustomerRequest $request, User $user, AccountAdministration $administration): RedirectResponse
    {
        $administration->block($request->user(), $user, $request->validated('reason'), $request->ip());

        return redirect()->route('staff.customers.show', $user)->with('status', 'Akun pelanggan berhasil diblokir.');
    }

    public function confirmUnblock(User $user): Response
    {
        Gate::authorize('unblock', $user);

        return response()->view('administration.unblock', ['target' => $user])->header('Cache-Control', 'no-store, private');
    }

    public function unblock(UnblockCustomerRequest $request, User $user, AccountAdministration $administration): RedirectResponse
    {
        $administration->unblock($request->user(), $user, $request->ip());

        return redirect()->route('staff.customers.show', $user)->with('status', 'Blokir dibuka. Pemilik dapat masuk kembali dengan password yang ada.');
    }

    public function confirmDelete(User $user): Response
    {
        Gate::authorize('delete', $user);

        return response()->view('administration.delete-staff', ['target' => $user])->header('Cache-Control', 'no-store, private');
    }

    public function destroy(DeleteStaffRequest $request, User $user, AccountAdministration $administration): RedirectResponse
    {
        $administration->deleteStaff($request->user(), $user, $request->validated('confirmation_username'), $request->ip());

        return redirect()->route('owner.staff.index')->with('status', 'Akun staf berhasil dihapus.');
    }
}
