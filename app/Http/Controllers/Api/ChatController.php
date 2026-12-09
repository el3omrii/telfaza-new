<?php

namespace App\Http\Controllers\Api;

use App\Events\Chat\MessageDeleted;
use App\Events\Chat\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    public function index(Request $request, string $channel): JsonResponse
    {
        $channelModel = Channel::where('slug', $channel)->first();
        if (!$channelModel) {
            return response()->json(['message' => 'Channel not found'], 404);
        }

        $limit = min(max((int) $request->query('limit', config('chat.history_limit')), 1), 100);
        $messages = ChatMessage::where('channel_slug', $channelModel->slug)
            ->where('is_deleted', false)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        return response()->json($messages);
    }

    public function store(Request $request, string $channel): JsonResponse
    {
        $channelModel = Channel::where('slug', $channel)->first();
        if (!$channelModel) {
            return response()->json(['message' => 'Channel not found'], 404);
        }

        $ipAddress = (string) $request->ip();

        $activeBan = ChatBan::where('ip_address', $ipAddress)
            ->where(function ($query) use ($channelModel) {
                $query->whereNull('channel_slug')
                    ->orWhere('channel_slug', $channelModel->slug);
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();

        if ($activeBan) {
            return response()->json(['message' => 'You are banned from this chat'], 403);
        }

        $validator = Validator::make($request->all(), [
            'nickname' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN _]+$/u'],
            'message' => ['required', 'string', 'max:' . config('chat.max_message_length', 500)],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'The submitted chat data is invalid', 'errors' => $validator->errors()], 422);
        }

        $nickname = trim((string) $request->input('nickname'));
        $messageText = trim((string) $request->input('message'));

        if ($this->containsUrl($messageText) || $this->containsUrl($nickname)) {
            return response()->json(['message' => 'URLs are not allowed in chat'], 422);
        }

        $rateKey = 'chat:last-message:' . sha1($ipAddress);
        $minimumSeconds = (int) config('chat.min_seconds_between_messages', 3);
        if (Cache::has($rateKey)) {
            return response()->json(['message' => 'Please wait before sending another message'], 429);
        }

        $messageText = $this->maskBadWords($messageText);

        $message = ChatMessage::create([
            'channel_slug' => $channelModel->slug,
            'nickname' => $nickname,
            'message' => $messageText,
            'ip_address' => $ipAddress,
        ]);

        Cache::put($rateKey, true, now()->addSeconds($minimumSeconds));

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Throwable $exception) {
            Log::warning('Chat broadcast failed', [
                'channel' => $channelModel->slug,
                'message_id' => $message->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return response()->json([
            'id' => $message->id,
            'nickname' => $message->nickname,
            'message' => $message->message,
            'channel_slug' => $message->channel_slug,
            'created_at' => $message->created_at?->toIso8601String(),
        ], 201);
    }

    public function destroy(ChatMessage $message): JsonResponse
    {
        $message->update(['is_deleted' => true]);

        try {
            broadcast(new MessageDeleted($message->id, $message->channel_slug));
        } catch (\Throwable $exception) {
            Log::warning('Chat deletion broadcast failed', [
                'channel' => $message->channel_slug,
                'message_id' => $message->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return response()->json(['deleted' => true]);
    }

    public function ban(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'ip'],
            'channel_slug' => ['nullable', 'string', 'max:255'],
            'minutes' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $expiresAt = !empty($validated['minutes'])
            ? now()->addMinutes((int) $validated['minutes'])
            : null;

        $ban = ChatBan::create([
            'ip_address' => $validated['ip_address'],
            'channel_slug' => $validated['channel_slug'] ?? null,
            'reason' => $validated['reason'] ?? null,
            'expires_at' => $expiresAt,
        ]);

        return response()->json($ban, 201);
    }

    public function unban(ChatBan $ban): JsonResponse
    {
        $ban->delete();

        return response()->json(['deleted' => true]);
    }

    private function containsUrl(string $value): bool
    {
        if (preg_match('~https?://|www\.~i', $value)) {
            return true;
        }

        return (bool) preg_match(
            '~(?:^|\s)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}(?=$|[\/\s.,!?;:)])~iu',
            $value
        );
    }

    private function maskBadWords(string $value): string
    {
        foreach ((array) config('chat.bad_words', []) as $badWord) {
            $badWord = trim((string) $badWord);
            if ($badWord !== '') {
                $value = str_ireplace($badWord, '***', $value);
            }
        }

        return $value;
    }
}
