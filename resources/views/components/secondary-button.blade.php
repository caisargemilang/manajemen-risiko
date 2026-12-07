<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-800 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-700 active:bg-slate-100 disabled:opacity-50 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
