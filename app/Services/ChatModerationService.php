<?php

namespace App\Services;

use App\Events\Chat\MessageDeleted;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Log;

class ChatModerationService
{
    public function deleteMessage(ChatMessage $message): void
    {
        $message->update(['is_deleted' => true]);

        try {
            broadcast(new MessageDeleted($message->id, $message->channel_slug))->via('pusher');
        } catch (\Throwable $exception) {
            Log::warning('Chat deletion broadcast failed', [
                'channel' => $message->channel_slug,
                'message_id' => $message->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function createBan(array $validated): ChatBan
    {
        return ChatBan::create([
            'ip_address' => $validated['ip_address'],
            'channel_slug' => $validated['channel_slug'] ?: null,
            'reason' => $validated['reason'] ?: null,
            'expires_at' => !empty($validated['minutes'])
                ? now()->addMinutes((int) $validated['minutes'])
                : null,
        ]);
    }

    public function liftBan(ChatBan $ban): void
    {
        $ban->delete();
    }
}
