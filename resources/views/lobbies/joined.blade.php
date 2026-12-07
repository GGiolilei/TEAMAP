<x-app-layout>
    <div class="min-h-screen bg-(--bg) py-8 text-(--text)">
        <div class="mx-auto max-w-6xl space-y-10 px-4 sm:px-6 lg:px-8">
            
            {{-- GLOBAL NAVIGATION BACK LINK --}}
            <div>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                    ← Back to Dashboard
                </a>
            </div>

            {{-- ========================================================= --}}
            {{-- SECTION 1: JOINED WORKSPACES                              --}}
            {{-- ========================================================= --}}
            <div class="space-y-6">
                <div class="flex flex-col gap-4 border-b border-(--border) pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-(--black)">
                            Joined Workspaces
                        </h2>
                        <p class="mt-1 text-sm text-(--text-2)">
                            Active project terminals where your profile has been added to the operative roster.
                        </p>
                    </div>
                    <span class="self-start rounded-xl border border-(--border) bg-(--success-bg) px-3 py-1.5 text-xs font-bold text-(--text) sm:self-center">
                        Active Deployments: {{ $joinedLobbies->count() }}
                    </span>
                </div>

                {{-- Lobbies List Grid --}}
                <div class="space-y-3">
                    @forelse($joinedLobbies as $lobby)
                        <div class="flex flex-col justify-between gap-4 rounded-2xl border border-(--border) bg-(--surface) p-5 shadow-sm transition duration-200 hover:border-(--muted) sm:flex-row sm:items-center">
                            
                            {{-- Meta Details --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 rounded-full bg-(--success)"></span>
                                    <h4 class="text-sm font-bold text-(--black)">{{ $lobby->name }}</h4>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-(--text-2)">
                                    <span class="flex items-center gap-1 rounded-lg border border-(--border) bg-(--bg) px-2 py-0.5">
                                        👥 {{ $lobby->members_count ?? $lobby->members()->where('status', 'accepted')->count() }} active
                                    </span>
                                    <span class="text-(--muted)">|</span>
                                    <span class="text-[11px]">
                                        Host: <span class="font-medium text-(--text)">{{ $lobby->owner->name ?? 'Command' }}</span>
                                    </span>
                                </div>
                            </div>

                            {{-- Action Triggers --}}
                            <div class="flex w-full shrink-0 flex-wrap items-center justify-end gap-2 border-t border-(--border) pt-3 sm:w-auto sm:border-0 sm:pt-0">
                                {{-- Leave Lobby Form --}}
                                <form action="{{ route('lobbies.leave', $lobby->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to leave this workspace?');" class="w-full sm:w-auto">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full rounded-xl border border-(--border) bg-(--surface) px-4 py-2.5 text-center text-xs font-semibold text-(--error) transition hover:border-(--error) hover:bg-(--error-bg) sm:w-auto">
                                        Leave
                                    </button>
                                </form>

                                {{-- Chat Action Button --}}
                                <a href="{{ route('chat.index', $lobby->id) }}" class="w-full rounded-xl border border-(--border) bg-(--surface) px-4 py-2.5 text-center text-xs font-semibold text-(--text) transition hover:bg-(--hover) sm:w-auto">
                                    Open Chat Workspace ↗
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border-2 border-dashed border-(--border) bg-(--surface) p-12 text-center">
                            <div class="mx-auto mb-2 flex h-8 w-8 items-center justify-center text-(--muted)">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94-3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                            </div>
                            <div class="text-xs font-medium text-(--text)">No joined operations found.</div>
                            <p class="mt-0.5 text-[11px] text-(--text-2)">Lobbies you find and join from the hub roster will assemble here.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- SECTION 2: COMMAND OPERATIONS (OWNED)                      --}}
            {{-- ========================================================= --}}
            <div class="space-y-6">
                <div class="flex flex-col gap-4 border-b border-(--border) pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-(--black)">
                            Your Command Operations
                        </h2>
                        <p class="mt-1 text-sm text-(--text-2)">
                            Management terminal for lobbies initialized and hosted by your operative profile.
                        </p>
                    </div>
                    <span class="self-start rounded-xl border border-(--border) bg-(--info-bg) px-3 py-1.5 text-xs font-bold text-(--text) sm:self-center">
                        Total Hosted: {{ $hostedLobbies->count() }}
                    </span>
                </div>

                {{-- Lobbies List Grid --}}
                <div class="space-y-3">
                    @forelse($hostedLobbies as $lobby)
                        <div class="flex flex-col justify-between gap-4 rounded-2xl border border-(--border) bg-(--surface) p-5 shadow-sm transition duration-200 hover:border-(--muted) sm:flex-row sm:items-center">
                            
                            {{-- Meta Details --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 rounded-full bg-(--info)"></span>
                                    <h4 class="text-sm font-bold text-(--black)">{{ $lobby->name }}</h4>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-(--text-2)">
                                    <span class="flex items-center gap-1 rounded-lg border border-(--border) bg-(--bg) px-2 py-0.5">
                                        👥 👥 {{ $lobby->members_count ?? ($lobby->members() ? $lobby->members()->count() : 0) }} deployed
                                    </span>
                                    <span class="text-(--muted)">•</span>
                                    <span>
                                        Code: <code class="select-all rounded border border-(--border) bg-(--bg) px-1.5 py-0.5 font-mono font-bold text-(--text)" title="Click to select">{{ $lobby->code }}</code>
                                    </span>
                                </div>
                            </div>

                            {{-- Action Triggers --}}
                            <div class="flex w-full shrink-0 flex-wrap items-center justify-end gap-2 border-t border-(--border) pt-3 sm:w-auto sm:border-0 sm:pt-0">
                                {{-- Delete Lobby Form --}}
                                <form action="{{ route('lobbies.destroy', $lobby->id) }}" method="POST" onsubmit="return confirm('CRITICAL ACTION: Are you sure you want to permanently delete this lobby and its entire history?');" class="w-full sm:w-auto">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full rounded-xl border border-(--border) bg-(--surface) px-4 py-2.5 text-center text-xs font-semibold text-(--error) transition hover:bg-(--error-bg) sm:w-auto">
                                        Delete
                                    </button>
                                </form>

                                {{-- Manage Action Button --}}
                                <a href="{{ route('chat.index', $lobby->id) }}" class="w-full rounded-xl border border-(--border) bg-(--surface) px-4 py-2.5 text-center text-xs font-semibold text-(--text) transition hover:bg-(--hover) sm:w-auto">
                                    Open Chat Workspace
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border-2 border-dashed border-(--border) bg-(--surface) p-12 text-center">
                            <div class="mx-auto mb-2 flex h-8 w-8 items-center justify-center text-(--muted)">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                            </div>
                            <div class="text-xs font-medium text-(--text)">No managed hubs initialized.</div>
                            <p class="mt-0.5 text-[11px] text-(--text-2)">Lobbies you create in the future will aggregate right here.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>