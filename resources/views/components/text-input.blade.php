@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'min-h-[2.75rem] rounded-md border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-500 dark:placeholder:text-slate-400 focus:border-[#0F766E] dark:focus:border-teal-400 focus:ring-[#0F766E] dark:focus:ring-teal-400']) !!}>
