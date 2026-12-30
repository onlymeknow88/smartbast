<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DeactivateExpiredUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:deactivate-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deactivate users who are logged in but last login was more than 1 day ago';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting user deactivation process...');

        // Get users who last login was more than 1 day ago or never logged in, and still active,
        // except username = admin or id = 1
        $expiredUsers = User::where('is_active', true)
            ->where(function ($query) {
                $query->where('last_login_at', '<', Carbon::now()->subDay())
                    ->orWhereNull('last_login_at');
            })
            ->where('username', '!=', 'admin')
            ->where('id', '!=', 1)
            ->get();

        if ($expiredUsers->isEmpty()) {
            $this->info('No expired users found.');

            return Command::SUCCESS;
        }

        $count = $expiredUsers->count();
        $this->info("Found {$count} expired user(s) to deactivate.");

        // Update users to inactive and logout, except username = admin or id = 1
        $updated = User::where('is_active', true)
            ->where(function ($query) {
                $query->where('last_login_at', '<', Carbon::now()->subDay())
                    ->orWhereNull('last_login_at');
            })
            ->where('username', '!=', 'admin')
            ->where('id', '!=', 1)
            ->update([
                'is_active' => false,
                'is_login' => false,
            ]);

        $this->info("Successfully deactivated {$updated} user(s) whose last login was more than 1 day ago or never logged in.");

        // Log the usernames that were deactivated
        if ($this->option('verbose')) {
            $this->table(
                ['ID', 'Username', 'Email', 'Last Login', 'Was Active'],
                $expiredUsers->map(function ($user) {
                    return [
                        $user->id,
                        $user->username,
                        $user->email,
                        $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : 'Never',
                        $user->is_active ? 'Yes' : 'No',
                    ];
                })->toArray()
            );
        }

        return Command::SUCCESS;
    }
}
