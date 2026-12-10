<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __invoke(): View
    {
        $rows = Cache::remember('leaderboard', now()->addMinutes(10), function () {
            $rows = [];
            User::query()->whereNotNull('email_verified_at')->whereNull('suspended_at')
                ->select(['id', 'name'])
                ->lazyById()
                ->each(function (User $user) use (&$rows) {
                    $r = ProfileController::record($user);
                    if ($r['won'] + $r['lost'] > 0) {
                        $rows[] = ['id' => $user->id, 'name' => $user->name, 'won' => $r['won'], 'lost' => $r['lost'],
                            'rate' => $r['won'] / ($r['won'] + $r['lost'])];
                    }
                });
            usort($rows, fn ($a, $b) => [$b['won'], $b['rate']] <=> [$a['won'], $a['rate']]);

            return array_slice($rows, 0, 25);
        });

        return view('leaderboard', ['rows' => $rows]);
    }
}
