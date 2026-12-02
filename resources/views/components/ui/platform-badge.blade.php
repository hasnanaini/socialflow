@props([
    'platform' => 'instagram',
    'label' => null,
    'size' => 'sm',
])

@php
    $p = strtolower($platform);
    $meta = match ($p) {
        'instagram' => ['name' => 'Instagram', 'bg' => 'bg-pink-50', 'text' => 'text-pink-700', 'ring' => 'ring-pink-200'],
        'facebook' => ['name' => 'Facebook', 'bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'ring' => 'ring-blue-200'],
        'tiktok' => ['name' => 'TikTok', 'bg' => 'bg-slate-100', 'text' => 'text-slate-800', 'ring' => 'ring-slate-300'],
        'youtube' => ['name' => 'YouTube', 'bg' => 'bg-red-50', 'text' => 'text-red-700', 'ring' => 'ring-red-200'],
        'linkedin' => ['name' => 'LinkedIn', 'bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'ring' => 'ring-sky-200'],
        'x' => ['name' => 'X', 'bg' => 'bg-zinc-100', 'text' => 'text-zinc-800', 'ring' => 'ring-zinc-300'],
        'wordpress' => ['name' => 'WordPress', 'bg' => 'bg-[#EFEBF6]', 'text' => 'text-[#5B4082]', 'ring' => 'ring-[#DED6EC]'],
        'whatsapp' => ['name' => 'WhatsApp Status', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-200'],
        default => ['name' => ucfirst($p), 'bg' => 'bg-[#F5F3F8]', 'text' => 'text-[#2D2935]', 'ring' => 'ring-[#DED6EC]'],
    };
    $displayLabel = $label ?? $meta['name'];
    $padClass = $size === 'xs' ? 'px-2 py-0.5 text-[11px] leading-4' : 'px-2.5 py-0.5 text-xs leading-4';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md font-medium ring-1 ring-inset whitespace-nowrap shrink-0 {$padClass} {$meta['bg']} {$meta['text']} {$meta['ring']}"]) }}>
    @switch($p)
        @case('instagram')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
            @break
        @case('facebook')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.5 1.6-1.5H16.7V4.9c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1V11H7.6v3h2.7v8h3.2z"/></svg>
            @break
        @case('tiktok')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M16.6 5.8A4.8 4.8 0 0 1 15 2h-3.2v13.2a2.8 2.8 0 1 1-2-2.7V9.2a6.1 6.1 0 1 0 5.4 6V8.6a8 8 0 0 0 4.8 1.6V7a4.9 4.9 0 0 1-3.4-1.2z"/></svg>
            @break
        @case('youtube')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5a2.7 2.7 0 0 0-1.9 1.9A28.6 28.6 0 0 0 2 12a28.6 28.6 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9A28.6 28.6 0 0 0 22 12a28.6 28.6 0 0 0-.4-4.8zM10 15.2V8.8L15.6 12 10 15.2z"/></svg>
            @break
        @case('linkedin')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M6.9 8.5H3.6V20h3.3V8.5zM5.2 3.5a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8zM20.4 13.3c0-3.3-1.8-4.9-4.1-4.9-1.9 0-2.8 1-3.3 1.8V8.5H9.8V20h3.3v-5.7c0-1.5.3-3 2.2-3s1.8 1.7 1.8 3.1V20h3.3v-6.7z"/></svg>
            @break
        @case('x')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M18.2 3h3l-6.6 7.5L22.4 21h-6.1l-4.8-6.3L6 21H3l7.1-8.1L2.6 3h6.3l4.3 5.7L18.2 3zm-1.1 16.2h1.7L7.9 4.7H6.1l11 14.5z"/></svg>
            @break
        @case('wordpress')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M5.5 9.5l3.2 8.5 3.3-8.5 3.3 8.5 3.2-8.5"/></svg>
            @break
        @case('whatsapp')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.3A8.5 8.5 0 1 1 21 11.5z"/></svg>
            @break
    @endswitch
    <span>{{ $displayLabel }}</span>
</span>
