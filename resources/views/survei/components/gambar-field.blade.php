@php
    $fieldId = $id ?? ($fileName . '_' . \Illuminate\Support\Str::random(5));
    $label = $label ?? 'Gambar';
    $fileName = $fileName ?? 'gambar';
    $urlName = $urlName ?? 'gambar_url';
    $currentValue = $currentValue ?? null;
    $accept = $accept ?? 'image/jpeg,image/png,image/jpg,image/webp';
    $hint = $hint ?? 'Format: JPG, JPEG, PNG, WEBP (Maksimal 2MB).';
    $placeholder = $placeholder ?? 'uploads/contoh.jpg atau https://...';
    $previewSrc = \App\Support\UploadGambar::resolveUrl($currentValue);
    $hasCurrent = ! empty($currentValue);
    $defaultMode = old($urlName) ? 'url' : 'file';
@endphp

<div class="sv-gambar-field space-y-2.5" data-gambar-wrapper>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">
            {{ $label }}
        </label>
        <div class="inline-flex rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 p-0.5 text-[11px] font-semibold">
            <button type="button" data-mode-btn="file"
                    class="px-2.5 py-1 rounded-md transition-colors {{ $defaultMode === 'file' ? 'bg-smanda-green-dark text-white' : 'text-gray-600 dark:text-gray-300' }}">
                Upload File
            </button>
            <button type="button" data-mode-btn="url"
                    class="px-2.5 py-1 rounded-md transition-colors {{ $defaultMode === 'url' ? 'bg-smanda-green-dark text-white' : 'text-gray-600 dark:text-gray-300' }}">
                Input Path / URL
            </button>
        </div>
    </div>

    @if ($hasCurrent)
        <div class="flex items-center gap-3 p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-700">
            <img src="{{ $previewSrc }}" alt="{{ $label }}" data-gambar-preview
                 class="w-20 h-14 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                 onerror="this.src='{{ asset('images/slide1.jpeg') }}'">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold text-gray-700 dark:text-gray-200 truncate">Gambar saat ini: {{ $currentValue }}</p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Upload file baru atau ubah path/URL jika ingin mengganti.</p>
            </div>
        </div>
    @else
        <div class="hidden items-center gap-3 p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-700" data-preview-box>
            <img src="{{ asset('images/slide1.jpeg') }}" alt="Preview {{ $label }}" data-gambar-preview
                 class="w-20 h-14 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shrink-0">
            <p class="text-[11px] text-gray-500 dark:text-gray-400">Pratinjau gambar yang dipilih.</p>
        </div>
    @endif

    <div data-panel="file" class="{{ $defaultMode === 'file' ? '' : 'hidden' }} border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-4 text-center hover:border-smanda-green transition-colors bg-white dark:bg-gray-900/30">
        <input type="file" id="{{ $fieldId }}_file" name="{{ $fileName }}" accept="{{ $accept }}" data-gambar-file
               class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-smanda-green/15 file:text-smanda-green-dark dark:file:text-smanda-green hover:file:bg-smanda-green/25 cursor-pointer">
        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">{{ $hint }}</p>
    </div>

    <div data-panel="url" class="{{ $defaultMode === 'url' ? '' : 'hidden' }}">
        <input type="text" id="{{ $fieldId }}_url" name="{{ $urlName }}" value="{{ old($urlName, $currentValue) }}"
               placeholder="{{ $placeholder }}" data-gambar-url
               class="w-full px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Masukkan path lokal (contoh: <code>uploads/berita/foto.jpg</code>) atau URL <code>https://...</code>.</p>
    </div>
</div>

@once
    @push('scripts')
    <script>
        (function () {
            if (window.__svGambarFieldInit) return;
            window.__svGambarFieldInit = true;

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-mode-btn]');
                if (!btn) return;
                var wrapper = btn.closest('[data-gambar-wrapper]');
                if (!wrapper) return;

                var mode = btn.getAttribute('data-mode-btn');
                wrapper.querySelectorAll('[data-mode-btn]').forEach(function (b) {
                    var active = b.getAttribute('data-mode-btn') === mode;
                    b.classList.toggle('bg-smanda-green-dark', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('text-gray-600', !active);
                    b.classList.toggle('dark:text-gray-300', !active);
                });
                wrapper.querySelectorAll('[data-panel]').forEach(function (p) {
                    p.classList.toggle('hidden', p.getAttribute('data-panel') !== mode);
                });
            });

            document.addEventListener('change', function (e) {
                if (!e.target.matches('[data-gambar-file]')) return;
                var file = e.target.files && e.target.files[0];
                if (!file) return;
                var wrapper = e.target.closest('[data-gambar-wrapper]');
                var preview = wrapper ? wrapper.querySelector('[data-gambar-preview]') : null;
                var box = wrapper ? wrapper.querySelector('[data-preview-box]') : null;
                if (!preview) return;
                var reader = new FileReader();
                reader.onload = function (ev) {
                    preview.src = ev.target.result;
                    if (box) {
                        box.classList.remove('hidden');
                        box.classList.add('flex');
                    }
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
    @endpush
@endonce
