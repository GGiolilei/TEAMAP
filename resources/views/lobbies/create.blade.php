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

    /* Explicit Full-Width Responsive Grid (Independent of Tailwind build) */
    .studio-wrap {
        width: 100%;
        max-width: 72rem;
        margin: 0 auto;
        padding: 1.5rem 1rem 4rem;
    }
    @media (min-width: 640px) {
        .studio-wrap { padding: 1.5rem 1.5rem 4rem; }
    }
    @media (min-width: 1024px) {
        .studio-wrap { padding: 2rem 2rem 4rem; }
    }

    .studio-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
        width: 100%;
        margin-top: 1.75rem;
    }
    @media (min-width: 1024px) {
        .studio-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        }
        .studio-sticky {
            position: sticky;
            top: 6rem;
        }
    }

    .studio-row-2 {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
        width: 100%;
    }
    @media (min-width: 640px) {
        .studio-row-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .c-card {
        width: 100%;
        background: var(--surface, #ffffff);
        border: 1px solid var(--border, #e5e7eb);
        border-radius: 22px;
    }

    .c-label {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--text-2, #52525b);
    }

    .c-input {
        width: 100%;
        min-height: 46px;
        padding: 10px 14px;
        border-radius: 13px;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        font-size: .875rem;
        color: var(--text, #18181b);
        outline: none;
        transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
    }
    .c-input::placeholder { color: var(--muted, #9ca3af); }
    .c-input:focus {
        border-color: var(--btn, #18181b);
        background: var(--surface, #ffffff);
        box-shadow: 0 0 0 4px rgba(24, 24, 27, 0.06);
    }

    .c-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 46px;
        padding: 0 20px;
        border-radius: 13px;
        font-size: .875rem;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s, transform .1s, opacity .15s, border-color .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .c-btn:active { transform: scale(.98); }
    .c-btn-primary { background: var(--btn, #18181b); color: #ffffff; }
    .c-btn-primary:hover { background: var(--black-2, #27272a); }
    .c-btn-ghost {
        background: var(--surface, #ffffff);
        color: var(--text, #18181b);
        border: 1px solid var(--border, #e5e7eb);
    }
    .c-btn-ghost:hover { background: var(--hover, #f4f4f5); }

    .role-chip {
        padding: 5px 11px;
        border-radius: 9999px;
        font-size: .75rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        color: var(--text-2, #52525b);
        transition: all .15s ease;
        cursor: pointer;
    }
    .role-chip:hover {
        border-color: var(--muted, #a1a1aa);
        color: var(--black, #18181b);
    }
    .role-chip.active {
        background: var(--btn, #18181b);
        border-color: var(--btn, #18181b);
        color: #ffffff;
    }

    .interest-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 9999px;
        font-size: .8125rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        color: var(--text-2, #52525b);
        transition: all .15s ease;
        cursor: pointer;
        user-select: none;
    }
    .interest-pill:hover {
        border-color: var(--muted, #a1a1aa);
        background: var(--surface, #ffffff);
        color: var(--black, #18181b);
    }
    .interest-pill.selected {
        background: var(--btn, #18181b);
        border-color: var(--btn, #18181b);
        color: #ffffff;
        box-shadow: 0 6px 14px -8px rgba(24, 24, 27, .45);
    }

    @media (prefers-reduced-motion: reduce) {
        .rise { animation: none !important; opacity: 1; }
    }
</style>

@php
    $user = auth()->user();
    $userInterests = $user?->interests ?? collect();
    $userInterestIds = $userInterests->pluck('id')->map(fn($id) => (int) $id)->unique()->values()->all();

    $availableInterests = isset($interests) && count($interests) > 0
        ? collect($interests)
        : (class_exists(\App\Models\Interest::class)
            ? \App\Models\Interest::orderBy('name')->get()
            : collect());

    $storeRoute = \Illuminate\Support\Facades\Route::has('lobby.store')
        ? route('lobby.store')
        : (\Illuminate\Support\Facades\Route::has('lobbies.store')
            ? route('lobbies.store')
            : url('/lobby'));

    $exploreRoute = \Illuminate\Support\Facades\Route::has('lobbies.index')
        ? route('lobbies.index')
        : route('dashboard');

    $oldInterests = collect(old('interests', $userInterestIds))->map(fn($id) => (int) $id)->all();

    $suggestedRoles = [
        'Frontend Dev',
        'Backend Dev',
        'Fullstack Dev',
        'UI/UX Designer',
        'Mobile Dev',
        'Data / AI',
        'Product Manager',
        'QA Tester',
    ];
@endphp

<div class="studio-wrap">

    {{-- TOP NAVIGATION & PAGE HEADER --}}
    <header class="rise rise-1">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>

            <span style="background: var(--surface); border: 1px solid var(--border);"
                  class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold text-(--text-2)">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                KNN • Jaccard Indexed Workspace
            </span>
        </div>

        <div class="mt-4">
            <h1 class="text-3xl font-extrabold tracking-tight text-(--black) sm:text-4xl">
                Start a New Project Lobby
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm text-(--text-2) sm:text-base">
                Set up your collaboration space, outline your milestones, and let our matching engine connect you with the right teammates.
            </p>
        </div>
    </header>

    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <div class="rise rise-1 mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700">
            <p class="font-bold">Please check the highlighted fields below:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- MAIN TWO-COLUMN STUDIO LAYOUT --}}
    <div class="studio-grid">

        {{-- LEFT COLUMN: STRUCTURED CREATION FORM --}}
        <form action="{{ $storeRoute }}" method="POST" id="createLobbyForm" class="rise rise-2 w-full space-y-5"
              onsubmit="const btn = document.getElementById('submitLobbyBtn'); btn.disabled = true; btn.innerHTML = 'Creating Workspace...';">
            @csrf

            {{-- STEP 1: WORKSPACE IDENTITY --}}
            <section class="c-card p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-3 border-b border-(--border) pb-4">
                    <span style="background: var(--btn, #18181b); color: #fff;"
                          class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs font-extrabold">
                        1
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-(--black)">Workspace Identity</h2>
                        <p class="text-xs text-(--muted)">Give your team a clear name and primary objective.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="studio-row-2">
                        <div>
                            <div class="mb-1.5 flex items-center justify-between">
                                <label for="lobbyName" class="c-label">Lobby Title <span class="text-red-500">*</span></label>
                                <span id="nameCounter" class="text-[11px] font-medium tabular-nums text-(--muted)">0/60</span>
                            </div>
                            <input type="text" id="lobbyName" name="name" maxlength="60" required
                                   value="{{ old('name') }}"
                                   placeholder="E.g., EdTech AI Platform"
                                   class="c-input">
                            @error('name')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="projectGoal" class="c-label mb-1.5">Primary Milestone / Goal <span class="text-red-500">*</span></label>
                            <input type="text" id="projectGoal" name="project_goal" maxlength="100" required
                                   value="{{ old('project_goal') }}"
                                   placeholder="E.g., Build functional MVP"
                                   class="c-input">
                            @error('project_goal')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="projectDesc" class="c-label">Project Overview & Mission</label>
                            <span id="descCounter" class="text-[11px] font-medium tabular-nums text-(--muted)">0/500</span>
                        </div>
                        <textarea id="projectDesc" name="description" rows="4" maxlength="500"
                                  placeholder="Describe the problem you're solving, your target audience, tech stack, and what makes your concept exciting..."
                                  class="c-input min-h-[116px] resize-y leading-relaxed">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- STEP 2: TEAM CAPACITY & OPEN ROLES --}}
            <section class="c-card p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-3 border-b border-(--border) pb-4">
                    <span style="background: var(--btn, #18181b); color: #fff;"
                          class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs font-extrabold">
                        2
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-(--black)">Team Structure & Roles</h2>
                        <p class="text-xs text-(--muted)">Set your squad size and specify who you need on board.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="studio-row-2">
                        <div>
                            <label for="maxMembers" class="c-label mb-1.5">Maximum Team Size</label>
                            <select id="maxMembers" name="max_members" class="c-input font-semibold">
                                <option value="2" {{ (string) old('max_members') === '2' ? 'selected' : '' }}>2 Members (Duo Squad)</option>
                                <option value="3" {{ (string) old('max_members') === '3' ? 'selected' : '' }}>3 Members (Core Trio)</option>
                                <option value="4" {{ (string) old('max_members') === '4' ? 'selected' : '' }}>4 Members (Agile Team)</option>
                                <option value="5" {{ old('max_members', '5') == '5' ? 'selected' : '' }}>5 Members (Recommended Max)</option>
                                <option value="6" {{ (string) old('max_members') === '6' ? 'selected' : '' }}>6 Members (Full Product Pod)</option>
                                <option value="8" {{ (string) old('max_members') === '8' ? 'selected' : '' }}>8 Members (Large Project)</option>
                                <option value="10" {{ (string) old('max_members') === '10' ? 'selected' : '' }}>10 Members (Community)</option>
                            </select>
                        </div>

                        <div>
                            <label for="lookingForRoles" class="c-label mb-1.5">Looking For Roles</label>
                            <input type="text" id="lookingForRoles" name="required_roles"
                                   value="{{ old('required_roles', old('looking_for_roles')) }}"
                                   placeholder="E.g., Frontend Dev, UX Designer, Marketer"
                                   class="c-input">
                        </div>
                    </div>

                    <div>
                        <span class="mb-2 block text-[11px] font-semibold text-(--muted)">Quick add roles:</span>
                        <div class="flex flex-wrap gap-1.5" id="roleChipsContainer">
                            @foreach($suggestedRoles as $role)
                                <button type="button" class="role-chip" data-role="{{ $role }}">
                                    + {{ $role }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- STEP 3: FOCUS & INTERESTS --}}
            <section class="c-card p-5 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-(--border) pb-4">
                    <div class="flex items-center gap-3">
                        <span style="background: var(--btn, #18181b); color: #fff;"
                              class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs font-extrabold">
                            3
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-(--black)">Focus & Domain Tags</h2>
                            <p class="text-xs text-(--muted)">Used by KNN & Jaccard Similarity to recommend your lobby to matching members.</p>
                        </div>
                    </div>

                    <span id="selectedTagCount" style="background: var(--bg); border: 1px solid var(--border);"
                          class="rounded-full px-3 py-1 text-xs font-bold tabular-nums text-(--black)">
                        {{ count($oldInterests) }} selected
                    </span>
                </div>

                @if($availableInterests->count() > 0)
                    <div class="flex flex-wrap gap-2" id="interestSelector">
                        @foreach($availableInterests as $interest)
                            @php
                                $isChecked = in_array((int) $interest->id, $oldInterests, true);
                                $isUserOwnFocus = in_array((int) $interest->id, $userInterestIds, true);
                            @endphp
                            <label class="interest-pill {{ $isChecked ? 'selected' : '' }}" data-tag-name="{{ $interest->name }}">
                                <input type="checkbox" name="interests[]" value="{{ $interest->id }}"
                                       class="sr-only interest-checkbox" {{ $isChecked ? 'checked' : '' }}>
                                <span class="check-icon {{ $isChecked ? '' : 'hidden' }}">
                                    <svg class="h-3.5 w-3.5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span>{{ $interest->name }}</span>
                                @if($isUserOwnFocus)
                                    <span title="Matches your profile focus" class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                @endif
                            </label>
                        @endforeach
                    </div>

                    <p class="mt-3 flex items-center gap-1.5 text-[11px] text-(--muted)">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Green dot indicates tags already in your profile focus.
                    </p>
                @else
                    <p class="text-sm text-(--muted)">No interest tags available yet.</p>
                @endif
            </section>

            {{-- FORM ACTIONS --}}
            <div class="flex flex-col-reverse items-center justify-end gap-3 pt-1 sm:flex-row">
                <a href="{{ $exploreRoute }}" class="c-btn c-btn-ghost w-full sm:w-auto">
                    Cancel
                </a>
                <button type="submit" id="submitLobbyBtn" class="c-btn c-btn-primary w-full shadow-sm sm:w-auto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Launch Project Lobby
                </button>
            </div>
        </form>

        {{-- RIGHT COLUMN: LIVE WORKSPACE CARD PREVIEW --}}
        <aside class="rise rise-3 studio-sticky w-full space-y-4">
            <div class="flex items-center justify-between px-1">
                <span class="text-xs font-extrabold uppercase tracking-wider text-(--text-2)">
                    Live Explore Card Preview
                </span>
                <span class="text-[11px] font-medium text-(--muted)">Updates as you type</span>
            </div>

            <div class="c-card overflow-hidden shadow-sm">
                <div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);"
                     class="relative flex items-center justify-between gap-2 px-5 pt-4 pb-8">
                    <span style="background: rgba(255,255,255,0.92); color: #18181b; border: 1px solid rgba(24,24,27,0.08);"
                          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-extrabold">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        New Workspace
                    </span>

                    <span style="background: #18181b; color: #ffffff;"
                          id="previewCapacityBadge"
                          class="rounded-full px-2.5 py-1 text-[11px] font-bold tabular-nums">
                        1 / 5 Members
                    </span>
                </div>

                <div class="px-5 pb-5">
                    <div class="-mt-6 mb-3 flex items-end justify-between">
                        <div id="previewMonogram"
                             style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                             class="grid h-12 w-12 place-items-center rounded-2xl text-sm font-extrabold uppercase text-(--black) shadow-sm">
                            ED
                        </div>

                        <span class="text-xs font-semibold text-emerald-600">
                            ● Open for requests
                        </span>
                    </div>

                    <h3 id="previewTitle" class="truncate text-lg font-extrabold text-(--black)">
                        EdTech AI Platform
                    </h3>
                    <p class="mt-0.5 truncate text-xs text-(--muted)">
                        Host: <strong class="font-semibold text-(--text-2)">{{ $user->name ?? 'You' }}</strong>
                    </p>

                    <p id="previewDesc" class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-(--text-2)">
                        Describe the problem you're solving, your target audience, tech stack, and what makes your concept exciting...
                    </p>

                    <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                         class="mt-3.5 rounded-xl px-3.5 py-2.5">
                        <p class="line-clamp-1 text-xs text-(--text-2)">
                            <span class="font-bold uppercase tracking-wider text-(--muted)">Goal:</span>
                            <span id="previewGoal" class="ml-1 font-semibold text-(--text)">Build functional MVP</span>
                        </p>
                    </div>

                    <div id="previewRolesWrap" class="mt-3 hidden">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-(--muted)">Looking For:</span>
                        <div id="previewRolesList" class="mt-1.5 flex flex-wrap gap-1.5"></div>
                    </div>

                    <div class="mt-3.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-(--muted)">Focus Tags:</span>
                        <div id="previewTagsList" class="mt-1.5 flex flex-wrap gap-1.5">
                            <span class="rounded-full border border-dashed border-(--border) px-2.5 py-0.5 text-[11px] text-(--muted)">
                                Select focus tags on the left
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="c-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-(--black)">
                        Recommendation Readiness
                    </span>
                    <span id="readinessLabel" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                        Optimal
                    </span>
                </div>

                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                    <div id="readinessBar" class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: 75%;"></div>
                </div>

                <p id="readinessHint" class="mt-2.5 text-xs leading-relaxed text-(--text-2)">
                    Selecting <strong>2 to 4 focus tags</strong> gives the highest Jaccard Similarity precision when matching teammates.
                </p>
            </div>
        </aside>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const nameInput = document.getElementById('lobbyName');
    const goalInput = document.getElementById('projectGoal');
    const descInput = document.getElementById('projectDesc');
    const maxMembersSelect = document.getElementById('maxMembers');
    const rolesInput = document.getElementById('lookingForRoles');
    const roleChips = document.querySelectorAll('#roleChipsContainer .role-chip');
    const interestPills = document.querySelectorAll('#interestSelector .interest-pill');

    const nameCounter = document.getElementById('nameCounter');
    const descCounter = document.getElementById('descCounter');
    const selectedTagCount = document.getElementById('selectedTagCount');

    const previewMonogram = document.getElementById('previewMonogram');
    const previewTitle = document.getElementById('previewTitle');
    const previewGoal = document.getElementById('previewGoal');
    const previewDesc = document.getElementById('previewDesc');
    const previewCapacityBadge = document.getElementById('previewCapacityBadge');
    const previewRolesWrap = document.getElementById('previewRolesWrap');
    const previewRolesList = document.getElementById('previewRolesList');
    const previewTagsList = document.getElementById('previewTagsList');

    const readinessLabel = document.getElementById('readinessLabel');
    const readinessBar = document.getElementById('readinessBar');
    const readinessHint = document.getElementById('readinessHint');

    function syncPreview() {
        const rawName = (nameInput?.value || '').trim();
        const rawGoal = (goalInput?.value || '').trim();
        const rawDesc = (descInput?.value || '').trim();
        const maxMem = maxMembersSelect?.value || '5';

        if (nameCounter) nameCounter.textContent = `${(nameInput?.value || '').length}/60`;
        if (descCounter) descCounter.textContent = `${(descInput?.value || '').length}/500`;

        const displayName = rawName || 'EdTech AI Platform';
        previewTitle.textContent = displayName;
        previewMonogram.textContent = displayName.slice(0, 2).toUpperCase();
        previewGoal.textContent = rawGoal || 'Build functional MVP';
        previewDesc.textContent = rawDesc || "Describe the problem you're solving, your target audience, tech stack, and what makes your concept exciting...";
        previewCapacityBadge.textContent = `1 / ${maxMem} Members`;

        const roles = (rolesInput?.value || '')
            .split(',')
            .map(r => r.trim())
            .filter(Boolean);

        const lowerRoles = roles.map(r => r.toLowerCase());
        roleChips.forEach(chip => {
            const roleName = chip.dataset.role;
            const isActive = lowerRoles.includes(roleName.toLowerCase());
            chip.classList.toggle('active', isActive);
            chip.textContent = isActive ? `✓ ${roleName}` : `+ ${roleName}`;
        });

        if (roles.length > 0) {
            previewRolesWrap.classList.remove('hidden');
            previewRolesList.innerHTML = roles.slice(0, 5).map(r =>
                `<span style="background: #f8fafc; border: 1px solid #e5e7eb; color: #18181b;" class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold">${r}</span>`
            ).join('');
        } else {
            previewRolesWrap.classList.add('hidden');
            previewRolesList.innerHTML = '';
        }

        const selectedTags = [];
        interestPills.forEach(pill => {
            const cb = pill.querySelector('.interest-checkbox');
            const icon = pill.querySelector('.check-icon');
            const checked = cb?.checked || false;
            pill.classList.toggle('selected', checked);
            icon?.classList.toggle('hidden', !checked);
            if (checked) selectedTags.push(pill.dataset.tagName);
        });

        if (selectedTagCount) selectedTagCount.textContent = `${selectedTags.length} selected`;

        if (selectedTags.length > 0) {
            previewTagsList.innerHTML = selectedTags.map(tag =>
                `<span style="background: #ffffff; border: 1px solid #18181b; color: #18181b;" class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold">
                    <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    ${tag}
                </span>`
            ).join('');
        } else {
            previewTagsList.innerHTML = `<span class="rounded-full border border-dashed border-(--border) px-2.5 py-0.5 text-[11px] text-(--muted)">No focus tags selected yet</span>`;
        }

        let score = 25;
        if (rawName.length >= 3) score += 20;
        if (rawGoal.length >= 3) score += 15;
        if (rawDesc.length >= 15) score += 15;
        if (selectedTags.length >= 1 && selectedTags.length <= 5) score += 25;
        else if (selectedTags.length > 5) score += 15;

        readinessBar.style.width = `${Math.min(score, 100)}%`;
        if (score >= 85) {
            readinessLabel.textContent = 'High Match Ready';
            readinessLabel.className = 'rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700';
            readinessBar.className = 'h-full rounded-full bg-emerald-500 transition-all duration-300';
            readinessHint.innerHTML = 'Great setup! Your lobby has complete details and clear focus tags for <strong>KNN + Jaccard</strong> matching.';
        } else if (score >= 55) {
            readinessLabel.textContent = 'Good';
            readinessLabel.className = 'rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700';
            readinessBar.className = 'h-full rounded-full bg-sky-500 transition-all duration-300';
            readinessHint.innerHTML = 'Add a short project overview and <strong>2–4 focus tags</strong> to attract more relevant teammates.';
        } else {
            readinessLabel.textContent = 'Needs Focus Tags';
            readinessLabel.className = 'rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700';
            readinessBar.className = 'h-full rounded-full bg-amber-500 transition-all duration-300';
            readinessHint.innerHTML = 'Select at least <strong>1 focus tag</strong> so the recommendation algorithm can calculate similarity scores.';
        }
    }

    roleChips.forEach(chip => {
        chip.addEventListener('click', () => {
            const roleName = chip.dataset.role;
            let current = (rolesInput?.value || '')
                .split(',')
                .map(r => r.trim())
                .filter(Boolean);

            const idx = current.findIndex(r => r.toLowerCase() === roleName.toLowerCase());
            if (idx > -1) {
                current.splice(idx, 1);
            } else {
                current.push(roleName);
            }
            rolesInput.value = current.join(', ');
            syncPreview();
        });
    });

    nameInput?.addEventListener('input', syncPreview);
    goalInput?.addEventListener('input', syncPreview);
    descInput?.addEventListener('input', syncPreview);
    maxMembersSelect?.addEventListener('change', syncPreview);
    rolesInput?.addEventListener('input', syncPreview);

    interestPills.forEach(pill => {
        const cb = pill.querySelector('.interest-checkbox');
        cb?.addEventListener('change', syncPreview);
    });

    syncPreview();
});
</script>

</x-app-layout>