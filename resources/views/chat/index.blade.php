<x-app-layout>
    {{-- --- GLOBAL NOTIFICATION AUDIO --- --}}
    <audio id="chatNotificationSound" src="{{ asset('sounds/notification.mp3') }}" preload="auto"></audio>

    <script>
        let audioContextUnlocked = false;

        function unlockAudioEngine() {
            if (audioContextUnlocked) return;

            const sound = document.getElementById('chatNotificationSound');
            if (sound) {
                sound.play()
                    .then(() => {
                        sound.pause();
                        sound.currentTime = 0;
                        audioContextUnlocked = true;

                        document.removeEventListener('click', unlockAudioEngine);
                        document.removeEventListener('touchend', unlockAudioEngine);
                        document.removeEventListener('keydown', unlockAudioEngine);
                    })
                    .catch(() => {});
            }
        }

        document.addEventListener('click', unlockAudioEngine);
        document.addEventListener('touchend', unlockAudioEngine);
        document.addEventListener('keydown', unlockAudioEngine);

        function playNotificationSound() {
            const sound = document.getElementById('chatNotificationSound');
            if (sound) {
                sound.currentTime = 0;
                const playPromise = sound.play();
                if (playPromise !== undefined) {
                    playPromise.catch(() => {});
                }
            }
        }
    </script>

    @php
        $activeChannelId = request('channel', $lobby->channels->first()?->id);
        $currentChannel = $lobby->channels->firstWhere('id', $activeChannelId) ?? $lobby->channels->first();
        $lobbyInterests = $lobby->interests ?? collect();

        $rosterMembers = collect($lobby->members ?? [])
            ->when($lobby->owner ?? null, fn ($col) => $col->push($lobby->owner))
            ->filter()
            ->unique('id')
            ->values();

        $targetLobby = $lobby
            ?? auth()->user()?->lobbies()->first()
            ?? auth()->user()?->ownedLobbies()->first();
    @endphp

    <style>
        /* ---------- Splash ---------- */
        #chat-splash {
            position: fixed; inset: 0; z-index: 100;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 20px;
            background: var(--bg, #f8fafc);
            transition: opacity .45s ease, visibility .45s ease;
        }
        #chat-splash.hide { opacity: 0; visibility: hidden; }
        #chat-splash .logo-wrap {
            position: relative; width: 88px; height: 88px; display: grid; place-items: center;
            border-radius: 26px; background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);
            box-shadow: 0 20px 40px -20px rgba(24,24,27,.2);
            animation: c-pop .65s cubic-bezier(.2,.9,.3,1.2) both;
        }
        #chat-splash .logo-wrap::before {
            content: ""; position: absolute; inset: -10px; border-radius: 34px;
            border: 1px solid var(--border, #e5e7eb); animation: c-ring 1.8s ease-out infinite;
        }
        #chat-splash img { width: 48px; height: 48px; object-fit: contain; }
        #chat-splash .name { font-size: 1.35rem; font-weight: 800; letter-spacing: -.03em; color: var(--black, #18181b); animation: c-rise .55s .15s ease both; }
        #chat-splash .bar { width: 108px; height: 3px; border-radius: 999px; background: var(--selected, #e4e4e7); overflow: hidden; animation: c-rise .55s .25s ease both; }
        #chat-splash .bar i { display: block; height: 100%; background: var(--black, #18181b); transform-origin: left; transform: scaleX(0); animation: c-load 1.2s .2s cubic-bezier(.6,0,.2,1) forwards; }
        @keyframes c-pop  { from { opacity: 0; transform: scale(.65) } to { opacity: 1; transform: scale(1) } }
        @keyframes c-rise { from { opacity: 0; transform: translateY(8px) } to { opacity: 1; transform: none } }
        @keyframes c-ring { 0% { opacity: .8; transform: scale(.92) } 100% { opacity: 0; transform: scale(1.22) } }
        @keyframes c-load { to { transform: scaleX(1) } }

        /* ---------- Workspace Soft Light Themes ---------- */
        .theme-ink {
            --accent: #18181b;
            --accent-hover: #27272a;
            --accent-fg: #ffffff;
            --accent-soft: #18181b;
            --accent-bubble-fg: #ffffff;
            --accent-tint: #f4f4f5;
            --accent-ring: rgba(24, 24, 27, 0.08);
        }
        .theme-ocean {
            --accent: #0284c7;
            --accent-hover: #0369a1;
            --accent-fg: #ffffff;
            --accent-soft: #0369a1;
            --accent-bubble-fg: #ffffff;
            --accent-tint: #e0f2fe;
            --accent-ring: rgba(2, 132, 199, 0.12);
        }
        .theme-warm {
            --accent: #d97706;
            --accent-hover: #b45309;
            --accent-fg: #ffffff;
            --accent-soft: #92400e;
            --accent-bubble-fg: #ffffff;
            --accent-tint: #fef3c7;
            --accent-ring: rgba(217, 119, 6, 0.12);
        }

        /* ---------- Subtle Custom Scrollbars ---------- */
        .thin-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
        .thin-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .thin-scrollbar::-webkit-scrollbar-thumb { background: rgba(161, 161, 170, 0.35); border-radius: 9999px; }
        .thin-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(113, 113, 122, 0.55); }
        .no-scrollbar { scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }

        /* ---------- Workspace Shell ---------- */
        .chat-shell {
            display: flex;
            position: relative;
            overflow: hidden;
            height: calc(100vh - 4rem);
            height: calc(100dvh - 4rem);
            background: var(--bg, #f8fafc);
            color: var(--text, #18181b);
        }

        .chat-sidebar {
            width: 308px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--surface, #ffffff);
            border-right: 1px solid var(--border, #e5e7eb);
            overflow-y: auto;
            transition: transform .28s cubic-bezier(.22,.8,.2,1);
        }

        @media (max-width: 1023px) {
            .chat-sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 70;
                width: 86%;
                max-width: 340px;
                transform: translateX(-100%);
            }
            .chat-sidebar.open {
                transform: translateX(0);
            }
        }

        .chat-main {
            flex: 1;
            min-width: 0;
            min-height: 0;
            display: flex;
            flex-direction: column;
            background: var(--bg, #f8fafc);
        }

        /* ---------- Message Bubbles & Hover Actions ---------- */
        @keyframes bounce-slow {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }
        .animate-bounce-slow-1 { animation: bounce-slow 1s infinite 0.1s; }
        .animate-bounce-slow-2 { animation: bounce-slow 1s infinite 0.2s; }
        .animate-bounce-slow-3 { animation: bounce-slow 1s infinite 0.3s; }

        @keyframes slide-in-up {
            0% { opacity: 0; transform: translateY(8px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .animate-slide-up { animation: slide-in-up 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

        .bubble {
            padding: 11px 15px;
            font-size: .925rem;
            line-height: 1.55;
            word-break: break-word;
            overflow-wrap: anywhere;
            display: inline-block;
            text-align: left;
            white-space: pre-wrap;
            box-shadow: 0 2px 8px -3px rgba(24, 24, 27, 0.06);
        }
        .bubble-me {
            background: var(--accent-soft);
            color: var(--accent-bubble-fg);
            border: 1px solid transparent;
            border-radius: 18px 18px 4px 18px;
        }
        .bubble-other {
            background: var(--surface, #ffffff);
            color: var(--text, #18181b);
            border: 1px solid var(--border, #e5e7eb);
            border-radius: 18px 18px 18px 4px;
        }
        .bubble-ai {
            background: linear-gradient(180deg, #f8fbff 0%, #eff6ff 100%);
            color: #1e3a8a;
            border: 1px solid #bfdbfe;
            border-radius: 18px 18px 18px 4px;
            box-shadow: 0 6px 18px -10px rgba(37, 99, 235, 0.22);
        }

        .msg-actions {
            opacity: 0;
            pointer-events: none;
            transition: opacity .15s ease, transform .15s ease;
            transform: translateY(2px);
        }
        .message-bubble:hover .msg-actions {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0);
        }

        .ch-link {
            transition: background .15s, color .15s, transform .1s;
            -webkit-tap-highlight-color: transparent;
        }
        .btn-accent {
            background: var(--accent);
            color: var(--accent-fg);
            transition: background .15s, transform .1s, opacity .15s;
        }
        .btn-accent:hover { background: var(--accent-hover); }
        .btn-accent:active { transform: scale(.97); }

        .prompt-chip {
            padding: 5px 11px;
            border-radius: 9999px;
            font-size: .72rem;
            font-weight: 600;
            border: 1px solid var(--border, #e5e7eb);
            background: var(--bg, #f8fafc);
            color: var(--text-2, #52525b);
            transition: all .15s ease;
            cursor: pointer;
            white-space: nowrap;
        }
        .prompt-chip:hover {
            border-color: var(--accent);
            color: var(--black, #18181b);
            background: var(--accent-tint);
        }

        .theme-dot {
            width: 18px;
            height: 18px;
            border-radius: 9999px;
            border: 2px solid transparent;
            cursor: pointer;
            transition: transform .15s ease, border-color .15s ease;
        }
        .theme-dot:hover { transform: scale(1.12); }
        .theme-dot.active { border-color: #18181b; transform: scale(1.12); }

        @media (prefers-reduced-motion: reduce) {
            #chat-splash *, .animate-slide-up { animation: none !important; }
            .chat-sidebar { transition: none; }
        }
    </style>

    {{-- Splash screen (once per session) --}}
    <div id="chat-splash">
        <div class="logo-wrap">
            <img src="{{ asset('image/teamapio.png') }}" alt="TeaMap">
        </div>
        <div class="name">TeaMap</div>
        <div class="bar"><i></i></div>
    </div>

    {{-- Root Workspace Shell --}}
    <div id="theme-root" class="theme-ink chat-shell">

        {{-- Drawer backdrop (mobile) --}}
        <div id="drawer-backdrop" class="fixed inset-0 z-[65] hidden bg-black/45 backdrop-blur-xs lg:hidden"></div>

        {{-- ===================== LEFT SIDEBAR / DRAWER ===================== --}}
        <aside id="chat-drawer" class="chat-sidebar thin-scrollbar p-4">
            <div class="space-y-5">
                {{-- Top Sidebar Actions: Back to Dashboard + Theme Switcher --}}
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-(--border) bg-(--bg) px-3 text-xs font-bold text-(--text) transition hover:bg-(--hover)">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Dashboard
                    </a>

                    <div class="flex items-center gap-2">
                        {{-- Soft Theme Accent Picker --}}
                        <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                             class="flex items-center gap-1.5 rounded-xl px-2 py-1.5" title="Workspace Accent Theme">
                            <button type="button" class="theme-dot active" data-theme-pick="theme-ink" style="background: #18181b;" aria-label="Ink Theme"></button>
                            <button type="button" class="theme-dot" data-theme-pick="theme-ocean" style="background: #0284c7;" aria-label="Ocean Theme"></button>
                            <button type="button" class="theme-dot" data-theme-pick="theme-warm" style="background: #d97706;" aria-label="Warm Theme"></button>
                        </div>

                        <button id="drawer-close" type="button" aria-label="Close menu"
                                class="grid h-9 w-9 place-items-center rounded-xl text-(--text-2) transition hover:bg-(--hover) lg:hidden">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Workspace Identity Card --}}
                <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);" class="rounded-2xl p-4">
                    <div class="flex items-start gap-3">
                        <div style="background: var(--accent); color: #ffffff;"
                             class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-xs font-extrabold uppercase shadow-2xs">
                            {{ strtoupper(substr($lobby->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Active Lobby</span>
                            </div>
                            <h2 class="mt-0.5 truncate text-base font-extrabold tracking-tight text-(--black)">{{ $lobby->name }}</h2>
                        </div>
                    </div>

                    @if(!empty($lobby->project_goal))
                        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                             class="mt-3 rounded-xl px-3 py-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-(--muted)">Project Goal</span>
                            <p class="mt-0.5 text-xs font-semibold leading-relaxed text-(--text)">
                                {{ $lobby->project_goal }}
                            </p>
                        </div>
                    @endif

                    @if($lobbyInterests->count() > 0)
                        <div class="mt-2.5 flex flex-wrap gap-1">
                            @foreach($lobbyInterests->take(4) as $tag)
                                <span style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                      class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold text-(--text-2)">
                                    {{ $tag->name }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Text Channels --}}
                <div>
                    <div class="mb-2 flex items-center justify-between px-1">
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-(--muted)">
                            Text Channels ({{ $lobby->channels->count() }})
                        </h3>
                        @if(auth()->id() === $lobby->owner_id)
                            <a href="{{ route('lobbies.channels.create', $lobby->id) }}"
                               title="Create New Channel" aria-label="Create New Channel"
                               class="grid h-7 w-7 place-items-center rounded-lg border border-(--border) bg-(--bg) text-(--text-2) transition hover:bg-(--hover) hover:text-(--black)">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                </svg>
                            </a>
                        @endif
                    </div>

                    <div class="space-y-1">
                        @forelse($lobby->channels as $roomChannel)
                            @php $isActive = $currentChannel?->id === $roomChannel->id; @endphp
                            <a href="{{ route('chat.index', ['lobby' => $lobby->id, 'channel' => $roomChannel->id]) }}"
                               class="ch-link flex min-h-10 items-center justify-between rounded-xl px-3 text-sm {{ $isActive ? 'btn-accent font-bold shadow-2xs' : 'font-medium text-(--text-2) hover:bg-(--bg) hover:text-(--black)' }}">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="font-mono text-sm {{ $isActive ? 'opacity-80' : 'text-(--muted)' }}">#</span>
                                    <span class="truncate">{{ $roomChannel->name }}</span>
                                </div>
                                @if($isActive)
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-300"></span>
                                @endif
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-(--border) bg-(--bg) p-3 text-center text-xs text-(--muted)">
                                No active channels found.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="h-px bg-(--border)"></div>

                {{-- Workspace Roster --}}
                <div>
                    <div class="mb-2.5 flex items-center justify-between px-1">
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-(--muted)">
                            Workspace Roster
                        </h3>
                        <span class="rounded-full bg-(--bg) px-2 py-0.5 text-[11px] font-bold tabular-nums text-(--text-2)">
                            {{ $rosterMembers->count() }}
                        </span>
                    </div>

                    <div class="thin-scrollbar max-h-60 space-y-2 overflow-y-auto pr-0.5">
                        @foreach($rosterMembers as $member)
                            @php
                                $isAiBot = ($member->id == 2);
                                $isHost = ($member->id === $lobby->owner_id);
                            @endphp
                            <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                                 class="group/row flex items-center justify-between gap-2.5 rounded-xl p-2.5 transition hover:bg-(--surface)">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <div style="{{ $isAiBot ? 'background: #dbeafe; color: #1d4ed8;' : ($isHost ? 'background: #18181b; color: #ffffff;' : 'background: #ffffff; color: #18181b; border: 1px solid #e5e7eb;') }}"
                                         class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs font-extrabold uppercase">
                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h5 class="truncate text-xs font-extrabold text-(--black)">
                                            {{ $member->name }}
                                            @if($member->id === auth()->id())
                                                <span class="font-normal text-(--muted)">(You)</span>
                                            @endif
                                        </h5>
                                        <span class="inline-block text-[10px] font-bold uppercase tracking-wider {{ $isAiBot ? 'text-blue-600' : ($isHost ? 'text-amber-700' : 'text-(--muted)') }}">
                                            {{ $isAiBot ? 'AI Copilot' : ($isHost ? 'Host' : 'Partner') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if($member->id !== auth()->id() && !$isAiBot)
                                        <button type="button"
                                                onclick="if(typeof openReportModal === 'function') openReportModal('{{ $member->id }}', {{ \Illuminate\Support\Js::from($member->name) }})"
                                                title="Report user" aria-label="Report {{ $member->name }}"
                                                class="grid h-7 w-7 place-items-center rounded-lg text-(--muted) opacity-75 transition hover:bg-red-50 hover:text-red-600 hover:opacity-100 lg:opacity-0 lg:group-hover/row:opacity-100">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 21V4m0 0h11l-1.5 3.5L16 11H5" />
                                            </svg>
                                        </button>
                                    @endif
                                    <span title="Online" class="h-2 w-2 shrink-0 rounded-full {{ $isAiBot ? 'bg-blue-500' : 'bg-emerald-500' }}"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-(--border) pt-3.5 text-[11px] font-medium text-(--muted)">
                <span>TeaMap Sync</span>
                <span class="font-mono font-semibold">Workspace #{{ $lobby->id }}</span>
            </div>
        </aside>

        {{-- ===================== MAIN CHAT AREA ===================== --}}
        <section class="chat-main">

            {{-- Top Channel Header Bar --}}
            <header class="flex shrink-0 items-center justify-between gap-3 border-b border-(--border) bg-(--surface) px-3 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button id="drawer-open" type="button" aria-label="Open menu"
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-(--border) bg-(--bg) text-(--text) transition hover:bg-(--hover) lg:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                        </svg>
                    </button>

                    @if($currentChannel)
                        <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                             class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl lg:grid">
                            <span class="font-mono text-base font-extrabold text-(--black)">#</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="truncate text-base font-extrabold text-(--black)">
                                    <span class="font-mono text-(--muted) lg:hidden">#</span>{{ $currentChannel->name }}
                                </h3>
                                <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;"
                                      class="hidden rounded-full px-2 py-0.5 text-[10px] font-bold sm:inline-flex">
                                    Live Sync
                                </span>
                            </div>
                            <p class="hidden truncate text-xs text-(--text-2) sm:block">
                                {{ $currentChannel->description ?? 'Team collaboration channel for ' . $lobby->name }}
                            </p>
                        </div>
                    @else
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-extrabold text-(--black)">{{ $lobby->name ?? 'Lobby' }}</h3>
                        </div>
                    @endif
                </div>

                {{-- Right Header Tools (Search, Roster Stack, Task Board & Huddle) --}}
                <div class="flex shrink-0 items-center gap-2">
                    {{-- Live Message Search Input (Desktop) --}}
                    @if($currentChannel)
                        <div class="relative hidden xl:block">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-(--muted)" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <input id="chat-search-input" type="search" placeholder="Filter messages..."
                                   class="h-10 w-44 rounded-xl border border-(--border) bg-(--bg) pl-8 pr-3 text-xs text-(--text) outline-none transition placeholder:text-(--muted) focus:w-56 focus:border-(--accent) focus:bg-(--surface)" />
                        </div>
                    @endif

                    {{-- Mini Overlapping Member Avatars --}}
                    <div class="hidden -space-x-2 md:flex" title="{{ $rosterMembers->count() }} active members">
                        @foreach($rosterMembers->take(3) as $m)
                            <div style="{{ $m->id == 2 ? 'background: #dbeafe; color: #1d4ed8;' : 'background: #18181b; color: #ffffff;' }}"
                                 class="grid h-8 w-8 place-items-center rounded-full border-2 border-(--surface) text-[10px] font-extrabold uppercase">
                                {{ strtoupper(substr($m->name, 0, 2)) }}
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('dashboard') }}"
                       class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-(--border) bg-(--bg) px-3 text-xs font-bold text-(--text-2) transition hover:bg-(--hover) hover:text-(--black) lg:hidden">
                        Dashboard
                    </a>

                    @if($targetLobby)
                        <a href="{{ route('task.index', $targetLobby->id) }}" aria-label="Task Board"
                           class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-(--border) bg-(--surface) px-3 text-xs font-bold text-(--black) transition hover:bg-(--hover) sm:px-3.5 sm:text-sm">
                            <svg class="h-4 w-4 text-(--text-2)" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                            <span class="hidden sm:inline">Task Board</span>
                        </a>
                    @endif

                    @if($currentChannel)
                        <a href="{{ route('chat.huddle', ['channel' => $currentChannel->id]) }}"
                           class="btn-accent inline-flex h-10 items-center gap-2 rounded-xl px-3.5 text-xs font-bold shadow-2xs sm:text-sm">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                            <span class="sm:hidden">Huddle</span>
                            <span class="hidden sm:inline">Join Huddle</span>
                        </a>
                    @endif
                </div>
            </header>

            {{-- Mobile Channel Quick-Switch Bar --}}
            @if($lobby->channels->count() > 1)
                <nav class="no-scrollbar flex shrink-0 gap-2 overflow-x-auto border-b border-(--border) bg-(--surface) px-3 py-2 lg:hidden" aria-label="Channels">
                    @foreach($lobby->channels as $roomChannel)
                        @php $isActive = $currentChannel?->id === $roomChannel->id; @endphp
                        <a href="{{ route('chat.index', ['lobby' => $lobby->id, 'channel' => $roomChannel->id]) }}"
                           class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $isActive ? 'btn-accent border-transparent' : 'border-(--border) bg-(--bg) text-(--text-2)' }}">
                            # {{ $roomChannel->name }}
                        </a>
                    @endforeach
                </nav>
            @endif

            @if($currentChannel)
                {{-- --- THE CHAT TIMELINE --- --}}
                <div id="chat-timeline" class="thin-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-5 sm:px-6">
                    <div class="mx-auto max-w-4xl">

                        {{-- Channel Welcome Banner --}}
                        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                             class="mb-6 flex flex-col justify-between gap-3 rounded-2xl p-4 sm:flex-row sm:items-center">
                            <div class="flex items-center gap-3">
                                <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                                     class="grid h-11 w-11 shrink-0 place-items-center rounded-xl font-mono text-lg font-extrabold text-(--black)">
                                    #
                                </div>
                                <div>
                                    <h4 class="text-sm font-extrabold text-(--black)">
                                        Welcome to #{{ $currentChannel->name }}
                                    </h4>
                                    <p class="text-xs text-(--text-2)">
                                        Verified workspace channel • Mention <span class="font-bold text-blue-600">@@timmy</span> anytime for AI project assistance.
                                    </p>
                                </div>
                            </div>

                            <span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;"
                                  class="w-fit shrink-0 rounded-full px-3 py-1 text-[11px] font-bold">
                                ⚡ Verified Secure
                            </span>
                        </div>

                        {{-- Messages Feed Wrapper (Preserved IDs & Classes for Live Poller) --}}
                        <div id="messages-wrapper" class="space-y-3.5">
                            @php
                                $lastDateLabel = null;
                                $prevSenderId = null;
                            @endphp

                            @forelse($currentChannel->messages ?? [] as $message)
                                @php
                                    $isMe = $message->user_id === auth()->id();
                                    $isTimmy = $message->user_id == 2;

                                    $msgDate = $message->created_at;
                                    if ($msgDate->isToday()) {
                                        $dateLabel = 'Today';
                                    } elseif ($msgDate->isYesterday()) {
                                        $dateLabel = 'Yesterday';
                                    } else {
                                        $dateLabel = $msgDate->format('M d, Y');
                                    }

                                    $showDateDivider = ($dateLabel !== $lastDateLabel);
                                    $isGrouped = (!$showDateDivider && $prevSenderId === $message->user_id);

                                    $lastDateLabel = $dateLabel;
                                    $prevSenderId = $message->user_id;
                                @endphp

                                @if($showDateDivider)
                                    <div class="my-4 flex items-center gap-3">
                                        <div class="h-px flex-1 bg-(--border)"></div>
                                        <span style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e5e7eb);"
                                              class="rounded-full px-3 py-0.5 text-[11px] font-bold text-(--muted)">
                                            {{ $dateLabel }}
                                        </span>
                                        <div class="h-px flex-1 bg-(--border)"></div>
                                    </div>
                                @endif

                                <div class="message-bubble group flex max-w-[90%] items-end gap-2.5 sm:max-w-[78%] {{ $isMe ? 'ml-auto flex-row-reverse' : '' }} {{ $isGrouped ? '-mt-2' : '' }}">
                                    @unless($isMe)
                                        @if(!$isGrouped)
                                            <div style="{{ $isTimmy ? 'background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd;' : 'background: #18181b; color: #ffffff;' }}"
                                                 class="grid h-8 w-8 shrink-0 select-none place-items-center rounded-xl text-xs font-extrabold uppercase">
                                                {{ strtoupper(substr($message->user->name ?? '?', 0, 2)) }}
                                            </div>
                                        @else
                                            <div class="w-8 shrink-0"></div>
                                        @endif
                                    @endunless

                                    <div class="min-w-0 {{ $isMe ? 'text-right' : '' }}">
                                        @if(!$isGrouped)
                                            <div class="mb-1 flex items-center gap-2 {{ $isMe ? 'flex-row-reverse' : '' }}">
                                                <span class="sender-name-label truncate text-xs font-bold {{ $isTimmy ? 'text-blue-700' : 'text-(--black)' }}">{{ $isMe ? 'You' : ($message->user->name ?? 'Anonymous') }}</span>
                                                @if($isTimmy)
                                                    <span style="background: #dbeafe; color: #1d4ed8;" class="rounded-md px-1.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wide">AI Copilot</span>
                                                @endif
                                                <span class="shrink-0 text-[11px] text-(--muted)">{{ $message->created_at->format('g:i A') }}</span>
                                            </div>
                                        @else
                                            <span class="sender-name-label sr-only">{{ $isMe ? 'You' : ($message->user->name ?? 'Anonymous') }}</span>
                                        @endif

                                        <div class="inline-flex max-w-full items-center gap-1.5 {{ $isMe ? 'flex-row-reverse' : '' }}">
                                            <div class="bubble {{ $isMe ? 'bubble-me' : ($isTimmy ? 'bubble-ai' : 'bubble-other') }}">{{ $message->content }}</div>

                                            {{-- Floating Hover Actions (Quote & Copy) --}}
                                            <div class="msg-actions hidden shrink-0 items-center gap-1 rounded-xl border border-(--border) bg-(--surface) p-1 shadow-xs sm:flex">
                                                <button type="button"
                                                        onclick="quoteMessage({{ \Illuminate\Support\Js::from($isMe ? 'You' : ($message->user->name ?? 'Partner')) }}, {{ \Illuminate\Support\Js::from($message->content) }})"
                                                        title="Quote in reply"
                                                        class="grid h-6 w-6 place-items-center rounded-lg text-(--text-2) transition hover:bg-(--hover) hover:text-(--black)">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                                    </svg>
                                                </button>
                                                <button type="button"
                                                        onclick="copyMessageText(this, {{ \Illuminate\Support\Js::from($message->content) }})"
                                                        title="Copy text"
                                                        class="grid h-6 w-6 place-items-center rounded-lg text-(--text-2) transition hover:bg-(--hover) hover:text-(--black)">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div id="empty-history-notice" class="rounded-2xl border border-dashed border-(--border) bg-(--surface) py-14 text-center">
                                    <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-(--bg) text-xl">💬</div>
                                    <p class="text-sm font-extrabold text-(--black)">#{{ $currentChannel->name }} is ready</p>
                                    <p class="mt-1 text-xs text-(--muted)">Start the conversation or tag <span class="font-bold text-blue-600">@@timmy</span> to brainstorm ideas!</p>
                                </div>
                            @endforelse
                        </div>

                    </div>
                </div>

                {{-- --- TYPING NOTIFIER --- --}}
                <div id="typing-container" class="hidden shrink-0 bg-(--bg) px-4 pb-2 sm:px-6">
                    <div class="mx-auto max-w-4xl">
                        <div class="animate-slide-up flex w-fit items-center gap-2 rounded-full border border-(--border) bg-(--surface) px-3.5 py-1.5 shadow-2xs">
                            <div class="flex items-center gap-1">
                                <span class="animate-bounce-slow-1 h-1.5 w-1.5 rounded-full bg-(--black)"></span>
                                <span class="animate-bounce-slow-2 h-1.5 w-1.5 rounded-full bg-(--black)"></span>
                                <span class="animate-bounce-slow-3 h-1.5 w-1.5 rounded-full bg-(--black)"></span>
                            </div>
                            <span id="typing-text" class="text-xs font-medium text-(--text-2)">You are typing...</span>
                        </div>
                    </div>
                </div>

                {{-- --- PRO MULTI-LINE CHAT COMPOSER BAR --- --}}
                <div class="shrink-0 border-t border-(--border) bg-(--surface) px-3 pt-2.5 sm:px-6" style="padding-bottom: max(.85rem, env(safe-area-inset-bottom));">
                    <div class="mx-auto max-w-4xl">
                        {{-- Quick AI Prompt Chips --}}
                        <div class="no-scrollbar mb-2 flex items-center gap-1.5 overflow-x-auto">
                            <span class="shrink-0 text-[11px] font-bold text-(--muted)">Quick AI:</span>
                            <button type="button" class="prompt-chip" data-prompt="@@timmy ">
                                @@timmy
                            </button>
                            <button type="button" class="prompt-chip" data-prompt="@@timmy buatkan breakdown fitur utama untuk proyek ini">
                                Breakdown fitur
                            </button>
                            <button type="button" class="prompt-chip" data-prompt="@@timmy bantu bagi pembagian tugas tim">
                                Bagi tugas tim
                            </button>
                            <button type="button" class="prompt-chip" data-prompt="@@timmy buatkan timeline & milestone pengerjaan">
                                Buat timeline
                            </button>
                            <button type="button" class="prompt-chip" data-prompt="@@timmy rangkum progres diskusi kita">
                                Rangkum diskusi
                            </button>
                        </div>

                        <form id="chat-form" action="{{ route('messages.store', ['channel' => $currentChannel->id]) }}" method="POST"
                              style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                              class="flex items-end gap-2 rounded-2xl p-1.5 transition focus-within:border-(--accent) focus-within:bg-(--surface) focus-within:ring-4 focus-within:ring-(--accent-ring)">
                            @csrf

                            <button type="button" id="mention-timmy-btn" title="Mention @@timmy AI"
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-xs font-extrabold text-blue-600 transition hover:bg-blue-50">
                                @@
                            </button>

                            <textarea id="message-input" name="content" rows="1" required enterkeyhint="send"
                                      placeholder="Message #{{ $currentChannel->name }} or tag @@timmy..."
                                      class="thin-scrollbar max-h-32 min-h-[40px] w-full flex-1 resize-none border-0 bg-transparent py-2 text-sm text-(--text) outline-none placeholder:text-(--muted) focus:ring-0 sm:text-[15px]"></textarea>

                            <button type="submit" aria-label="Send message"
                                    class="btn-accent inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl px-4 text-xs font-bold shadow-2xs sm:px-5 sm:text-sm">
                                <span class="hidden sm:inline">Send</span>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                </svg>
                            </button>
                        </form>

                        <div class="mt-1.5 hidden items-center justify-between px-1 text-[10px] text-(--muted) sm:flex">
                            <span>Press <strong class="font-semibold text-(--text-2)">Enter</strong> to send • <strong class="font-semibold text-(--text-2)">Shift + Enter</strong> for new line</span>
                            <span>Mention <strong class="font-semibold text-blue-600">@@timmy</strong> for instant AI project assistance</span>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
                    <div class="grid h-16 w-16 place-items-center rounded-3xl border border-(--border) bg-(--surface) text-3xl">💬</div>
                    <p class="max-w-xs text-sm text-(--text-2)">
                        This workspace has no active feeds. Click the <strong class="text-(--black)">+</strong> button in the sidebar to create one.
                    </p>
                    <button type="button" onclick="document.getElementById('drawer-open').click()"
                            class="btn-accent inline-flex min-h-11 items-center rounded-xl px-5 text-sm font-semibold lg:hidden">
                        Open menu
                    </button>
                </div>
            @endif

        </section>
    </div>

    <script>
        const themeRoot = document.getElementById('theme-root');
        const THEMES = ['theme-ink', 'theme-ocean', 'theme-warm'];

        const applyTheme = (name) => {
            if (!themeRoot) return;
            THEMES.forEach(t => themeRoot.classList.remove(t));
            themeRoot.classList.add(name);
            document.querySelectorAll('.theme-dot').forEach(dot => {
                dot.classList.toggle('active', dot.dataset.themePick === name);
            });
        };

        let savedTheme = 'theme-ink';
        try {
            const stored = localStorage.getItem('chat-workspace-theme');
            if (THEMES.includes(stored)) savedTheme = stored;
        } catch (e) {}
        applyTheme(savedTheme);

        document.querySelectorAll('.theme-dot').forEach(dot => {
            dot.addEventListener('click', () => {
                const picked = dot.dataset.themePick;
                if (THEMES.includes(picked)) {
                    applyTheme(picked);
                    try { localStorage.setItem('chat-workspace-theme', picked); } catch (e) {}
                }
            });
        });

        function autoResizeComposer(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 128) + 'px';
        }

        function quoteMessage(sender, text) {
            const input = document.getElementById('message-input');
            if (!input) return;
            const snippet = String(text || '').trim().slice(0, 90);
            input.value = `> ${sender}: "${snippet}${text.length > 90 ? '...' : ''}"\n`;
            autoResizeComposer(input);
            input.focus();
        }

        function copyMessageText(btn, text) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(String(text || '')).then(() => {
                const orig = btn.innerHTML;
                btn.innerHTML = `<svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>`;
                setTimeout(() => { btn.innerHTML = orig; }, 1200);
            }).catch(() => {});
        }

        document.addEventListener('DOMContentLoaded', () => {
            const splash = document.getElementById('chat-splash');
            let seen = false;
            try { seen = sessionStorage.getItem('splash_seen') === '1'; } catch (e) {}
            if (seen) {
                splash?.remove();
            } else if (splash) {
                setTimeout(() => {
                    splash.classList.add('hide');
                    try { sessionStorage.setItem('splash_seen', '1'); } catch (e) {}
                    setTimeout(() => splash.remove(), 550);
                }, 1300);
            }

            const drawer = document.getElementById('chat-drawer');
            const backdrop = document.getElementById('drawer-backdrop');
            const openBtn = document.getElementById('drawer-open');
            const closeBtn = document.getElementById('drawer-close');

            const openDrawer = () => {
                drawer?.classList.add('open');
                backdrop?.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            };
            const closeDrawer = () => {
                drawer?.classList.remove('open');
                backdrop?.classList.add('hidden');
                document.body.style.overflow = '';
            };
            openBtn?.addEventListener('click', openDrawer);
            closeBtn?.addEventListener('click', closeDrawer);
            backdrop?.addEventListener('click', closeDrawer);
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDrawer(); });

            const messageInput = document.getElementById('message-input');
            const chatForm = document.getElementById('chat-form');
            const typingContainer = document.getElementById('typing-container');
            const typingText = document.getElementById('typing-text');
            const chatTimeline = document.getElementById('chat-timeline');
            const searchInput = document.getElementById('chat-search-input');

            document.querySelectorAll('.prompt-chip').forEach(chip => {
                chip.addEventListener('click', () => {
                    if (!messageInput) return;
                    messageInput.value = chip.dataset.prompt || '';
                    autoResizeComposer(messageInput);
                    messageInput.focus();
                });
            });

            document.getElementById('mention-timmy-btn')?.addEventListener('click', () => {
                if (!messageInput) return;
                const prefix = messageInput.value && !messageInput.value.endsWith(' ') ? ' ' : '';
                messageInput.value += `${prefix}@@timmy `;
                autoResizeComposer(messageInput);
                messageInput.focus();
            });

            // Enter to send, Shift+Enter for new line
            messageInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (messageInput.value.trim().length > 0) {
                        chatForm?.requestSubmit();
                    }
                }
            });

            // Live search filter in channel
            searchInput?.addEventListener('input', () => {
                const q = searchInput.value.trim().toLowerCase();
                document.querySelectorAll('#messages-wrapper .message-bubble').forEach(row => {
                    const content = row.innerText.toLowerCase();
                    row.style.display = (!q || content.includes(q)) ? '' : 'none';
                });
            });

            if (!chatTimeline) return;

            chatTimeline.scrollTop = chatTimeline.scrollHeight;

            const channelId = @json($currentChannel?->id ?? null);
            const currentUrl = window.location.href;

            setInterval(async () => {
                // Skip overwriting DOM while user is actively filtering via search box
                if (searchInput && searchInput.value.trim().length > 0) return;

                try {
                    const response = await fetch(currentUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    if (response.ok) {
                        const htmlText = await response.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(htmlText, 'text/html');
                        const incomingWrapper = doc.getElementById('messages-wrapper');
                        const currentWrapper = document.getElementById('messages-wrapper');

                        if (incomingWrapper && currentWrapper) {
                            if (incomingWrapper.innerHTML.trim() !== currentWrapper.innerHTML.trim()) {
                                const currentCount = currentWrapper.querySelectorAll('.message-bubble').length;
                                const incomingBubbles = incomingWrapper.querySelectorAll('.message-bubble');
                                const incomingCount = incomingBubbles.length;

                                if (incomingCount > currentCount) {
                                    const lastIncomingBubble = incomingBubbles[incomingCount - 1];
                                    const nameSpan = lastIncomingBubble.querySelector('.sender-name-label');
                                    const isMessageFromMe = nameSpan ? nameSpan.innerText.trim() === 'You' : false;

                                    if (!isMessageFromMe) {
                                        playNotificationSound();

                                        if (channelId) {
                                            fetch(`/channels/${channelId}/read`, {
                                                method: 'POST',
                                                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                                            }).catch(() => {});
                                        }
                                    }
                                }

                                const isScrolledToBottom = (chatTimeline.scrollHeight - chatTimeline.clientHeight - chatTimeline.scrollTop) < 90;
                                currentWrapper.innerHTML = incomingWrapper.innerHTML;

                                if (typingContainer) {
                                    typingContainer.classList.add('hidden');
                                }

                                if (isScrolledToBottom) {
                                    chatTimeline.scrollTop = chatTimeline.scrollHeight;
                                }
                            }
                        }
                    }
                } catch (err) {
                    console.debug('Background sync cycle paused temporarily.');
                }
            }, 1000);

            if (chatForm && messageInput) {
                chatForm.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const textValue = messageInput.value.trim();
                    if (!textValue) return;

                    const formData = new FormData(chatForm);
                    const actionUrl = chatForm.getAttribute('action');

                    if (typingText && typingContainer) {
                        typingText.innerText = textValue.toLowerCase().includes('@@timmy')
                            ? "Timmy is thinking..."
                            : "Sending message...";
                        typingContainer.classList.remove('hidden');
                    }

                    messageInput.value = '';
                    autoResizeComposer(messageInput);

                    try {
                        await fetch(actionUrl, {
                            method: 'POST',
                            body: formData,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });

                        chatTimeline.scrollTop = chatTimeline.scrollHeight;
                    } catch (error) {
                        console.error('Failed to dispatch feed entry data package.', error);
                    }
                });
            }

            let typingTimeout;
            if (messageInput && typingContainer && typingText) {
                messageInput.addEventListener('input', () => {
                    autoResizeComposer(messageInput);

                    if (messageInput.value.trim().length > 0) {
                        const isTimmy = messageInput.value.toLowerCase().includes('@@timmy');
                        typingText.innerText = isTimmy ? "Timmy is listening..." : "You are typing...";
                        typingContainer.classList.remove('hidden');
                    } else {
                        typingContainer.classList.add('hidden');
                    }

                    clearTimeout(typingTimeout);
                    typingTimeout = setTimeout(() => {
                        typingContainer.classList.add('hidden');
                    }, 2000);
                });
            }
        });
    </script>
</x-app-layout>