@extends('layouts.app')
@section('title', 'Chat messages')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
    <div>
        <h1 class="font-display font-bold text-2xl">Chat messages</h1>
        <p class="text-muted text-sm mt-0.5">{{ $messages->total() }} recent messages</p>
    </div>
    <a href="{{ route('chat.bans.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[10px] bg-border text-gray-200 text-sm font-medium hover:bg-[#2e3748] transition-colors">
        Manage bans
    </a>
</div>

<div class="bg-surface border border-border rounded-[10px] overflow-hidden">
    <div class="px-5 py-4 border-b border-border">
        <form method="GET" action="{{ route('chat.messages.index') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3">
            <div>
                <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Channel</label>
                <select name="channel_slug" class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 focus:outline-none focus:border-accent">
                    <option value="">All channels</option>
                    @foreach($channels as $channel)
                        <option value="{{ $channel->slug }}" @selected(request('channel_slug') === $channel->slug)>
                            {{ $channel->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Search</label>
                <input name="search" value="{{ request('search') }}" placeholder="Nickname or IP address"
                       class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-accent hover:bg-yellow-400 text-black font-display font-bold text-sm rounded-[10px] transition-colors">Filter</button>
            </div>
        </form>
    </div>

    <div class="px-5 py-3 border-b border-border flex items-center justify-between gap-3">
        <label class="inline-flex items-center gap-2 text-sm text-muted">
            <input id="select-all-messages" type="checkbox" class="rounded border-border bg-bg text-accent focus:ring-accent">
            Select all
        </label>
        <form id="bulk-delete-form" action="{{ route('chat.messages.bulk-destroy') }}" method="POST"
              onsubmit="return confirm('Delete all selected chat messages?')">
            @csrf @method('DELETE')
            <button id="bulk-delete-button" type="submit" disabled
                    class="px-3 py-1.5 bg-red-500/10 hover:bg-red-500/20 disabled:opacity-40 disabled:cursor-not-allowed text-red-400 border border-red-500/30 text-xs font-medium rounded-lg transition-colors">
                Delete selected (<span id="selected-message-count">0</span>)
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="border-b border-border">
                    <th class="w-12 px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">
                        <span class="sr-only">Select</span>
                    </th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Time</th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Channel</th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Nickname</th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Message</th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Country / IP</th>
                    <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse($messages as $message)
                <tr class="border-b border-border last:border-0 hover:bg-white/[.02] transition-colors {{ $message->is_deleted ? 'opacity-60' : '' }}">
                    <td class="px-4 py-3">
                        @unless($message->is_deleted)
                            <input type="checkbox" name="message_ids[]" value="{{ $message->id }}" form="bulk-delete-form"
                                   class="message-checkbox rounded border-border bg-bg text-accent focus:ring-accent">
                        @endunless
                    </td>
                    <td class="px-4 py-3 text-sm text-muted whitespace-nowrap" title="{{ $message->created_at }}">
                        {{ $message->created_at?->format('Y-m-d H:i') }}
                    </td>
                    <td class="px-4 py-3 text-sm font-medium">{{ $message->channel_slug }}</td>
                    <td class="px-4 py-3 text-sm font-semibold text-accent">{{ $message->nickname }}</td>
                    <td class="px-4 py-3 max-w-lg text-sm text-gray-200">
                        {{ $message->message }}
                        @if($message->is_deleted)
                            <span class="ml-1 px-2 py-0.5 rounded-full text-[0.68rem] font-semibold bg-red-500/15 text-red-400">Deleted</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-muted">
                        @if($message->country_code)
                            @php
                                $countryCode = strtoupper($message->country_code);
                                $flag = mb_chr(ord($countryCode[0]) - 65 + 127397) . mb_chr(ord($countryCode[1]) - 65 + 127397);
                            @endphp
                            <span class="mr-1.5 text-base" title="{{ $countryCode }}">{{ $flag }}</span>
                        @endif
                        {{ $message->ip_address ?: '—' }}
                    </td>
                    <td class="px-4 py-3">
                        @unless($message->is_deleted)
                            <div class="flex items-center gap-2">
                                <form action="{{ route('chat.messages.destroy', $message) }}" method="POST"
                                      onsubmit="return confirm('Delete this chat message?')">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 bg-red-500/10 hover:bg-red-500/20 text-red-400 border border-red-500/30 text-xs font-medium rounded-lg transition-colors">Delete</button>
                                </form>
                                @if($message->ip_address)
                                    <form action="{{ route('chat.bans.store') }}" method="POST"
                                          onsubmit="return confirm('Permanently ban this IP address?')">
                                        @csrf
                                        <input type="hidden" name="ip_address" value="{{ $message->ip_address }}">
                                        <input type="hidden" name="channel_slug" value="{{ $message->channel_slug }}">
                                        <input type="hidden" name="reason" value="Banned from chat moderation">
                                        <button class="px-3 py-1.5 bg-border hover:bg-[#2e3748] text-gray-200 border border-border text-xs font-medium rounded-lg transition-colors">Ban</button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <span class="text-xs text-muted">—</span>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-muted text-sm">No chat messages found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $messages->links() }}</div>
<meta http-equiv="refresh" content="10">
<script>
    const selectAllMessages = document.getElementById('select-all-messages');
    const bulkDeleteButton = document.getElementById('bulk-delete-button');
    const selectedMessageCount = document.getElementById('selected-message-count');

    function updateBulkDeleteState() {
        const selected = [...document.querySelectorAll('.message-checkbox:checked')];
        selectedMessageCount.textContent = selected.length;
        bulkDeleteButton.disabled = selected.length === 0;

        if (selectAllMessages) {
            const available = document.querySelectorAll('.message-checkbox');
            selectAllMessages.checked = available.length > 0 && selected.length === available.length;
            selectAllMessages.indeterminate = selected.length > 0 && selected.length < available.length;
        }
    }

    selectAllMessages?.addEventListener('change', (event) => {
        document.querySelectorAll('.message-checkbox').forEach((checkbox) => {
            checkbox.checked = event.target.checked;
        });
        updateBulkDeleteState();
    });

    document.querySelectorAll('.message-checkbox').forEach((checkbox) => {
        checkbox.addEventListener('change', updateBulkDeleteState);
    });

    updateBulkDeleteState();
</script>
@endsection
