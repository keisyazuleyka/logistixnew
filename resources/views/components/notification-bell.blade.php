@php
    $userId = Auth::id();
    $initialUnread = \App\Models\AppNotification::where('recipient_id', $userId)->where('is_read', false)->count();
    $categoryMap = [
        'stock' => 'Stok',
        'inbound' => 'Barang Masuk',
        'outbound' => 'Barang Keluar',
        'adjustment' => 'Penyesuaian',
    ];
    $initialList = \App\Models\AppNotification::where('recipient_id', $userId)->latest()->take(6)->get()->map(function ($n) use ($categoryMap) {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'message' => $n->message,
            'category' => $categoryMap[$n->category] ?? ucfirst($n->category),
            'is_read' => (bool) $n->is_read,
            'action_url' => $n->action_url,
            'time' => $n->created_at->diffForHumans(),
        ];
    })->values();
@endphp

<div x-data="{
    open: false,
    unreadCount: {{ $initialUnread }},
    items: @js($initialList),
    csrf: document.querySelector('meta[name=csrf-token]')?.content || '',
    async refresh() {
        try {
            const res = await fetch('{{ route('notifications.poll') }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            this.unreadCount = data.unread_count;
            this.items = data.notifications;
        } catch (e) {}
    },
    async markRead(item) {
        if (!item.is_read) {
            await fetch('/notifications/' + item.id + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' }
            });
            item.is_read = true;
            this.unreadCount = Math.max(0, this.unreadCount - 1);
        }
        if (item.action_url) {
            window.location.href = item.action_url;
        }
    },
    async markAllRead() {
        await fetch('{{ route('notifications.read-all') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' }
        });
        this.items = this.items.map(i => ({ ...i, is_read: true }));
        this.unreadCount = 0;
    },
    init() {
        setInterval(() => this.refresh(), 15000);
    }
}" class="relative">
    <button @click="open = !open" @click.outside="open = false" type="button"
            class="relative p-2 rounded-xl text-[#64748B] hover:text-[#EA580C] hover:bg-orange-50 transition"
            aria-label="Notifikasi">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <span x-show="unreadCount > 0" x-cloak
              x-text="unreadCount > 99 ? '99+' : unreadCount"
              class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#EA580C] text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
        </span>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-orange-100 shadow-xl z-50 overflow-hidden">

        <div class="px-4 py-3 border-b border-orange-100 flex items-center justify-between bg-[#FFF7ED]">
            <div class="flex items-center gap-2">
                <span class="text-sm font-bold text-[#1E293B]">Notifikasi</span>
                <span x-show="unreadCount > 0" x-text="unreadCount + ' baru'" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-[#C2410C]"></span>
            </div>
            <button x-show="unreadCount > 0" @click="markAllRead()" type="button" class="text-xs font-semibold text-[#EA580C] hover:underline">
                Tandai Semua Dibaca
            </button>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            <template x-if="items.length === 0">
                <div class="px-4 py-8 text-center text-xs text-[#64748B]">
                    Belum ada notifikasi.
                </div>
            </template>

            <template x-for="item in items" :key="item.id">
                <div @click="markRead(item)"
                     :class="item.is_read ? 'bg-white' : 'bg-orange-50/60'"
                     class="px-4 py-3 hover:bg-[#FFF7ED] cursor-pointer transition flex items-start gap-3">
                    <span :class="item.is_read ? 'bg-slate-300' : 'bg-[#EA580C]'" class="w-2 h-2 rounded-full mt-1.5 shrink-0"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#1E293B] truncate" x-text="item.title"></p>
                            <span class="text-[10px] font-semibold text-[#C2410C] shrink-0" x-text="item.category"></span>
                        </div>
                        <p class="text-xs text-[#64748B] mt-0.5 line-clamp-2" x-text="item.message"></p>
                        <p class="text-[10px] text-[#64748B] mt-1" x-text="item.time"></p>
                    </div>
                </div>
            </template>
        </div>

        <div class="px-4 py-2.5 border-t border-orange-100 bg-[#FFF7ED] text-center">
            <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-[#EA580C] hover:underline">
                Lihat Semua Notifikasi →
            </a>
        </div>
    </div>
</div>
