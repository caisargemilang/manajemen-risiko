@props(['active'])

@php
$classes = ($active ?? false)
    ? 'flex min-h-[2.75rem] w-full items-center border-l-4 border-[#0F766E] dark:border-teal-400 bg-teal-50/70 dark:bg-slate-800 ps-3 pe-4 py-2.5 text-start text-sm font-semibold text-slate-950 dark:text-white transition-colors duration-150'
    : 'flex min-h-[2.75rem] w-full items-center border-l-4 border-transparent ps-3 pe-4 py-2.5 text-start text-sm font-medium text-slate-700 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-800/70 hover:text-slate-950 dark:hover:text-white transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
