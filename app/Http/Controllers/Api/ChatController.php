<?php

namespace App\Http\Controllers\Api;

use App\Events\Chat\MessageDeleted;
use App\Events\Chat\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use App\Services\ChatModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    public function __construct(private ChatModerationService $chatModeration)
    {
    }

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

        $countryCode = strtoupper(trim((string) $request->header('CF-IPCountry')));
        if (!preg_match('/^[A-Z]{2}$/', $countryCode)) {
            $countryCode = null;
        }

        $message = ChatMessage::create([
            'channel_slug' => $channelModel->slug,
            'nickname' => $nickname,
            'message' => $messageText,
            'ip_address' => $ipAddress,
            'country_code' => $countryCode,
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
            'country_code' => $message->country_code,
            'created_at' => $message->created_at?->toIso8601String(),
        ], 201);
    }

    public function destroy(ChatMessage $message): JsonResponse
    {
        $this->chatModeration->deleteMessage($message);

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

        $ban = $this->chatModeration->createBan($validated);

        return response()->json($ban, 201);
    }

    public function unban(ChatBan $ban): JsonResponse
    {
        $this->chatModeration->liftBan($ban);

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
        $words = array_filter(array_map(
            fn ($w) => trim((string) $w),
            (array) config('chat.bad_words', [])
        ));
    
        if ($words === []) {
            return $value;
        }
    
        // Longest first so phrases match before their component words
        usort($words, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    
        $alternatives = array_map(function (string $word): string {
            $pattern = '';
            foreach (mb_str_split($word) as $char) {
                $pattern .= $char === ' '
                    ? '\s+'
                    : preg_quote($char, '/') . '+'; // tolerate zabooour, 9a777ba
            }
            return $pattern;
        }, $words);
    
        $regex = '/(?<![\p{L}\p{N}])(?:' . implode('|', $alternatives) . ')(?![\p{L}\p{N}])/iu';
    
        return preg_replace($regex, '***', $value) ?? $value;
    }
}
