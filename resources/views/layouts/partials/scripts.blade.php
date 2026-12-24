<script>
    const SidebarUI = {
        storageKey: 'coc_manager_sidebar_collapsed',

        isCollapsed() {
            return document.documentElement.classList.contains('sidebar-collapsed');
        },

        applyDesktopState(isCollapsed) {
            document.documentElement.classList.toggle('sidebar-collapsed', isCollapsed);

            const sidebar = document.getElementById('appSidebar');
            if (sidebar && isCollapsed) {
                sidebar.querySelectorAll('.sidebar-submenu').forEach((panel) => {
                    panel.classList.remove('max-h-48', 'opacity-100', 'mt-1');
                    panel.classList.add('max-h-0', 'opacity-0');
                });
            }
        },

        toggleDesktop() {
            const nextState = !this.isCollapsed();
            this.applyDesktopState(nextState);
            try {
                localStorage.setItem(this.storageKey, nextState ? '1' : '0');
            } catch (e) {}
        },

        openMobile() {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            if (!sidebar || !backdrop) return;

            this.applyDesktopState(false);
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');

            backdrop.classList.remove('hidden');
            requestAnimationFrame(() => backdrop.classList.remove('opacity-0'));
            document.body.classList.add('overflow-hidden');
        },

        closeMobile() {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            if (!sidebar || !backdrop) return;

            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');

            backdrop.classList.add('opacity-0');
            setTimeout(() => {
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 250);
        },

        handleToggle() {
            if (window.innerWidth < 1024) {
                const sidebar = document.getElementById('appSidebar');
                sidebar && sidebar.classList.contains('-translate-x-full')
                    ? this.openMobile()
                    : this.closeMobile();
            } else {
                this.toggleDesktop();
            }
        },

        toggleSubmenu(key) {
            const panel = document.querySelector(`[data-submenu-panel="${key}"]`);
            const chevron = document.querySelector(`[data-chevron="${key}"]`);
            if (!panel) return;

            if (this.isCollapsed() && window.innerWidth >= 1024) {
                this.applyDesktopState(false);
                try {
                    localStorage.setItem(this.storageKey, '0');
                } catch (e) {}
                panel.classList.remove('max-h-0', 'opacity-0');
                panel.classList.add('max-h-48', 'opacity-100', 'mt-1');
                if (chevron) chevron.classList.add('rotate-180');
                return;
            }

            const isClosed = panel.classList.contains('max-h-0');
            panel.classList.toggle('max-h-0', !isClosed);
            panel.classList.toggle('opacity-0', !isClosed);
            panel.classList.toggle('max-h-48', isClosed);
            panel.classList.toggle('opacity-100', isClosed);
            panel.classList.toggle('mt-1', isClosed);
            if (chevron) chevron.classList.toggle('rotate-180', isClosed);
        },

        init() {
            const sidebar = document.getElementById('appSidebar');
            if (!sidebar) return;

            sidebar.querySelectorAll('.sidebar-nav-link').forEach((link) => {
                const tooltip = link.querySelector('.sidebar-tooltip');
                if (!tooltip) return;

                link.addEventListener('mouseenter', () => {
                    if (this.isCollapsed() && window.innerWidth >= 1024) {
                        const rect = link.getBoundingClientRect();
                        tooltip.style.top = (rect.top + rect.height / 2 - 14) + 'px';
                        tooltip.classList.remove('opacity-0');
                        tooltip.classList.add('opacity-100');
                    }
                });

                link.addEventListener('mouseleave', () => {
                    tooltip.classList.remove('opacity-100');
                    tooltip.classList.add('opacity-0');
                });
            });

            sidebar.querySelectorAll('.sidebar-parent-group').forEach((group) => {
                const flyout = group.querySelector('.sidebar-flyout');
                if (!flyout) return;

                group.addEventListener('mouseenter', () => {
                    if (this.isCollapsed() && window.innerWidth >= 1024) {
                        const rect = group.getBoundingClientRect();
                        flyout.style.top = rect.top + 'px';
                        flyout.classList.remove('hidden');
                    }
                });

                group.addEventListener('mouseleave', () => flyout.classList.add('hidden'));
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024) {
                    document.body.classList.remove('overflow-hidden');
                    const backdrop = document.getElementById('mobileSidebarBackdrop');
                    if (backdrop) backdrop.classList.add('hidden', 'opacity-0');
                }
            });

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    document.documentElement.classList.remove('sidebar-no-transition');
                });
            });
        }
    };

    const MODAL_ANIMATION_DURATION = 200;

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;

        if (modal._closeTimer) {
            clearTimeout(modal._closeTimer);
            modal._closeTimer = null;
        }
        delete modal.dataset.closing;

        const panel = modal.querySelector('[data-modal-panel="true"]');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
                if (panel) {
                    panel.classList.remove('opacity-0', 'scale-95', 'translate-y-3');
                    panel.classList.add('opacity-100', 'scale-100', 'translate-y-0');
                }
            });
        });

        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) setTimeout(() => firstInput.focus(), 80);
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal || modal.classList.contains('hidden') || modal.dataset.closing === 'true') return;

        modal.dataset.closing = 'true';
        const panel = modal.querySelector('[data-modal-panel="true"]');

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        if (panel) {
            panel.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
            panel.classList.add('opacity-0', 'scale-95', 'translate-y-3');
        }

        modal._closeTimer = setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            delete modal.dataset.closing;
            modal._closeTimer = null;

            if (!document.querySelector('[data-modal="true"].flex')) {
                document.body.classList.remove('overflow-hidden');
            }
        }, MODAL_ANIMATION_DURATION);
    }

    function handleModalBackdropClick(event, modalId) {
        const modal = document.getElementById(modalId);
        if (modal && event.target === modal && modal.dataset.closeBackdrop === 'true') {
            closeModal(modalId);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        SidebarUI.init();
        if (document.querySelector('[data-modal="true"].flex')) {
            document.body.classList.add('overflow-hidden');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const openModals = document.querySelectorAll('[data-modal="true"].flex:not([data-closing="true"])');
            if (openModals.length > 0) {
                closeModal(openModals[openModals.length - 1].id);
            }
        }
    });
</script>

<script>
    if (localStorage.getItem('coc_theme') === 'dark') {
        document.documentElement.classList.add('dark');
    }
</script>