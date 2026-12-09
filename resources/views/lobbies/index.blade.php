<x-app-layout>

<style>
    @keyframes riseIn {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: none; }
    }
    .rise { opacity: 0; animation: riseIn .45s ease forwards; }
    .rise-1 { animation-delay: .04s; }
    .rise-2 { animation-delay: .10s; }
    .rise-3 { animation-delay: .16s; }

    @keyframes sheetIn {
        from { opacity: 0; transform: translateY(20px) scale(.98); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-panel { animation: sheetIn .22s cubic-bezier(.22,.8,.2,1); }

    .p-card {
        background: var(--surface, #ffffff);
        border: 1px solid var(--border, #e5e7eb);
        border-radius: 22px;
    }

    .lobby-card {
        background: var(--surface, #ffffff);
        border: 1px solid var(--border, #e5e7eb);
        border-radius: 22px;
        overflow: hidden;
        transition: transform .2s ease, box-shadow .25s ease, border-color .2s ease;
    }
    .lobby-card:hover {
        transform: translateY(-3px);
        border-color: var(--muted, #a1a1aa);
        box-shadow: 0 18px 34px -22px rgba(24, 24, 27, .24);
    }
    .lobby-card-top {
        border-color: #d4d4d8;
        box-shadow: 0 10px 26px -20px rgba(24, 24, 27, .22);
    }

    .p-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        min-height: 42px; padding: 0 16px; border-radius: 12px;
        font-size: .875rem; font-weight: 600;
        transition: background .15s, transform .1s, color .15s, border-color .15s, opacity .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .p-btn:active { transform: scale(.97); }
    .p-btn-primary { background: var(--btn, #18181b); color: #ffffff; }
    .p-btn-primary:hover { background: var(--black-2, #27272a); }
    .p-btn-ghost { background: var(--surface, #ffffff); color: var(--text, #18181b); border: 1px solid var(--border, #e5e7eb); }
    .p-btn-ghost:hover { background: var(--hover, #f4f4f5); }
    .p-btn-sm { min-height: 36px; padding: 0 13px; font-size: .8125rem; border-radius: 10px; }

    .status-pill {
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: .8125rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        color: var(--text-2, #52525b);
        transition: all .15s ease;
        cursor: pointer;
        white-space: nowrap;
    }
    .status-pill:hover {
        background: var(--surface, #ffffff);
        color: var(--black, #18181b);
    }
    .status-pill.active {
        background: var(--btn, #18181b);
        border-color: var(--btn, #18181b);
        color: #ffffff;
    }

    .tag-filter-pill {
        padding: 5px 12px;
        border-radius: 9999px;
        font-size: .75rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--surface, #ffffff);
        color: var(--text-2, #52525b);
        transition: all .15s ease;
        cursor: pointer;
        white-space: nowrap;
    }
    .tag-filter-pill:hover {
        border-color: var(--muted, #a1a1aa);
        color: var(--black, #18181b);
    }
    .tag-filter-pill.active {
        background: var(--btn, #18181b);
        border-color: var(--btn, #18181b);
        color: #ffffff;
    }

    .no-scrollbar { scrollbar-width: none; }
    .no-scrollbar::-webkit-scrollbar { display: none; }

    @media (prefers-reduced-motion: reduce) {
        .rise, .lobby-card, .modal-panel { animation: none !important; transition: none !important; opacity: 1; }
    }
</style>

@php
    $user = auth()->user();
    $userInterests = $user?->interests ?? collect();
    $userInterestIds = $userInterests->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();

    $ownerCol = class_exists(\App\Models\Lobby::class) && \Illuminate\Support\Facades\Schema::hasColumn('lobbies', 'owner_id')
        ? 'owner_id'
        : 'user_id';

    // Deteksi status keanggotaan user dari pivot table
    $pivotTable = null;
    foreach (['lobby_members', 'lobby_user'] as $tbl) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
            $pivotTable = $tbl;
            break;
        }
    }

    $acceptedIds = [];
    $pendingIds = [];

    if ($pivotTable && $user) {
        $rows = \Illuminate\Support\Facades\DB::table($pivotTable)
            ->where('user_id', $user->id)
            ->get();

        foreach ($rows as $row) {
            $st = strtolower((string) ($row->status ?? 'accepted'));
            if ($st === 'accepted') {
                $acceptedIds[] = (int) $row->lobby_id;
            } elseif ($st === 'pending') {
                $pendingIds[] = (int) $row->lobby_id;
            }
        }
    }

    // Ambil koleksi lobby dari controller (mendukung Paginator maupun Collection)
    $isPaginated = isset($lobbies) && $lobbies instanceof \Illuminate\Pagination\AbstractPaginator;
    $rawCollection = isset($lobbies)
        ? ($isPaginated ? $lobbies->getCollection() : collect($lobbies))
        : (class_exists(\App\Models\Lobby::class)
            ? \App\Models\Lobby::with(['interests', 'members', 'owner'])->latest()->get()
            : collect());

    if ($rawCollection->count() > 0 && method_exists($rawCollection, 'loadMissing')) {
        $rawCollection->loadMissing(['interests', 'members', 'owner']);
    }

    $currentSort = request('sort', 'best_match');
    $currentSearch = request('search', request('q', ''));

    // Hitung skor Jaccard Similarity & status setiap lobby
    $enrichedLobbies = $rawCollection->map(function ($lobby) use ($user, $userInterestIds, $ownerCol, $acceptedIds, $pendingIds) {
        $lobbyInterests = $lobby->interests ?? collect();
        $lobbyInterestIds = $lobbyInterests->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();

        $intersection = array_values(array_intersect($userInterestIds, $lobbyInterestIds));
        $union = array_values(array_unique(array_merge($userInterestIds, $lobbyInterestIds)));

        if (count($union) > 0 && count($userInterestIds) > 0) {
            $jaccard = count($intersection) / count($union);
            $matchPercent = (int) round($jaccard * 100);
        } elseif (isset($lobby->match_percentage)) {
            $matchPercent = (int) round((float) $lobby->match_percentage);
            $jaccard = $matchPercent / 100;
        } elseif (isset($lobby->similarity)) {
            $jaccard = (float) $lobby->similarity;
            $matchPercent = (int) round($jaccard * 100);
        } else {
            $jaccard = 0;
            $matchPercent = 0;
        }

        $creatorId = (int) ($lobby->{$ownerCol} ?? $lobby->owner_id ?? $lobby->user_id ?? 0);
        $isOwner = $user && ($creatorId === (int) $user->id);

        $memberPivot = $user ? $lobby->members?->firstWhere('id', $user->id) : null;
        $pivotStatus = $memberPivot ? strtolower((string) ($memberPivot->pivot->status ?? 'accepted')) : null;

        $isJoined = $isOwner
            || in_array((int) $lobby->id, $acceptedIds, true)
            || ($pivotStatus === 'accepted');

        $isPending = !$isJoined && (
            in_array((int) $lobby->id, $pendingIds, true)
            || ($pivotStatus === 'pending')
        );

        $lobby->ui_jaccard = $jaccard;
        $lobby->ui_match_percent = $matchPercent;
        $lobby->ui_matched_ids = $intersection;
        $lobby->ui_union_count = count($union);
        $lobby->ui_is_owner = $isOwner;
        $lobby->ui_is_joined = $isJoined;
        $lobby->ui_is_pending = $isPending;
        $lobby->ui_status = $isOwner ? 'owner' : ($isJoined ? 'joined' : ($isPending ? 'pending' : 'available'));
        $lobby->ui_members_count = $lobby->members ? $lobby->members->count() : 1;

        return $lobby;
    });

    // Terapkan urutan sesuai pilihan sort
    if ($currentSort === 'name') {
        $enrichedLobbies = $enrichedLobbies->sortBy(fn($l) => strtolower($l->name))->values();
    } elseif ($currentSort === 'members') {
        $enrichedLobbies = $enrichedLobbies->sortByDesc('ui_members_count')->values();
    } elseif ($currentSort === 'newest') {
        $enrichedLobbies = $enrichedLobbies->sortByDesc('created_at')->values();
    } else {
        $enrichedLobbies = $enrichedLobbies
            ->sortByDesc(fn($l) => [$l->ui_match_percent, $l->ui_members_count])
            ->values();
    }

    // Tandai 1 lobby terbuka teratas sebagai "Best Match / Closest"
    $topCandidateId = $enrichedLobbies
        ->first(fn($l) => !$l->ui_is_joined && $l->ui_match_percent > 0)?->id
        ?? $enrichedLobbies->first(fn($l) => $l->ui_match_percent > 0)?->id;

    // Daftar semua tag minat untuk filter cepat
    $allFilterTags = isset($interests) && count($interests) > 0
        ? collect($interests)
        : (class_exists(\App\Models\Interest::class)
            ? \App\Models\Interest::orderBy('name')->get()
            : $enrichedLobbies->pluck('interests')->flatten()->unique('id')->sortBy('name')->values());

    $totalCount = $isPaginated ? $lobbies->total() : $enrichedLobbies->count();
    $highMatchCount = $enrichedLobbies->filter(fn($l) => $l->ui_match_percent >= 50)->count();
    $availableCount = $enrichedLobbies->filter(fn($l) => $l->ui_status === 'available')->count();

    $createLobbyUrl = \Illuminate\Support\Facades\Route::has('lobby.create')
        ? route('lobby.create')
        : (\Illuminate\Support\Facades\Route::has('lobbies.create') ? route('lobbies.create') : '#');
@endphp

<div class="mx-auto w-full max-w-6xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">

    {{-- SESSION TOASTS --}}
    @if(session('success') || session('error'))
        <div class="mb-5 space-y-2">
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

    {{-- ===================== PAGE HEADER ===================== --}}
    <header class="rise rise-1 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full border border-(--border) bg-(--surface) px-3 py-1 text-xs font-semibold text-(--text-2)">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                KNN • Jaccard Similarity Matching
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-(--black) sm:text-4xl">
                Project Lobbies
            </h1>
            <p class="mt-1 text-sm text-(--text-2) sm:text-base">
                Discover, join, or manage collaboration workspaces tailored to your focus.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('dashboard') }}" class="p-btn p-btn-ghost">
                ← Dashboard
            </a>
            <a href="{{ $createLobbyUrl }}" class="p-btn p-btn-primary shadow-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Create New Lobby
            </a>
        </div>
    </header>

    {{-- ===================== TELEMETRY & USER FOCUS STRIP ===================== --}}
    <section class="rise rise-1 mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="p-card flex items-center justify-between px-5 py-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-(--muted)">Open Directory</p>
                <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-(--black)">{{ $totalCount }} <span class="text-xs font-medium text-(--text-2)">workspaces</span></p>
            </div>
            <span style="background: var(--bg); border: 1px solid var(--border);" class="grid h-10 w-10 place-items-center rounded-xl text-(--black)">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </span>
        </div>

        <div class="p-card flex items-center justify-between px-5 py-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-(--muted)">High Focus Match (≥50%)</p>
                <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-(--black)">{{ $highMatchCount }} <span class="text-xs font-medium text-(--text-2)">recommended</span></p>
            </div>
            <span style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669;" class="grid h-10 w-10 place-items-center rounded-xl">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>

        <div class="p-card flex items-center justify-between px-5 py-4">
            <div class="min-w-0 pr-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-(--muted)">Your Active Focus</p>
                @if($userInterests->count() > 0)
                    <p class="mt-1 truncate text-sm font-bold text-(--black)">
                        {{ $userInterests->pluck('name')->join(' • ') }}
                    </p>
                @else
                    <a href="{{ route('profile.edit') }}" class="mt-1 inline-block text-xs font-bold text-amber-600 underline">
                        Set your focus tags →
                    </a>
                @endif
            </div>
            <a href="{{ route('profile.edit') }}" title="Edit Focus"
               style="background: var(--bg); border: 1px solid var(--border);"
               class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-(--text-2) transition hover:text-(--black)">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
            </a>
        </div>
    </section>

    {{-- ===================== UNIFIED COMMAND BAR (SEARCH + FILTER + SORT) ===================== --}}
    <section class="rise rise-2 p-card mt-5 p-4 sm:p-5">
        <form action="{{ route('lobbies.index') }}" method="GET" id="lobbySearchForm" class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <svg style="left: 15px;" class="pointer-events-none absolute top-1/2 h-4 w-4 -translate-y-1/2 text-(--muted)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                </svg>
                <input type="search" id="liveSearchInput" name="search" value="{{ $currentSearch }}"
                       placeholder="Search by lobby name, project goal, host, or interest..."
                       style="padding-left: 42px; padding-right: 16px;"
                       class="block min-h-11 w-full rounded-xl border border-(--border) bg-(--bg) text-sm text-(--text) outline-none transition placeholder:text-(--muted) focus:border-(--btn) focus:bg-(--surface) focus:ring-4 focus:ring-(--selected)">
            </div>

            <div class="flex items-center gap-2">
                <select id="sortSelect" name="sort" aria-label="Sort lobbies"
                        class="min-h-11 rounded-xl border border-(--border) bg-(--bg) px-3.5 text-sm font-semibold text-(--black) outline-none transition focus:border-(--btn) focus:bg-(--surface)">
                    <option value="best_match" {{ $currentSort === 'best_match' ? 'selected' : '' }}>Sort: Best Match (KNN)</option>
                    <option value="members" {{ $currentSort === 'members' ? 'selected' : '' }}>Sort: Most Members</option>
                    <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>Sort: Newest</option>
                    <option value="name" {{ $currentSort === 'name' ? 'selected' : '' }}>Sort: A–Z Name</option>
                </select>

                <button type="submit" class="p-btn p-btn-primary shrink-0">
                    Search
                </button>

                @if($currentSearch !== '')
                    <a href="{{ route('lobbies.index') }}" class="p-btn p-btn-ghost shrink-0" title="Reset Search">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Status Filter Pills + Quick Focus Tag Filter --}}
        <div class="mt-4 flex flex-col gap-3 border-t border-(--border) pt-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2" id="statusFilterGroup">
                <button type="button" class="status-pill active" data-status="all">
                    All ({{ $enrichedLobbies->count() }})
                </button>
                <button type="button" class="status-pill" data-status="available">
                    Open to Join ({{ $availableCount }})
                </button>
                <button type="button" class="status-pill" data-status="high_match">
                    Best Match ≥50% ({{ $highMatchCount }})
                </button>
                <button type="button" class="status-pill" data-status="joined">
                    Joined / Owned
                </button>
            </div>

            @if($allFilterTags->count() > 0)
                <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-1 lg:max-w-md lg:pb-0" id="tagFilterGroup">
                    <span class="mr-1 shrink-0 text-[11px] font-bold uppercase tracking-wider text-(--muted)">Focus:</span>
                    <button type="button" class="tag-filter-pill active" data-tag="all">All</button>
                    @foreach($allFilterTags as $tag)
                        @php $isMyFocus = in_array((int) $tag->id, $userInterestIds, true); @endphp
                        <button type="button" class="tag-filter-pill inline-flex items-center gap-1" data-tag="{{ strtolower($tag->name) }}">
                            @if($isMyFocus)
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            @endif
                            {{ $tag->name }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ===================== SECTION HEADER ===================== --}}
    <div class="rise rise-3 mt-7 mb-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h2 id="sectionHeading" class="text-lg font-extrabold tracking-tight text-(--black)">
                Closest to your focus
            </h2>
            <span id="visibleCounter" style="background: var(--surface); border: 1px solid var(--border);"
                  class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums text-(--text-2)">
                {{ $enrichedLobbies->count() }} shown
            </span>
        </div>

        <span class="text-xs font-medium text-(--muted)">
            Total {{ $totalCount }} lobbies
        </span>
    </div>

    {{-- ===================== LOBBY CARDS GRID ===================== --}}
    @if($enrichedLobbies->count() > 0)
        <div id="lobbiesGrid" class="rise rise-3 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($enrichedLobbies as $idx => $lobby)
                @php
                    $isTopClosest = ($lobby->id === $topCandidateId);
                    $matchPct = $lobby->ui_match_percent;

                    // Soft non-garish header gradient sesuai tingkat kecocokan
                    if ($matchPct >= 80) {
                        $bannerStyle = 'background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);';
                    } elseif ($matchPct >= 40) {
                        $bannerStyle = 'background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%);';
                    } else {
                        $bannerStyle = 'background: linear-gradient(135deg, #f4f4f5 0%, #e4e4e7 100%);';
                    }

                    $joinRoute = \Illuminate\Support\Facades\Route::has('lobbies.join')
                        ? route('lobbies.join', $lobby->id)
                        : (\Illuminate\Support\Facades\Route::has('lobby.join')
                            ? route('lobby.join', $lobby->id)
                            : null);

                    $tagNamesLower = ($lobby->interests ?? collect())->pluck('name')->map(fn($n) => strtolower($n))->values()->all();
                    $searchBlob = strtolower(
                        $lobby->name . ' ' .
                        ($lobby->project_goal ?? '') . ' ' .
                        ($lobby->description ?? '') . ' ' .
                        ($lobby->owner->name ?? '') . ' ' .
                        implode(' ', $tagNamesLower)
                    );

                    $detailPayload = [
                        'id' => $lobby->id,
                        'name' => $lobby->name,
                        'host' => $lobby->owner->name ?? 'Member',
                        'members_count' => $lobby->ui_members_count,
                        'goal' => $lobby->project_goal ?? 'Team collaboration',
                        'description' => $lobby->description ?? 'Tidak ada deskripsi tambahan untuk workspace ini.',
                        'match_percent' => $matchPct,
                        'jaccard_score' => number_format($lobby->ui_jaccard, 2),
                        'matched_count' => count($lobby->ui_matched_ids),
                        'union_count' => $lobby->ui_union_count,
                        'status' => $lobby->ui_status,
                        'join_url' => $joinRoute,
                        'chat_url' => \Illuminate\Support\Facades\Route::has('chat.index') ? route('chat.index', $lobby->id) : '#',
                        'tags' => ($lobby->interests ?? collect())->map(fn($t) => [
                            'name' => $t->name,
                            'matched' => in_array((int) $t->id, $lobby->ui_matched_ids, true),
                        ])->values()->all(),
                    ];
                @endphp

                <article class="lobby-card flex flex-col justify-between {{ $isTopClosest ? 'lobby-card-top' : '' }}"
                         data-search="{{ $searchBlob }}"
                         data-status="{{ $lobby->ui_status }}"
                         data-match="{{ $matchPct }}"
                         data-members="{{ $lobby->ui_members_count }}"
                         data-name="{{ strtolower($lobby->name) }}"
                         data-order="{{ $idx }}"
                         data-tags="{{ implode('|', $tagNamesLower) }}">

                    <div>
                        {{-- Soft Pastel Banner Header with High-Contrast Badges --}}
                        <div style="{{ $bannerStyle }}" class="relative flex items-center justify-between gap-2 px-5 pt-4 pb-8">
                            {{-- Match Score Pill --}}
                            <span style="background: rgba(255, 255, 255, 0.92); color: #18181b; border: 1px solid rgba(24, 24, 27, 0.08);"
                                  title="Jaccard Similarity: {{ count($lobby->ui_matched_ids) }}/{{ $lobby->ui_union_count }} ({{ number_format($lobby->ui_jaccard, 2) }})"
                                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-extrabold tabular-nums shadow-2xs">
                                <span class="h-2 w-2 rounded-full {{ $matchPct >= 70 ? 'bg-emerald-500' : ($matchPct > 0 ? 'bg-sky-500' : 'bg-zinc-400') }}"></span>
                                {{ $matchPct }}% Match
                            </span>

                            {{-- Right Status / Closest Badge --}}
                            <div class="flex items-center gap-1.5">
                                @if($isTopClosest)
                                    <span style="background: #18181b; color: #ffffff;"
                                          class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider shadow-2xs">
                                        <svg class="h-3 w-3 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        Top Match
                                    </span>
                                @endif

                                @if($lobby->ui_is_owner)
                                    <span style="background: #18181b; color: #ffffff;"
                                          class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider">
                                        Owner
                                    </span>
                                @elseif($lobby->ui_is_joined)
                                    <span style="background: rgba(255, 255, 255, 0.92); color: #047857; border: 1px solid #a7f3d0;"
                                          class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Joined
                                    </span>
                                @elseif($lobby->ui_is_pending)
                                    <span style="background: #fef3c7; color: #b45309; border: 1px solid #fcd34d;"
                                          class="rounded-full px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider">
                                        Pending
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Card Main Body --}}
                        <div class="px-5 pb-4">
                            {{-- Floating Monogram Emblem --}}
                            <div class="-mt-6 mb-3 flex items-end justify-between">
                                <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                     class="grid h-12 w-12 place-items-center rounded-2xl text-sm font-extrabold uppercase text-(--black) shadow-sm">
                                    {{ strtoupper(substr($lobby->name, 0, 2)) }}
                                </div>

                                <span class="text-xs font-medium text-(--muted)">
                                    {{ $lobby->ui_members_count }} {{ $lobby->ui_members_count === 1 ? 'member' : 'members' }}
                                </span>
                            </div>

                            {{-- Title & Host --}}
                            <h3 class="truncate text-lg font-extrabold text-(--black)">
                                {{ $lobby->name }}
                            </h3>
                            <p class="mt-0.5 truncate text-xs text-(--muted)">
                                Host: <strong class="font-semibold text-(--text-2)">{{ $lobby->ui_is_owner ? 'You' : ($lobby->owner->name ?? 'Member') }}</strong>
                            </p>

                            {{-- Description --}}
                            <p class="mt-2.5 line-clamp-2 text-sm leading-relaxed text-(--text-2)">
                                {{ $lobby->description ?: 'Collaborating together on a shared project workspace.' }}
                            </p>

                            {{-- Project Goal Box --}}
                            @if(!empty($lobby->project_goal))
                                <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                                     class="mt-3 rounded-xl px-3 py-2">
                                    <p class="line-clamp-1 text-xs text-(--text-2)">
                                        <span class="font-bold uppercase tracking-wider text-(--muted)">Goal:</span>
                                        <span class="ml-1 font-semibold text-(--text)">{{ $lobby->project_goal }}</span>
                                    </p>
                                </div>
                            @endif

                            {{-- Focus / Interest Tags (Matched Highlighted) --}}
                            @if($lobby->interests && $lobby->interests->count() > 0)
                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    @foreach($lobby->interests->take(4) as $tag)
                                        @php
                                            $isMatched = in_array((int) $tag->id, $lobby->ui_matched_ids, true);
                                        @endphp
                                        <span style="{{ $isMatched ? 'background: #ffffff; border-color: #18181b; color: #18181b;' : 'background: var(--bg, #f8fafc); border-color: var(--border, #e5e7eb); color: var(--text-2, #52525b);' }}"
                                              class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold">
                                            @if($isMatched)
                                                <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                    @if($lobby->interests->count() > 4)
                                        <span class="rounded-full border border-(--border) bg-(--bg) px-2 py-0.5 text-[11px] font-semibold text-(--muted)">
                                            +{{ $lobby->interests->count() - 4 }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div style="background: var(--bg, #f8fafc);" class="flex items-center gap-2 border-t border-(--border) px-5 py-3.5">
                        @if($lobby->ui_is_joined)
                            <a href="{{ \Illuminate\Support\Facades\Route::has('chat.index') ? route('chat.index', $lobby->id) : '#' }}"
                               class="p-btn p-btn-primary p-btn-sm flex-1">
                                Open Chat →
                            </a>
                        @elseif($lobby->ui_is_pending)
                            <button type="button" disabled
                                    style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;"
                                    class="p-btn p-btn-sm flex-1 cursor-not-allowed font-bold">
                                ✓ Request Pending
                            </button>
                        @elseif($joinRoute)
                            <form action="{{ $joinRoute }}" method="POST" class="flex-1"
                                  onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Sending...';">
                                @csrf
                                <button type="submit" class="p-btn p-btn-primary p-btn-sm w-full">
                                    Request Join
                                </button>
                            </form>
                        @endif

                        <button type="button"
                                onclick='openLobbyDetailModal(@json($detailPayload))'
                                class="p-btn p-btn-ghost p-btn-sm shrink-0">
                            Details
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Empty Filter State --}}
        <div id="filterEmptyState" class="p-card hidden flex-col items-center justify-center border-dashed px-6 py-14 text-center">
            <p class="text-base font-extrabold text-(--black)">No workspaces match your filter</p>
            <p class="mt-1 text-sm text-(--text-2)">Try clearing the search keyword or switching the status/focus filter above.</p>
            <button type="button" onclick="resetLobbyFilters()" class="p-btn p-btn-primary p-btn-sm mt-4">
                Clear All Filters
            </button>
        </div>

        {{-- Pagination (jika menggunakan paginate) --}}
        @if($isPaginated && $lobbies->hasPages())
            <div class="mt-8">
                {{ $lobbies->withQueryString()->links() }}
            </div>
        @endif
    @else
        <div class="p-card flex flex-col items-center justify-center border-dashed px-6 py-16 text-center">
            <p class="text-lg font-extrabold text-(--black)">No lobbies found</p>
            <p class="mt-1 text-sm text-(--text-2)">Be the first to create a collaboration workspace for your project.</p>
            <a href="{{ $createLobbyUrl }}" class="p-btn p-btn-primary mt-5">
                + Create New Lobby
            </a>
        </div>
    @endif

</div>

{{-- ===================== LOBBY DETAIL MODAL ===================== --}}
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
                <span class="block text-[11px] font-bold uppercase tracking-wider text-(--muted)">Project Goal</span>
                <p id="ldmGoal" class="mt-1 text-sm font-semibold text-(--black)">-</p>
            </div>

            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-(--muted)">Description</span>
                <p id="ldmDesc" class="mt-1.5 text-sm leading-relaxed text-(--text-2)">-</p>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-(--muted)">Focus & Interests</span>
                    <span id="ldmJaccardFormula" class="text-xs font-medium text-(--muted)"></span>
                </div>
                <div id="ldmTags" class="mt-2 flex flex-wrap gap-1.5"></div>
            </div>
        </div>

        <div style="background-color: var(--bg, #f8fafc);" class="flex items-center justify-end gap-2.5 border-t border-(--border) px-5 py-4">
            <button type="button" onclick="closeLobbyDetailModal()" class="p-btn p-btn-ghost p-btn-sm">
                Close
            </button>
            <div id="ldmActionWrap" class="flex-1 sm:flex-initial"></div>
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
    if (data.status === 'joined' || data.status === 'owner') {
        actionWrap.innerHTML = `<a href="${data.chat_url}" style="background: #18181b; color: #fff;" class="p-btn p-btn-sm w-full">Open Chat →</a>`;
    } else if (data.status === 'pending') {
        actionWrap.innerHTML = `<button type="button" disabled style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;" class="p-btn p-btn-sm w-full cursor-not-allowed font-bold">✓ Request Pending</button>`;
    } else if (data.join_url) {
        actionWrap.innerHTML = `
            <form action="${data.join_url}" method="POST" onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Sending...';">
                <input type="hidden" name="_token" value="${csrfToken}">
                <button type="submit" style="background: #18181b; color: #fff;" class="p-btn p-btn-sm w-full hover:opacity-90">
                    Request Join
                </button>
            </form>
        `;
    } else {
        actionWrap.innerHTML = '';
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
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeLobbyDetailModal();
    });

    const searchInput = document.getElementById('liveSearchInput');
    const sortSelect = document.getElementById('sortSelect');
    const statusBtns = document.querySelectorAll('#statusFilterGroup .status-pill');
    const tagBtns = document.querySelectorAll('#tagFilterGroup .tag-filter-pill');
    const grid = document.getElementById('lobbiesGrid');
    const cards = Array.from(document.querySelectorAll('#lobbiesGrid .lobby-card'));
    const emptyState = document.getElementById('filterEmptyState');
    const visibleCounter = document.getElementById('visibleCounter');
    const sectionHeading = document.getElementById('sectionHeading');

    let activeStatus = 'all';
    let activeTag = 'all';

    function updateCards() {
        if (!grid) return;
        const q = (searchInput?.value || '').toLowerCase().trim();
        const sortBy = sortSelect?.value || 'best_match';

        // Sort DOM cards smoothly
        const sorted = [...cards].sort((a, b) => {
            if (sortBy === 'name') {
                return a.dataset.name.localeCompare(b.dataset.name);
            }
            if (sortBy === 'members') {
                return Number(b.dataset.members) - Number(a.dataset.members);
            }
            if (sortBy === 'newest') {
                return Number(a.dataset.order) - Number(b.dataset.order);
            }
            return Number(b.dataset.match) - Number(a.dataset.match);
        });

        sorted.forEach(card => grid.appendChild(card));

        let shown = 0;
        sorted.forEach(card => {
            const matchesQuery = !q || card.dataset.search.includes(q);
            const cardStatus = card.dataset.status;
            const matchScore = Number(card.dataset.match);
            const cardTags = card.dataset.tags ? card.dataset.tags.split('|') : [];

            let matchesStatus = true;
            if (activeStatus === 'available') {
                matchesStatus = cardStatus === 'available';
            } else if (activeStatus === 'high_match') {
                matchesStatus = matchScore >= 50;
            } else if (activeStatus === 'joined') {
                matchesStatus = cardStatus === 'joined' || cardStatus === 'owner';
            }

            const matchesTag = activeTag === 'all' || cardTags.includes(activeTag);

            const isVisible = matchesQuery && matchesStatus && matchesTag;
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) shown++;
        });

        if (visibleCounter) visibleCounter.textContent = `${shown} shown`;
        if (emptyState) {
            emptyState.classList.toggle('hidden', shown > 0);
            emptyState.classList.toggle('flex', shown === 0);
        }
        if (sectionHeading) {
            const titles = {
                best_match: 'Closest to your focus',
                members: 'Most active communities',
                newest: 'Recently created lobbies',
                name: 'All workspaces (A–Z)',
            };
            sectionHeading.textContent = titles[sortBy] || 'Closest to your focus';
        }
    }

    window.resetLobbyFilters = function () {
        if (searchInput) searchInput.value = '';
        activeStatus = 'all';
        activeTag = 'all';
        statusBtns.forEach(b => b.classList.toggle('active', b.dataset.status === 'all'));
        tagBtns.forEach(b => b.classList.toggle('active', b.dataset.tag === 'all'));
        updateCards();
    };

    searchInput?.addEventListener('input', updateCards);
    sortSelect?.addEventListener('change', updateCards);

    statusBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            statusBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeStatus = btn.dataset.status || 'all';
            updateCards();
        });
    });

    tagBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tagBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeTag = btn.dataset.tag || 'all';
            updateCards();
        });
    });
});
</script>

</x-app-layout>