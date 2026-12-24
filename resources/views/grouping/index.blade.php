@extends('layouts.app')

@section('title', 'Pengelompokan Akun')

@section('content')
<div id="groupingDynamicWrapper">
    @include('grouping.partials.content')
</div>
@endsection

@push('scripts')
<script>
const GroupingLiveFilter = {
    controller: null,

    async load(url, pushHistory = true) {
        const wrapper = document.getElementById('groupingDynamicWrapper');
        if (!wrapper) return;

        if (this.controller) {
            this.controller.abort();
        }
        this.controller = new AbortController();

        const spinner = document.getElementById('groupingFilterSpinner');
        const results = document.getElementById('groupingResultsArea');
        if (spinner) {
            spinner.classList.remove('hidden');
            spinner.classList.add('inline-flex');
        }
        if (results) {
            results.classList.add('opacity-50', 'pointer-events-none');
        }

        try {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: this.controller.signal,
            });

            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error('Gagal memuat data filter.');
            }

            wrapper.innerHTML = data.html;

            if (pushHistory) {
                window.history.pushState({ groupingUrl: url }, '', url);
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            window.location.href = url;
        }
    },

    submitForm(form) {
        const formData = new FormData(form);
        const params = new URLSearchParams();

        for (const [key, value] of formData.entries()) {
            if (value !== '') {
                params.set(key, value);
            }
        }

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        const targetUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
        this.load(targetUrl, true);
    },

    init() {
        const wrapper = document.getElementById('groupingDynamicWrapper');
        if (!wrapper) return;

        wrapper.addEventListener('change', (e) => {
            if (e.target.matches('[data-grouping-select]')) {
                const form = e.target.closest('form');
                if (form) this.submitForm(form);
            }
        });

        wrapper.addEventListener('submit', (e) => {
            if (e.target.id === 'groupingFilterForm') {
                e.preventDefault();
                this.submitForm(e.target);
            }
        });

        wrapper.addEventListener('click', (e) => {
            const link = e.target.closest('[data-grouping-ajax]');
            if (link) {
                e.preventDefault();
                this.load(link.href, true);
            }
        });

        window.addEventListener('popstate', () => {
            this.load(window.location.href, false);
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    GroupingLiveFilter.init();
});
</script>
@endpush