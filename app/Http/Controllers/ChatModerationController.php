<?php

namespace App\Http\Controllers;

use App\Events\Chat\MessageDeleted;
use App\Models\Channel;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use App\Services\ChatModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ChatModerationController extends Controller
{
    public function __construct(private ChatModerationService $chatModeration)
    {
    }

    public function messages(Request $request): View
    {
        $messages = ChatMessage::query()
            ->when($request->filled('channel_slug'), fn ($query) =>
                $query->where('channel_slug', $request->string('channel_slug'))
            )
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . $request->string('search') . '%';
                $query->where(function ($query) use ($search) {
                    $query->where('nickname', 'like', $search)
                        ->orWhere('ip_address', 'like', $search);
                });
            })
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('chat.messages', [
            'messages' => $messages,
            'channels' => Channel::where('chat_enabled', true)
                ->orderBy('name')
                ->get(['name', 'slug']),
        ]);
    }

    public function bans(): View
    {
        $bans = ChatBan::query()
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('chat.bans', [
            'bans' => $bans,
            'channels' => Channel::orderBy('name')->get(['name', 'slug']),
        ]);
    }

    public function index(Request $request): View
    {
        return $this->messages($request);
    }

    public function destroy(ChatMessage $message): RedirectResponse
    {
        $this->chatModeration->deleteMessage($message);

        return back()->with('success', 'Chat message deleted.');
    }

    public function show(ChatMessage $message): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'id' => $message->id,
            'channel_slug' => $message->channel_slug,
            'nickname' => $message->nickname,
            'message' => $message->message,
            'ip_address' => $message->ip_address,
            'country_code' => $message->country_code,
            'is_deleted' => $message->is_deleted,
            'created_at' => $message->created_at?->format('Y-m-d H:i'),
        ]);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message_ids' => ['required', 'array', 'min:1'],
            'message_ids.*' => ['integer', 'exists:chat_messages,id'],
        ]);

        $messages = ChatMessage::whereKey($validated['message_ids'])->get();
        foreach ($messages as $message) {
            if (!$message->is_deleted) {
                $this->chatModeration->deleteMessage($message);
            }
        }

        return back()->with('success', count($messages) . ' chat messages deleted.');
    }

    public function ban(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'ip'],
            'channel_slug' => ['nullable', 'string', 'exists:channels,slug'],
            'minutes' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->chatModeration->createBan($validated);

        return back()->with('success', 'IP address banned.');
    }

    public function unban(ChatBan $ban): RedirectResponse
    {
        $this->chatModeration->liftBan($ban);

        return back()->with('success', 'Ban removed.');
    }
}
