<!-- Toast Container -->
<div id="toastContainer"
     aria-live="polite"
     aria-atomic="true"
     class="pointer-events-none fixed right-4 top-4 z-[100] flex w-full max-w-sm flex-col gap-2.5">
</div>

<script>
(function () {
    const STORAGE_KEY = 'coc_notif_history';
    const MAX_HISTORY = 15;

    const TYPE_CONFIG = {
        success: {
            title: 'Berhasil',
            border: 'border-emerald-200 dark:border-emerald-500/30',
            bg: 'bg-white dark:bg-slate-900',
            iconWrap: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
            bar: 'bg-emerald-500',
            dot: 'bg-emerald-500',
            svg: `<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.42l-7.25 7.25a1 1 0 01-1.415 0l-3.25-3.25a1 1 0 111.414-1.42l2.543 2.544 6.543-6.544a1 1 0 011.415 0z" clip-rule="evenodd"/></svg>`
        },
        error: {
            title: 'Terjadi Kesalahan',
            border: 'border-rose-200 dark:border-rose-500/30',
            bg: 'bg-white dark:bg-slate-900',
            iconWrap: 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400',
            bar: 'bg-rose-500',
            dot: 'bg-rose-500',
            svg: `<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.536-10.95a.75.75 0 00-1.06-1.06L10 8.464 7.525 5.99a.75.75 0 00-1.06 1.06L8.94 9.525 6.464 12a.75.75 0 101.061 1.06L10 10.586l2.475 2.475a.75.75 0 101.06-1.06L11.061 9.525l2.475-2.475z" clip-rule="evenodd"/></svg>`
        },
        warning: {
            title: 'Peringatan',
            border: 'border-amber-200 dark:border-amber-500/30',
            bg: 'bg-white dark:bg-slate-900',
            iconWrap: 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
            bar: 'bg-amber-500',
            dot: 'bg-amber-400',
            svg: `<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 6a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>`
        },
        info: {
            title: 'Informasi',
            border: 'border-sky-200 dark:border-sky-500/30',
            bg: 'bg-white dark:bg-slate-900',
            iconWrap: 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
            bar: 'bg-sky-500',
            dot: 'bg-sky-400',
            svg: `<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd"/></svg>`
        },
        loading: {
            title: 'Memproses',
            border: 'border-indigo-200 dark:border-indigo-500/30',
            bg: 'bg-white dark:bg-slate-900',
            iconWrap: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400',
            bar: 'bg-indigo-500',
            dot: 'bg-indigo-400',
            svg: `<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path></svg>`
        }
    };

    function pushToNotificationBell(title, message, type) {
        if (type === 'loading') return;
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            const list = raw ? JSON.parse(raw) : [];
            const now = new Date();
            const time = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

            list.unshift({
                id: Date.now() + Math.random().toString(16).slice(2),
                title,
                message,
                type,
                time,
                unread: true
            });

            localStorage.setItem(STORAGE_KEY, JSON.stringify(list.slice(0, MAX_HISTORY)));
            window.dispatchEvent(new CustomEvent('coc:notification-updated'));
        } catch (e) {
            // Abaikan jika storage penuh/diblokir
        }
    }

    window.showToast = function (message, type = 'success', options = {}) {
        const container = document.getElementById('toastContainer');
        if (!container) return null;

        let currentType = TYPE_CONFIG[type] ? type : 'info';
        let cfg = TYPE_CONFIG[currentType];
        const duration = options.duration !== undefined
            ? options.duration
            : (currentType === 'loading' ? 0 : 3500);
        const titleText = options.title || cfg.title;
        const logToBell = options.logToBell !== undefined ? options.logToBell : true;

        const toast = document.createElement('div');
        toast.setAttribute('role', 'status');
        toast.className = [
            'pointer-events-auto relative overflow-hidden rounded-xl border p-3.5 shadow-lg shadow-slate-950/10',
            'transition-all duration-300 ease-out opacity-0 translate-x-6 scale-95',
            cfg.border,
            cfg.bg
        ].join(' ');

        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <div data-toast-icon class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg ${cfg.iconWrap}">
                    ${cfg.svg}
                </div>
                <div class="min-w-0 flex-1">
                    <p data-toast-title class="text-xs font-bold tracking-wide text-slate-900 dark:text-white"></p>
                    <p data-toast-msg class="mt-0.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 break-words"></p>
                </div>
                <button type="button" data-toast-close aria-label="Tutup notifikasi"
                        class="grid h-6 w-6 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
            <div data-toast-progress class="absolute bottom-0 left-0 h-0.5 w-full origin-left ${cfg.bar}" style="display:none;"></div>
        `;

        const titleEl = toast.querySelector('[data-toast-title]');
        const msgEl = toast.querySelector('[data-toast-msg]');
        const iconEl = toast.querySelector('[data-toast-icon]');
        const progressEl = toast.querySelector('[data-toast-progress]');
        const closeBtn = toast.querySelector('[data-toast-close]');

        titleEl.textContent = titleText;
        msgEl.textContent = message;

        container.appendChild(toast);

        if (logToBell) {
            pushToNotificationBell(titleText, message, currentType);
        }

        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-x-6', 'scale-95');
            toast.classList.add('opacity-100', 'translate-x-0', 'scale-100');
        });

        let timerId = null;
        let remaining = duration;
        let startTime = null;
        let isDismissed = false;

        const dismiss = () => {
            if (isDismissed) return;
            isDismissed = true;
            clearTimeout(timerId);
            toast.classList.remove('opacity-100', 'translate-x-0', 'scale-100');
            toast.classList.add('opacity-0', 'translate-x-6', 'scale-95');
            setTimeout(() => toast.remove(), 260);
        };

        const startTimer = (ms) => {
            if (!ms || ms <= 0) {
                progressEl.style.display = 'none';
                return;
            }
            progressEl.style.display = 'block';
            progressEl.style.transition = 'none';
            progressEl.style.transform = `scaleX(${remaining / duration})`;
            void progressEl.offsetWidth;
            progressEl.style.transition = `transform ${ms}ms linear`;
            progressEl.style.transform = 'scaleX(0)';

            startTime = Date.now();
            timerId = setTimeout(dismiss, ms);
        };

        if (duration > 0) {
            startTimer(remaining);

            toast.addEventListener('mouseenter', () => {
                if (!startTime) return;
                clearTimeout(timerId);
                remaining -= (Date.now() - startTime);
                progressEl.style.transition = 'none';
                progressEl.style.transform = `scaleX(${Math.max(0, remaining / duration)})`;
            });

            toast.addEventListener('mouseleave', () => {
                if (remaining > 0 && !isDismissed) {
                    startTimer(remaining);
                }
            });
        }

        closeBtn.addEventListener('click', dismiss);

        return {
            dismiss,
            update(newMessage, newType = 'success', newOptions = {}) {
                const nextCfg = TYPE_CONFIG[newType] || TYPE_CONFIG.info;
                toast.className = [
                    'pointer-events-auto relative overflow-hidden rounded-xl border p-3.5 shadow-lg shadow-slate-950/10',
                    'transition-all duration-300 ease-out opacity-100 translate-x-0 scale-100',
                    nextCfg.border,
                    nextCfg.bg
                ].join(' ');
                iconEl.className = `mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg ${nextCfg.iconWrap}`;
                iconEl.innerHTML = nextCfg.svg;
                progressEl.className = `absolute bottom-0 left-0 h-0.5 w-full origin-left ${nextCfg.bar}`;

                const nextTitle = newOptions.title || nextCfg.title;
                titleEl.textContent = nextTitle;
                msgEl.textContent = newMessage;

                pushToNotificationBell(nextTitle, newMessage, newType);

                clearTimeout(timerId);
                const nextDuration = newOptions.duration !== undefined ? newOptions.duration : 3500;
                if (nextDuration > 0) {
                    remaining = nextDuration;
                    startTimer(nextDuration);
                }
            }
        };
    };

    // Mendukung trigger via CustomEvent (Alpine.js / Livewire / Script eksternal)
    window.addEventListener('toast', (e) => {
        if (!e.detail) return;
        const { message, type = 'info', ...opts } = e.detail;
        if (message) window.showToast(message, type, opts);
    });

    // Otomatis tangkap Session Flash & Validation Errors dari Laravel
    document.addEventListener('DOMContentLoaded', () => {
        @if (session('success'))
            showToast(@js(session('success')), 'success');
        @endif

        @if (session('error'))
            showToast(@js(session('error')), 'error');
        @endif

        @if (session('warning'))
            showToast(@js(session('warning')), 'warning');
        @endif

        @if (session('info'))
            showToast(@js(session('info')), 'info');
        @endif

        @if ($errors->any())
            @foreach ($errors->all() as $error)
                showToast(@js($error), 'error', { title: 'Validasi Gagal', duration: 5000 });
            @endforeach
        @endif
    });
})();
</script>