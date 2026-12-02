<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value
        || '';

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-toggle-war-btn]');
        if (!btn) return;

        btn.disabled = true;
        const wrapper = btn.closest('[data-war-toggle-wrapper]');

        try {
            const res = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal mengubah status war.');
            }

            const dot = btn.querySelector('[data-war-dot]');
            const label = btn.querySelector('[data-war-label]');
            const alertBadge = wrapper?.querySelector('[data-mineral-alert]');

            if (data.is_war_roster) {
                btn.className = 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-extrabold border transition cursor-pointer bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/70';
                if (dot) dot.className = 'h-2 w-2 rounded-full bg-emerald-500';
                if (label) label.textContent = 'Ikut War';
            } else {
                btn.className = 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-extrabold border transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-200/70 dark:hover:bg-slate-700';
                if (dot) dot.className = 'h-2 w-2 rounded-full bg-slate-400';
                if (label) label.textContent = 'Cadangan';
                if (alertBadge) alertBadge.remove();
            }

            if (window.showToast) {
                showToast(data.message, 'success');
            }
        } catch (err) {
            if (window.showToast) {
                showToast(err.message, 'error');
            } else {
                alert(err.message);
            }
        } finally {
            btn.disabled = false;
        }
    });
});
</script>