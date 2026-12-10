@extends('layouts.app')
@section('title', 'Chat moderation')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
    <div>
        <h1 class="font-display font-bold text-2xl">Chat moderation</h1>
        <p class="text-muted text-sm mt-0.5">Messages, IP bans and live channel activity</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_320px] gap-6">
    <div class="space-y-6">
        <div class="bg-surface border border-border rounded-[10px] overflow-hidden">
            <div class="px-5 py-4 border-b border-border">
                <form method="GET" action="{{ route('chat.index') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3">
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Channel</label>
                        <select name="channel" class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 focus:outline-none focus:border-accent">
                            <option value="">All channels</option>
                            @foreach($channels as $channel)
                                <option value="{{ $channel->slug }}" @selected(request('channel') === $channel->slug)>
                                    {{ $channel->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Nickname</label>
                        <input name="nickname" value="{{ request('nickname') }}" placeholder="Search nickname"
                               class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-accent hover:bg-yellow-400 text-black font-display font-bold text-sm rounded-[10px] transition-colors">Filter</button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-border">
                            <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Channel</th>
                            <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Message</th>
                            <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">IP address</th>
                            <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Time</th>
                            <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($messages as $message)
                        <tr class="border-b border-border last:border-0 hover:bg-white/[.02] transition-colors {{ $message->is_deleted ? 'opacity-60' : '' }}">
                            <td class="px-4 py-3">
                                <span class="text-sm font-medium">{{ $message->channel_slug }}</span>
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                <p class="text-sm text-gray-200">
                                    <span class="font-semibold text-accent">{{ $message->nickname }}</span>
                                    <span class="text-muted">:</span>
                                    {{ $message->message }}
                                </p>
                                @if($message->is_deleted)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[0.68rem] font-semibold bg-red-500/15 text-red-400">Deleted</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-mono text-muted">{{ $message->ip_address ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-muted whitespace-nowrap">{{ $message->created_at?->diffForHumans() }}</td>
                            <td class="px-4 py-3">
                                @if(!$message->is_deleted)
                                    <form action="{{ route('chat.messages.destroy', $message) }}" method="POST"
                                          onsubmit="return confirm('Delete this chat message?')">
                                        @csrf @method('DELETE')
                                        <button class="px-3 py-1.5 bg-red-500/10 hover:bg-red-500/20 text-red-400 border border-red-500/30 text-xs font-medium rounded-lg transition-colors">Delete</button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-muted text-sm">No chat messages found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>{{ $messages->links() }}</div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface border border-border rounded-[10px] overflow-hidden self-start">
            <div class="px-5 py-4 border-b border-border font-semibold text-sm">Ban IP address</div>
            <div class="p-5">
                <form action="{{ route('chat.bans.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">IP address *</label>
                        <input name="ip_address" value="{{ old('ip_address') }}" required placeholder="203.0.113.10"
                               class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Channel</label>
                        <select name="channel_slug" class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 focus:outline-none focus:border-accent">
                            <option value="">Global ban</option>
                            @foreach($channels as $channel)
                                <option value="{{ $channel->slug }}" @selected(old('channel_slug') === $channel->slug)>
                                    {{ $channel->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Duration</label>
                        <input name="minutes" type="number" min="1" value="{{ old('minutes') }}" placeholder="Permanent if empty"
                               class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">
                        <p class="text-[0.68rem] text-muted mt-1">Minutes; leave empty for a permanent ban.</p>
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Reason</label>
                        <textarea name="reason" rows="3" maxlength="1000" placeholder="Optional reason"
                                  class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">{{ old('reason') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-red-500/90 hover:bg-red-500 text-white font-display font-bold text-sm rounded-[10px] transition-colors">Ban IP address</button>
                </form>
            </div>
        </div>

        <div class="bg-surface border border-border rounded-[10px] overflow-hidden">
            <div class="px-5 py-4 border-b border-border font-semibold text-sm">Active bans</div>
            <div class="divide-y divide-border">
            @forelse($bans as $ban)
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-sm">{{ $ban->ip_address }}</p>
                            <p class="text-xs text-muted mt-1">
                                {{ $ban->channel_slug ?: 'Global ban' }}
                                @if($ban->expires_at)
                                    · expires {{ $ban->expires_at->diffForHumans() }}
                                @else
                                    · permanent
                                @endif
                            </p>
                            @if($ban->reason)
                                <p class="text-xs text-gray-300 mt-2">{{ $ban->reason }}</p>
                            @endif
                        </div>
                        <form action="{{ route('chat.bans.destroy', $ban) }}" method="POST"
                              onsubmit="return confirm('Remove this ban?')">
                            @csrf @method('DELETE')
                            <button class="px-2.5 py-1.5 bg-border hover:bg-[#2e3748] text-gray-200 text-xs font-medium rounded-lg transition-colors">Remove</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-muted text-sm">No active bans.</p>
            @endforelse
            </div>
            @if($bans->hasPages())
                <div class="px-4 py-3 border-t border-border">{{ $bans->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
