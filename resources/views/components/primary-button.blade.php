<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#EA580C] border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider hover:bg-[#C2410C] focus:bg-[#C2410C] active:bg-[#9A3412] focus:outline-none focus:ring-2 focus:ring-[#F97316]/40 focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
