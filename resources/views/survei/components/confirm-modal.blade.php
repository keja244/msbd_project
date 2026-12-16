<div id="sv-confirm-modal"
    class="hidden fixed inset-0 z-[2600] items-center justify-center p-4 bg-black/50 transition-opacity duration-150 opacity-0"
    role="dialog" aria-modal="true" aria-labelledby="sv-confirm-title" aria-describedby="sv-confirm-message">
    <div id="sv-confirm-panel"
        class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xl p-5 sm:p-6 transition-transform duration-150 scale-95">
        <div class="flex items-start gap-3.5">
            <div id="sv-confirm-icon" class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-7.1 12.28A2 2 0 004.92 19h14.16a2 2 0 001.73-2.86l-7.1-12.28a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="sv-confirm-title" class="text-base font-extrabold text-gray-900 dark:text-white leading-snug">
                    Konfirmasi Tindakan
                </h2>
                <p id="sv-confirm-message" class="text-sm text-gray-600 dark:text-gray-300 mt-1.5 leading-relaxed">
                    Apakah Anda yakin ingin melanjutkan tindakan ini?
                </p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <button id="sv-confirm-cancel" type="button"
                class="w-full sm:w-auto px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Batal
            </button>
            <button id="sv-confirm-ok" type="button"
                class="w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition-colors shadow-sm">
                Konfirmasi
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__svConfirmModalBound) return;
        window.__svConfirmModalBound = true;

        var modal = document.getElementById('sv-confirm-modal');
        var panel = document.getElementById('sv-confirm-panel');
        var modalTitle = document.getElementById('sv-confirm-title');
        var modalMessage = document.getElementById('sv-confirm-message');
        var modalIcon = document.getElementById('sv-confirm-icon');
        var btnCancel = document.getElementById('sv-confirm-cancel');
        var btnOk = document.getElementById('sv-confirm-ok');
        var formTertunda = null;

        var GAYA_TONE = {
            danger: {
                icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400',
                ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition-colors shadow-sm'
            },
            warning: {
                icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300',
                ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-gray-950 bg-smanda-yellow hover:bg-smanda-yellow-hover transition-colors shadow-sm'
            },
            primary: {
                icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green',
                ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-smanda-green-dark hover:bg-smanda-green transition-colors shadow-sm'
            }
        };

        function tutup() {
            if (!modal || modal.classList.contains('hidden')) return;
            modal.classList.add('opacity-0');
            if (panel) panel.classList.add('scale-95');
            setTimeout(function () {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 150);
            formTertunda = null;
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form || !form.hasAttribute('data-sv-confirm')) return;
            event.preventDefault();
            formTertunda = form;
            var tone = form.getAttribute('data-sv-confirm-tone') || 'danger';
            var gaya = GAYA_TONE[tone] || GAYA_TONE.danger;
            if (modalTitle) modalTitle.textContent = form.getAttribute('data-sv-confirm-title') || 'Konfirmasi Tindakan';
            if (modalMessage) modalMessage.textContent = form.getAttribute('data-sv-confirm-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (btnOk) {
                btnOk.textContent = form.getAttribute('data-sv-confirm-ok') || 'Konfirmasi';
                btnOk.className = gaya.ok;
            }
            if (modalIcon) modalIcon.className = gaya.icon;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(function () {
                modal.classList.remove('opacity-0');
                if (panel) panel.classList.remove('scale-95');
            });
        });

        if (btnCancel) btnCancel.addEventListener('click', tutup);
        if (btnOk) btnOk.addEventListener('click', function () {
            if (!formTertunda) return;
            var target = formTertunda;
            tutup();
            HTMLFormElement.prototype.submit.call(target);
        });
        if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
    })();
</script>
