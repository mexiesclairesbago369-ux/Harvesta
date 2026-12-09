<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\UserAccountException;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, UserAccountService $service): View
    {
        $this->authorize('viewAny', User::class);

        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';

        $users = $service->list($q, $status);

        return view('users.index', ['users' => $users, 'q' => $q, 'status' => $status]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['user' => new User]);
    }

    public function store(StoreUserRequest $request, UserAccountService $service): RedirectResponse
    {
        $user = $service->create($request->validated());

        return redirect()->route('users.index')->with('success', "Account created for {$user->name}.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', ['user' => $user]);
    }

    public function update(UpdateUserRequest $request, User $user, UserAccountService $service): RedirectResponse
    {
        try {
            $service->update($request->user(), $user, $request->validated());
        } catch (UserAccountException $e) {
            return redirect()->route('users.edit', $user)->withInput($request->except('password', 'password_confirmation'))->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')->with('success', 'Changes saved.');
    }

    public function deactivate(Request $request, User $user, UserAccountService $service): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $service->deactivate($request->user(), $user);
        } catch (UserAccountException $e) {
            return redirect()->route('users.edit', $user)->with('error', $e->getMessage());
        }

        return redirect()->route('users.edit', $user)->with('success', "{$user->name} has been deactivated.");
    }

    public function activate(Request $request, User $user, UserAccountService $service): RedirectResponse
    {
        $this->authorize('update', $user);

        $service->activate($request->user(), $user);

        return redirect()->route('users.edit', $user)->with('success', "{$user->name} has been reactivated.");
    }
}
