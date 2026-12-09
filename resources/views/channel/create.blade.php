<x-app-layout>

<style>
    @keyframes chRise {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: none; }
    }
    .ch-rise { opacity: 0; animation: chRise .4s ease forwards; }
    .ch-rise-1 { animation-delay: .04s; }
    .ch-rise-2 { animation-delay: .10s; }

    /* Explicit Full-Width Responsive Grid (Tidak terpengaruh build Tailwind) */
    .ch-wrap {
        width: 100%;
        max-width: 68rem;
        margin: 0 auto;
        padding: 1.5rem 1rem 4rem;
    }
    @media (min-width: 640px) {
        .ch-wrap { padding: 1.75rem 1.5rem 4rem; }
    }

    .ch-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
        width: 100%;
        margin-top: 1.5rem;
    }
    @media (min-width: 1024px) {
        .ch-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
        }
    }

    .ch-card {
        width: 100%;
        background: var(--surface, #ffffff);
        border: 1px solid var(--border, #e5e7eb);
        border-radius: 22px;
    }
    .ch-label {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--text-2, #52525b);
    }
    .ch-input {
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
    .ch-input::placeholder { color: var(--muted, #9ca3af); }
    .ch-input:focus {
        border-color: var(--btn, #18181b);
        background: var(--surface, #ffffff);
        box-shadow: 0 0 0 4px rgba(24, 24, 27, 0.06);
    }
    .ch-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 20px;
        border-radius: 13px;
        font-size: .875rem;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s, transform .1s, opacity .15s;
    }
    .ch-btn:active { transform: scale(.98); }
    .ch-btn-primary { background: var(--btn, #18181b); color: #ffffff; }
    .ch-btn-primary:hover { background: #27272a; }
    .ch-btn-ghost {
        background: var(--surface, #ffffff);
        color: var(--text, #18181b);
        border: 1px solid var(--border, #e5e7eb);
    }
    .ch-btn-ghost:hover { background: var(--hover, #f4f4f5); }

    .preset-chip {
        padding: 6px 12px;
        border-radius: 9999px;
        font-size: .75rem;
        font-weight: 600;
        border: 1px solid var(--border, #e5e7eb);
        background: var(--bg, #f8fafc);
        color: var(--text-2, #52525b);
        cursor: pointer;
        transition: all .15s ease;
    }
    .preset-chip:hover {
        border-color: #18181b;
        color: #18181b;
        background: #ffffff;
    }
</style>

@php
    $presets = [
        ['name' => 'announcements', 'desc' => 'Important milestones, deadlines, and host updates.'],
        ['name' => 'frontend-dev', 'desc' => 'UI components, styling, and client-side integration.'],
        ['name' => 'backend-api', 'desc' => 'Database schema, API endpoints, and server logic.'],
        ['name' => 'ui-ux-design', 'desc' => 'Wireframes, prototypes, and design feedback.'],
        ['name' => 'resources-links', 'desc' => 'Shared docs, GitHub repos, and reference links.'],
    ];
@endphp

<div class="ch-wrap">
    {{-- Header --}}
    <header class="ch-rise ch-rise-1">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('chat.index', $lobby->id) }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to {{ $lobby->name }}
            </a>

            <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;"
                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Lobby #{{ $lobby->id }}
            </span>
        </div>

        <div class="mt-4">
            <h1 class="text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
                Create a New Channel
            </h1>
            <p class="mt-1 text-sm text-(--text-2)">
                Add a dedicated topic room inside <strong class="text-(--black)">{{ $lobby->name }}</strong>.
            </p>
        </div>
    </header>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Two-Column Grid --}}
    <div class="ch-grid">
        {{-- LEFT: Form --}}
        <form action="{{ route('lobbies.channels.store', $lobby->id) }}" method="POST"
              class="ch-rise ch-rise-2 ch-card space-y-5 p-5 sm:p-6"
              onsubmit="const b=document.getElementById('createChBtn'); b.disabled=true; b.textContent='Creating Channel...';">
            @csrf

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="channelName" class="ch-label">Channel Name <span class="text-red-500">*</span></label>
                    <span id="chNameCounter" class="text-[11px] font-medium tabular-nums text-(--muted)">0/50</span>
                </div>
                <div class="relative">
                    <span style="left: 14px;" class="pointer-events-none absolute top-1/2 -translate-y-1/2 text-sm font-extrabold text-(--muted)">#</span>
                    <input type="text" id="channelName" name="name" required maxlength="50"
                           value="{{ old('name') }}"
                           placeholder="e.g., frontend-dev"
                           style="padding-left: 30px;"
                           class="ch-input font-semibold">
                </div>
                <p class="mt-1.5 text-[11px] text-(--muted)">Automatically formatted as lowercase slug (e.g., <code>frontend-dev</code>).</p>
                @error('name')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <span class="mb-2 block text-[11px] font-semibold text-(--muted)">Quick channel presets:</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($presets as $preset)
                        <button type="button" class="preset-chip"
                                data-name="{{ $preset['name'] }}"
                                data-desc="{{ $preset['desc'] }}">
                            # {{ $preset['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="channelDesc" class="ch-label">Topic / Description (Optional)</label>
                    <span id="chDescCounter" class="text-[11px] font-medium tabular-nums text-(--muted)">0/150</span>
                </div>
                <textarea id="channelDesc" name="description" rows="3" maxlength="150"
                          placeholder="What should teammates discuss in this channel?"
                          class="ch-input min-h-[96px] resize-y">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse items-center justify-end gap-2.5 border-t border-(--border) pt-4 sm:flex-row">
                <a href="{{ route('chat.index', $lobby->id) }}" class="ch-btn ch-btn-ghost w-full sm:w-auto">Cancel</a>
                <button type="submit" id="createChBtn" class="ch-btn ch-btn-primary w-full sm:w-auto">
                    + Create Channel
                </button>
            </div>
        </form>

        {{-- RIGHT: Live Sidebar Preview --}}
        <aside class="ch-rise ch-rise-2 space-y-3">
            <span class="block px-1 text-xs font-extrabold uppercase tracking-wider text-(--text-2)">
                Sidebar Channel Preview
            </span>

            <div class="ch-card p-5 shadow-sm">
                <div class="flex items-center justify-between border-b border-(--border) pb-3">
                    <span class="truncate text-xs font-extrabold uppercase tracking-wider text-(--muted)">
                        {{ $lobby->name }}
                    </span>
                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                        Active
                    </span>
                </div>

                {{-- Existing Channels List --}}
                <div class="mt-3 space-y-1.5">
                    @foreach($lobby->channels ?? [] as $existing)
                        <div style="background: var(--bg, #f8fafc); border: 1px solid var(--border, #e5e7eb);"
                             class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-(--text-2)">
                            <span>#</span>
                            <span class="truncate">{{ $existing->name }}</span>
                        </div>
                    @endforeach

                    {{-- New Channel Highlight --}}
                    <div style="background: #18181b; color: #ffffff;"
                         class="flex items-center justify-between rounded-xl px-3.5 py-2.5 shadow-xs">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="text-sm font-bold text-emerald-400">#</span>
                            <span id="chPreviewName" class="truncate text-sm font-bold">frontend-dev</span>
                        </div>
                        <span class="rounded-md bg-white/15 px-2 py-0.5 text-[10px] font-bold uppercase">
                            New
                        </span>
                    </div>
                </div>

                <p id="chPreviewDesc" class="mt-3.5 text-xs leading-relaxed text-(--text-2)">
                    What should teammates discuss in this channel?
                </p>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const nameInput = document.getElementById('channelName');
    const descInput = document.getElementById('channelDesc');
    const nameCounter = document.getElementById('chNameCounter');
    const descCounter = document.getElementById('chDescCounter');
    const previewName = document.getElementById('chPreviewName');
    const previewDesc = document.getElementById('chPreviewDesc');

    function syncChannelPreview() {
        const raw = nameInput?.value || '';
        const desc = descInput?.value || '';

        if (nameCounter) nameCounter.textContent = `${raw.length}/50`;
        if (descCounter) descCounter.textContent = `${desc.length}/150`;

        const slug = raw
            .trim()
            .toLowerCase()
            .replace(/^#+/, '')
            .replace(/\s+/g, '-')
            .replace(/[^a-z0-9-_]/g, '');

        previewName.textContent = slug || 'frontend-dev';
        previewDesc.textContent = desc.trim() || 'What should teammates discuss in this channel?';
    }

    document.querySelectorAll('.preset-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            nameInput.value = btn.dataset.name || '';
            descInput.value = btn.dataset.desc || '';
            syncChannelPreview();
        });
    });

    nameInput?.addEventListener('input', syncChannelPreview);
    descInput?.addEventListener('input', syncChannelPreview);
    syncChannelPreview();
});
</script>

</x-app-layout>