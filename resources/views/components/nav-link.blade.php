@props(['active'])

@php
$classes = ($active ?? false)
    ? 'inline-flex min-h-[2.75rem] items-center border-b-2 border-[#0F766E] dark:border-teal-400 px-2 pt-1 text-sm font-semibold text-slate-950 dark:text-white transition-colors duration-150'
    : 'inline-flex min-h-[2.75rem] items-center border-b-2 border-transparent px-2 pt-1 text-sm font-medium text-slate-700 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 hover:text-slate-950 dark:hover:text-white transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
