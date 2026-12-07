@props(['align' => 'right', 'width' => '56', 'contentClasses' => 'py-1 bg-white text-slate-900 dark:bg-[#0F1824] dark:text-slate-100'])

@php
switch ($align) {
    case 'left':
        $alignmentClasses = 'ltr:origin-top-left rtl:origin-top-right start-0';
        break;
    case 'top':
        $alignmentClasses = 'origin-top';
        break;
    case 'right':
    default:
        $alignmentClasses = 'ltr:origin-top-right rtl:origin-top-left end-0';
        break;
}

$widthClass = match ((string) $width) {
    '48' => 'w-56',
    '56' => 'w-60',
    '64' => 'w-64',
    default => str_starts_with((string) $width, 'w-') ? (string) $width : 'w-60',
};
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute z-[70] mt-2 {{ $widthClass }} max-w-[calc(100vw-1.5rem)] rounded-lg shadow-xl {{ $alignmentClasses }}"
         @click="open = false">
        <div class="overflow-hidden rounded-lg border border-slate-300 dark:border-slate-700 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
