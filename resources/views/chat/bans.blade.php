@extends('layouts.app')
@section('title', 'Chat bans')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
    <div>
        <h1 class="font-display font-bold text-2xl">Chat bans</h1>
        <p class="text-muted text-sm mt-0.5">{{ $bans->total() }} active bans</p>
    </div>
    <a href="{{ route('chat.messages.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[10px] bg-border text-gray-200 text-sm font-medium hover:bg-[#2e3748] transition-colors">
        View messages
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[320px_1fr] gap-6">
    <div class="bg-surface border border-border rounded-[10px] overflow-hidden self-start">
        <div class="px-5 py-4 border-b border-border font-semibold text-sm">Add ban</div>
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
                        <option value="">All channels</option>
                        @foreach($channels as $channel)
                            <option value="{{ $channel->slug }}" @selected(old('channel_slug') === $channel->slug)>
                                {{ $channel->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Duration in minutes</label>
                    <input name="minutes" type="number" min="1" value="{{ old('minutes') }}" placeholder="Permanent"
                           class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">
                </div>
                <div>
                    <label class="block text-[0.72rem] font-medium uppercase tracking-wider text-muted mb-1.5">Reason</label>
                    <textarea name="reason" rows="3" maxlength="1000" placeholder="Optional reason"
                              class="w-full px-3.5 py-2.5 bg-bg border border-border rounded-[10px] text-sm text-gray-200 placeholder-muted focus:outline-none focus:border-accent">{{ old('reason') }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-red-500/90 hover:bg-red-500 text-white font-display font-bold text-sm rounded-[10px] transition-colors">Add ban</button>
            </form>
        </div>
    </div>

    <div class="bg-surface border border-border rounded-[10px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="border-b border-border">
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">IP</th>
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Channel</th>
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Reason</th>
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Expires at</th>
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Created at</th>
                        <th class="px-4 py-3 text-left text-[0.72rem] uppercase tracking-wider text-muted">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($bans as $ban)
                    <tr class="border-b border-border last:border-0 hover:bg-white/[.02] transition-colors">
                        <td class="px-4 py-3 font-mono text-sm">{{ $ban->ip_address }}</td>
                        <td class="px-4 py-3 text-sm">{{ $ban->channel_slug ?: 'All channels' }}</td>
                        <td class="px-4 py-3 text-sm text-muted max-w-xs">{{ $ban->reason ?: '—' }}</td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap {{ $ban->expires_at ? 'text-muted' : 'text-green-400' }}">
                            {{ $ban->expires_at?->format('Y-m-d H:i') ?? 'Permanent' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-muted whitespace-nowrap">{{ $ban->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3">
                            <form action="{{ route('chat.bans.destroy', $ban) }}" method="POST"
                                  onsubmit="return confirm('Lift this ban?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 bg-border hover:bg-[#2e3748] text-gray-200 text-xs font-medium rounded-lg transition-colors">Lift ban</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted text-sm">No active bans.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3">{{ $bans->links() }}</div>
    </div>
</div>
@endsection
