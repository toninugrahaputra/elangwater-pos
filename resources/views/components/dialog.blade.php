@props([
    'id',
    'title' => null,
    'description' => null,
    'titleId' => null,
    'size' => 'form',
    'onclose' => null,
    'hideHeader' => false,
])

@php
    $sizeClass = match ($size) {
        'sm', 'confirm' => 'dlg-sm',
        'lg', 'wide' => 'dlg-lg',
        default => 'dlg-md',
    };
    $resolvedTitleId = $titleId ?? $id . '-title';
@endphp

<div id="{{ $id }}" class="dlg-backdrop hidden" data-dlg-static>
    <div class="dlg {{ $sizeClass }}" role="dialog" aria-modal="true" @unless($hideHeader) aria-labelledby="{{ $resolvedTitleId }}" @endunless>
        @unless($hideHeader)
            <div class="dlg-header">
                <div class="min-w-0">
                    <h2 id="{{ $resolvedTitleId }}" class="dlg-title">{{ $title }}</h2>
                    @if($description)
                        <p class="dlg-desc">{{ $description }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    data-dlg-close
                    @if($onclose) onclick="{{ $onclose }}" @endif
                    class="dlg-close"
                    aria-label="Tutup"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        @endunless

        {{ $slot }}

        @isset($footer)
            <div class="dlg-footer">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
