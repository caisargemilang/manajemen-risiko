<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-transparent bg-[#0B2D48] dark:bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#082136] dark:hover:bg-teal-600 active:bg-slate-950 dark:active:bg-teal-800 disabled:opacity-60 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
