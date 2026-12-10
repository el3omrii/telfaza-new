<?php

namespace App\Http\Controllers;

use App\Events\Chat\MessageDeleted;
use App\Models\Channel;
use App\Models\ChatBan;
use App\Models\ChatMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ChatModerationController extends Controller
{
    public function index(Request $request): View
    {
        $messages = ChatMessage::query()
            ->when($request->filled('channel'), fn ($query) =>
                $query->where('channel_slug', $request->string('channel'))
            )
            ->when($request->filled('nickname'), fn ($query) =>
                $query->where('nickname', 'like', '%' . $request->string('nickname') . '%')
            )
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        $bans = ChatBan::query()
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'bans_page');

        return view('chat.index', [
            'messages' => $messages,
            'bans' => $bans,
            'channels' => Channel::orderBy('name')->get(['name', 'slug']),
        ]);
    }

    public function destroy(ChatMessage $message): RedirectResponse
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

        return back()->with('success', 'Chat message deleted.');
    }

    public function ban(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'ip'],
            'channel_slug' => ['nullable', 'string', 'exists:channels,slug'],
            'minutes' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        ChatBan::create([
            'ip_address' => $validated['ip_address'],
            'channel_slug' => $validated['channel_slug'] ?: null,
            'reason' => $validated['reason'] ?: null,
            'expires_at' => !empty($validated['minutes'])
                ? now()->addMinutes((int) $validated['minutes'])
                : null,
        ]);

        return back()->with('success', 'IP address banned.');
    }

    public function unban(ChatBan $ban): RedirectResponse
    {
        $ban->delete();

        return back()->with('success', 'Ban removed.');
    }
}
