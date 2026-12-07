<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 select-none']) }}>
    <span class="inline-flex items-center rounded-md bg-white px-2 py-1 ring-1 ring-slate-200/90 dark:ring-white/15">
        <img src="{{ asset('images/logo_pln.png') }}"
             alt="Logo Institut Teknologi PLN"
             width="1024"
             height="494"
             fetchpriority="high"
             class="h-8 w-auto object-contain sm:h-9">
    </span>
    <span class="hidden border-l border-slate-300 pl-3 text-left leading-tight dark:border-slate-700 lg:flex lg:flex-col">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100">Manajemen Risiko</span>
        <span class="mt-0.5 font-mono text-[11px] font-medium text-slate-600 dark:text-slate-400">ISO 31000 · ITPLN</span>
    </span>
</span>
