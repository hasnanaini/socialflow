@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'purple',
])

@php
    $iconWrap = match ($accent) {
        'success' => 'bg-[#DCFCE7] text-[#16A34A]',
        'warning' => 'bg-[#FEF3C7] text-[#B45309]',
        'error' => 'bg-[#FEE2E2] text-[#DC2626]',
        default => 'bg-[#EFEBF6] text-[#8264AD]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'sf-card p-4 flex flex-col justify-between gap-2.5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#7B7285]">{{ $label }}</p>
            <p class="mt-1 text-xl font-bold tracking-tight text-[#2D2935]">{{ $value }}</p>
        </div>
        @if (isset($icon))
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $iconWrap }}">
                {{ $icon }}
            </div>
        @endif
    </div>
    @if ($hint)
        <p class="text-[11px] leading-snug text-[#7B7285]">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
