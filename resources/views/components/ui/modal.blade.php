@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-xl',
])

<div
    x-show="{{ $name }}"
    x-cloak
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-50 flex items-center justify-center bg-[#2D2935]/55 p-4 backdrop-blur-[1px]"
    @keydown.escape.window="{{ $name }} = false"
>
    <div
        @click.outside="{{ $name }} = false"
        class="w-full {{ $maxWidth }} overflow-hidden rounded-2xl border border-[#DED6EC] bg-white shadow-xl"
    >
        <div class="flex items-center justify-between border-b border-[#DED6EC]/70 px-6 py-4">
            <h3 class="text-base font-bold text-[#2D2935]">{{ $title }}</h3>
            <button
                type="button"
                @click="{{ $name }} = false"
                class="rounded-lg p-1.5 text-[#7B7285] transition hover:bg-[#F5F3F8] hover:text-[#2D2935] cursor-pointer"
                aria-label="Tutup modal"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="max-h-[82vh] overflow-y-auto px-6 py-5">
            {{ $slot }}
        </div>
    </div>
</div>
