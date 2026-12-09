<x-app-layout>

<style>
    @keyframes riseIn {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: none; }
    }
    .rise { opacity: 0; animation: riseIn .45s ease forwards; }
    .rise-1 { animation-delay: .05s; }
    .rise-2 { animation-delay: .12s; }

    .j-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        transition: border-color .2s, box-shadow .25s, transform .15s;
    }
    .j-card:hover {
        border-color: var(--muted);
        box-shadow: 0 14px 30px -20px rgba(32, 33, 32, .25);
    }

    .j-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 0 16px;
        border-radius: 12px;
        font-size: .875rem;
        font-weight: 600;
        transition: background .15s, color .15s, border-color .15s, transform .1s;
        -webkit-tap-highlight-color: transparent;
    }
    .j-btn:active { transform: scale(.97); }

    .j-btn-primary {
        background: var(--btn);
        color: #fff;
    }
    .j-btn-primary:hover {
        background: var(--black-2);
    }

    .j-btn-leave {
        background: var(--surface);
        color: var(--text-2);
        border: 1px solid var(--border);
    }
    .j-btn-leave:hover {
        background: var(--error-bg);
        color: var(--error);
        border-color: var(--error);
    }

    @media (prefers-reduced-motion: reduce) {
        .rise { animation: none !important; opacity: 1; }
    }
</style>

@php
    $workspaces = $joinedLobbies ?? $lobbies ?? collect();
@endphp

<div class="mx-auto w-full max-w-6xl px-4 py-8 pb-14 sm:px-6 lg:px-8">

    {{-- SESSION TOASTS --}}
    @if(session('success') || session('error'))
        <div class="mb-6 space-y-2">
            @if(session('success'))
                <div class="rounded-2xl bg-(--success-bg) px-4 py-3.5 text-sm font-medium text-(--success)">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-2xl bg-(--error-bg) px-4 py-3.5 text-sm font-medium text-(--error)">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    {{-- BACK LINK --}}
    <div class="rise rise-1 mb-5">
        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-2 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>
    </div>

    {{-- HEADER --}}
    <div class="rise rise-1 mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
                Joined Workspaces
            </h1>
            <p class="mt-1 text-sm text-(--text-2)">
                Active project terminals where your profile has been added to the operative roster.
            </p>
        </div>

        <span class="inline-flex w-fit shrink-0 items-center gap-2 rounded-full border border-(--border) bg-(--surface) px-3.5 py-1.5 text-xs font-bold tabular-nums text-(--black)">
            <span class="h-2 w-2 rounded-full bg-(--success)"></span>
            Active Deployments: {{ $workspaces->count() }}
        </span>
    </div>

    {{-- WORKSPACE LIST --}}
    <div class="rise rise-2 space-y-3.5">
        @forelse($workspaces as $lobby)
            @php
                $leaveUrl = \Illuminate\Support\Facades\Route::has('lobbies.leave')
                    ? route('lobbies.leave', $lobby->id)
                    : (\Illuminate\Support\Facades\Route::has('lobby.leave')
                        ? route('lobby.leave', $lobby->id)
                        : url('/lobbies/' . $lobby->id . '/leave'));
            @endphp

            <div class="j-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                {{-- Left info --}}
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-(--success)"></span>
                        <h2 class="truncate text-lg font-bold text-(--black)">
                            {{ $lobby->name }}
                        </h2>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-2.5 text-xs text-(--text-2)">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-(--border) bg-(--bg) px-2.5 py-1 font-semibold text-(--text)">
                            <svg class="h-3.5 w-3.5 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ $lobby->members->count() }} active
                        </span>

                        <span class="text-(--border)">|</span>

                        <span>
                            Host: <strong class="font-semibold text-(--text)">{{ $lobby->owner->name ?? 'Unknown' }}</strong>
                        </span>
                    </div>
                </div>

                {{-- Right actions --}}
                <div class="flex shrink-0 items-center gap-2.5">
                    <form action="{{ $leaveUrl }}" method="POST"
                          onsubmit="return confirm('Yakin ingin keluar dari workspace {{ $lobby->name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="j-btn j-btn-leave">
                            Leave
                        </button>
                    </form>

                    <a href="{{ route('chat.index', $lobby->id) }}" class="j-btn j-btn-primary">
                        <span>Open Chat Workspace</span>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10" />
                        </svg>
                    </a>
                </div>
            </div>
        @empty
            <div class="j-card flex flex-col items-center gap-3 border-dashed px-6 py-12 text-center">
                <p class="text-base font-bold text-(--black)">Belum ada workspace yang diikuti</p>
                <p class="text-sm text-(--text-2)">Jelajahi lobby yang tersedia untuk mulai berkolaborasi dengan tim.</p>
                <a href="{{ route('lobbies.index') }}" class="j-btn j-btn-primary mt-2">
                    Explore Lobbies
                </a>
            </div>
        @endforelse
    </div>

</div>

</x-app-layout>