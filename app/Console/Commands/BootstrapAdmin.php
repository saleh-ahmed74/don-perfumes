<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BootstrapAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:bootstrap-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or promote the initial store administrator from environment values';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = (string) env('ADMIN_EMAIL');
        $password = (string) env('ADMIN_PASSWORD');

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Set a valid ADMIN_EMAIL in the environment first.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (! $user && strlen($password) < 16) {
            $this->error('Set ADMIN_PASSWORD to a unique password with at least 16 characters.');

            return self::FAILURE;
        }

        if ($user) {
            $user->forceFill(['is_admin' => true])->save();
        } else {
            User::create([
                'name' => (string) (env('ADMIN_NAME') ?: 'Store administrator'),
                'email' => $email,
                'password' => Hash::make($password),
                'is_admin' => true,
            ]);
        }

        $this->info('Administrator access is ready.');

        return self::SUCCESS;
    }
}
