<x-app-layout>
    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-8 pb-12 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-2">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--text-2)] transition hover:text-[var(--black)]">
                ← Back to Dashboard
            </a>
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-[var(--black)]">Profile settings</h1>
                <p class="mt-1 text-sm text-[var(--text-2)]">
                    Manage your profile photo and portfolio.
                </p>
            </div>
        </div>

            @if(session('success'))
                <div role="status" class="rounded-2xl bg-[var(--success-bg)] px-4 py-3.5 text-sm font-medium text-[var(--success)]">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div role="alert" class="rounded-2xl bg-[var(--error-bg)] px-4 py-3.5 text-sm font-medium text-[var(--error)]">
                    {{ session('error') }}
                </div>
            @endif

            <div class="rounded-3xl border border-[var(--border)] bg-[var(--surface)] p-5 sm:p-7">
                <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PATCH')

                    {{-- AVATAR --}}
                    <div>
                        <label class="mb-3 block text-xs font-bold uppercase tracking-wider text-[var(--text-2)]">Profile avatar</label>
                        <div class="flex items-center gap-5 rounded-2xl border border-[var(--border)] bg-[var(--bg)] p-4">

                            <div class="relative flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--bubble-me)] text-lg font-bold uppercase tracking-wider text-[var(--black)]">
                                @if(auth()->user()->profile?->avatar_path)
                                    <img id="avatar_preview" src="{{ asset('storage/' . auth()->user()->profile->avatar_path) }}" alt="Avatar" class="w-full h-full object-cover" />
                                @else
                                    <div id="avatar_placeholder" class="flex items-center justify-center w-full h-full">
                                        {{ substr(auth()->user()->name, 0, 2) }}
                                    </div>
                                    <img id="avatar_preview" src="#" alt="Avatar Preview" class="w-full h-full object-cover hidden" />
                                @endif
                            </div>

                            <div class="flex-1 space-y-1.5">
                                <div class="relative inline-block">
                                    <input type="file" name="avatar" id="avatar_input_file" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" />
                                    <button type="button" class="rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:bg-[var(--hover)]">
                                        Choose new photo
                                    </button>
                                </div>
                                <div class="text-[11px] text-[var(--muted)]">Supported formats: JPEG, PNG, WEBP (square ratio preferred, max 2MB)</div>
                                <x-input-error class="text-xs text-[var(--error)]" :messages="$errors->get('avatar')" />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-[var(--border)] pt-4">
                        <a href="{{ route('dashboard') }}" class="rounded-xl border border-[var(--border)] bg-[var(--surface)] px-4 py-2.5 text-xs font-semibold text-[var(--text-2)] transition hover:bg-[var(--hover)] hover:text-[var(--text)]">
                            Cancel
                        </a>
                        <button type="submit" class="rounded-xl bg-[var(--btn)] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--black-2)]">
                            Save changes
                        </button>
                    </div>
                </form>
            </div>

            <section class="space-y-5 rounded-3xl border border-[var(--border)] bg-[var(--surface)] p-5 sm:p-7">
                <div>
                    <h2 class="text-xl font-bold text-[var(--black)]">Portfolio</h2>
                    <p class="mt-1 text-sm text-[var(--text-2)]">
                        Add as many PDF files or GitHub links as you need.
                    </p>
                </div>

                @if ($portfolios->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($portfolios as $portfolio)
                            <div class="flex flex-col gap-3 rounded-2xl border border-[var(--border)] bg-[var(--bg)] p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[var(--text)]">{{ $portfolio->title }}</p>
                                    @if ($portfolio->type === 'pdf')
                                        <a href="{{ asset('storage/' . $portfolio->file_path) }}" target="_blank" rel="noopener noreferrer" class="text-sm text-[var(--text-2)] underline underline-offset-2">
                                            View PDF
                                        </a>
                                    @else
                                        <a href="{{ $portfolio->github_url }}" target="_blank" rel="noopener noreferrer" class="break-all text-sm text-[var(--text-2)] underline underline-offset-2">
                                            {{ $portfolio->github_url }}
                                        </a>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('profile.portfolios.destroy', $portfolio) }}" onsubmit="return confirm('Remove this portfolio item?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-[var(--border)] px-3 py-2 text-xs font-semibold text-[var(--text-2)] transition hover:bg-[var(--hover)]">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                @foreach ($errors->getMessages() as $field => $messages)
                    @if (str_starts_with($field, 'portfolios.'))
                        @foreach ($messages as $message)
                            <p role="alert" class="text-sm text-[var(--error)]">{{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach

                <form method="POST" action="{{ route('profile.portfolios.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div id="portfolio-items" class="space-y-4"></div>

                    <div class="flex flex-wrap justify-between gap-3 border-t border-[var(--border)] pt-4">
                        <button id="add-portfolio-item" type="button" class="rounded-xl border border-[var(--border)] bg-[var(--surface)] px-4 py-2.5 text-xs font-semibold text-[var(--text)] transition hover:bg-[var(--hover)]">
                            Add another item
                        </button>
                        <button type="submit" class="rounded-xl bg-[var(--btn)] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--black-2)]">
                            Save portfolios
                        </button>
                    </div>
                </form>
            </section>

            <template id="portfolio-item-template">
                <div class="space-y-4 rounded-2xl border border-[var(--border)] bg-[var(--bg)] p-4" data-portfolio-item>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[var(--text-2)]">Title</label>
                            <input type="text" data-portfolio-field="title" required maxlength="255" class="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm text-[var(--text)]">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[var(--text-2)]">Portfolio type</label>
                            <select data-portfolio-field="type" data-portfolio-type class="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm text-[var(--text)]">
                                <option value="github">GitHub link</option>
                                <option value="pdf">PDF file</option>
                            </select>
                        </div>
                    </div>
                    <div data-portfolio-fields="github">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[var(--text-2)]">GitHub URL</label>
                        <input type="url" data-portfolio-field="github_url" placeholder="https://github.com/username/project" class="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm text-[var(--text)]">
                    </div>
                    <div data-portfolio-fields="pdf" class="hidden">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[var(--text-2)]">PDF file (max 10MB)</label>
                        <input type="file" data-portfolio-field="file" accept="application/pdf" class="block w-full text-sm text-[var(--text-2)]">
                    </div>
                    <div class="flex justify-end">
                        <button type="button" data-remove-portfolio class="text-xs font-semibold text-[var(--text-2)] underline underline-offset-2 hover:text-[var(--black)]">
                            Remove this item
                        </button>
                    </div>
                </div>
            </template>

    </div>

    <script>
        document.getElementById('avatar_input_file').addEventListener('change', function (e) {
            const [file] = e.target.files;
            if (!file) return;

            const previewImg = document.getElementById('avatar_preview');
            const placeholderDiv = document.getElementById('avatar_placeholder');

            previewImg.src = URL.createObjectURL(file);
            previewImg.classList.remove('hidden');
            placeholderDiv?.classList.add('hidden');
        });

        const portfolioItems = document.getElementById('portfolio-items');
        const portfolioTemplate = document.getElementById('portfolio-item-template');
        let portfolioIndex = 0;

        function addPortfolioItem(values = {}) {
            const item = portfolioTemplate.content.cloneNode(true);
            const row = item.querySelector('[data-portfolio-item]');
            const typeSelect = item.querySelector('[data-portfolio-type]');

            item.querySelectorAll('[data-portfolio-field]').forEach((field) => {
                const fieldName = field.dataset.portfolioField;
                field.name = `portfolios[${portfolioIndex}][${fieldName}]`;
                if (fieldName !== 'file' && values[fieldName]) {
                    field.value = values[fieldName];
                }
            });
            portfolioIndex += 1;

            const updatePortfolioFields = () => {
                const type = typeSelect.value;
                row.querySelectorAll('[data-portfolio-fields]').forEach((container) => {
                    const active = container.dataset.portfolioFields === type;
                    container.classList.toggle('hidden', !active);
                    const input = container.querySelector('input');
                    input.required = active;
                    input.disabled = !active;
                });
            };

            typeSelect.addEventListener('change', updatePortfolioFields);
            item.querySelector('[data-remove-portfolio]').addEventListener('click', (event) => {
                event.currentTarget.closest('[data-portfolio-item]').remove();
            });
            updatePortfolioFields();
            portfolioItems.appendChild(item);
        }

        document.getElementById('add-portfolio-item').addEventListener('click', () => addPortfolioItem());

        const previousItems = @json(old('portfolios', []));
        if (Array.isArray(previousItems) && previousItems.length) {
            previousItems.forEach((item) => addPortfolioItem(item));
        } else {
            addPortfolioItem();
        }
    </script>
</x-app-layout>