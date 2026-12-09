<x-app-layout>

{{-- GLOBAL NOTIFICATION SOUND --}}
<audio id="chatNotificationSound" src="{{ asset('sounds/notification.mp3') }}" preload="auto"></audio>

<style>
    @keyframes bellWiggle {
        0%, 100% { transform: rotate(0deg); }
        20% { transform: rotate(-12deg); }
        40% { transform: rotate(10deg); }
        60% { transform: rotate(-8deg); }
        80% { transform: rotate(6deg); }
    }
    .bell-wiggle { animation: bellWiggle 1.6s ease-in-out infinite; animation-delay: 1s; }

    @keyframes sheetIn {
        from { opacity: 0; transform: translateY(20px) scale(.98); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-panel { animation: sheetIn .22s cubic-bezier(.22,.8,.2,1); }

    @keyframes riseIn {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: none; }
    }
    .rise { opacity: 0; animation: riseIn .5s ease forwards; }
    .rise-1 { animation-delay: .05s } .rise-2 { animation-delay: .12s }
    .rise-3 { animation-delay: .19s } .rise-4 { animation-delay: .26s }

    .workspace-card { transition: transform .18s ease, box-shadow .25s ease, border-color .2s; }
    .workspace-card:hover { transform: translateY(-2px); border-color: var(--muted); box-shadow: 0 14px 28px -20px rgba(32,33,32,.28); }

    .no-scrollbar { scrollbar-width: none; }
    .no-scrollbar::-webkit-scrollbar { display: none; }

    /* Shared building blocks */
    .d-card  { background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb); border-radius: 20px; }
    .d-label { font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--text-2, #6b7280); }
    .d-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        min-height: 44px; padding: 0 18px; border-radius: 12px;
        font-size: .875rem; font-weight: 600; transition: background .15s, transform .1s, color .15s, border-color .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .d-btn:active { transform: scale(.97); }
    .d-btn-primary { background: var(--btn, #18181b); color: #fff; }
    .d-btn-primary:hover { background: var(--black-2, #27272a); }
    .d-btn-ghost { background: var(--surface, #ffffff); color: var(--text, #18181b); border: 1px solid var(--border, #e5e7eb); }
    .d-btn-ghost:hover { background: var(--hover, #f4f4f5); }
    .d-btn-sm { min-height: 36px; padding: 0 14px; font-size: .8125rem; border-radius: 10px; }

    /* ---------- Two-page slider (Home / Chats) ---------- */
    #pager-viewport { margin: -8px; padding: 8px; overflow: hidden; clip-path: inset(0 8px 0 0); }
    #pager-track {
        display: flex; align-items: flex-start; width: 100%;
        transition: transform .45s cubic-bezier(.22,.8,.2,1), height .3s ease;
    }
    .pager-panel { flex: 0 0 100%; min-width: 0; }

    #tab-indicator { transition: transform .35s cubic-bezier(.22,.8,.2,1); }
    .tab-btn { position: relative; z-index: 1; transition: color .25s; -webkit-tap-highlight-color: transparent; }

    /* ---------- Enhanced Chat Cards & Filters ---------- */
    .chat-card {
        background: var(--surface, #ffffff);
        border: 1px solid var(--border, #e5e7eb);
        border-radius: 20px;
        transition: transform .18s ease, border-color .2s, box-shadow .25s ease;
    }
    .chat-card:hover {
        transform: translateY(-2px);
        border-color: var(--muted);
        box-shadow: 0 16px 32px -22px rgba(32, 33, 32, .28);
    }
    .chat-avatar {
        background: var(--bg, #f8fafc);
        border: 1px solid var(--border, #e5e7eb);
        color: var(--black, #18181b);
    }
    .chat-avatar-owner {
        background: var(--btn, #18181b);
        border: 1px solid var(--btn, #18181b);
        color: #fff;
    }
    .chat-filter-btn {
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: .8125rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        color: var(--text-2, #6b7280);
        transition: all .15s ease;
        cursor: pointer;
    }
    .chat-filter-btn:hover {
        background: var(--surface, #ffffff);
        color: var(--black, #18181b);
    }
    .chat-filter-btn.active {
        background: var(--btn, #18181b);
        border-color: var(--btn, #18181b);
        color: #fff;
    }

    @media (prefers-reduced-motion: reduce) {
        #pager-track, #tab-indicator, .rise, .workspace-card, .chat-card, .modal-panel { transition: none !important; animation: none !important; opacity: 1; }
    }
</style>

<script>
function playNotificationSound() {
    const sound = document.getElementById('chatNotificationSound');
    if (!sound) return;
    sound.currentTime = 0;
    sound.play().catch(() => {});
}
</script>

@php
    $pendingCount = isset($ownedLobbiesWithRequests) ? $ownedLobbiesWithRequests->sum(fn($lobby) => $lobby->members->count()) : 0;
    $avatarPath = auth()->user()->profile?->avatar_path;
    $avatarUrl = $avatarPath
        ? (\Illuminate\Support\Str::startsWith($avatarPath, ['http://', 'https://']) ? $avatarPath : asset('storage/' . ltrim($avatarPath, '/')))
        : null;
    $initials = strtoupper(substr(auth()->user()->name ?? 'JD', 0, 2));

    $ownerCol = class_exists(\App\Models\Lobby::class) && \Illuminate\Support\Facades\Schema::hasColumn('lobbies', 'owner_id')
        ? 'owner_id'
        : 'user_id';

    $myOwnedLobbies = isset($ownedLobbies)
        ? $ownedLobbies
        : (class_exists(\App\Models\Lobby::class)
            ? \App\Models\Lobby::where($ownerCol, auth()->id())->with(['members', 'owner'])->latest()->get()
            : collect());

    $ownedIds = $myOwnedLobbies->pluck('id')->map(fn($id) => (int) $id)->all();

    // Gabungkan lobby milik sendiri + lobby yang diikuti agar semua ruang chat tampil
    $allChatLobbies = $myOwnedLobbies
        ->concat($joinedLobbies ?? collect())
        ->unique('id')
        ->values();

    // =========================================================================
    // DETEKSI KEANGGOTAAN (ACCEPTED/APPROVED & PENDING) DARI TABEL PIVOT
    // =========================================================================
    $pivotTable = null;
    foreach (['lobby_members', 'lobby_user'] as $tbl) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
            $pivotTable = $tbl;
            break;
        }
    }

    $acceptedPivotIds = [];
    $pendingRequestedIds = [];

    if ($pivotTable && auth()->check()) {
        $userRows = \Illuminate\Support\Facades\DB::table($pivotTable)
            ->where('user_id', auth()->id())
            ->get();

        foreach ($userRows as $row) {
            $status = strtolower((string) ($row->status ?? 'accepted'));
            if (in_array($status, ['accepted', 'approved'], true)) {
                $acceptedPivotIds[] = (int) $row->lobby_id;
            } elseif ($status === 'pending') {
                $pendingRequestedIds[] = (int) $row->lobby_id;
            }
        }
    }

    // Semua ID lobby yang sudah diikuti/dimiliki (tidak boleh muncul lagi di rekomendasi)
    $excludedLobbyIds = array_values(array_unique(array_merge(
        $ownedIds,
        ($joinedLobbies ?? collect())->pluck('id')->map(fn($id) => (int) $id)->all(),
        $allChatLobbies->pluck('id')->map(fn($id) => (int) $id)->all(),
        $acceptedPivotIds
    )));

    // =========================================================================
    // KNN + JACCARD SIMILARITY RECOMMENDATION + ALL PENDING REQUESTS
    // =========================================================================
    $userInterests = auth()->user()->interests ?? collect();
    $userInterestIds = $userInterests->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();

    $rawCandidates = isset($recommendedLobbies) && $recommendedLobbies->count() > 0
        ? $recommendedLobbies
        : (class_exists(\App\Models\Lobby::class)
            ? \App\Models\Lobby::with(['interests', 'members', 'owner'])->get()
            : collect());

    // Pastikan seluruh lobby yang berstatus pending (termasuk mp 3) ikut dimuat
    if (!empty($pendingRequestedIds) && class_exists(\App\Models\Lobby::class)) {
        $existingCandidateIds = $rawCandidates->pluck('id')->map(fn($id) => (int) $id)->all();
        $missingPendingIds = array_values(array_diff($pendingRequestedIds, $existingCandidateIds));

        if (!empty($missingPendingIds)) {
            $extraPendingLobbies = \App\Models\Lobby::whereIn('id', $missingPendingIds)
                ->with(['interests', 'members', 'owner'])
                ->get();
            $rawCandidates = $rawCandidates->concat($extraPendingLobbies)->unique('id')->values();
        }
    }

    if ($rawCandidates->count() > 0 && method_exists($rawCandidates, 'loadMissing')) {
        $rawCandidates->loadMissing(['interests', 'members', 'owner']);
    }

    $focusRecommendations = $rawCandidates
        ->reject(function ($lobby) use ($excludedLobbyIds, $ownerCol) {
            $creatorId = (int) ($lobby->{$ownerCol} ?? $lobby->owner_id ?? $lobby->user_id ?? 0);
            if ($creatorId === (int) auth()->id()) {
                return true;
            }
            if (in_array((int) $lobby->id, $excludedLobbyIds, true)) {
                return true;
            }
            $existingMember = $lobby->members?->firstWhere('id', auth()->id());
            if ($existingMember && in_array(strtolower((string) ($existingMember->pivot->status ?? 'accepted')), ['accepted', 'approved'], true)) {
                return true;
            }
            return false;
        })
        ->map(function ($lobby) use ($userInterestIds, $pendingRequestedIds) {
            $lobbyInterestIds = ($lobby->interests ?? collect())
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $intersection = array_values(array_intersect($userInterestIds, $lobbyInterestIds));
            $union = array_values(array_unique(array_merge($userInterestIds, $lobbyInterestIds)));

            $jaccard = count($union) > 0 ? (count($intersection) / count($union)) : 0;

            $memberRecord = $lobby->members?->firstWhere('id', auth()->id());
            $isPending = in_array((int) $lobby->id, $pendingRequestedIds, true)
                || ($memberRecord && strtolower((string) ($memberRecord->pivot->status ?? '')) === 'pending');

            $lobby->computed_jaccard = $jaccard;
            $lobby->computed_match_percent = (int) round($jaccard * 100);
            $lobby->computed_matched_ids = $intersection;
            $lobby->computed_union_count = count($union);
            $lobby->computed_is_pending = $isPending;

            return $lobby;
        })
        // Tampilkan semua yang sedang pending (meski 0% match) + yang memiliki kecocokan Jaccard > 0
        ->filter(fn($lobby) => $lobby->computed_is_pending || $lobby->computed_jaccard > 0)
        // Prioritaskan Request Pending di urutan teratas, lalu urutkan berdasarkan skor Jaccard
        ->sort(function ($a, $b) {
            if ($a->computed_is_pending !== $b->computed_is_pending) {
                return $a->computed_is_pending ? -1 : 1;
            }
            return $b->computed_jaccard <=> $a->computed_jaccard;
        })
        ->take(max(3, count($pendingRequestedIds)))
        ->values();
@endphp

<div class="mx-auto w-full max-w-6xl px-4 pb-12 sm:px-6 lg:px-8">

    {{-- SESSION TOASTS --}}
    @if(session('success') || session('error'))
        <div class="space-y-2 pt-6">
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

    {{-- ===================== PAGE SWITCHER (sticky) ===================== --}}
    <div class="sticky top-16 z-40 -mx-4 bg-(--bg)/90 px-4 py-3 backdrop-blur-md sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        <div role="tablist" aria-label="Dashboard pages"
             class="relative grid w-full max-w-sm grid-cols-2 rounded-2xl border border-(--border) bg-(--surface) p-1 sm:max-w-xs">
            <span id="tab-indicator" class="absolute inset-y-1 left-1 w-[calc(50%-4px)] rounded-xl bg-[var(--btn)]"></span>

            <button type="button" id="tab-home" role="tab" aria-selected="true" aria-controls="panel-home"
                    class="tab-btn flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" /></svg>
                Home
            </button>

            <button type="button" id="tab-chats" role="tab" aria-selected="false" aria-controls="panel-chats"
                    class="tab-btn flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-[var(--text-2)]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3-3h11a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3v13z" /></svg>
                Chats
                @if($allChatLobbies->count() > 0)
                    <span id="chat-count" style="background: var(--bg); color: var(--black); border: 1px solid var(--border);"
                          class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums">{{ $allChatLobbies->count() }}</span>
                @endif
            </button>
        </div>
    </div>

    {{-- ===================== SLIDER ===================== --}}
    <div id="pager-viewport">
        <div id="pager-track">

            {{-- ============================================================
                 PAGE 1 — HOME
                 ============================================================ --}}
            <div id="panel-home" class="pager-panel space-y-6" role="tabpanel" aria-labelledby="tab-home">

                {{-- HERO (Balanced Left Profile + Right Quick Actions) --}}
                <section class="d-card rise rise-1 p-5 sm:p-6">
                    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                        {{-- Left: Avatar, Name & Focus --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-4">
                                <a href="{{ route('profile.edit') }}" title="Ubah Foto Profil" class="group relative block shrink-0">
                                    <div class="relative grid h-16 w-16 place-items-center overflow-hidden rounded-2xl border border-(--border) bg-(--bubble-me) text-lg font-bold uppercase text-(--black) transition group-hover:border-(--btn) sm:h-20 sm:w-20">
                                        @if($avatarUrl)
                                            <img src="{{ $avatarUrl }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                                            <span class="hidden">{{ $initials }}</span>
                                        @else
                                            <span>{{ $initials }}</span>
                                        @endif
                                    </div>
                                    <span class="absolute -bottom-1.5 -right-1.5 grid h-7 w-7 place-items-center rounded-full border border-(--border) bg-(--surface) text-(--black) shadow-sm transition group-hover:border-(--btn) group-hover:bg-(--btn) group-hover:text-white">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </span>
                                </a>

                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-(--text-2)">Welcome back</p>
                                    <h1 class="truncate text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
                                        {{ auth()->user()->name ?? 'Jane Doe' }}
                                    </h1>
                                    <a href="{{ route('profile.edit') }}" class="mt-0.5 inline-flex items-center gap-1 text-sm font-semibold text-(--text-2) underline-offset-4 transition hover:text-(--black) hover:underline">
                                        Edit profile
                                    </a>
                                </div>
                            </div>

                            {{-- Focus --}}
                            <div class="mt-5 flex flex-wrap items-center gap-2">
                                <span class="d-label mr-1">Your focus</span>
                                @forelse($userInterests as $interest)
                                    <span class="rounded-full border border-(--border) bg-(--bg) px-3 py-1 text-sm font-medium text-(--text)">
                                        {{ $interest->name }}
                                    </span>
                                @empty
                                    <span class="text-sm text-(--muted)">No interests selected yet</span>
                                @endforelse
                            </div>
                        </div>

                        {{-- Right: Quick Actions --}}
                        <div class="flex flex-wrap items-center gap-2.5 border-t border-(--border) pt-4 lg:shrink-0 lg:border-t-0 lg:pt-0">
                            <a href="{{ route('lobby.create') }}" class="d-btn d-btn-primary flex-1 sm:flex-none">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                New Lobby
                            </a>

                            <a href="{{ route('lobbies.index') }}" class="d-btn d-btn-ghost flex-1 sm:flex-none">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                Explore
                            </a>

                            {{-- NOTIFICATION BUTTON --}}
                            <button id="notifBtn" type="button" title="Notifications" aria-label="Notifications"
                                    class="d-btn d-btn-ghost relative !px-0 w-11 shrink-0 {{ $pendingCount > 0 ? 'bell-wiggle' : '' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                                </svg>
                                @if($pendingCount > 0)
                                    <span id="notifBadge" class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-(--error) px-1 text-[11px] font-bold text-white">
                                        {{ $pendingCount }}
                                    </span>
                                @endif
                            </button>
                        </div>
                    </div>
                </section>

                {{-- STATS (With Icons & Pending Highlight) --}}
                <section class="rise rise-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <a href="{{ route('lobbies.joined') }}" class="d-card group flex items-start justify-between p-5 transition hover:border-(--muted) hover:bg-(--hover) active:scale-[.98]">
                        <div>
                            <span class="d-label block">Joined</span>
                            <span class="mt-1.5 block text-3xl font-extrabold tabular-nums text-(--black)">{{ $joinedLobbies->count() }}</span>
                            <span class="mt-0.5 block text-xs text-(--muted)">active lobbies</span>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text-2) transition group-hover:text-(--black)">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                    </a>

                    <a href="{{ route('lobbies.owned') }}" class="d-card group flex items-start justify-between p-5 transition hover:border-(--muted) hover:bg-(--hover) active:scale-[.98]">
                        <div>
                            <span class="d-label block">Owned</span>
                            <span class="mt-1.5 block text-3xl font-extrabold tabular-nums text-(--black)">{{ $myOwnedLobbies->count() }}</span>
                            <span class="mt-0.5 block text-xs text-(--muted)">created lobbies</span>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text-2) transition group-hover:text-(--black)">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </span>
                    </a>

                    <button type="button" onclick="document.getElementById('notifBtn').click()"
                            class="d-card group flex items-start justify-between p-5 text-left transition active:scale-[.98] {{ $pendingCount > 0 ? '!border-(--warning) !bg-(--warning-bg)/40 hover:!bg-(--warning-bg)/70' : 'hover:border-(--muted) hover:bg-(--hover)' }}">
                        <div>
                            <span class="d-label block">Pending requests</span>
                            <span class="mt-1.5 block text-3xl font-extrabold tabular-nums {{ $pendingCount > 0 ? 'text-(--warning)' : 'text-(--black)' }}">{{ $pendingCount }}</span>
                            <span class="mt-0.5 block text-xs {{ $pendingCount > 0 ? 'font-semibold text-(--warning)' : 'text-(--muted)' }}">
                                {{ $pendingCount > 0 ? 'tap to review now' : 'all caught up' }}
                            </span>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border {{ $pendingCount > 0 ? 'border-(--warning)/30 bg-(--warning-bg) text-(--warning)' : 'border-(--border) bg-(--bg) text-(--text-2) group-hover:text-(--black)' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </button>
                </section>

                {{-- RECOMMENDED FOR YOUR FOCUS (KNN + JACCARD SIMILARITY) --}}
                <section class="rise rise-3 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-lg font-bold tracking-tight text-(--black)">Recommended for Your Focus</h2>
                            <span style="background: var(--bg); border: 1px solid var(--border); color: var(--text-2);"
                                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold tracking-wide">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                KNN • Jaccard Match
                            </span>
                        </div>

                        <a href="{{ route('lobbies.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                            Explore all
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                        </a>
                    </div>

                    @if($focusRecommendations->count() > 0)
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($focusRecommendations as $recLobby)
                                @php
                                    $joinRoute = \Illuminate\Support\Facades\Route::has('lobbies.join')
                                        ? route('lobbies.join', $recLobby->id)
                                        : (\Illuminate\Support\Facades\Route::has('lobby.join')
                                            ? route('lobby.join', $recLobby->id)
                                            : null);

                                    $detailPayload = [
                                        'id' => $recLobby->id,
                                        'name' => $recLobby->name,
                                        'host' => $recLobby->owner->name ?? 'Member',
                                        'members_count' => $recLobby->members ? $recLobby->members->count() : 0,
                                        'goal' => $recLobby->project_goal ?? 'Team collaboration',
                                        'description' => $recLobby->description ?? 'Tidak ada deskripsi tambahan untuk lobby ini.',
                                        'match_percent' => $recLobby->computed_match_percent,
                                        'jaccard_score' => number_format($recLobby->computed_jaccard, 2),
                                        'matched_count' => count($recLobby->computed_matched_ids),
                                        'union_count' => $recLobby->computed_union_count,
                                        'is_pending' => $recLobby->computed_is_pending,
                                        'join_url' => $joinRoute,
                                        'tags' => ($recLobby->interests ?? collect())->map(fn($t) => [
                                            'name' => $t->name,
                                            'matched' => in_array((int) $t->id, $recLobby->computed_matched_ids, true),
                                        ])->values()->all(),
                                    ];
                                @endphp

                                <div class="workspace-card d-card flex flex-col justify-between p-5">
                                    <div>
                                        {{-- Top Header + Jaccard Match Score --}}
                                        <div class="flex items-start justify-between gap-2.5">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-(--border) bg-(--bg) text-xs font-extrabold uppercase text-(--black)">
                                                    {{ substr($recLobby->name, 0, 2) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <h3 class="truncate text-base font-bold text-(--black)">{{ $recLobby->name }}</h3>
                                                    <p class="truncate text-xs text-(--muted)">
                                                        Host: <strong class="font-semibold text-(--text-2)">{{ $recLobby->owner->name ?? 'Member' }}</strong> • {{ $recLobby->members ? $recLobby->members->count() : 0 }} members
                                                    </p>
                                                </div>
                                            </div>

                                            <span style="background: var(--btn, #18181b); color: #fff;"
                                                  title="Jaccard Similarity: {{ count($recLobby->computed_matched_ids) }}/{{ $recLobby->computed_union_count }} ({{ number_format($recLobby->computed_jaccard, 2) }})"
                                                  class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold tabular-nums">
                                                {{ $recLobby->computed_match_percent }}% Match
                                            </span>
                                        </div>

                                        {{-- Goal --}}
                                        <p class="mt-3 line-clamp-2 text-sm text-(--text-2)">
                                            Goal: <span class="font-medium text-(--text)">{{ $recLobby->project_goal ?? 'Team collaboration' }}</span>
                                        </p>

                                        {{-- Matched Focus Tags --}}
                                        @if($recLobby->interests && $recLobby->interests->count() > 0)
                                            <div class="mt-3.5 flex flex-wrap gap-1.5">
                                                @foreach($recLobby->interests->take(4) as $tag)
                                                    @php
                                                        $isMatchedTag = in_array((int) $tag->id, $recLobby->computed_matched_ids ?? [], true);
                                                    @endphp
                                                    <span style="{{ $isMatchedTag ? 'background: var(--surface, #fff); border-color: var(--btn, #18181b); color: var(--black, #18181b);' : 'background: var(--bg, #f8fafc); border-color: var(--border, #e5e7eb); color: var(--text-2, #6b7280);' }}"
                                                          class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">
                                                        @if($isMatchedTag)
                                                            <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                        @endif
                                                        {{ $tag->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Bottom Action --}}
                                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-(--border) pt-3.5">
                                        @if($recLobby->computed_is_pending)
                                            <button type="button" disabled
                                                    style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;"
                                                    class="d-btn d-btn-sm flex-1 cursor-not-allowed font-bold">
                                                ✓ Request Pending
                                            </button>
                                        @elseif($joinRoute)
                                            <form action="{{ $joinRoute }}" method="POST" class="flex-1"
                                                  onsubmit="const b = this.querySelector('button'); b.disabled = true; b.textContent = 'Sending...';">
                                                @csrf
                                                <button type="submit" style="background: var(--btn, #18181b); color: #fff;" class="d-btn d-btn-sm w-full hover:opacity-90">
                                                    Request Join
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('lobbies.index') }}" style="background: var(--btn, #18181b); color: #fff;" class="d-btn d-btn-sm flex-1 hover:opacity-90">
                                                Join via Explore
                                            </a>
                                        @endif

                                        <button type="button"
                                                onclick='openLobbyDetailModal(@json($detailPayload))'
                                                class="d-btn d-btn-ghost d-btn-sm shrink-0">
                                            Details
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="d-card flex flex-col items-center justify-between gap-4 border-dashed p-5 text-center sm:flex-row sm:text-left">
                            <div>
                                <p class="text-sm font-bold text-(--black)">Belum ada rekomendasi lobby baru yang cocok dengan fokusmu</p>
                                <p class="mt-0.5 text-xs text-(--text-2)">
                                    @if(count($userInterestIds) === 0)
                                        Pilih minat/fokus terlebih dahulu di profil agar sistem KNN & Jaccard Similarity dapat mencocokkan tim untukmu.
                                    @else
                                        Semua lobby terbuka dengan minat yang sama sudah kamu ikuti, atau cek seluruh daftar lobby di halaman Explore.
                                    @endif
                                </p>
                            </div>
                            <a href="{{ count($userInterestIds) === 0 ? route('profile.edit') : route('lobbies.index') }}" class="d-btn d-btn-ghost d-btn-sm shrink-0">
                                {{ count($userInterestIds) === 0 ? 'Set Focus →' : 'Browse Explore →' }}
                            </a>
                        </div>
                    @endif
                </section>

                {{-- YOUR OWNED LOBBIES (QUICK MANAGEMENT) --}}
                @if($myOwnedLobbies->count() > 0)
                    <section class="rise rise-3 space-y-3.5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-lg font-bold tracking-tight text-(--black)">Your Lobbies</h2>
                                <span style="background: var(--btn, #18181b); color: #fff;" class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums">
                                    {{ $myOwnedLobbies->count() }}
                                </span>
                            </div>

                            <a href="{{ route('lobbies.owned') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                                Manage all
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                            @foreach($myOwnedLobbies as $ownedLobby)
                                @php
                                    $lobbyPending = isset($ownedLobbiesWithRequests)
                                        ? ($ownedLobbiesWithRequests->firstWhere('id', $ownedLobby->id)?->members->count() ?? 0)
                                        : 0;

                                    $manageUrl = \Illuminate\Support\Facades\Route::has('lobbies.edit')
                                        ? route('lobbies.edit', $ownedLobby->id)
                                        : (\Illuminate\Support\Facades\Route::has('lobby.edit')
                                            ? route('lobby.edit', $ownedLobby->id)
                                            : route('lobbies.owned'));
                                @endphp

                                <div class="workspace-card d-card flex flex-col justify-between gap-4 p-5">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div style="background: var(--btn, #18181b); color: #fff;" class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl text-xs font-bold uppercase">
                                                    {{ substr($ownedLobby->name, 0, 2) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2">
                                                        <h3 class="truncate text-base font-bold text-(--black)">{{ $ownedLobby->name }}</h3>
                                                        <span class="shrink-0 rounded-md border border-(--border) bg-(--bg) px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-(--text-2)">
                                                            Owner
                                                        </span>
                                                    </div>
                                                    <p class="mt-0.5 text-xs text-(--muted)">
                                                        {{ $ownedLobby->members->count() }} members • Goal: <span class="text-(--text-2)">{{ $ownedLobby->project_goal ?? 'Team project' }}</span>
                                                    </p>
                                                </div>
                                            </div>

                                            @if($lobbyPending > 0)
                                                <button type="button" onclick="document.getElementById('notifBtn').click()"
                                                        style="background: #fef3c7; color: #b45309;"
                                                        class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold transition hover:opacity-80">
                                                    {{ $lobbyPending }} request
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Quick Owner Controls --}}
                                    <div class="flex flex-wrap items-center gap-2 border-t border-(--border) pt-3.5">
                                        <a href="{{ route('chat.index', $ownedLobby->id) }}" class="d-btn d-btn-primary d-btn-sm flex-1 sm:flex-none">
                                            Open Chat
                                        </a>

                                        @if(\Illuminate\Support\Facades\Route::has('lobbies.channels.create'))
                                            <a href="{{ route('lobbies.channels.create', $ownedLobby->id) }}" class="d-btn d-btn-ghost d-btn-sm flex-1 sm:flex-none">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                                Channel
                                            </a>
                                        @endif

                                        <a href="{{ $manageUrl }}" class="d-btn d-btn-ghost d-btn-sm flex-1 sm:flex-none">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            Manage
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- ACTIVE WORKSPACES QUICK ACCESS --}}
                <section class="rise rise-4 space-y-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-lg font-bold tracking-tight text-(--black)">Active Workspaces</h2>
                            <span style="background: var(--bg); border: 1px solid var(--border); color: var(--black);" class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums">
                                {{ $joinedLobbies->count() }}
                            </span>
                        </div>

                        @if($joinedLobbies->count() > 0)
                            <a href="{{ route('lobbies.joined') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                                View all
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </a>
                        @endif
                    </div>

                    @if($joinedLobbies->count() > 0)
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($joinedLobbies->take(6) as $lobby)
                                <div class="workspace-card d-card flex flex-col justify-between p-5">
                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-(--border) bg-(--bg) text-xs font-bold uppercase text-(--black)">
                                                    {{ substr($lobby->name, 0, 2) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <h3 class="truncate text-base font-bold text-(--black)">{{ $lobby->name }}</h3>
                                                    <p class="text-xs text-(--muted)">{{ $lobby->members->count() }} members active</p>
                                                </div>
                                            </div>
                                            <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500" title="Active"></span>
                                        </div>

                                        <p class="mt-3 line-clamp-2 text-sm text-(--text-2)">
                                            Goal: <span class="font-medium text-(--text)">{{ $lobby->project_goal ?? 'Team collaboration' }}</span>
                                        </p>
                                    </div>

                                    <div class="mt-4 flex items-center justify-between border-t border-(--border) pt-3.5">
                                        <span class="truncate text-xs text-(--muted)">
                                            Host: <strong class="font-semibold text-(--text-2)">{{ $lobby->owner->name ?? 'Member' }}</strong>
                                        </span>
                                        <a href="{{ route('chat.index', $lobby->id) }}" class="d-btn d-btn-primary d-btn-sm shrink-0">
                                            Open Chat →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="d-card flex flex-col items-center justify-between gap-4 border-dashed p-6 text-center sm:flex-row sm:text-left">
                            <div>
                                <p class="text-base font-bold text-(--black)">No active workspaces yet</p>
                                <p class="mt-0.5 text-sm text-(--text-2)">Create your own lobby or explore open teams to start collaborating.</p>
                            </div>
                            <a href="{{ route('lobbies.index') }}" class="d-btn d-btn-primary shrink-0">
                                Explore Lobbies
                            </a>
                        </div>
                    @endif
                </section>

            </div>

            {{-- ============================================================
                 PAGE 2 — CHATS (ENHANCED)
                 ============================================================ --}}
            <div id="panel-chats" class="pager-panel space-y-5" role="tabpanel" aria-labelledby="tab-chats">

                {{-- Chats Header + Search & Filter Bar --}}
                <section class="d-card p-5 sm:p-6">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div class="flex items-start gap-3.5">
                            <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-(--border) bg-(--bg) text-(--black)">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3-3h11a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3v13z" />
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <h2 class="text-2xl font-extrabold tracking-tight text-(--black)">Team Chats</h2>
                                    <span style="background: var(--bg); border: 1px solid var(--border); color: var(--black);"
                                          class="inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-bold tabular-nums">
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                        {{ $allChatLobbies->count() }} Active
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-(--text-2)">
                                    Jump directly into active channels and collaborate with your teammates.
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('lobbies.index') }}" class="d-btn d-btn-ghost d-btn-sm shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Find More Teams
                        </a>
                    </div>

                    @if($allChatLobbies->count() > 0)
                        <div class="mt-5 flex flex-col gap-3 border-t border-(--border) pt-4 sm:flex-row sm:items-center sm:justify-between">
                            {{-- Search Box --}}
                            <div class="relative flex-1 sm:max-w-md">
                                <svg style="left: 14px;" class="pointer-events-none absolute top-1/2 h-4 w-4 -translate-y-1/2 text-(--muted)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                                <input type="search" id="chat-search" placeholder="Search rooms by name or project goal..." autocomplete="off"
                                       style="padding-left: 42px; padding-right: 16px;"
                                       class="block min-h-11 w-full rounded-xl border border-(--border) bg-(--bg) text-sm text-(--text) outline-none transition placeholder:text-(--muted) focus:border-(--btn) focus:bg-(--surface) focus:ring-4 focus:ring-(--selected)">
                            </div>

                            {{-- Role Filter Pills --}}
                            <div class="flex flex-wrap items-center gap-2" id="chat-filters">
                                <button type="button" class="chat-filter-btn active" data-filter="all">
                                    All Rooms ({{ $allChatLobbies->count() }})
                                </button>
                                <button type="button" class="chat-filter-btn" data-filter="owner">
                                    Hosted by Me ({{ $myOwnedLobbies->count() }})
                                </button>
                                <button type="button" class="chat-filter-btn" data-filter="member">
                                    Joined
                                </button>
                            </div>
                        </div>
                    @endif
                </section>

                @if($allChatLobbies->count())
                    <div id="chat-list" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach($allChatLobbies as $lobby)
                            @php
                                $lobbyCreatorId = $lobby->owner_id ?? $lobby->user_id ?? null;
                                $isOwner = in_array((int) $lobby->id, $ownedIds, true) || ((int) auth()->id() === (int) $lobbyCreatorId);
                            @endphp
                            <div data-chat-search="{{ strtolower($lobby->name . ' ' . ($lobby->project_goal ?? '') . ' ' . ($lobby->owner->name ?? auth()->user()->name)) }}"
                                 data-chat-role="{{ $isOwner ? 'owner' : 'member' }}"
                                 class="chat-card flex flex-col justify-between p-5">

                                {{-- Top Row: Avatar + Title + Role Badge --}}
                                <div>
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3.5">
                                            <div class="relative grid h-12 w-12 shrink-0 place-items-center rounded-2xl text-sm font-extrabold uppercase {{ $isOwner ? 'chat-avatar-owner' : 'chat-avatar' }}">
                                                {{ substr($lobby->name, 0, 2) }}
                                                <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-(--surface) bg-emerald-500" title="Online"></span>
                                            </div>

                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <h3 class="truncate text-base font-extrabold text-(--black)">{{ $lobby->name }}</h3>
                                                </div>
                                                <p class="mt-0.5 flex items-center gap-2 text-xs text-(--muted)">
                                                    <span>{{ $lobby->members ? $lobby->members->count() : 1 }} members</span>
                                                    <span>•</span>
                                                    <span class="truncate">Host: <strong class="font-semibold text-(--text-2)">{{ $isOwner ? 'You' : ($lobby->owner->name ?? 'Member') }}</strong></span>
                                                </p>
                                            </div>
                                        </div>

                                        <span style="background: var(--bg); border: 1px solid var(--border);"
                                              class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider {{ $isOwner ? 'text-(--black)' : 'text-(--text-2)' }}">
                                            {{ $isOwner ? 'Host' : 'Member' }}
                                        </span>
                                    </div>

                                    {{-- Project Goal Box --}}
                                    <div style="background: var(--bg); border: 1px solid var(--border);" class="mt-4 rounded-xl px-3.5 py-2.5">
                                        <p class="line-clamp-1 text-xs text-(--text-2)">
                                            <span class="font-bold uppercase tracking-wider text-(--muted)">Goal:</span>
                                            <span class="ml-1 font-medium text-(--text)">{{ $lobby->project_goal ?? 'Team collaboration & discussion' }}</span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Bottom Action Bar --}}
                                <div class="mt-4 flex items-center justify-between gap-2 border-t border-(--border) pt-3.5">
                                    @if($isOwner && \Illuminate\Support\Facades\Route::has('lobbies.channels.create'))
                                        <a href="{{ route('lobbies.channels.create', $lobby->id) }}" class="d-btn d-btn-ghost d-btn-sm">
                                            + Channel
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-(--muted)">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Ready to chat
                                        </span>
                                    @endif

                                    <a href="{{ route('chat.index', $lobby->id) }}"
                                       style="background: var(--btn, #18181b); color: #fff;"
                                       class="d-btn d-btn-sm ml-auto shrink-0 shadow-xs hover:opacity-90">
                                        <span>Open Chat</span>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="chat-empty" class="hidden rounded-2xl border border-dashed border-(--border) bg-(--surface) py-12 text-center">
                        <p class="text-sm font-bold text-(--black)">No matching chat rooms</p>
                        <p class="mt-1 text-xs text-(--muted)">Try clearing your search or switching the filter above.</p>
                    </div>

                    {{-- Bottom Explore Prompt --}}
                    <div class="d-card flex flex-col items-center justify-between gap-3 border-dashed p-5 text-center sm:flex-row sm:text-left">
                        <div>
                            <p class="text-sm font-bold text-(--black)">Want to collaborate on more projects?</p>
                            <p class="text-xs text-(--text-2)">Explore other open lobbies matched with your focus areas.</p>
                        </div>
                        <a href="{{ route('lobbies.index') }}" class="d-btn d-btn-ghost d-btn-sm shrink-0">
                            Explore Lobbies →
                        </a>
                    </div>
                @else
                    <div class="d-card flex flex-col items-center gap-4 border-dashed px-6 py-12 text-center">
                        <div class="grid h-14 w-14 place-items-center rounded-2xl bg-(--bg) text-(--muted)">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3-3h11a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3v13z" /></svg>
                        </div>
                        <div>
                            <p class="text-base font-bold text-(--black)">No active channels found.</p>
                            <p class="mt-1 text-sm text-(--text-2)">Join a lobby and its chat will show up here.</p>
                        </div>
                        <a href="{{ route('lobbies.index') }}" class="d-btn d-btn-primary">Explore lobbies</a>
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- ===================== LOBBY DETAIL MODAL (For Recommended Lobbies) ===================== --}}
    <div id="lobbyDetailModal" class="hidden fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4">
        <div id="lobbyDetailBackdrop" class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>

        <div style="background-color: var(--surface, #ffffff);"
             class="modal-panel relative flex max-h-[88vh] w-full flex-col overflow-hidden rounded-t-3xl border border-(--border) shadow-2xl sm:max-w-lg sm:rounded-3xl">
            <div class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-gray-300 sm:hidden"></div>

            <div class="flex items-start justify-between gap-3 border-b border-(--border) px-5 py-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 id="ldmTitle" class="truncate text-lg font-extrabold text-(--black)">Lobby Detail</h3>
                        <span id="ldmMatchBadge" style="background: var(--btn, #18181b); color: #fff;" class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums">
                            0% Match
                        </span>
                    </div>
                    <p id="ldmSubtitle" class="mt-0.5 text-xs text-(--muted)">Host • Members</p>
                </div>
                <button id="lobbyDetailClose" type="button" aria-label="Close"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-(--text-2) transition hover:bg-(--hover) hover:text-(--text)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto p-5">
                <div style="background-color: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);" class="rounded-2xl p-4">
                    <span class="d-label block">Project Goal</span>
                    <p id="ldmGoal" class="mt-1 text-sm font-semibold text-(--black)">-</p>
                </div>

                <div>
                    <span class="d-label block">Description</span>
                    <p id="ldmDesc" class="mt-1.5 text-sm leading-relaxed text-(--text-2)">-</p>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <span class="d-label block">Focus & Interests</span>
                        <span id="ldmJaccardFormula" class="text-xs font-medium text-(--muted)"></span>
                    </div>
                    <div id="ldmTags" class="mt-2 flex flex-wrap gap-1.5"></div>
                </div>
            </div>

            <div style="background-color: var(--bg, #f8fafc);" class="flex items-center justify-end gap-2.5 border-t border-(--border) px-5 py-4">
                <button type="button" onclick="closeLobbyDetailModal()" class="d-btn d-btn-ghost d-btn-sm">
                    Close
                </button>
                <div id="ldmActionWrap" class="flex-1 sm:flex-initial"></div>
            </div>
        </div>
    </div>

    {{-- ===================== NOTIFICATIONS MODAL (ENHANCED & SOLID SURFACE) ===================== --}}
    <div id="notifModal" class="hidden fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4">
        <div id="notifBackdrop" class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>

        <div style="background-color: var(--surface, #ffffff);"
             class="modal-panel relative flex max-h-[88vh] w-full flex-col overflow-hidden rounded-t-3xl border border-(--border, #e5e7eb) shadow-2xl sm:max-w-lg sm:rounded-3xl">
            <div class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-gray-300 sm:hidden"></div>

            {{-- Modal Header --}}
            <div class="flex items-center justify-between gap-3 border-b border-(--border, #e5e7eb) px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div style="background-color: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                         class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-(--black, #18181b)">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-extrabold text-(--black, #18181b)">Incoming Requests</h3>
                            @if($pendingCount > 0)
                                <span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;"
                                      class="rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums">
                                    {{ $pendingCount }} Pending
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-(--muted, #6b7280)">Review applicants before adding them to your lobby</p>
                    </div>
                </div>

                <button id="notifClose" type="button" aria-label="Close"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-(--text-2, #6b7280) transition hover:bg-(--hover, #f4f4f5) hover:text-(--black, #18181b)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="space-y-3.5 overflow-y-auto p-4 sm:p-6">
                @if($pendingCount > 0)
                    @foreach($ownedLobbiesWithRequests as $lobby)
                        @php
                            $lobbyInterestIds = ($lobby->interests ?? collect())
                                ->pluck('id')
                                ->map(fn($id) => (int) $id)
                                ->unique()
                                ->values()
                                ->all();
                        @endphp

                        @foreach($lobby->members as $applicant)
                            @php
                                $appAvatarPath = $applicant->profile?->avatar_path ?? null;
                                $appAvatarUrl = $appAvatarPath
                                    ? (\Illuminate\Support\Str::startsWith($appAvatarPath, ['http://', 'https://']) ? $appAvatarPath : asset('storage/' . ltrim($appAvatarPath, '/')))
                                    : null;
                                $appInitials = strtoupper(substr($applicant->name ?? 'U', 0, 2));

                                $appInterests = $applicant->interests ?? collect();
                                $appInterestIds = $appInterests->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();
                                $matchedAppIds = array_values(array_intersect($appInterestIds, $lobbyInterestIds));
                                $unionAppIds = array_values(array_unique(array_merge($appInterestIds, $lobbyInterestIds)));
                                $appMatchPct = count($unionAppIds) > 0
                                    ? (int) round((count($matchedAppIds) / count($unionAppIds)) * 100)
                                    : null;

                                $requestedAgo = !empty($applicant->pivot?->created_at)
                                    ? \Carbon\Carbon::parse($applicant->pivot->created_at)->diffForHumans()
                                    : 'Waiting for approval';
                            @endphp

                            <div style="background-color: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                                 class="rounded-2xl p-4 transition hover:border-gray-300">

                                {{-- Top Row: Target Lobby Badge + Request Time --}}
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-(--border, #e5e7eb) pb-2.5">
                                    <span style="background-color: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                          class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold text-(--text-2, #4b5563)">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Lobby: <strong class="font-bold text-(--black, #18181b)">{{ $lobby->name }}</strong>
                                    </span>

                                    <span class="text-[11px] font-medium text-(--muted, #6b7280)">
                                        {{ $requestedAgo }}
                                    </span>
                                </div>

                                {{-- Middle Row: Applicant Avatar, Name & Jaccard Match --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div style="background-color: var(--btn, #18181b); color: #ffffff;"
                                             class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-xl text-xs font-extrabold uppercase">
                                            @if($appAvatarUrl)
                                                <img src="{{ $appAvatarUrl }}" alt="{{ $applicant->name }}" class="h-full w-full object-cover"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                                                <span class="hidden">{{ $appInitials }}</span>
                                            @else
                                                <span>{{ $appInitials }}</span>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <h4 class="truncate text-base font-extrabold capitalize text-(--black, #18181b)">
                                                {{ $applicant->name }}
                                            </h4>
                                            <p class="truncate text-xs text-(--muted, #6b7280)">
                                                {{ $applicant->email ?? 'Verified Member' }}
                                            </p>
                                        </div>
                                    </div>

                                    @if($appMatchPct !== null)
                                        <span style="background-color: var(--btn, #18181b); color: #ffffff;"
                                              title="Jaccard Similarity dengan fokus lobby"
                                              class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold tabular-nums">
                                            {{ $appMatchPct }}% Match
                                        </span>
                                    @endif
                                </div>

                                {{-- Applicant Focus Tags --}}
                                @if($appInterests->count() > 0)
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach($appInterests->take(5) as $tag)
                                            @php
                                                $isMatched = in_array((int) $tag->id, $matchedAppIds, true);
                                            @endphp
                                            <span style="{{ $isMatched ? 'background-color: #ffffff; border-color: #18181b; color: #18181b;' : 'background-color: #ffffff; border-color: #e5e7eb; color: #6b7280;' }}"
                                                  class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold">
                                                @if($isMatched)
                                                    <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                @endif
                                                {{ $tag->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Optional Applicant Bio --}}
                                @if(!empty($applicant->profile?->bio))
                                    <p style="background-color: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                       class="mt-3 line-clamp-2 rounded-xl px-3 py-2 text-xs leading-relaxed text-(--text-2, #4b5563)">
                                        “{{ $applicant->profile->bio }}”
                                    </p>
                                @endif

                                {{-- Action Buttons --}}
                                <div class="mt-4 flex items-center gap-2.5">
                                    <form action="{{ route('membership.update', ['member' => $applicant->pivot->id, 'status' => 'accepted']) }}"
                                          method="POST" class="flex-1"
                                          onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Approving...';">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" style="background-color: var(--btn, #18181b); color: #ffffff;"
                                                class="d-btn d-btn-sm w-full !min-h-10 shadow-xs hover:opacity-90">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            Approve
                                        </button>
                                    </form>

                                    <form action="{{ route('membership.update', ['member' => $applicant->pivot->id, 'status' => 'rejected']) }}"
                                          method="POST" class="flex-1"
                                          onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Rejecting...';">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" style="background-color: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                                class="d-btn d-btn-sm w-full !min-h-10 text-(--text-2, #4b5563) hover:!border-red-300 hover:!bg-red-50 hover:!text-red-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                @else
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <div style="background-color: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                             class="mb-3 grid h-12 w-12 place-items-center rounded-2xl text-(--muted, #6b7280)">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-(--black, #18181b)">All caught up!</p>
                        <p class="mt-0.5 text-xs text-(--muted, #6b7280)">No pending join requests right now.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>

<script>
const csrfToken = @json(csrf_token());

function openLobbyDetailModal(data) {
    const modal = document.getElementById('lobbyDetailModal');
    if (!modal || !data) return;

    document.getElementById('ldmTitle').textContent = data.name;
    document.getElementById('ldmMatchBadge').textContent = `${data.match_percent}% Match`;
    document.getElementById('ldmSubtitle').textContent = `Host: ${data.host} • ${data.members_count} members active`;
    document.getElementById('ldmGoal').textContent = data.goal;
    document.getElementById('ldmDesc').textContent = data.description;
    document.getElementById('ldmJaccardFormula').textContent = `${data.matched_count}/${data.union_count} matched (J = ${data.jaccard_score})`;

    const tagsEl = document.getElementById('ldmTags');
    tagsEl.innerHTML = '';
    (data.tags || []).forEach(tag => {
        const span = document.createElement('span');
        span.className = 'inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold';
        if (tag.matched) {
            span.style.cssText = 'background: #ffffff; border-color: #18181b; color: #18181b;';
            span.innerHTML = `<svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>${tag.name}`;
        } else {
            span.style.cssText = 'background: #f8fafc; border-color: #e5e7eb; color: #6b7280;';
            span.textContent = tag.name;
        }
        tagsEl.appendChild(span);
    });

    const actionWrap = document.getElementById('ldmActionWrap');
    if (data.is_pending) {
        actionWrap.innerHTML = `<button type="button" disabled style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;" class="d-btn d-btn-sm w-full cursor-not-allowed font-bold">✓ Request Pending</button>`;
    } else if (data.join_url) {
        actionWrap.innerHTML = `
            <form action="${data.join_url}" method="POST" onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Sending...';">
                <input type="hidden" name="_token" value="${csrfToken}">
                <button type="submit" style="background: #18181b; color: #fff;" class="d-btn d-btn-sm w-full hover:opacity-90">
                    Request Join
                </button>
            </form>
        `;
    } else {
        actionWrap.innerHTML = `<a href="{{ route('lobbies.index') }}" style="background: #18181b; color: #fff;" class="d-btn d-btn-sm w-full">Open Explore</a>`;
    }

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeLobbyDetailModal() {
    const modal = document.getElementById('lobbyDetailModal');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('lobbyDetailClose')?.addEventListener('click', closeLobbyDetailModal);
    document.getElementById('lobbyDetailBackdrop')?.addEventListener('click', closeLobbyDetailModal);

    const notifBtn = document.getElementById('notifBtn');
    const notifModal = document.getElementById('notifModal');
    const notifBackdrop = document.getElementById('notifBackdrop');
    const notifClose = document.getElementById('notifClose');

    function openNotifModal() {
        notifModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function closeNotifModal() {
        notifModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    notifBtn.addEventListener('click', openNotifModal);
    notifClose?.addEventListener('click', closeNotifModal);
    notifBackdrop?.addEventListener('click', closeNotifModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeNotifModal();
            closeLobbyDetailModal();
        }
    });

    // ---- Desktop push permission — asked quietly on first click anywhere, not on the bell ----
    function requestDesktopPermission() {
        if (!('Notification' in window) || Notification.permission !== 'default') return;
        Notification.requestPermission();
    }
    document.addEventListener('click', requestDesktopPermission, { once: true });

    function spawnPushNotification(title, body) {
        if (!('Notification' in window) || Notification.permission !== 'granted' || document.hasFocus()) return;
        const notification = new Notification(title, { body, icon: '/favicon.ico', tag: 'app-notif', renotify: true });
        notification.onclick = function () {
            window.focus();
            this.close();
        };
    }

    // ---- Live badge (lobby requests + unread chat) via SSE ----
    function renderBadge(count) {
        let badge = document.getElementById('notifBadge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.id = 'notifBadge';
                badge.className = 'absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-(--error) px-1 text-[11px] font-bold text-white';
                notifBtn.appendChild(badge);
            }
            badge.textContent = count;
            notifBtn.classList.add('bell-wiggle');
        } else {
            badge?.remove();
            notifBtn.classList.remove('bell-wiggle');
        }
    }

    let lastTotal = {{ $pendingCount }};

    if (typeof EventSource !== 'undefined') {
        const source = new EventSource('{{ route('notifications.stream') }}');
        source.addEventListener('update', (e) => {
            const data = JSON.parse(e.data);
            const total = data.pending + data.unread;
            renderBadge(total);
            if (total > lastTotal) {
                playNotificationSound();
                spawnPushNotification(
                    'New activity',
                    data.unread > 0 ? 'You have new chat messages.' : 'You have a new lobby request.'
                );
            }
            lastTotal = total;
        });
        source.onerror = () => { /* browser retries automatically */ };
    }

    // ================= Two-page slider (Home / Chats) =================
    const viewport = document.getElementById('pager-viewport');
    const track = document.getElementById('pager-track');
    const panels = [document.getElementById('panel-home'), document.getElementById('panel-chats')];
    const tabs = [document.getElementById('tab-home'), document.getElementById('tab-chats')];
    const indicator = document.getElementById('tab-indicator');
    let page = 0;

    const fitHeight = () => { track.style.height = panels[page].offsetHeight + 'px'; };

    const goTo = (i, { scroll = true, updateHash = true } = {}) => {
        page = i;
        track.style.transform = i === 1
            ? 'translateX(calc(-100% - 8px))'
            : 'translateX(0)';
        indicator.style.transform = `translateX(${100 * i}%)`;

        tabs.forEach((tab, idx) => {
            const on = idx === i;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.classList.toggle('text-white', on);
            tab.classList.toggle('text-[var(--text-2)]', !on);
        });
        panels.forEach((panel, idx) => {
            panel.toggleAttribute('inert', idx !== i);
            panel.setAttribute('aria-hidden', idx !== i ? 'true' : 'false');
        });

        fitHeight();
        if (scroll && window.scrollY > 0) window.scrollTo({ top: 0, behavior: 'smooth' });
        if (updateHash) {
            try { history.replaceState(null, '', i === 1 ? '#chats' : location.pathname + location.search); } catch (e) {}
        }
    };

    tabs[0].addEventListener('click', () => goTo(0));
    tabs[1].addEventListener('click', () => goTo(1));

    // Keep height in sync when content changes
    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(fitHeight);
        panels.forEach(p => ro.observe(p));
    }
    window.addEventListener('resize', fitHeight);

    // Swipe between pages (ignored on sliders, inputs and the interest chips row)
    let sx = 0, sy = 0, swipeOK = false;
    viewport.addEventListener('touchstart', (e) => {
        const t = e.touches[0];
        sx = t.clientX; sy = t.clientY;
        swipeOK = !e.target.closest('.no-scrollbar, input, textarea, select');
    }, { passive: true });
    viewport.addEventListener('touchend', (e) => {
        if (!swipeOK) return;
        const t = e.changedTouches[0];
        const dx = t.clientX - sx, dy = t.clientY - sy;
        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            if (dx < 0 && page === 0) goTo(1);
            else if (dx > 0 && page === 1) goTo(0);
        }
    }, { passive: true });

    // Filter & Search Chats
    const chatSearch = document.getElementById('chat-search');
    const filterBtns = document.querySelectorAll('#chat-filters .chat-filter-btn');
    const chatCards = document.querySelectorAll('#chat-list [data-chat-search]');
    const chatEmpty = document.getElementById('chat-empty');
    let currentFilter = 'all';

    function applyChatFilters() {
        const q = (chatSearch?.value || '').toLowerCase().trim();
        let visible = 0;

        chatCards.forEach(card => {
            const matchesQuery = card.dataset.chatSearch.includes(q);
            const matchesRole = currentFilter === 'all' || card.dataset.chatRole === currentFilter;
            const show = matchesQuery && matchesRole;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        chatEmpty?.classList.toggle('hidden', visible > 0);
        fitHeight();
    }

    chatSearch?.addEventListener('input', applyChatFilters);

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentFilter = btn.dataset.filter || 'all';
            applyChatFilters();
        });
    });

    // Initial page (supports /dashboard#chats)
    goTo(location.hash === '#chats' ? 1 : 0, { scroll: false, updateHash: false });
});
</script>

</x-app-layout>