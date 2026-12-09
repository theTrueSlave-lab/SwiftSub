<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

use function Laravel\Prompts\text;

/**
 * Clears PIN lockouts + attempt counters.
 *
 *   php artisan pin:unlock demo@swiftsub.ng   # one user
 *   php artisan pin:unlock                    # every user
 *
 * Exists because lockouts live in the CACHE (by default the database cache
 * table) — a copied/imported database can carry a lock from a previous
 * environment, and support needs an instant unlock without the admin UI.
 */
class UnlockPin extends Command
{
    protected $signature = 'pin:unlock {user? : User email or ID (omit for all users)}';

    protected $description = 'Clear transaction-PIN lockouts and attempt counters';

    public function handle(): int
    {
        $identifier = $this->argument('user') ?? text('User email or ID (blank = all users)', default: '');

        if ($identifier === '' || $identifier === null) {
            $users = User::all();
            foreach ($users as $user) {
                Cache::forget("pin.attempts.{$user->id}");
                Cache::forget("pin.locked.{$user->id}");
            }
            $this->info("PIN lockouts cleared for all {$users->count()} user(s).");

            return self::SUCCESS;
        }

        $user = is_numeric($identifier)
            ? User::find((int) $identifier)
            : User::where('email', $identifier)->first();

        if (! $user) {
            $this->error("User [{$identifier}] not found.");

            return self::FAILURE;
        }

        Cache::forget("pin.attempts.{$user->id}");
        Cache::forget("pin.locked.{$user->id}");

        $this->info("PIN lockout cleared for {$user->email}.");

        return self::SUCCESS;
    }
}
