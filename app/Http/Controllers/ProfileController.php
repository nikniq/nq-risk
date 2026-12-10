<?php

namespace App\Http\Controllers;

use App\Game\Map;
use App\Models\Game;
use App\Models\User;
use App\Support\OAuthProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'record' => self::record($user),
            'providers' => OAuthProviders::LABELS,
            'configured' => OAuthProviders::configured(),
            'linked' => $user->socialAccounts()->pluck('provider')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->fill($data);
        $user->notify_turns = $request->boolean('notify_turns');
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'Check your inbox to verify your new email address.');
        }

        return back()->with('status', 'Profile saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => $user->hasPassword() ? ['required', 'current_password'] : ['nullable'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        return back()->with('status', $user->wasChanged('password') ? 'Password saved.' : 'Password unchanged.');
    }

    public function disconnect(Request $request, string $provider): RedirectResponse
    {
        $user = $request->user();
        $accounts = $user->socialAccounts();

        if (! $user->hasPassword() && $accounts->count() <= 1) {
            return back()->withErrors(['oauth' => 'Set a password first, or you would have no way to sign in.']);
        }

        $accounts->where('provider', $provider)->delete();

        return back()->with('status', OAuthProviders::label($provider).' disconnected.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate($user->hasPassword()
            ? ['confirm' => ['required', 'current_password']]
            : ['confirm' => ['required', 'in:DELETE']]);

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account has been deleted.');
    }

    /** Medal key => [icon, title, how to earn]. */
    public const MEDALS = [
        'first' => ['🎖', 'First blood', 'Win a campaign'],
        'hard' => ['🛡', 'Iron will', 'Win against Hard AI'],
        'blitz' => ['⚡', 'Blitzkrieg', 'Win within 12 rounds'],
        'crowd' => ['👑', 'King of the hill', 'Win against 4 opponents'],
        'capitals' => ['★', 'Capital gains', 'Win a Capitals campaign'],
        'missions' => ['🗝', 'Mission accomplished', 'Win a Secret missions campaign'],
        'fog' => ['🌫', 'Through the fog', 'Win a Fog of war campaign'],
        'friends' => ['🤝', 'Best of friends', 'Win a multiplayer campaign'],
        'daily' => ['📅', 'Daily champion', 'Win a daily challenge'],
        'cartographer' => ['🗺', 'Cartographer', 'Play every map and win at least once'],
    ];

    /** @return list<string> */
    private static function medalsFor(Game $game, array $state): array
    {
        $rules = $state['rules'] ?? [];
        $rivals = count(array_filter($state['players'] ?? [], fn ($pl) => empty($pl['neutral']))) - 1;

        return array_keys(array_filter([
            'first' => true,
            'hard' => ($state['difficulty'] ?? null) === 'hard',
            'blitz' => ($state['round'] ?? 99) <= 12,
            'crowd' => $rivals >= 4,
            'capitals' => in_array('capitals', $rules, true),
            'missions' => in_array('missions', $rules, true),
            'fog' => in_array('fog', $rules, true),
            'friends' => $game->mode === 'multi',
            'daily' => isset($state['daily']),
        ]));
    }

    /**
     * Win/loss record across solo and multiplayer campaigns.
     *
     * @return array{played: int, won: int, lost: int, active: int, maps: array<string, int>, medals: array<string, array{string, string, string}>}
     */
    public static function record(User $user): array
    {
        $record = ['played' => 0, 'won' => 0, 'lost' => 0, 'active' => 0, 'maps' => [], 'medals' => []];
        $seats = $user->seats()->pluck('seat', 'game_id');

        Game::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('id', $seats->keys()))
            ->whereNotNull('state')
            ->select(['id', 'mode', 'status', 'state'])
            ->lazyById()
            ->each(function (Game $game) use (&$record, $seats) {
                $state = $game->state;
                $seat = $seats[$game->id] ?? 0;
                $record['played']++;
                $map = $state['map'] ?? 'realms';
                $record['maps'][$map] = ($record['maps'][$map] ?? 0) + 1;

                if (($state['winner'] ?? null) !== null) {
                    $state['winner'] === $seat ? $record['won']++ : $record['lost']++;
                    if ($state['winner'] === $seat) {
                        foreach (self::medalsFor($game, $state) as $medal) {
                            $record['medals'][$medal] = true;
                        }
                    }
                } elseif (! ($state['players'][$seat]['alive'] ?? true)) {
                    $record['lost']++;
                } else {
                    $record['active']++;
                }
            });

        arsort($record['maps']);
        if (count($record['maps']) >= count(Map::available()) && $record['won'] > 0) {
            $record['medals']['cartographer'] = true;
        }
        $record['medals'] = array_intersect_key(self::MEDALS, $record['medals']);

        return $record;
    }
}
