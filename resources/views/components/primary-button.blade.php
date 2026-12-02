<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#2563EB] border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider hover:bg-[#1D4ED8] focus:bg-[#1D4ED8] active:bg-[#142B4A] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/40 focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
