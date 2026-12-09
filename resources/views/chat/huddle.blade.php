<x-app-layout>
    <style>
        @keyframes huddleRise {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: none; }
        }
        .huddle-card {
            background: var(--surface, #ffffff);
            border: 1px solid var(--border, #e5e7eb);
            border-radius: 22px;
            box-shadow: 0 20px 45px -24px rgba(24, 24, 27, 0.14);
            animation: huddleRise .35s ease forwards;
        }
        #jitsi-container,
        #jitsi-container iframe {
            width: 100% !important;
            height: 100% !important;
            display: block;
            border: 0;
        }
        .h-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 38px;
            padding: 0 14px;
            border-radius: 12px;
            font-size: .78rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, border-color .15s, transform .1s;
        }
        .h-btn:active { transform: scale(.97); }
        .h-btn-ghost {
            background: var(--bg, #f8fafc);
            color: var(--text, #18181b);
            border: 1px solid var(--border, #e5e7eb);
        }
        .h-btn-ghost:hover { background: var(--hover, #f4f4f5); }
        .h-btn-dark {
            background: var(--btn, #18181b);
            color: #ffffff;
            border: 1px solid var(--btn, #18181b);
        }
        .h-btn-dark:hover { background: #27272a; }
    </style>

    @php
        $backUrl = url()->previous() !== url()->current()
            ? url()->previous()
            : route('dashboard');
    @endphp

    <div style="background: var(--bg, #f8fafc); min-height: calc(100vh - 4rem);"
         class="flex flex-col items-center justify-center px-3 py-3 sm:px-6 sm:py-4">

        {{-- Hidden Waiting Audio Track --}}
        <audio id="huddle-audio" src="{{ asset('sounds/Huddle.mp3') }}" preload="auto"></audio>

        <div style="height: calc(100vh - 6.5rem); min-height: 560px;"
             class="huddle-card flex w-full max-w-6xl flex-col overflow-hidden">

            {{-- Clean Light-Mode Header --}}
            <div style="background: var(--surface, #ffffff); border-bottom: 1px solid var(--border, #e5e7eb);"
                 class="flex shrink-0 flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
                <div class="flex items-center gap-3">
                    <div style="background: #ecfdf5; border: 1px solid #a7f3d0;"
                         class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </div>

                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-extrabold tracking-tight text-(--black) sm:text-base">
                                Live Channel Huddle
                            </h2>
                            <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;"
                                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                                Connected
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-(--text-2)">
                            Channel ID: <span class="font-mono font-bold text-(--black)">#{{ $channelId }}</span>
                            <span class="mx-1.5 text-(--muted)">•</span>
                            <span>Encrypted Voice & Screen Share</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Mute/Unmute Waiting Tone --}}
                    <button type="button" id="toggle-tone-btn" class="h-btn h-btn-ghost" title="Toggle waiting ringtone">
                        <span id="tone-icon">🔔</span>
                        <span id="tone-label" class="hidden sm:inline">Tone On</span>
                    </button>

                    {{-- Fallback Open in New Tab --}}
                    <a href="https://meet.jit.si/LobbyHuddle-Channel-{{ $channelId }}"
                       target="_blank" rel="noopener noreferrer"
                       class="h-btn h-btn-ghost hidden md:inline-flex"
                       title="Open meeting in new browser tab">
                        Open Tab ↗
                    </a>

                    <a href="{{ $backUrl }}" class="h-btn h-btn-dark">
                        ← Back to Chat
                    </a>
                </div>
            </div>

            {{-- Video / Audio Stage --}}
            <div style="background: #141414; min-height: 0;" class="relative flex-1 overflow-hidden">
                {{-- Initial Boot Loader (Auto-hides once iframe loads) --}}
                <div id="jitsi-boot-loader"
                     style="background: var(--bg, #f8fafc);"
                     class="pointer-events-none absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 transition-opacity duration-300">
                    <div class="h-7 w-7 animate-spin rounded-full border-2 border-zinc-900 border-t-transparent"></div>
                    <p class="text-xs font-bold text-(--text-2)">Preparing Huddle room #{{ $channelId }}...</p>
                </div>

                {{-- Jitsi Meet Embed Container --}}
                <div id="jitsi-container" class="h-full w-full"></div>

                {{-- Non-Blocking Floating Waiting Pill --}}
                <div id="waiting-status"
                     class="pointer-events-none absolute left-1/2 top-4 z-20 hidden -translate-x-1/2">
                    <div style="background: rgba(255, 255, 255, 0.94); border: 1px solid #e5e7eb;"
                         class="flex items-center gap-2.5 rounded-full px-4 py-2 shadow-lg backdrop-blur-md">
                        <div class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></div>
                        <span class="whitespace-nowrap text-xs font-bold text-(--black)">
                            Waiting for teammates to join...
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://meet.jit.si/external_api.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const domain = "meet.jit.si";
            const channelId = @json($channelId);
            const userName = @json(auth()->user()->name ?? 'Team Member');
            const backUrl = @json($backUrl);

            const audio = document.getElementById('huddle-audio');
            const waitingStatus = document.getElementById('waiting-status');
            const bootLoader = document.getElementById('jitsi-boot-loader');
            const toggleToneBtn = document.getElementById('toggle-tone-btn');
            const toneIcon = document.getElementById('tone-icon');
            const toneLabel = document.getElementById('tone-label');

            let audioUnlocked = false;
            let toneEnabled = true;
            let waitingActive = false;
            let hasJoinedConference = false;

            function unlockAudio() {
                if (audioUnlocked || !audio) return;
                audio.play()
                    .then(() => {
                        audio.pause();
                        audio.currentTime = 0;
                        audioUnlocked = true;
                    })
                    .catch(() => {});
            }

            document.addEventListener('click', unlockAudio, { once: true });
            document.addEventListener('keydown', unlockAudio, { once: true });

            toggleToneBtn?.addEventListener('click', () => {
                toneEnabled = !toneEnabled;
                if (toneIcon) toneIcon.textContent = toneEnabled ? '🔔' : '🔕';
                if (toneLabel) toneLabel.textContent = toneEnabled ? 'Tone On' : 'Tone Muted';

                if (!toneEnabled && audio) {
                    audio.pause();
                    audio.currentTime = 0;
                } else if (toneEnabled && waitingActive && audioUnlocked && audio) {
                    audio.loop = true;
                    audio.play().catch(() => {});
                }
            });

            const api = new JitsiMeetExternalAPI(domain, {
                roomName: `LobbyHuddle-Channel-${channelId}`,
                width: "100%",
                height: "100%",
                parentNode: document.getElementById("jitsi-container"),
                userInfo: { displayName: userName },

                configOverwrite: {
                    startWithAudioMuted: false,
                    startWithVideoMuted: true,
                    prejoinPageEnabled: false,
                    disableWelcomePage: true
                },

                interfaceConfigOverwrite: {
                    TOOLBAR_BUTTONS: [
                        'microphone',
                        'camera',
                        'desktop',
                        'fullscreen',
                        'chat',
                        'hangup',
                        'raisehand'
                    ]
                }
            });

            const iframeEl = api.getIFrame();
            if (iframeEl) {
                iframeEl.addEventListener('load', () => {
                    bootLoader?.classList.add('opacity-0');
                    setTimeout(() => bootLoader?.remove(), 350);
                });
            }
            setTimeout(() => {
                bootLoader?.classList.add('opacity-0');
                setTimeout(() => bootLoader?.remove(), 350);
            }, 2500);

            function startWaiting() {
                if (!hasJoinedConference || waitingActive) return;
                waitingActive = true;

                waitingStatus?.classList.remove('hidden');

                if (toneEnabled && audioUnlocked && audio) {
                    audio.loop = true;
                    audio.play().catch(() => {});
                }
            }

            function stopWaiting() {
                waitingActive = false;
                waitingStatus?.classList.add('hidden');

                if (audio) {
                    audio.pause();
                    audio.currentTime = 0;
                }
            }

            function checkState() {
                if (!hasJoinedConference) return;
                const count = api.getNumberOfParticipants();
                if (count <= 1) {
                    startWaiting();
                } else {
                    stopWaiting();
                }
            }

            api.addEventListener('videoConferenceJoined', () => {
                hasJoinedConference = true;
                bootLoader?.remove();
                setTimeout(checkState, 1200);
            });

            api.addEventListener('participantJoined', () => {
                stopWaiting();
            });

            api.addEventListener('participantLeft', () => {
                setTimeout(checkState, 1000);
            });

            api.addEventListener('videoConferenceLeft', () => {
                stopWaiting();
                window.location.href = backUrl;
            });
        });
    </script>
</x-app-layout>