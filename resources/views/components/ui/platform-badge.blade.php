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
        'threads' => ['name' => 'Threads', 'bg' => 'bg-zinc-100', 'text' => 'text-zinc-900', 'ring' => 'ring-zinc-300'],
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
        @case('threads')
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221Z"/></svg>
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
