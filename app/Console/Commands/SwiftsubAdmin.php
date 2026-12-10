<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Create the platform owner WITHOUT tinker (shared hosts disable
 * shell_exec, which PsySH requires) and WITHOUT the seeder (which ships
 * known demo credentials).
 *
 *   php artisan swiftsub:admin "Full Name" email@x.com 07048773865 'Password!' 1234
 */
class SwiftsubAdmin extends Command
{
    protected $signature = 'swiftsub:admin
                            {name : Full name}
                            {email : Login email}
                            {phone : 11-digit phone}
                            {password : Strong login password}
                            {pin : 4-digit transaction PIN}';

    protected $description = 'Create a verified Tier-3 admin user (production-safe)';

    public function handle(): int
    {
        [$name, $email, $phone, $password, $pin] = [
            $this->argument('name'), $this->argument('email'), $this->argument('phone'),
            $this->argument('password'), $this->argument('pin'),
        ];

        if (User::where('email', $email)->exists()) {
            $this->error("A user with {$email} already exists.");

            return self::FAILURE;
        }

        $user = User::create([
            'name'              => $name,
            'email'             => $email,
            'phone'             => $phone,
            'password'          => $password,   // hashed cast
            'transaction_pin'   => $pin,        // hashed cast
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        // Privileged attributes are intentionally NOT mass-assignable.
        $user->forceFill(['tier_level' => 3, 'is_admin' => true])->save();

        $this->info("Admin #{$user->id} created — {$user->email} (wallet: ".($user->wallet ? 'auto-created ✓' : 'MISSING').')');
        $this->line('Next: log in → Admin → Settings → Authorized personnel → add '.$email);

        return self::SUCCESS;
    }
}
