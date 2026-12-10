<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProfileController;
use App\Models\Game;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'users' => [
                'total' => User::count(),
                'verified' => User::whereNotNull('email_verified_at')->count(),
                'week' => User::where('created_at', '>=', now()->subWeek())->count(),
                'suspended' => User::whereNotNull('suspended_at')->count(),
                'admins' => User::where('is_admin', true)->count(),
            ],
            'games' => [
                'total' => Game::count(),
                'active' => Game::where('status', 'active')->count(),
                'waiting' => Game::where('status', 'waiting')->count(),
                'multiplayer' => Game::where('mode', 'multi')->count(),
                'guest' => Game::whereNull('user_id')->count(),
                'today' => Game::where('created_at', '>=', now()->subDay())->count(),
            ],
            'recentUsers' => User::latest()->limit(8)->get(),
            'recentGames' => Game::with('user')->latest()->limit(8)->get(),
        ]);
    }

    public function users(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.users', [
            'q' => $q,
            'users' => User::query()
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
                ->withCount(['games', 'socialAccounts'])
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function user(User $user): View
    {
        return view('admin.user', [
            'subject' => $user,
            'record' => ProfileController::record($user),
            'providers' => $user->socialAccounts()->pluck('provider')->all(),
            'games' => $user->games()->latest()->limit(20)->get(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:make_admin,revoke_admin,suspend,unsuspend,verify'],
        ]);
        if ($user->is($request->user()) && in_array($data['action'], ['revoke_admin', 'suspend'], true)) {
            return back()->withErrors(['user' => 'You cannot do that to your own account.']);
        }

        $user->forceFill(match ($data['action']) {
            'make_admin' => ['is_admin' => true],
            'revoke_admin' => ['is_admin' => false],
            'suspend' => ['suspended_at' => now()],
            'unsuspend' => ['suspended_at' => null],
            'verify' => ['email_verified_at' => $user->email_verified_at ?? now()],
        })->save();

        return back()->with('status', "Updated {$user->name}.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Delete your own account from your profile.']);
        }
        $user->delete();

        return redirect()->route('admin.users')->with('status', "Deleted {$user->email}.");
    }

    public function games(Request $request): View
    {
        $status = $request->query('status');
        $mode = $request->query('mode');

        return view('admin.games', [
            'status' => $status,
            'mode' => $mode,
            'games' => Game::query()
                ->with('user')
                ->withCount('players')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($mode, fn ($q) => $q->where('mode', $mode))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function destroyGame(Game $game): RedirectResponse
    {
        $game->delete();

        return back()->with('status', "Deleted campaign #{$game->id}.");
    }
}
