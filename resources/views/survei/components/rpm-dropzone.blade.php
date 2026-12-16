@php
    $dzId = $id ?? 'rpm_gambar_' . \Illuminate\Support\Str::random(4);
    $dzName = $name ?? 'gambar';
    $dzUrlName = $urlName ?? 'gambar_url';
    $dzLabel = $label ?? 'Gambar / Sampul Perangkat (Opsional)';
    $dzCurrent = $currentValue ?? null;
    $dzPreview = $dzCurrent ? \App\Support\UploadGambar::resolveUrl($dzCurrent) : null;
@endphp

<div class="space-y-2" data-rpm-dropzone>
    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400">{{ $dzLabel }}</label>

    <!-- Live Preview Box -->
    <div class="{{ $dzPreview ? 'flex' : 'hidden' }} items-center gap-3 p-3 rounded-xl bg-emerald-50/60 dark:bg-emerald-900/20 border border-emerald-200/80 dark:border-emerald-800/60" data-dz-preview-box>
        <img src="{{ $dzPreview ?? '' }}" alt="Preview Gambar" data-dz-preview-img
             class="w-16 h-16 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shrink-0 bg-white">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-bold text-gray-800 dark:text-gray-100 truncate" data-dz-filename>
                {{ $dzCurrent ? basename($dzCurrent) : 'Belum ada file dipilih' }}
            </div>
            <div class="text-[11px] text-gray-500 dark:text-gray-400">
                {{ $dzCurrent ? 'Gambar saat ini. Unggah gambar baru untuk mengganti.' : 'Siap diunggah bersama form.' }}
            </div>
        </div>
    </div>

    <!-- Dropzone -->
    <label for="{{ $dzId }}"
           class="group flex flex-col items-center justify-center w-full px-4 py-5 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer bg-gray-50/70 dark:bg-gray-900/40 hover:bg-emerald-50/40 dark:hover:bg-emerald-900/10 hover:border-smanda-green transition-all text-center">
        <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green-dark dark:text-smanda-green flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
        </div>
        <span class="text-xs font-bold text-gray-700 dark:text-gray-200">
            <span class="text-smanda-green-dark dark:text-smanda-green underline">Pilih gambar</span> atau seret file ke sini
        </span>
        <span class="text-[11px] text-gray-400 mt-1">Format: JPG, JPEG, PNG, WEBP &bull; Maksimal 2 MB</span>
        <input id="{{ $dzId }}" type="file" name="{{ $dzName }}" accept="image/jpeg,image/png,image/jpg,image/webp" class="sr-only" data-dz-input>
    </label>

    <input type="hidden" name="{{ $dzUrlName }}" value="{{ old($dzUrlName, $dzCurrent) }}">
</div>

@once
    @push('scripts')
    <script>
        (function () {
            if (window.__rpmDropzoneInit) return;
            window.__rpmDropzoneInit = true;

            function handleFile(input, file) {
                if (!file) return;
                var wrap = input.closest('[data-rpm-dropzone]');
                if (!wrap) return;
                var box = wrap.querySelector('[data-dz-preview-box]');
                var img = wrap.querySelector('[data-dz-preview-img]');
                var nameEl = wrap.querySelector('[data-dz-filename]');
                if (nameEl) nameEl.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                var reader = new FileReader();
                reader.onload = function (ev) {
                    if (img) img.src = ev.target.result;
                    if (box) {
                        box.classList.remove('hidden');
                        box.classList.add('flex');
                    }
                };
                reader.readAsDataURL(file);
            }

            document.addEventListener('change', function (e) {
                if (e.target.matches('[data-dz-input]') && e.target.files && e.target.files[0]) {
                    handleFile(e.target, e.target.files[0]);
                }
            });

            document.addEventListener('dragover', function (e) {
                var label = e.target.closest('[data-rpm-dropzone] label[for]');
                if (!label) return;
                e.preventDefault();
                label.classList.add('border-smanda-green', 'bg-emerald-50/50');
            });

            document.addEventListener('dragleave', function (e) {
                var label = e.target.closest('[data-rpm-dropzone] label[for]');
                if (!label) return;
                label.classList.remove('border-smanda-green', 'bg-emerald-50/50');
            });

            document.addEventListener('drop', function (e) {
                var label = e.target.closest('[data-rpm-dropzone] label[for]');
                if (!label) return;
                e.preventDefault();
                label.classList.remove('border-smanda-green', 'bg-emerald-50/50');
                var wrap = label.closest('[data-rpm-dropzone]');
                var input = wrap ? wrap.querySelector('[data-dz-input]') : null;
                if (input && e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    input.files = e.dataTransfer.files;
                    handleFile(input, e.dataTransfer.files[0]);
                }
            });
        })();
    </script>
    @endpush
@endonce
