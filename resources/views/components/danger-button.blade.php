<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-transparent bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-800 active:bg-rose-900 disabled:opacity-60 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
