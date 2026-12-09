<x-app-layout>

<style>
    @keyframes riseIn {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: none; }
    }
    .rise { opacity: 0; animation: riseIn .45s ease forwards; }
    .rise-1 { animation-delay: .05s; }
    .rise-2 { animation-delay: .12s; }
    .rise-3 { animation-delay: .19s; }

    .o-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        transition: border-color .2s, box-shadow .25s, transform .15s;
    }
    .o-card-hover:hover {
        border-color: var(--muted);
        box-shadow: 0 16px 32px -22px rgba(32, 33, 32, .25);
    }
    .o-label {
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--text-2);
    }
    .o-btn {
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
    .o-btn:active { transform: scale(.97); }
    .o-btn-primary { background: var(--btn); color: #fff; }
    .o-btn-primary:hover { background: var(--black-2); }
    .o-btn-ghost { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
    .o-btn-ghost:hover { background: var(--hover); }
    .o-btn-danger { background: var(--surface); color: var(--text-2); border: 1px solid var(--border); }
    .o-btn-danger:hover { background: var(--error-bg); color: var(--error); border-color: var(--error); }
    .o-btn-sm { min-height: 36px; padding: 0 13px; font-size: .8125rem; border-radius: 10px; }

    @media (prefers-reduced-motion: reduce) {
        .rise { animation: none !important; opacity: 1; }
    }
</style>

@php
    // 1. Cek semua kemungkinan nama variabel dari Controller
    $hostedLobbies = $ownedLobbies ?? $hostedLobbies ?? $myLobbies ?? $createdLobbies ?? $userLobbies ?? $lobbies ?? null;

    // 2. Scan variabel view jika Controller memakai nama lain
    if ($hostedLobbies === null) {
        foreach (get_defined_vars() as $varName => $varValue) {
            if (in_array($varName, ['__env', 'app', 'errors', 'ownedLobbiesWithRequests'])) {
                continue;
            }
            if ($varValue instanceof \Illuminate\Support\Collection && $varValue->first() instanceof \App\Models\Lobby) {
                $hostedLobbies = $varValue;
                break;
            }
        }
    }

    // 3. Fallback query langsung ke database berdasarkan user login
    if ($hostedLobbies === null && auth()->check() && class_exists(\App\Models\Lobby::class)) {
        $ownerCol = \Illuminate\Support\Facades\Schema::hasColumn('lobbies', 'owner_id') ? 'owner_id' : 'user_id';
        $hostedLobbies = \App\Models\Lobby::where($ownerCol, auth()->id())
            ->with(['members', 'interests'])
            ->latest()
            ->get();
    }

    $hostedLobbies = $hostedLobbies ?? collect();
    $totalHosted = $hostedLobbies->count();
    $totalDeployed = $hostedLobbies->sum(fn($l) => $l->members ? $l->members->count() : 0);
    $totalRequests = isset($ownedLobbiesWithRequests)
        ? $ownedLobbiesWithRequests->sum(fn($l) => $l->members?->count() ?? 0)
        : $hostedLobbies->sum(fn($l) => $l->members ? $l->members->where('pivot.status', 'pending')->count() : 0);
@endphp

<div class="mx-auto w-full max-w-6xl px-4 py-8 pb-16 sm:px-6 lg:px-8">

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

    {{-- HEADER + CREATE CTA --}}
    <div class="rise rise-1 mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
                Your Command Operations
            </h1>
            <p class="mt-1 text-sm text-(--text-2)">
                Management terminal for lobbies initialized and hosted by your operative profile.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-2 rounded-full border border-(--border) bg-(--surface) px-3.5 py-2 font-mono text-xs font-bold text-(--black)">
                <span class="h-2 w-2 rounded-full bg-(--success)"></span>
                Total Hosted: {{ $totalHosted }}
            </span>

            @if(\Illuminate\Support\Facades\Route::has('lobby.create'))
                <a href="{{ route('lobby.create') }}" class="o-btn o-btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    New Lobby
                </a>
            @endif
        </div>
    </div>

    {{-- MINI SUMMARY STATS --}}
    <div class="rise rise-2 mb-7 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="o-card flex items-center justify-between p-4 sm:p-5">
            <div>
                <span class="o-label block">Hosted Lobbies</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums text-(--black)">{{ $totalHosted }}</span>
            </div>
            <span class="grid h-10 w-10 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text-2)">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </span>
        </div>

        <div class="o-card flex items-center justify-between p-4 sm:p-5">
            <div>
                <span class="o-label block">Total Deployed</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums text-(--black)">{{ $totalDeployed }}</span>
            </div>
            <span class="grid h-10 w-10 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text-2)">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </span>
        </div>

        <a href="{{ route('dashboard') }}" class="o-card o-card-hover flex items-center justify-between p-4 sm:p-5">
            <div>
                <span class="o-label block">Pending Applicants</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums {{ $totalRequests > 0 ? 'text-(--warning)' : 'text-(--black)' }}">
                    {{ $totalRequests }}
                </span>
            </div>
            <span class="grid h-10 w-10 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text-2)">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                </svg>
            </span>
        </a>
    </div>

    {{-- LOBBY LIST --}}
    <div class="rise rise-3 space-y-4">
        @forelse($hostedLobbies as $lobby)
            @php
                $inviteCode = $lobby->code ?? $lobby->invite_code ?? $lobby->join_code ?? null;
                $shareUrl = \Illuminate\Support\Facades\Route::has('lobbies.show')
                    ? route('lobbies.show', $lobby->id)
                    : route('chat.index', $lobby->id);

                $terminalUrl = \Illuminate\Support\Facades\Route::has('lobbies.show')
                    ? route('lobbies.show', $lobby->id)
                    : route('chat.index', $lobby->id);

                $deleteUrl = \Illuminate\Support\Facades\Route::has('lobbies.destroy')
                    ? route('lobbies.destroy', $lobby->id)
                    : (\Illuminate\Support\Facades\Route::has('lobby.destroy')
                        ? route('lobby.destroy', $lobby->id)
                        : null);
            @endphp

            <div class="o-card o-card-hover p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">

                    {{-- Left: Lobby Identity, Description & Focus --}}
                    <div class="min-w-0 flex-1 space-y-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-(--success)"></span>
                            <h2 class="truncate text-lg font-extrabold text-(--black) sm:text-xl">
                                {{ $lobby->name }}
                            </h2>
                            <span class="rounded-full bg-(--selected) px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-(--black)">
                                Host
                            </span>
                        </div>

                        @if(!empty($lobby->description))
                            <p class="max-w-2xl text-sm leading-relaxed text-(--text-2)">
                                {{ $lobby->description }}
                            </p>
                        @endif

                        {{-- Focus Tags --}}
                        @if($lobby->interests && $lobby->interests->count() > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($lobby->interests as $interest)
                                    <span class="rounded-full border border-(--border) bg-(--bg) px-2.5 py-0.5 text-xs font-medium text-(--text-2)">
                                        #{{ $interest->name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        {{-- Meta Badges --}}
                        <div class="flex flex-wrap items-center gap-2.5 pt-1 text-xs text-(--text-2)">
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-(--border) bg-(--bg) px-2.5 py-1 font-semibold text-(--text)">
                                <svg class="h-3.5 w-3.5 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ $lobby->members ? $lobby->members->count() : 0 }} deployed
                            </span>

                            @if(!empty($lobby->project_goal))
                                <span class="rounded-lg border border-(--border) bg-(--bg) px-2.5 py-1">
                                    Goal: <strong class="font-semibold text-(--text)">{{ $lobby->project_goal }}</strong>
                                </span>
                            @endif

                            {{-- Invite Code or Copy Share Link --}}
                            <button type="button"
                                    onclick="copyShareText(this, '{{ $inviteCode ?? $shareUrl }}')"
                                    title="Klik untuk menyalin"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-(--border) bg-(--bg) px-2.5 py-1 font-mono text-xs font-semibold text-(--text) transition hover:border-(--btn) hover:bg-(--surface)">
                                <svg class="h-3.5 w-3.5 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span>{{ $inviteCode ? 'Code: ' . $inviteCode : 'Copy Invite Link' }}</span>
                            </button>

                            @if($lobby->created_at)
                                <span class="text-(--muted)">
                                    • Created {{ $lobby->created_at->diffForHumans() }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Right: Owner Actions --}}
                    <div class="flex flex-wrap items-center gap-2 border-t border-(--border) pt-4 lg:shrink-0 lg:border-t-0 lg:pt-0">
                        <a href="{{ $terminalUrl }}" class="o-btn o-btn-primary">
                            Manage Terminal
                        </a>

                        @if(\Illuminate\Support\Facades\Route::has('lobbies.channels.create'))
                            <a href="{{ route('lobbies.channels.create', $lobby->id) }}" class="o-btn o-btn-ghost o-btn-sm !min-h-[42px]">
                                + Channel
                            </a>
                        @endif

                        @if($deleteUrl)
                            <form action="{{ $deleteUrl }}" method="POST"
                                  onsubmit="return confirm('Hapus permanen lobby {{ $lobby->name }} beserta seluruh chat di dalamnya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Delete Lobby" class="o-btn o-btn-danger o-btn-sm !min-h-[42px] !px-3">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </form>
                        @endif
                    </div>

                </div>
            </div>
        @empty
            <div class="o-card flex flex-col items-center gap-3 border-dashed px-6 py-14 text-center">
                <p class="text-base font-bold text-(--black)">Belum ada lobby yang kamu buat</p>
                <p class="max-w-md text-sm text-(--text-2)">
                    Inisialisasi ruang kerja tim pertamamu untuk mulai merekrut anggota berdasarkan kesamaan minat.
                </p>
                @if(\Illuminate\Support\Facades\Route::has('lobby.create'))
                    <a href="{{ route('lobby.create') }}" class="o-btn o-btn-primary mt-2">
                        + Create First Lobby
                    </a>
                @endif
            </div>
        @endforelse

        {{-- BOTTOM QUICK LAUNCH CARD --}}
        @if($totalHosted > 0 && \Illuminate\Support\Facades\Route::has('lobby.create'))
            <a href="{{ route('lobby.create') }}"
               class="o-card group flex flex-col items-center justify-between gap-4 border-dashed p-5 text-center transition hover:border-(--btn) hover:bg-(--hover)/50 sm:flex-row sm:text-left">
                <div class="flex items-center gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-(--border) bg-(--bg) text-(--black) transition group-hover:bg-(--btn) group-hover:text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-(--black)">Initialize another command lobby</p>
                        <p class="text-xs text-(--text-2)">Buat ruang kerja terpisah untuk proyek atau tim baru lainnya.</p>
                    </div>
                </div>

                <span class="text-xs font-bold text-(--text-2) transition group-hover:text-(--black)">
                    Create Lobby →
                </span>
            </a>
        @endif
    </div>

</div>

<script>
function copyShareText(btn, text) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(() => {
        const label = btn.querySelector('span');
        const original = label.textContent;
        label.textContent = 'Copied!';
        setTimeout(() => { label.textContent = original; }, 1600);
    });
}
</script>

</x-app-layout>