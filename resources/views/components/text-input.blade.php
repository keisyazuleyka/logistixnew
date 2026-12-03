@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-200 bg-white text-[#1E293B] focus:border-[#EA580C] focus:ring-[#F97316]/25 rounded-xl shadow-sm text-sm']) }}>
