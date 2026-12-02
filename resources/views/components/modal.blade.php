@props([
    'id',
    'title' => null,
    'subtitle' => null,
    'size' => 'md',
    'maxHeight' => 'max-h-[90vh]',
    'closeOnBackdrop' => true,
    'show' => false,
])

@php
    $sizePresets = [
        'xs'   => 'max-w-xs',
        'sm'   => 'max-w-sm',
        'md'   => 'max-w-md',
        'lg'   => 'max-w-lg',
        'xl'   => 'max-w-xl',
        '2xl'  => 'max-w-2xl',
        '3xl'  => 'max-w-3xl',
        '4xl'  => 'max-w-4xl',
        '5xl'  => 'max-w-5xl',
        '6xl'  => 'max-w-6xl',
        'full' => 'max-w-[95vw]',
    ];

    // Jika $size sesuai preset di atas maka pakai preset; jika tidak, langsung dipakai sebagai custom class Tailwind
    $widthClass = $sizePresets[$size] ?? $size;
@endphp

<div id="{{ $id }}"
     role="dialog"
     aria-modal="true"
     data-modal="true"
     data-close-backdrop="{{ $closeOnBackdrop ? 'true' : 'false' }}"
     onclick="handleModalBackdropClick(event, '{{ $id }}')"
     class="fixed inset-0 z-50 {{ $show ? 'flex opacity-100' : 'hidden opacity-0' }} items-center justify-center bg-slate-900/60 backdrop-blur-[2px] p-4 transition-opacity duration-200 ease-out">

    <div data-modal-panel="true"
         onclick="event.stopPropagation()"
         class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full {{ $widthClass }} {{ $maxHeight }} flex flex-col overflow-hidden transform transition-all duration-200 ease-out {{ $show ? 'opacity-100 scale-100 translate-y-0' : 'opacity-0 scale-95 translate-y-3' }}">

        @if ($title || isset($header))
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-3 shrink-0">
                <div>
                    @if (isset($header))
                        {{ $header }}
                    @else
                        <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                        @endif
                    @endif
                </div>
                <button type="button"
                        onclick="closeModal('{{ $id }}')"
                        aria-label="Tutup modal"
                        class="text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 rounded-lg p-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-5 overflow-y-auto flex-1">
            {{ $slot }}
        </div>

        @if (isset($footer))
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2 shrink-0">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>