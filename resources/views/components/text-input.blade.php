@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-[#E2E8F0] bg-white text-[#172033] focus:border-[#2563EB] focus:ring-[#2563EB]/20 rounded-xl shadow-sm text-sm']) }}>
