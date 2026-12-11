<x-app-layout>
    @php
        $exitUrl = url()->previous() !== url()->current()
            ? url()->previous()
            : route('dashboard');

        $user = auth()->user();
        $userAvatar = $user->profile_photo_url ?? ($user->avatar ? asset('storage/' . $user->avatar) : null);
    @endphp

    <div class="bg-[#F7F7F5] min-h-screen text-[#242524] flex flex-col items-center justify-center p-4">
        <audio id="huddle-audio" src="{{ asset('sounds/Huddle.mp3') }}" loop preload="auto"></audio>

        <div class="w-full max-w-5xl bg-[#FFFFFF] border border-[#E1E1DE] rounded-2xl shadow-sm overflow-hidden flex flex-col h-[82vh]">

            {{-- Header --}}
            <div class="px-6 py-4 bg-[#FFFFFF] border-b border-[#E1E1DE] flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E8F5EC] text-[#242524] text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-[#4CAF72] animate-pulse"></span>
                        Live
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-[#242524]">Channel Huddle</h2>
                        <p class="text-xs text-[#747674]">
                            Channel <span class="text-[#4E83C4] font-mono">#{{ $channelId }}</span>
                        </p>
                    </div>
                </div>

                <a href="{{ $exitUrl }}" id="leave-btn"
                   class="px-4 py-2 bg-[#F4F4F2] hover:bg-[#EEEEEC] border border-[#E1E1DE] text-[#242524] text-xs font-semibold rounded-xl transition-colors">
                    ← Back to Chat
                </a>
            </div>

            {{-- Participant Video Grid --}}
            <div class="flex-1 bg-[#202120] p-4 relative overflow-y-auto">
                <div id="video-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4 h-full">
                    {{-- Local Tile --}}
                    <div class="relative bg-[#3A3B3A] rounded-xl overflow-hidden flex items-center justify-center border border-white/10">
                        <video id="local-video" autoplay muted playsinline class="w-full h-full object-cover hidden"></video>

                        <div id="local-avatar" class="flex items-center justify-center">
                            @if($userAvatar)
                                <img src="{{ $userAvatar }}"
                                     alt="{{ $user->name }}"
                                     class="w-20 h-20 rounded-full object-cover border-2 border-white/15 shadow-sm">
                            @else
                                <div class="w-20 h-20 rounded-full bg-[#252625] text-[#FFFFFF] flex items-center justify-center font-bold text-xl border border-white/10">
                                    {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-md bg-[#202120]/80 text-[#FFFFFF] text-xs font-medium">
                            {{ $user->name ?? 'You' }} (You)
                        </span>
                    </div>
                </div>

                {{-- Waiting Pill --}}
                <div id="waiting-status"
                     class="pointer-events-none absolute top-4 left-1/2 -translate-x-1/2 z-10">
                    <div class="bg-[#FFFFFF]/95 border border-[#E1E1DE] px-4 py-2 rounded-full flex items-center gap-2.5 shadow-md">
                        <span class="w-3.5 h-3.5 border-2 border-[#4E83C4] border-t-transparent rounded-full animate-spin"></span>
                        <span class="text-xs font-medium text-[#242524]">Waiting for others to join...</span>
                    </div>
                </div>
            </div>

            {{-- Custom Bottom Control Bar --}}
            <div class="px-6 py-3.5 bg-[#FFFFFF] border-t border-[#E1E1DE] flex items-center justify-center gap-3">
                <button id="toggle-mic" type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F4F2] hover:bg-[#EEEEEC] border border-[#E1E1DE] text-[#242524] text-xs font-semibold transition-colors">
                    Mic On
                </button>
                <button id="toggle-cam" type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F4F2] hover:bg-[#EEEEEC] border border-[#E1E1DE] text-[#242524] text-xs font-semibold transition-colors">
                    Camera Off
                </button>
                <button id="share-screen" type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F4F2] hover:bg-[#EEEEEC] border border-[#E1E1DE] text-[#242524] text-xs font-semibold transition-colors">
                    Share Screen
                </button>
                <button id="hangup-btn" type="button"
                        class="px-4 py-2 rounded-xl bg-[#D85C5C] hover:opacity-90 text-[#FFFFFF] text-xs font-semibold transition-opacity">
                    Leave Huddle
                </button>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const channelId = @json($channelId);
            const currentUserId = @json(auth()->id());
            const exitUrl = @json($exitUrl);

            const audio = document.getElementById('huddle-audio');
            const waitingStatus = document.getElementById('waiting-status');
            const videoGrid = document.getElementById('video-grid');
            const localVideo = document.getElementById('local-video');
            const localAvatar = document.getElementById('local-avatar');

            const rtcConfig = {
                iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
            };

            const peers = {};
            const peerVideoState = {}; // Tracks whether a remote peer's camera/screen is visible
            let localStream = null;
            let camEnabled = false;
            let micEnabled = true;
            let screenSharing = false;

            try {
                localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
                localStream.getVideoTracks().forEach(t => t.enabled = false);
                localVideo.srcObject = localStream;
            } catch (err) {
                alert('Microphone/camera permission is required for the huddle.');
                return;
            }

            const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            }[m]));

            const renderAvatarHtml = (user) => {
                const safeName = escapeHtml(user.name || 'User');
                if (user.avatar) {
                    return `<img src="${escapeHtml(user.avatar)}" alt="${safeName}" class="w-20 h-20 rounded-full object-cover border-2 border-white/15 shadow-sm">`;
                }
                const initial = safeName.charAt(0).toUpperCase();
                return `<div class="w-20 h-20 rounded-full bg-[#252625] text-[#FFFFFF] flex items-center justify-center font-bold text-xl border border-white/10">${initial}</div>`;
            };

            const syncPeerVideoVisibility = (userId, isVisible) => {
                peerVideoState[userId] = isVisible;
                const tile = document.getElementById(`peer-${userId}`);
                if (!tile) return;
                tile.querySelector('video')?.classList.toggle('hidden', !isVisible);
                tile.querySelector('.peer-avatar')?.classList.toggle('hidden', isVisible);
            };

            const updateWaitingUI = () => {
                const alone = Object.keys(peers).length === 0;
                waitingStatus.classList.toggle('hidden', !alone);
                if (alone) {
                    audio?.play().catch(() => {});
                } else {
                    audio?.pause();
                    if (audio) audio.currentTime = 0;
                }
            };

            const removePeer = (userId) => {
                if (peers[userId]) {
                    peers[userId].close();
                    delete peers[userId];
                }
                delete peerVideoState[userId];
                document.getElementById(`peer-${userId}`)?.remove();
                updateWaitingUI();
            };

            const createPeerConnection = (user, initiator, presenceChannel) => {
                const pc = new RTCPeerConnection(rtcConfig);
                peers[user.id] = pc;

                localStream.getTracks().forEach(track => pc.addTrack(track, localStream));

                pc.onicecandidate = ({ candidate }) => {
                    if (candidate) {
                        presenceChannel.whisper('signal', {
                            to: user.id,
                            from: currentUserId,
                            candidate
                        });
                    }
                };

                pc.ontrack = ({ streams: [remoteStream] }) => {
                    if (document.getElementById(`peer-${user.id}`)) return;

                    const isVideoActive = Boolean(peerVideoState[user.id]);
                    const tile = document.createElement('div');
                    tile.id = `peer-${user.id}`;
                    tile.className = 'relative bg-[#3A3B3A] rounded-xl overflow-hidden flex items-center justify-center border border-white/10';
                    tile.innerHTML = `
                        <video autoplay playsinline class="w-full h-full object-cover ${isVideoActive ? '' : 'hidden'}"></video>
                        <div class="peer-avatar flex items-center justify-center ${isVideoActive ? 'hidden' : ''}">
                            ${renderAvatarHtml(user)}
                        </div>
                        <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-md bg-[#202120]/80 text-[#FFFFFF] text-xs font-medium">
                            ${escapeHtml(user.name)}
                        </span>
                    `;
                    tile.querySelector('video').srcObject = remoteStream;
                    videoGrid.appendChild(tile);
                    updateWaitingUI();
                };

                if (initiator) {
                    pc.onnegotiationneeded = async () => {
                        const offer = await pc.createOffer();
                        await pc.setLocalDescription(offer);
                        presenceChannel.whisper('signal', {
                            to: user.id,
                            from: currentUserId,
                            sdp: pc.localDescription
                        });
                    };
                }

                return pc;
            };

            // Join Laravel Echo Presence Channel
            const channel = window.Echo.join(`huddle.${channelId}`);

            channel
                .here((users) => {
                    users.filter(u => u.id !== currentUserId).forEach(user => {
                        createPeerConnection(user, true, channel);
                    });
                    updateWaitingUI();
                })
                .joining((user) => {
                    if (!peers[user.id]) {
                        createPeerConnection(user, false, channel);
                    }
                    // Tell the newcomer whether our camera/screen is currently active
                    channel.whisper('cam-toggle', {
                        from: currentUserId,
                        enabled: camEnabled || screenSharing
                    });
                    updateWaitingUI();
                })
                .leaving((user) => removePeer(user.id))
                .listenForWhisper('cam-toggle', (data) => {
                    syncPeerVideoVisibility(data.from, data.enabled);
                })
                .listenForWhisper('signal', async (data) => {
                    if (data.to !== currentUserId) return;

                    const pc = peers[data.from];
                    if (!pc) return;

                    if (data.sdp) {
                        await pc.setRemoteDescription(new RTCSessionDescription(data.sdp));
                        if (data.sdp.type === 'offer') {
                            const answer = await pc.createAnswer();
                            await pc.setLocalDescription(answer);
                            channel.whisper('signal', {
                                to: data.from,
                                from: currentUserId,
                                sdp: pc.localDescription
                            });
                        }
                    } else if (data.candidate) {
                        await pc.addIceCandidate(new RTCIceCandidate(data.candidate));
                    }
                });

            // Controls
            document.getElementById('toggle-mic').addEventListener('click', (e) => {
                micEnabled = !micEnabled;
                localStream.getAudioTracks().forEach(t => t.enabled = micEnabled);
                e.target.textContent = micEnabled ? 'Mic On' : 'Mic Muted';
                e.target.classList.toggle('bg-[#FBEAEA]', !micEnabled);
                e.target.classList.toggle('text-[#D85C5C]', !micEnabled);
            });

            document.getElementById('toggle-cam').addEventListener('click', (e) => {
                camEnabled = !camEnabled;
                localStream.getVideoTracks().forEach(t => t.enabled = camEnabled);

                const showLocalVideo = camEnabled || screenSharing;
                localVideo.classList.toggle('hidden', !showLocalVideo);
                localAvatar.classList.toggle('hidden', showLocalVideo);
                e.target.textContent = camEnabled ? 'Camera On' : 'Camera Off';

                channel.whisper('cam-toggle', { from: currentUserId, enabled: showLocalVideo });
            });

            document.getElementById('share-screen').addEventListener('click', async () => {
                try {
                    const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true });
                    const screenTrack = screenStream.getVideoTracks()[0];
                    screenSharing = true;

                    Object.values(peers).forEach(pc => {
                        const sender = pc.getSenders().find(s => s.track?.kind === 'video');
                        sender?.replaceTrack(screenTrack);
                    });

                    localVideo.srcObject = screenStream;
                    localVideo.classList.remove('hidden');
                    localAvatar.classList.add('hidden');
                    channel.whisper('cam-toggle', { from: currentUserId, enabled: true });

                    screenTrack.onended = () => {
                        screenSharing = false;
                        const camTrack = localStream.getVideoTracks()[0];
                        Object.values(peers).forEach(pc => {
                            const sender = pc.getSenders().find(s => s.track?.kind === 'video');
                            sender?.replaceTrack(camTrack);
                        });
                        localVideo.srcObject = localStream;
                        localVideo.classList.toggle('hidden', !camEnabled);
                        localAvatar.classList.toggle('hidden', camEnabled);
                        channel.whisper('cam-toggle', { from: currentUserId, enabled: camEnabled });
                    };
                } catch (err) {
                    // User cancelled screen share prompt
                }
            });

            const leaveHuddle = () => {
                Object.keys(peers).forEach(removePeer);
                localStream?.getTracks().forEach(t => t.stop());
                window.Echo.leave(`huddle.${channelId}`);
                window.location.href = exitUrl;
            };

            document.getElementById('hangup-btn').addEventListener('click', leaveHuddle);
            document.getElementById('leave-btn').addEventListener('click', (e) => {
                e.preventDefault();
                leaveHuddle();
            });
        });
    </script>
</x-app-layout>