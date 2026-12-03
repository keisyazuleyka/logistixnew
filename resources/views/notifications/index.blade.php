<x-app-layout title="Pusat Notifikasi">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Pusat Notifikasi</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Pantau info stok menipis, barang masuk, barang keluar, dan persetujuan stok</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="lx-btn-primary !py-2 !px-3.5 !text-xs">Tandai Semua Dibaca ({{ $unreadCount }})</button>
            </form>
        @endif
    </x-slot>

    @php
        $categoryLabels = [
            'stock' => 'Peringatan Stok',
            'inbound' => 'Barang Masuk',
            'outbound' => 'Barang Keluar',
            'adjustment' => 'Penyesuaian Stok',
        ];
    @endphp

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        <div class="lx-card p-5">
            <form action="{{ route('notifications.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="notif_q" class="lx-label">Cari Notifikasi</label>
                    <input id="notif_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Judul, kode transaksi, barang...">
                </div>

                <div>
                    <label for="notif_status" class="lx-label">Status Baca</label>
                    <select id="notif_status" name="status" class="lx-input">
                        <option value="">Semua Status</option>
                        <option value="unread" {{ request('status') === 'unread' ? 'selected' : '' }}>Belum Dibaca</option>
                        <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Sudah Dibaca</option>
                    </select>
                </div>

                <div>
                    <label for="notif_cat" class="lx-label">Kategori</label>
                    <select id="notif_cat" name="category" class="lx-input">
                        <option value="all">Semua Kategori</option>
                        <option value="stock" {{ request('category') === 'stock' ? 'selected' : '' }}>Peringatan Stok</option>
                        <option value="inbound" {{ request('category') === 'inbound' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="outbound" {{ request('category') === 'outbound' ? 'selected' : '' }}>Barang Keluar</option>
                        <option value="adjustment" {{ request('category') === 'adjustment' ? 'selected' : '' }}>Penyesuaian Stok</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Saring</button>
                    <a href="{{ route('notifications.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="divide-y divide-orange-100">
                @forelse($notifications as $n)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $n->is_read ? 'bg-white' : 'bg-orange-50/50' }}">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0 {{ $n->is_read ? 'bg-slate-300' : 'bg-[#EA580C]' }}"></span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-[#1E293B]">{{ $n->title }}</h3>
                                    <span class="lx-badge bg-orange-50 text-[#C2410C] border border-orange-200">{{ $categoryLabels[$n->category] ?? ucfirst($n->category) }}</span>
                                    @if(!$n->is_read)
                                        <span class="lx-badge bg-[#EA580C] text-white">Baru</span>
                                    @endif
                                </div>
                                <p class="text-sm text-[#64748B] mt-1">{{ $n->message }}</p>
                                <p class="text-xs text-[#64748B] mt-1">{{ $n->created_at->translatedFormat('d M Y, H:i') }} ({{ $n->created_at->diffForHumans() }})</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($n->action_url)
                                <a href="{{ $n->action_url }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat Detail</a>
                            @endif
                            @if(!$n->is_read)
                                <form action="{{ route('notifications.read', $n) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="lx-btn-primary !py-1.5 !px-3 !text-xs">Tandai Dibaca</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center text-sm text-[#64748B]">Tidak ada notifikasi yang sesuai filter.</div>
                @endforelse
            </div>

            @if($notifications->hasPages())
                <div class="p-4 border-t border-orange-100">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
