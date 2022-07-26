<?php

namespace App\Console\Commands;

use App\Models\PersonalAccessToken;
use Illuminate\Console\Command;

class PruneExpiredTokens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanctum:prune-expired-tokens';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune expired tokens';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        PersonalAccessToken::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();

        $this->info('Tokens that were expired pruned successfully.');

        return 0;
    }
}
