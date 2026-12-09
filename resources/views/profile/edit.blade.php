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

    .p-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
    }
    .p-label {
        display: block;
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--text-2);
        margin-bottom: 8px;
    }
    .p-input {
        display: block;
        width: 100%;
        min-height: 46px;
        padding: 10px 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--bg);
        font-size: .9375rem;
        color: var(--text);
        outline: none;
        transition: border-color .15s, background .15s, box-shadow .15s;
    }
    .p-input:focus {
        border-color: var(--btn);
        background: var(--surface);
        box-shadow: 0 0 0 4px var(--selected);
    }
    .p-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 20px;
        border-radius: 12px;
        font-size: .875rem;
        font-weight: 600;
        transition: background .15s, transform .1s, color .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .p-btn:active { transform: scale(.97); }
    .p-btn-primary { background: var(--btn); color: #fff; }
    .p-btn-primary:hover { background: var(--black-2); }
    .p-btn-ghost { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
    .p-btn-ghost:hover { background: var(--hover); }

    @media (prefers-reduced-motion: reduce) {
        .rise { animation: none !important; opacity: 1; }
    }
</style>

@php
    $user = auth()->user();
    $profile = $user->profile;
    $avatarPath = $profile?->avatar_path;
    $avatarUrl = $avatarPath
        ? (\Illuminate\Support\Str::startsWith($avatarPath, ['http://', 'https://']) ? $avatarPath : asset('storage/' . ltrim($avatarPath, '/')))
        : null;
    $initials = strtoupper(substr($user->name ?? 'JD', 0, 2));

    $allInterests = class_exists(\App\Models\Interest::class) ? \App\Models\Interest::all() : collect();
    $selectedInterests = old('interests', $user->interests ? $user->interests->pluck('id')->toArray() : []);

    $profileUpdateUrl = \Illuminate\Support\Facades\Route::has('profile.update')
        ? route('profile.update')
        : url('/profile');
    $passwordUpdateUrl = \Illuminate\Support\Facades\Route::has('password.update')
        ? route('password.update')
        : url('/password');
@endphp

<div class="mx-auto w-full max-w-4xl px-4 py-8 pb-16 sm:px-6 lg:px-8">

    {{-- SESSION TOASTS --}}
    @if(session('success') || session('status') || $errors->any())
        <div class="mb-6 space-y-2">
            @if(session('success') || session('status'))
                <div class="rounded-2xl bg-(--success-bg) px-4 py-3.5 text-sm font-medium text-(--success)">
                    {{ session('success') ?? 'Profile updated successfully.' }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-2xl bg-(--error-bg) px-4 py-3.5 text-sm font-medium text-(--error)">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- BACK LINK & PAGE HEADER --}}
    <div class="rise rise-1 mb-7">
        <a href="{{ route('dashboard') }}"
           class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-(--text-2) transition hover:text-(--black)">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <h1 class="text-2xl font-extrabold tracking-tight text-(--black) sm:text-3xl">
            Profile settings
        </h1>
        <p class="mt-1 text-sm text-(--text-2)">
            Manage your photo, personal details, focus areas, and account security.
        </p>
    </div>

    <div class="space-y-6">

        {{-- ============================================================
             CARD 1: AVATAR & PROFILE DETAILS
             ============================================================ --}}
        <form action="{{ $profileUpdateUrl }}" method="POST" enctype="multipart/form-data" class="p-card rise rise-1 p-5 sm:p-7">
            @csrf
            @method('PATCH')

            {{-- Avatar Section --}}
            <div>
                <span class="p-label">Profile Avatar</span>
                <div class="flex flex-col gap-4 rounded-2xl border border-(--border) bg-(--bg) p-4 sm:flex-row sm:items-center">
                    <div class="relative grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl border border-(--border) bg-(--bubble-me) text-xl font-bold uppercase text-(--black)">
                        <img id="avatarPreview"
                             src="{{ $avatarUrl ?? '' }}"
                             alt="{{ $user->name }}"
                             class="{{ $avatarUrl ? '' : 'hidden' }} h-full w-full object-cover"
                             onerror="this.classList.add('hidden'); document.getElementById('avatarInitials').classList.remove('hidden');" />
                        <span id="avatarInitials" class="{{ $avatarUrl ? 'hidden' : '' }}">{{ $initials }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <label for="avatarInput" class="p-btn p-btn-ghost cursor-pointer !min-h-10 !px-4 !text-xs">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                Choose new photo
                            </label>
                            <span id="fileNameLabel" class="truncate text-xs text-(--text-2)"></span>
                        </div>
                        <input id="avatarInput" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden" />
                        <p class="mt-2 text-xs text-(--muted)">
                            Supported formats: JPEG, PNG, WEBP (square ratio preferred, max 2MB)
                        </p>
                    </div>
                </div>
            </div>

            {{-- Basic Information --}}
            <div class="mt-6 border-t border-(--border) pt-6">
                <h2 class="text-base font-bold text-(--black)">Personal Information</h2>
                <p class="mt-0.5 text-xs text-(--text-2)">This information will be visible to other members in your lobbies.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="p-label">Full Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="p-input" placeholder="Your full name" />
                    </div>

                    <div>
                        <label for="email" class="p-label">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="p-input" placeholder="you@example.com" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="bio" class="p-label">Bio / Headline</label>
                        <textarea id="bio" name="bio" rows="3" class="p-input !min-h-24 resize-y"
                                  placeholder="Tell teammates about your skills, role, or current project goals...">{{ old('bio', $profile?->bio ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Focus / Interests --}}
            @if($allInterests->count() > 0)
                <div class="mt-6 border-t border-(--border) pt-6">
                    <h2 class="text-base font-bold text-(--black)">Your Focus & Interests</h2>
                    <p class="mt-0.5 text-xs text-(--text-2)">Select topics you are interested in for team matchmaking.</p>

                    <div class="mt-3.5 flex flex-wrap gap-2">
                        @foreach($allInterests as $interest)
                            @php
                                $isChecked = in_array($interest->id, $selectedInterests);
                            @endphp
                            <label class="cursor-pointer select-none">
                                <input type="checkbox" name="interests[]" value="{{ $interest->id }}"
                                       class="peer sr-only" {{ $isChecked ? 'checked' : '' }} />
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-(--border) bg-(--bg) px-3.5 py-2 text-sm font-medium text-(--text-2) transition hover:bg-(--hover) peer-checked:border-(--btn) peer-checked:bg-(--btn) peer-checked:text-white">
                                    #{{ $interest->name }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Portfolio & Social Links --}}
            <div class="mt-6 border-t border-(--border) pt-6">
                <h2 class="text-base font-bold text-(--black)">Portfolio & Links</h2>
                <p class="mt-0.5 text-xs text-(--text-2)">Optional links to showcase your work to potential teammates.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="github_url" class="p-label">GitHub URL</label>
                        <input id="github_url" type="url" name="github_url"
                               value="{{ old('github_url', $profile?->github_url ?? '') }}"
                               class="p-input" placeholder="https://github.com/username" />
                    </div>

                    <div>
                        <label for="portfolio_url" class="p-label">Portfolio / LinkedIn URL</label>
                        <input id="portfolio_url" type="url" name="portfolio_url"
                               value="{{ old('portfolio_url', $profile?->portfolio_url ?? '') }}"
                               class="p-input" placeholder="https://yourportfolio.com" />
                    </div>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="mt-7 flex items-center justify-end gap-2.5 border-t border-(--border) pt-5">
                <a href="{{ route('dashboard') }}" class="p-btn p-btn-ghost">Cancel</a>
                <button type="submit" class="p-btn p-btn-primary">Save changes</button>
            </div>
        </form>

        {{-- ============================================================
             CARD 2: UPDATE PASSWORD
             ============================================================ --}}
        <form action="{{ $passwordUpdateUrl }}" method="POST" class="p-card rise rise-2 p-5 sm:p-7">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-base font-bold text-(--black)">Update Password</h2>
                <p class="mt-0.5 text-xs text-(--text-2)">Ensure your account uses a strong password to stay secure.</p>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="current_password" class="p-label">Current Password</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="p-input" placeholder="••••••••" />
                </div>

                <div>
                    <label for="password" class="p-label">New Password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" class="p-input" placeholder="••••••••" />
                </div>

                <div>
                    <label for="password_confirmation" class="p-label">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="p-input" placeholder="••••••••" />
                </div>
            </div>

            <div class="mt-6 flex justify-end border-t border-(--border) pt-5">
                <button type="submit" class="p-btn p-btn-primary">Update password</button>
            </div>
        </form>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const avatarInput = document.getElementById('avatarInput');
    const avatarPreview = document.getElementById('avatarPreview');
    const avatarInitials = document.getElementById('avatarInitials');
    const fileNameLabel = document.getElementById('fileNameLabel');

    avatarInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        fileNameLabel.textContent = file.name;
        const reader = new FileReader();
        reader.onload = (ev) => {
            avatarPreview.src = ev.target.result;
            avatarPreview.classList.remove('hidden');
            avatarInitials?.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
});
</script>

</x-app-layout>