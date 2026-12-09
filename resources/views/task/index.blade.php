<x-app-layout>
    <style>
        @keyframes riseIn {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: none; }
        }
        .rise { opacity: 0; animation: riseIn .4s ease forwards; }
        .rise-1 { animation-delay: .03s; }
        .rise-2 { animation-delay: .08s; }

        @keyframes sheetIn {
            from { opacity: 0; transform: translateY(18px) scale(.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-panel { animation: sheetIn .22s cubic-bezier(.22,.8,.2,1); }

        .t-card {
            background: var(--surface, #ffffff);
            border: 1px solid var(--border, #e5e7eb);
            border-radius: 22px;
        }

        .t-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 16px;
            border-radius: 12px;
            font-size: .875rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, transform .1s, color .15s, border-color .15s;
            -webkit-tap-highlight-color: transparent;
        }
        .t-btn:active { transform: scale(.97); }
        .t-btn-primary {
            background: var(--btn, #18181b);
            color: #ffffff;
            border: 1px solid var(--btn, #18181b);
        }
        .t-btn-primary:hover { background: var(--black-2, #27272a); }
        .t-btn-ghost {
            background: var(--surface, #ffffff);
            color: var(--text, #18181b);
            border: 1px solid var(--border, #e5e7eb);
        }
        .t-btn-ghost:hover { background: var(--hover, #f4f4f5); }

        .t-field {
            display: block;
            width: 100%;
            min-height: 46px;
            border-radius: 13px;
            border: 1px solid var(--border, #e5e7eb);
            background: var(--bg, #f8fafc);
            padding: 10px 14px;
            font-size: .9rem;
            color: var(--text, #18181b);
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        .t-field::placeholder { color: var(--muted, #9ca3af); }
        .t-field:focus {
            border-color: var(--btn, #18181b);
            background: var(--surface, #ffffff);
            box-shadow: 0 0 0 4px rgba(24, 24, 27, 0.06);
        }

        /* 3-Zone Workspace Layout */
        .board-shell {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        @media (min-width: 1280px) {
            .board-shell {
                grid-template-columns: 260px minmax(0, 1fr) 310px;
                gap: 20px;
            }
            .board-shell.calendar-hidden {
                grid-template-columns: 260px minmax(0, 1fr);
            }
            .board-sticky {
                position: sticky;
                top: 84px;
            }
        }

        .kanban-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }
        @media (min-width: 768px) {
            .kanban-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        #calendar-sidebar[data-collapsed="true"] { display: none; }

        .member-chip {
            transition: border-color .15s, background .15s, transform .12s, box-shadow .15s;
            -webkit-tap-highlight-color: transparent;
        }
        .member-chip:hover {
            border-color: var(--muted, #a1a1aa);
            background: var(--surface, #ffffff);
            box-shadow: 0 8px 18px -12px rgba(24, 24, 27, .22);
        }
        .member-chip:active { cursor: grabbing; transform: scale(.98); }

        .filter-pill {
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: .75rem;
            font-weight: 700;
            border: 1px solid var(--border, #e5e7eb);
            background: var(--surface, #ffffff);
            color: var(--text-2, #52525b);
            transition: all .15s ease;
            cursor: pointer;
            white-space: nowrap;
        }
        .filter-pill:hover {
            border-color: var(--muted, #a1a1aa);
            color: var(--black, #18181b);
        }
        .filter-pill.active {
            background: var(--btn, #18181b);
            border-color: var(--btn, #18181b);
            color: #ffffff;
        }

        .partner-pick-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 14px;
            border: 1px solid var(--border, #e5e7eb);
            background: var(--bg, #f8fafc);
            cursor: pointer;
            transition: all .15s ease;
            text-align: left;
        }
        .partner-pick-card:hover {
            border-color: var(--muted, #a1a1aa);
            background: var(--surface, #ffffff);
        }
        .partner-pick-card.selected {
            border-color: var(--btn, #18181b);
            background: var(--surface, #ffffff);
            box-shadow: 0 0 0 2px var(--btn, #18181b);
        }

        .quick-task-chip {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: .72rem;
            font-weight: 600;
            border: 1px solid var(--border, #e5e7eb);
            background: var(--bg, #f8fafc);
            color: var(--text-2, #52525b);
            cursor: pointer;
            transition: all .15s ease;
        }
        .quick-task-chip:hover {
            border-color: var(--btn, #18181b);
            color: var(--black, #18181b);
            background: var(--surface, #ffffff);
        }

        .drop-zone-active {
            background: #f4f4f5 !important;
            outline: 2px dashed #18181b;
            outline-offset: -4px;
        }

        .no-scrollbar { scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }

        @media (prefers-reduced-motion: reduce) {
            .rise, .modal-panel { animation: none !important; opacity: 1; }
        }
    </style>

    @php
        $teamMembers = collect($assignableMembers ?? $lobby->members ?? [])
            ->where('id', '!=', 2)
            ->values();

        $tasksCollection = collect($lobby->tasks ?? []);
        $todoTasks = $tasksCollection->where('status', 'todo');
        $progressTasks = $tasksCollection->where('status', 'progress');
        $doneTasks = $tasksCollection->where('status', 'done');

        $totalTasksCount = $tasksCollection->count();
        $doneTasksCount = $doneTasks->count();
        $completionPercent = $totalTasksCount > 0 ? (int) round(($doneTasksCount / $totalTasksCount) * 100) : 0;

        $requestedMonth = request('month');
        try {
            $calendarMonth = $requestedMonth
                ? \Carbon\Carbon::createFromFormat('Y-m', $requestedMonth)->startOfMonth()
                : \Carbon\Carbon::now()->startOfMonth();
        } catch (\Exception $e) {
            $calendarMonth = \Carbon\Carbon::now()->startOfMonth();
        }

        $prevMonthParam = $calendarMonth->copy()->subMonth()->format('Y-m');
        $nextMonthParam = $calendarMonth->copy()->addMonth()->format('Y-m');
        $todayDateString = \Carbon\Carbon::now()->toDateString();

        $startDayOfWeek = $calendarMonth->dayOfWeekIso;
        $leadingEmptyDays = $startDayOfWeek - 1;
        $daysInMonth = $calendarMonth->daysInMonth;
        $prevMonthObj = $calendarMonth->copy()->subMonth();
        $prevMonthDays = $prevMonthObj->daysInMonth;
    @endphp

    <div class="mx-auto flex w-full max-w-[1600px] flex-col px-4 pb-14 pt-6 sm:px-6 lg:px-8">

        {{-- SESSION ALERTS --}}
        @if(session('success') || session('error') || $errors->any())
            <div class="mb-4 space-y-2">
                @if(session('success'))
                    <div class="rounded-2xl bg-(--success-bg) px-4 py-3 text-sm font-medium text-(--success)">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="rounded-2xl bg-(--error-bg) px-4 py-3 text-sm font-medium text-(--error)">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-inside list-disc text-xs font-medium">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        {{-- ===================== PAGE HEADER ===================== --}}
        <header class="rise rise-1 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('chat.index', ['lobby' => $lobby->id]) }}"
                       class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-(--border) bg-(--surface) px-3 text-xs font-bold text-(--text) transition hover:bg-(--hover)">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Back to Chat Lobby
                    </a>

                    <a href="{{ route('dashboard') }}"
                       class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-(--border) bg-(--surface) px-3 text-xs font-bold text-(--text-2) transition hover:bg-(--hover) hover:text-(--black)">
                        Dashboard
                    </a>

                    <span style="background: var(--surface); border: 1px solid var(--border);"
                          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold text-(--text-2)">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Kanban & Timeline Sync
                    </span>
                </div>

                <h1 class="mt-3 truncate text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
                    {{ $lobby->name }} <span class="font-semibold text-(--muted)">— Task Board</span>
                </h1>
                @if(!empty($lobby->project_goal))
                    <p class="mt-1 text-sm text-(--text-2)">
                        Focus target: <span class="font-semibold text-(--text)">{{ $lobby->project_goal }}</span>
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="toggleCalendarSidebar()" class="t-btn t-btn-ghost flex-1 sm:flex-none">
                    <svg class="h-4 w-4 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
                    </svg>
                    <span id="calendar-toggle-text">Hide Calendar</span>
                </button>
                <button type="button" onclick="openNewTaskModal()" class="t-btn t-btn-primary flex-1 shadow-2xs sm:flex-none">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Add New Task
                </button>
            </div>
        </header>

        {{-- ===================== PROGRESS TELEMETRY & FILTER STRIP ===================== --}}
        <section class="rise rise-1 t-card mt-5 flex flex-col justify-between gap-4 px-5 py-4 lg:flex-row lg:items-center">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center sm:gap-5">
                <div style="min-width: 190px; max-width: 280px;" class="flex-1">
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-extrabold uppercase tracking-wider text-(--text-2)">Workspace Progress</span>
                        <span id="board-progress-text" class="font-extrabold tabular-nums text-(--black)">{{ $completionPercent }}%</span>
                    </div>
                    <div style="height: 8px; width: 100%; background: #e5e7eb; border-radius: 9999px; overflow: hidden;">
                        <div id="board-progress-bar"
                             style="height: 100%; background: #10b981; border-radius: 9999px; transition: width .3s ease; width: {{ $completionPercent }}%;"></div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span style="background: var(--bg); border: 1px solid var(--border);"
                          class="rounded-full px-3 py-1 font-bold tabular-nums text-(--black)">
                        <span id="board-total-text">{{ $totalTasksCount }}</span> Total Tasks
                    </span>
                    <span class="text-(--muted)">•</span>
                    <span class="text-(--text-2)">
                        Drag cards across columns or onto calendar dates
                    </span>
                </div>
            </div>

            {{-- Filter Tasks by Assigned Partner --}}
            <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto" id="memberFilterGroup">
                <span class="mr-1 shrink-0 text-[11px] font-bold uppercase tracking-wider text-(--muted)">Assignee:</span>
                <button type="button" class="filter-pill active" data-member-filter="all">All</button>
                @foreach($teamMembers as $member)
                    <button type="button" class="filter-pill" data-member-filter="{{ $member->id }}">
                        {{ $member->id === auth()->id() ? 'My Tasks' : strtok($member->name, ' ') }}
                    </button>
                @endforeach
            </div>
        </section>

        {{-- ===================== MAIN 3-ZONE WORKSPACE ===================== --}}
        <div id="boardShell" class="rise rise-2 board-shell mt-5">

            {{-- LEFT: LOBBY PARTNERS --}}
            <aside class="t-card board-sticky flex flex-col p-4">
                <div class="mb-3 border-b border-(--border) pb-3">
                    <div class="flex items-center justify-between">
                        <h3 class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-(--black)">
                            <svg class="h-4 w-4 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-6.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Lobby Partners
                        </h3>
                        <span class="rounded-full bg-(--bg) px-2 py-0.5 text-[11px] font-bold tabular-nums text-(--text-2)">
                            {{ $teamMembers->count() }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-(--muted)">
                        Drag a partner card onto any task to assign them instantly.
                    </p>
                </div>

                <div class="no-scrollbar flex gap-2.5 overflow-x-auto xl:max-h-[calc(100dvh-16rem)] xl:flex-col xl:overflow-y-auto xl:overflow-x-visible">
                    @foreach($teamMembers as $member)
                        @php
                            $isHost = ($member->id === $lobby->owner_id);
                            $assignedCount = $tasksCollection->where('user_id', $member->id)->count();
                        @endphp
                        <div
                            draggable="true"
                            ondragstart="dragMember(event, '{{ $member->id }}', {{ \Illuminate\Support\Js::from($member->name) }})"
                            ondragend="dragEndMember(event)"
                            style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                            class="member-chip group flex w-52 shrink-0 cursor-grab items-center gap-3 rounded-2xl p-3 xl:w-auto"
                        >
                            <div style="{{ $isHost ? 'background: #18181b; color: #ffffff;' : 'background: #ffffff; color: #18181b; border: 1px solid #e5e7eb;' }}"
                                 class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-xs font-extrabold uppercase">
                                {{ strtoupper(substr($member->name, 0, 2)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-extrabold text-(--black)">
                                    {{ $member->name }}
                                </p>
                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider {{ $isHost ? 'text-amber-700' : 'text-(--muted)' }}">
                                        {{ $isHost ? 'Host' : 'Partner' }}
                                    </span>
                                    <span class="text-[10px] text-(--muted)">•</span>
                                    <span id="member-task-count-{{ $member->id }}" class="text-[11px] font-semibold tabular-nums text-(--text-2)">
                                        {{ $assignedCount }} {{ $assignedCount === 1 ? 'task' : 'tasks' }}
                                    </span>
                                </div>
                            </div>

                            <svg class="hidden h-4 w-4 shrink-0 text-(--muted) transition group-hover:text-(--black) xl:block" fill="currentColor" viewBox="0 0 24 24">
                                <circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/>
                                <circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/>
                                <circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/>
                            </svg>
                        </div>
                    @endforeach
                </div>
            </aside>

            {{-- CENTER: 3-COLUMN KANBAN BOARD --}}
            <div class="kanban-grid min-w-0">

                {{-- Column 1: Backlog (todo) --}}
                <div class="t-card flex flex-col p-4" style="border-top: 3px solid #71717a;">
                    <div class="mb-3.5 flex items-center justify-between border-b border-(--border) pb-3">
                        <span class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-(--black)">
                            <span class="h-2 w-2 rounded-full bg-zinc-500"></span>
                            Backlog
                        </span>
                        <span id="count-todo" style="background: var(--bg); border: 1px solid var(--border);"
                              class="rounded-full px-2.5 py-0.5 font-mono text-xs font-extrabold tabular-nums text-(--black)">
                            {{ $todoTasks->count() }}
                        </span>
                    </div>

                    <div id="col-todo"
                         class="min-h-[290px] flex-1 space-y-3 rounded-xl p-1 transition-all duration-150"
                         ondragover="allowColumnDrop(event)"
                         ondragleave="leaveColumnDrop(event)"
                         ondrop="dropTaskOnColumn(event, 'todo')">
                        @foreach($todoTasks as $task)
                            @include('task.card', ['task' => $task])
                        @endforeach

                        <div id="empty-todo"
                             class="{{ $todoTasks->count() > 0 ? 'hidden' : 'flex' }} h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-(--border) bg-(--bg) px-4 text-center">
                            <p class="text-xs font-bold text-(--text-2)">No tasks in Backlog</p>
                            <p class="mt-0.5 text-[11px] text-(--muted)">Create a task or drop one here</p>
                            <button type="button" onclick="openNewTaskModal()"
                                    class="mt-3 rounded-lg border border-(--border) bg-(--surface) px-3 py-1.5 text-xs font-bold text-(--black) transition hover:bg-(--hover)">
                                + Add Task
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Column 2: In Progress (progress) --}}
                <div class="t-card flex flex-col p-4" style="border-top: 3px solid #0284c7;">
                    <div class="mb-3.5 flex items-center justify-between border-b border-(--border) pb-3">
                        <span class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-(--black)">
                            <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                            In Progress
                        </span>
                        <span id="count-progress" style="background: #e0f2fe; color: #0369a1;"
                              class="rounded-full px-2.5 py-0.5 font-mono text-xs font-extrabold tabular-nums">
                            {{ $progressTasks->count() }}
                        </span>
                    </div>

                    <div id="col-progress"
                         class="min-h-[290px] flex-1 space-y-3 rounded-xl p-1 transition-all duration-150"
                         ondragover="allowColumnDrop(event)"
                         ondragleave="leaveColumnDrop(event)"
                         ondrop="dropTaskOnColumn(event, 'progress')">
                        @foreach($progressTasks as $task)
                            @include('task.card', ['task' => $task])
                        @endforeach

                        <div id="empty-progress"
                             class="{{ $progressTasks->count() > 0 ? 'hidden' : 'flex' }} h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-(--border) bg-(--bg) px-4 text-center">
                            <p class="text-xs font-bold text-(--text-2)">Nothing in progress</p>
                            <p class="mt-0.5 text-[11px] text-(--muted)">Drag a card here when work starts</p>
                        </div>
                    </div>
                </div>

                {{-- Column 3: Completed (done) --}}
                <div class="t-card flex flex-col p-4" style="border-top: 3px solid #059669;">
                    <div class="mb-3.5 flex items-center justify-between border-b border-(--border) pb-3">
                        <span class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-(--black)">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            Completed
                        </span>
                        <span id="count-done" style="background: #dcfce7; color: #15803d;"
                              class="rounded-full px-2.5 py-0.5 font-mono text-xs font-extrabold tabular-nums">
                            {{ $doneTasks->count() }}
                        </span>
                    </div>

                    <div id="col-done"
                         class="min-h-[290px] flex-1 space-y-3 rounded-xl p-1 transition-all duration-150"
                         ondragover="allowColumnDrop(event)"
                         ondragleave="leaveColumnDrop(event)"
                         ondrop="dropTaskOnColumn(event, 'done')">
                        @foreach($doneTasks as $task)
                            @include('task.card', ['task' => $task])
                        @endforeach

                        <div id="empty-done"
                             class="{{ $doneTasks->count() > 0 ? 'hidden' : 'flex' }} h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-(--border) bg-(--bg) px-4 text-center">
                            <p class="text-xs font-bold text-(--text-2)">No completed tasks yet</p>
                            <p class="mt-0.5 text-[11px] text-(--muted)">Drop finished tasks here</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: DYNAMIC TIMELINE CALENDAR --}}
            <aside id="calendar-sidebar" data-collapsed="false" class="t-card board-sticky flex flex-col overflow-hidden">
                <div style="background: var(--bg, #f8fafc);" class="flex items-center justify-between gap-2 border-b border-(--border) px-4 py-3.5">
                    <div>
                        <h2 class="flex items-center gap-1.5 text-sm font-extrabold tracking-tight text-(--black)">
                            <svg class="h-4 w-4 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
                            </svg>
                            {{ $calendarMonth->format('F Y') }}
                        </h2>
                        <p class="text-[11px] text-(--muted)">Drop task card onto a date</p>
                    </div>

                    <div class="flex items-center gap-1">
                        <a href="{{ route('task.index', ['lobby' => $lobby->id, 'month' => $prevMonthParam]) }}"
                           title="Previous Month"
                           class="grid h-7 w-7 place-items-center rounded-lg border border-(--border) bg-(--surface) text-xs font-bold text-(--black) transition hover:bg-(--hover)">
                            ‹
                        </a>
                        <a href="{{ route('task.index', ['lobby' => $lobby->id]) }}"
                           title="Current Month"
                           class="rounded-lg border border-(--border) bg-(--surface) px-2 py-1 text-[10px] font-bold text-(--black) transition hover:bg-(--hover)">
                            Today
                        </a>
                        <a href="{{ route('task.index', ['lobby' => $lobby->id, 'month' => $nextMonthParam]) }}"
                           title="Next Month"
                           class="grid h-7 w-7 place-items-center rounded-lg border border-(--border) bg-(--surface) text-xs font-bold text-(--black) transition hover:bg-(--hover)">
                            ›
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-7 border-b border-(--border) bg-(--surface) py-2 text-center text-[10px] font-extrabold uppercase tracking-wider text-(--muted)">
                    <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-(--border) bg-(--surface)">
                    {{-- Leading Days from Previous Month --}}
                    @for($p = $leadingEmptyDays - 1; $p >= 0; $p--)
                        <div class="min-h-[62px] bg-(--bg) p-1.5 text-[11px] text-(--muted) opacity-60">
                            {{ $prevMonthDays - $p }}
                        </div>
                    @endfor

                    {{-- Current Month Days --}}
                    @for($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $dateString = $calendarMonth->copy()->day($day)->toDateString();
                            $isToday = ($dateString === $todayDateString);
                            $dayTasks = $tasksCollection->filter(function ($t) use ($dateString) {
                                return !empty($t->due_date) && \Illuminate\Support\Str::startsWith((string) $t->due_date, $dateString);
                            });
                        @endphp
                        <div
                            class="calendar-cell flex min-h-[62px] flex-col justify-between p-1.5 text-[11px] transition-colors duration-150 {{ $isToday ? 'bg-amber-50/70' : 'bg-(--surface) hover:bg-(--bg)' }}"
                            style="{{ $isToday ? 'box-shadow: inset 0 0 0 2px #18181b;' : '' }}"
                            data-date="{{ $dateString }}"
                            ondragover="allowCalendarDrop(event)"
                            ondragleave="leaveCalendarDrop(event)"
                            ondrop="dropTaskOnCalendar(event, '{{ $dateString }}')"
                        >
                            <div class="flex items-center justify-between">
                                @if($isToday)
                                    <span style="background: #18181b; color: #ffffff;"
                                          class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-extrabold">
                                        {{ $day }}
                                    </span>
                                @else
                                    <span class="font-semibold text-(--text-2)">{{ $day }}</span>
                                @endif
                            </div>

                            <div class="calendar-markers-container mt-1 space-y-1" data-date-container="{{ $dateString }}">
                                @foreach($dayTasks as $t)
                                    <div id="cal-marker-{{ $t->id }}"
                                         style="background: #18181b; color: #ffffff;"
                                         class="truncate rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                         title="{{ $t->title }}">
                                        {{ $t->title }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endfor
                </div>
            </aside>

        </div>
    </div>

    {{-- ===================== CREATE / EDIT TASK MODAL ===================== --}}
    <div id="task-modal" class="fixed inset-0 z-[60] flex hidden items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeTaskModal()"></div>

        <div style="background: var(--surface, #ffffff);"
             class="modal-panel relative w-full max-w-lg overflow-hidden rounded-t-3xl border border-(--border) shadow-2xl sm:rounded-3xl">
            <div class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-gray-300 sm:hidden"></div>

            <div class="flex items-start justify-between gap-3 border-b border-(--border) px-6 py-4">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600">● Workspace Board</span>
                    <h3 id="modal-title" class="mt-0.5 text-lg font-extrabold tracking-tight text-(--black)">
                        Create New Board Task
                    </h3>
                    <p class="text-xs text-(--muted)">Define a clear deliverable and assign it to a team member.</p>
                </div>

                <button type="button" onclick="closeTaskModal()" aria-label="Close modal"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-(--text-2) transition hover:bg-(--hover) hover:text-(--black)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="task-form" method="POST" class="space-y-5 p-6"
                  onsubmit="const b=document.getElementById('saveTaskBtn'); b.disabled=true; b.textContent='Saving...';">
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="form-title" class="block text-xs font-extrabold uppercase tracking-wider text-(--text-2)">
                            Task Objective <span class="text-red-500">*</span>
                        </label>
                        <span id="modalTitleCounter" class="text-[11px] font-medium tabular-nums text-(--muted)">0/100</span>
                    </div>
                    <input type="text" name="title" id="form-title" maxlength="100" required class="t-field"
                           placeholder="E.g., Build REST API & database schema...">

                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" class="quick-task-chip" data-preset="Setup repository & database schema">+ Database & API</button>
                        <button type="button" class="quick-task-chip" data-preset="Design UI wireframe & component flow">+ UI/UX Design</button>
                        <button type="button" class="quick-task-chip" data-preset="Implement frontend integration & testing">+ Frontend & QA</button>
                    </div>
                </div>

                <div>
                    <label for="form-user-id" class="mb-2 block text-xs font-extrabold uppercase tracking-wider text-(--text-2)">
                        Assign To Partner <span class="text-red-500">*</span>
                    </label>

                    <select name="user_id" id="form-user-id" required class="sr-only">
                        <option value="">Select a verified partner...</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" id="partnerPickGrid">
                        @foreach($teamMembers as $member)
                            @php $isHost = ($member->id === $lobby->owner_id); @endphp
                            <button type="button"
                                    class="partner-pick-card"
                                    data-partner-id="{{ $member->id }}">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <div style="{{ $isHost ? 'background: #18181b; color: #ffffff;' : 'background: #ffffff; color: #18181b; border: 1px solid #e5e7eb;' }}"
                                         class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs font-extrabold uppercase">
                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-extrabold text-(--black)">
                                            {{ $member->name }}
                                            @if($member->id === auth()->id())
                                                <span class="font-normal text-(--muted)">(You)</span>
                                            @endif
                                        </p>
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-(--muted)">
                                            {{ $isHost ? 'Host' : 'Partner' }}
                                        </span>
                                    </div>
                                </div>

                                <span class="pick-check hidden text-emerald-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div id="dueDateFieldWrap" class="hidden">
                    <label for="form-due-date" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-(--text-2)">
                        Target Due Date <span class="font-normal normal-case text-(--muted)">(Optional)</span>
                    </label>
                    <input type="date" name="due_date" id="form-due-date" class="t-field">
                </div>

                <div style="background: var(--bg, #f8fafc);" class="-mx-6 -mb-6 flex items-center justify-end gap-2.5 border-t border-(--border) px-6 py-4">
                    <button type="button" onclick="closeTaskModal()" class="t-btn t-btn-ghost">
                        Cancel
                    </button>
                    <button type="submit" id="saveTaskBtn" class="t-btn t-btn-primary">
                        Save Task
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let activeDragType = null;
        let draggedData = {};

        function toggleCalendarSidebar() {
            const sidebar = document.getElementById('calendar-sidebar');
            const boardShell = document.getElementById('boardShell');
            const toggleText = document.getElementById('calendar-toggle-text');
            const isCollapsed = sidebar.dataset.collapsed === 'true';

            sidebar.dataset.collapsed = isCollapsed ? 'false' : 'true';
            if (boardShell) {
                boardShell.classList.toggle('calendar-hidden', !isCollapsed);
            }
            toggleText.innerText = isCollapsed ? "Hide Calendar" : "Show Calendar";
        }

        if (window.matchMedia('(max-width: 1023px)').matches) {
            toggleCalendarSidebar();
        }

        function dragTask(ev, taskId) {
            activeDragType = 'task';
            draggedData.taskId = taskId;
            ev.dataTransfer.setData("text/plain", taskId);
            ev.dataTransfer.effectAllowed = "move";

            const cardElement = document.getElementById(`task-card-${taskId}`);
            if (cardElement) {
                setTimeout(() => cardElement.classList.add('opacity-40'), 0);
            }
        }

        function dragEndTask(taskId) {
            const cardElement = document.getElementById(`task-card-${taskId}`);
            if (cardElement) {
                cardElement.classList.remove('opacity-40');
            }
            clearDragContext();
        }

        function allowColumnDrop(ev) {
            if (activeDragType === 'task') {
                ev.preventDefault();
                ev.currentTarget.classList.add('drop-zone-active');
            }
        }

        function leaveColumnDrop(ev) {
            ev.currentTarget.classList.remove('drop-zone-active');
        }

        async function dropTaskOnColumn(ev, targetStatus) {
            ev.preventDefault();
            ev.currentTarget.classList.remove('drop-zone-active');

            if (activeDragType !== 'task') return;
            const taskId = draggedData.taskId;
            const card = document.getElementById(`task-card-${taskId}`);

            if (!card) return;
            ev.currentTarget.appendChild(card);

            updateColumnCounters();
            await sendStateMutation(`/tasks/${taskId}/status`, { status: targetStatus });
        }

        function updateColumnCounters() {
            let totalTasks = 0;
            let doneTasks = 0;

            ['todo', 'progress', 'done'].forEach(status => {
                const column = document.getElementById(`col-${status}`);
                const counter = document.getElementById(`count-${status}`);
                const emptyBox = document.getElementById(`empty-${status}`);

                if (column) {
                    const cardsInCol = column.querySelectorAll('[id^="task-card-"]');
                    const count = cardsInCol.length;
                    totalTasks += count;
                    if (status === 'done') doneTasks = count;

                    if (counter) counter.innerText = count;
                    if (emptyBox) {
                        emptyBox.classList.toggle('hidden', count > 0);
                        emptyBox.classList.toggle('flex', count === 0);
                    }
                }
            });

            const pct = totalTasks > 0 ? Math.round((doneTasks / totalTasks) * 100) : 0;
            const progressBar = document.getElementById('board-progress-bar');
            const progressText = document.getElementById('board-progress-text');
            const totalText = document.getElementById('board-total-text');

            if (progressBar) progressBar.style.width = `${pct}%`;
            if (progressText) progressText.innerText = `${pct}%`;
            if (totalText) totalText.innerText = totalTasks;
        }

        function dragMember(ev, memberId, memberName) {
            activeDragType = 'member';
            draggedData.memberId = memberId;
            draggedData.memberName = memberName;
            ev.dataTransfer.setData("application/json", JSON.stringify({ id: memberId, name: memberName }));
            ev.dataTransfer.effectAllowed = "copyMove";
        }

        function dragEndMember(ev) {
            clearDragContext();
        }

        function clearDragContext() {
            activeDragType = null;
            draggedData = {};
        }

        function allowMemberDropOnCard(ev) {
            if (activeDragType === 'member') {
                ev.preventDefault();
                ev.currentTarget.classList.add('border-(--btn)', 'bg-(--hover)');
            }
        }

        function leaveMemberDropOnCard(ev) {
            ev.currentTarget.classList.remove('border-(--btn)', 'bg-(--hover)');
        }

        async function dropMemberOnCard(ev, taskId) {
            ev.preventDefault();
            ev.stopPropagation();
            ev.currentTarget.classList.remove('border-(--btn)', 'bg-(--hover)');

            if (activeDragType !== 'member') return;

            const memberId = draggedData.memberId;
            const memberName = draggedData.memberName;

            const wrapperElement = document.getElementById(`task-card-${taskId}`);
            if (wrapperElement) {
                wrapperElement.dataset.assigneeId = memberId;
                const assigneePlaceholder = wrapperElement.querySelector('.task-assignee-name');
                if (assigneePlaceholder) {
                    assigneePlaceholder.textContent = "👤 " + memberName;
                    assigneePlaceholder.className = 'task-assignee-name text-(--text) font-semibold text-xs';
                }
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                await fetch(`/tasks/${taskId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        _method: 'PUT',
                        user_id: memberId
                    })
                });
            } catch (err) {
                console.error("Communication failure synchronizing mutations:", err);
            }
        }

        function allowCalendarDrop(ev) {
            if (activeDragType === 'task') {
                ev.preventDefault();
                ev.currentTarget.classList.add('drop-zone-active');
            }
        }

        function leaveCalendarDrop(ev) {
            ev.currentTarget.classList.remove('drop-zone-active');
        }

        async function dropTaskOnCalendar(ev, targetDate) {
            ev.preventDefault();
            ev.currentTarget.classList.remove('drop-zone-active');

            if (activeDragType !== 'task') return;
            const taskId = draggedData.taskId;
            const card = document.getElementById(`task-card-${taskId}`);
            if (!card) return;

            const existingMarker = document.getElementById(`cal-marker-${taskId}`);
            if (existingMarker) existingMarker.remove();

            const labelContainer = ev.currentTarget.querySelector('.calendar-markers-container');
            if (labelContainer) {
                const titleText = card.querySelector('.task-card-title')?.innerText || 'Task';
                const pillHtml = `<div id="cal-marker-${taskId}" style="background: #18181b; color: #ffffff;" class="truncate rounded px-1.5 py-0.5 text-[10px] font-semibold" title="${titleText}">${titleText}</div>`;
                labelContainer.insertAdjacentHTML('beforeend', pillHtml);
            }

            await sendStateMutation(`/tasks/${taskId}/due-date`, { due_date: targetDate });
        }

        function syncPartnerCards(selectedId) {
            const selectEl = document.getElementById('form-user-id');
            if (selectEl) selectEl.value = selectedId || '';

            document.querySelectorAll('#partnerPickGrid .partner-pick-card').forEach(btn => {
                const isSelected = String(btn.dataset.partnerId) === String(selectedId);
                btn.classList.toggle('selected', isSelected);
                const check = btn.querySelector('.pick-check');
                if (check) check.classList.toggle('hidden', !isSelected);
            });
        }

        function openNewTaskModal() {
            document.getElementById('modal-title').innerText = "Create New Board Task";
            document.getElementById('task-form').action = "{{ route('lobbies.tasks.store', $lobby->id) }}";
            document.getElementById('form-method').value = "POST";
            document.getElementById('form-title').value = "";
            document.getElementById('modalTitleCounter').innerText = "0/100";

            const dueWrap = document.getElementById('dueDateFieldWrap');
            if (dueWrap) dueWrap.classList.add('hidden');

            const saveBtn = document.getElementById('saveTaskBtn');
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = "Save Task";
            }

            const firstPartner = document.querySelector('#partnerPickGrid .partner-pick-card');
            syncPartnerCards(firstPartner ? firstPartner.dataset.partnerId : '');

            document.getElementById('task-modal').classList.remove('hidden');
            setTimeout(() => document.getElementById('form-title')?.focus(), 50);
        }

        function openEditTaskModal(taskId, currentTitle, currentUserId, currentDueDate = '') {
            document.getElementById('modal-title').innerText = "Edit Task Properties";
            document.getElementById('task-form').action = `/tasks/${taskId}`;
            document.getElementById('form-method').value = "PUT";
            document.getElementById('form-title').value = currentTitle;
            document.getElementById('modalTitleCounter').innerText = `${(currentTitle || '').length}/100`;

            const dueWrap = document.getElementById('dueDateFieldWrap');
            const dueInput = document.getElementById('form-due-date');
            if (dueWrap && dueInput) {
                dueWrap.classList.remove('hidden');
                dueInput.value = currentDueDate ? String(currentDueDate).slice(0, 10) : '';
            }

            const saveBtn = document.getElementById('saveTaskBtn');
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = "Update Task";
            }

            syncPartnerCards(currentUserId);
            document.getElementById('task-modal').classList.remove('hidden');
        }

        function closeTaskModal() {
            document.getElementById('task-modal').classList.add('hidden');
        }

        async function deleteTaskInline(taskId) {
            if (!confirm('Are you sure you want to permanently delete this task card?')) return;

            const card = document.getElementById(`task-card-${taskId}`);
            const marker = document.getElementById(`cal-marker-${taskId}`);

            if (card) card.remove();
            if (marker) marker.remove();
            updateColumnCounters();

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                await fetch(`/tasks/${taskId}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({ '_method': 'DELETE' })
                });
            } catch (err) {
                console.error("Failed to delete task resource:", err);
            }
        }

        async function sendStateMutation(url, payload) {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });
            } catch (err) {
                console.error("Communication failure synchronizing mutations:", err);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const titleInput = document.getElementById('form-title');
            const titleCounter = document.getElementById('modalTitleCounter');

            titleInput?.addEventListener('input', () => {
                if (titleCounter) titleCounter.innerText = `${titleInput.value.length}/100`;
            });

            document.querySelectorAll('.quick-task-chip').forEach(chip => {
                chip.addEventListener('click', () => {
                    if (!titleInput) return;
                    titleInput.value = chip.dataset.preset || '';
                    if (titleCounter) titleCounter.innerText = `${titleInput.value.length}/100`;
                    titleInput.focus();
                });
            });

            document.querySelectorAll('#partnerPickGrid .partner-pick-card').forEach(btn => {
                btn.addEventListener('click', () => {
                    syncPartnerCards(btn.dataset.partnerId);
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeTaskModal();
            });

            const filterBtns = document.querySelectorAll('#memberFilterGroup .filter-pill');
            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    const targetMemberId = btn.dataset.memberFilter;
                    const memberName = btn.innerText.trim().toLowerCase();

                    document.querySelectorAll('[id^="task-card-"]').forEach(card => {
                        if (targetMemberId === 'all') {
                            card.style.display = '';
                            return;
                        }
                        const cardAssigneeId = card.dataset.assigneeId;
                        const assigneeText = (card.querySelector('.task-assignee-name')?.innerText || '').toLowerCase();

                        const matchById = cardAssigneeId && String(cardAssigneeId) === String(targetMemberId);
                        const matchByText = targetMemberId !== 'all' && assigneeText.includes(memberName);

                        card.style.display = (matchById || matchByText) ? '' : 'none';
                    });
                });
            });
        });
    </script>
</x-app-layout>