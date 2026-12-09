<?php

namespace App\Console\Commands;

use App\Models\ChatMessage;
use Illuminate\Console\Command;

class PruneChatMessages extends Command
{
    protected $signature = 'chat:prune';

    protected $description = 'Delete chat messages older than the configured retention period';

    public function handle(): int
    {
        $hours = (int) config('chat.retention_hours', 24);
        $deleted = ChatMessage::where('created_at', '<', now()->subHours($hours))->delete();

        $this->info("Deleted {$deleted} chat message(s).");

        return self::SUCCESS;
    }
}
