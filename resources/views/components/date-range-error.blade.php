@props(['dateFilter' => null])

<div x-show="dateError || {{ isset($dateFilter) && !$dateFilter['valid'] ? 'true' : 'false' }}"
     x-cloak
     role="alert"
     class="mb-4 flex items-start gap-3 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-[#DC2626]">
    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
    <span x-text="dateError || @js($dateFilter['error'] ?? '')"></span>
</div>

