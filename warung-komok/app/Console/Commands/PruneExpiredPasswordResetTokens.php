<?php

namespace App\Console\Commands;

use App\Models\PasswordResetToken;
use Illuminate\Console\Command;

class PruneExpiredPasswordResetTokens extends Command
{
    protected $signature = 'password-reset-tokens:prune';

    protected $description = 'Delete password reset tokens that have expired';

    public function handle(): int
    {
        $deletedCount = PasswordResetToken::query()
            ->where('expires_at', '<=', now())
            ->delete();

        if ($deletedCount > 0) {
            $this->info("{$deletedCount} token reset kedaluwarsa dihapus.");
        }

        return self::SUCCESS;
    }
}
