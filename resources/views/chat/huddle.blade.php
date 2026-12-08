<x-app-layout>
    @php
        $exitUrl = url()->previous() !== url()->current()
            ? url()->previous()
            : route('dashboard'); // Replace with your channel route, e.g., route('channels.show', $channelId)
    @endphp

    {{-- Main Background: #F7F7F5 | Primary Text: #242524 --}}
    <div class="bg-[#F7F7F5] min-h-screen text-[#242524] flex flex-col items-center justify-center p-4">

        <audio id="huddle-audio" src="{{ asset('sounds/Huddle.mp3') }}" loop preload="auto"></audio>

        {{-- Surface: #FFFFFF | Border: #E1E1DE --}}
        <div class="w-full max-w-5xl bg-[#FFFFFF] border border-[#E1E1DE] rounded-2xl shadow-sm overflow-hidden flex flex-col h-[82vh]">

            {{-- Header --}}
            <div class="px-6 py-4 bg-[#FFFFFF] border-b border-[#E1E1DE] flex items-center justify-between">
                <div class="flex items-center gap-3">
                    {{-- Success Badge: #E8F5EC bg / #4CAF72 dot --}}
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E8F5EC] text-[#242524] text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-[#4CAF72] animate-pulse"></span>
                        Live
                    </span>

                    <div>
                        <h2 class="text-sm font-bold text-[#242524] leading-tight">
                            Channel Huddle
                        </h2>
                        <p class="text-xs text-[#747674] mt-0.5">
                            Channel <span class="text-[#4E83C4] font-mono font-medium">#{{ $channelId }}</span>
                        </p>
                    </div>
                </div>

                {{-- Secondary Action Button: #F4F4F2 bg, #E1E1DE border, #EEEEEC hover --}}
                <a href="{{ $exitUrl }}" id="leave-btn"
                   class="px-4 py-2 bg-[#F4F4F2] hover:bg-[#EEEEEC] active:bg-[#E5E5E2] border border-[#E1E1DE] text-[#242524] text-xs font-semibold rounded-xl transition-colors">
                    ← Back to Chat
                </a>
            </div>

            {{-- Video Area (Soft Black #202120 fits your palette without harsh #000 contrast) --}}
            <div class="flex-1 bg-[#202120] relative">
                <div id="jitsi-container" class="w-full h-full"></div>

                {{-- Non-blocking Floating Waiting Pill --}}
                <div id="waiting-status"
                     class="hidden pointer-events-none absolute top-4 left-1/2 -translate-x-1/2 z-10">
                    <div class="bg-[#FFFFFF]/95 border border-[#E1E1DE] px-4 py-2 rounded-full flex items-center gap-2.5 shadow-md backdrop-blur-sm">
                        <span class="w-3.5 h-3.5 border-2 border-[#4E83C4] border-t-transparent rounded-full animate-spin"></span>
                        <span class="text-xs font-medium text-[#242524]">
                            Waiting for others to join...
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://meet.jit.si/external_api.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const channelId = @json($channelId);
            const userName  = @json(auth()->user()->name ?? 'Team Member');
            const exitUrl   = @json($exitUrl);

            const audio         = document.getElementById('huddle-audio');
            const waitingBanner = document.getElementById('waiting-status');
            let isWaiting       = false;

            const syncWaitingState = (alone) => {
                isWaiting = alone;
                waitingBanner.classList.toggle('hidden', !alone);

                if (alone) {
                    audio?.play().catch(() => {});
                } else if (audio) {
                    audio.pause();
                    audio.currentTime = 0;
                }
            };

            ['click', 'keydown'].forEach(evt => {
                document.addEventListener(evt, () => {
                    if (isWaiting && audio?.paused) {
                        audio.play().catch(() => {});
                    }
                }, { once: true });
            });

            const api = new JitsiMeetExternalAPI('meet.jit.si', {
                roomName: `LobbyHuddle-Channel-${channelId}`,
                width: '100%',
                height: '100%',
                parentNode: document.getElementById('jitsi-container'),
                userInfo: { displayName: userName },
                configOverwrite: {
                    startWithAudioMuted: false,
                    startWithVideoMuted: true,
                    prejoinPageEnabled: false,
                    disableWelcomePage: true,
                },
                interfaceConfigOverwrite: {
                    TOOLBAR_BUTTONS: [
                        'microphone', 'camera', 'desktop',
                        'fullscreen', 'chat', 'hangup', 'raisehand'
                    ]
                }
            });

            const evaluateParticipants = () => {
                syncWaitingState(api.getNumberOfParticipants() <= 1);
            };

            api.addEventListeners({
                videoConferenceJoined: evaluateParticipants,
                participantJoined: evaluateParticipants,
                participantLeft: evaluateParticipants,
                videoConferenceLeft: () => {
                    syncWaitingState(false);
                    window.location.href = exitUrl;
                }
            });

            document.getElementById('leave-btn').addEventListener('click', () => {
                api.dispose();
            });
        });
    </script>
</x-app-layout>