<x-app-layout title="Dashboard Operasional">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Dashboard Operasional</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Ringkasan inventaris barang, pergerakan stok mingguan, dan aktivitas terbaru</p>
        </div>
    </x-slot>

    @if(in_array(Auth::user()->role ?? '', ['superadmin', 'admin']))
        <x-slot name="headerActions">
            <a href="{{ route('stok.index') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Catat Transaksi Stok
            </a>
        </x-slot>
    @endif

    @php
        $safeTotal = ($totalBarang ?? 0) > 0 ? $totalBarang : 1;
        $pctAman = round((($countAman ?? 0) / $safeTotal) * 100);
        $pctMenipis = round((($countMenipis ?? 0) / $safeTotal) * 100);
        $pctHabis = round((($countHabis ?? 0) / $safeTotal) * 100);
    @endphp

    <div class="space-y-6">
        {{-- 4 Primary KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Total Barang</span>
                    <div class="w-10 h-10 rounded-xl bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#172033]">{{ number_format($totalBarang ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">
                    Total unit tersedia: <span class="font-semibold text-[#172033]">{{ number_format($totalStok ?? 0, 0, ',', '.') }}</span>
                </p>
            </div>

            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Stok Menipis</span>
                    <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-[#F59E0B] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#172033]">{{ number_format($countMenipis ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Item dengan stok &lt; 5 unit</p>
            </div>

            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Total Masuk</span>
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-[#16A34A] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#16A34A]">{{ number_format($totalMasuk ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Akumulasi unit barang masuk</p>
            </div>

            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Total Keluar</span>
                    <div class="w-10 h-10 rounded-xl bg-red-500/15 text-[#DC2626] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#DC2626]">{{ number_format($totalKeluar ?? 0, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Akumulasi unit barang keluar</p>
            </div>
        </div>

        {{-- Analytics & Stock Health Row --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Weekly Stock Movement Chart --}}
            <div class="lx-card p-6 lg:col-span-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h2 class="text-base font-bold text-[#172033]">Pergerakan Stok Mingguan</h2>
                        <p class="text-xs text-[#64748B] mt-0.5">Perbandingan barang masuk dan keluar dalam 7 hari terakhir</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-medium text-[#64748B]">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-[#2563EB]"></span> Masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-[#DC2626]"></span> Keluar
                        </span>
                    </div>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="weeklyStockChart"></canvas>
                </div>
            </div>

            {{-- Stock Health Status Card --}}
            <div class="lx-card p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Status Kesehatan Stok</h2>
                    <p class="text-xs text-[#64748B] mt-0.5 mb-6">Distribusi ketersediaan SKU saat ini</p>

                    <div class="space-y-5">
                        <div>
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-semibold text-[#172033] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                                    Stok Aman (&ge; 5)
                                </span>
                                <span class="font-bold text-[#172033]">{{ $countAman ?? 0 }} <span class="text-xs font-normal text-[#64748B]">({{ $pctAman }}%)</span></span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-[#F5F7FB] overflow-hidden border border-[#E2E8F0]/70">
                                <div class="h-full rounded-full bg-[#16A34A] transition-all duration-500" style="width: {{ $pctAman }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-semibold text-[#172033] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span>
                                    Stok Menipis (&lt; 5)
                                </span>
                                <span class="font-bold text-[#172033]">{{ $countMenipis ?? 0 }} <span class="text-xs font-normal text-[#64748B]">({{ $pctMenipis }}%)</span></span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-[#F5F7FB] overflow-hidden border border-[#E2E8F0]/70">
                                <div class="h-full rounded-full bg-[#F59E0B] transition-all duration-500" style="width: {{ $pctMenipis }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-semibold text-[#172033] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span>
                                    Stok Habis (0)
                                </span>
                                <span class="font-bold text-[#172033]">{{ $countHabis ?? 0 }} <span class="text-xs font-normal text-[#64748B]">({{ $pctHabis }}%)</span></span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-[#F5F7FB] overflow-hidden border border-[#E2E8F0]/70">
                                <div class="h-full rounded-full bg-[#DC2626] transition-all duration-500" style="width: {{ $pctHabis }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(in_array(Auth::user()->role ?? '', ['superadmin', 'admin']))
                    <div class="mt-6 pt-4 border-t border-[#E2E8F0] flex items-center justify-between text-xs">
                        <span class="text-[#64748B]">Kelola inventaris SKU</span>
                        <a href="{{ route('barang.index') }}" class="font-semibold text-[#2563EB] hover:underline">Lihat Data Barang →</a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Activity Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Aktivitas Transaksi Terbaru</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">5 mutasi stok terakhir yang tercatat di sistem</p>
                </div>
                @if(in_array(Auth::user()->role ?? '', ['superadmin', 'admin']))
                    <a href="{{ route('laporan.index') }}" class="lx-btn-secondary !py-2 !px-3.5 !text-xs self-start sm:self-center">
                        Lihat Semua Laporan
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Waktu</th>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th text-center">Jenis</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($aktivitas ?? [] as $a)
                            <tr class="hover:bg-[#F5F7FB]/70 transition-colors">
                                <td class="lx-table-td whitespace-nowrap text-xs font-medium text-[#64748B]">
                                    {{ $a->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-[#142B4A]">
                                        {{ $a->item->kode_barang ?? '-' }}
                                    </span>
                                </td>
                                <td class="lx-table-td font-semibold text-[#172033]">
                                    {{ $a->item->nama_barang ?? 'Barang Terhapus' }}
                                </td>
                                <td class="lx-table-td text-center whitespace-nowrap">
                                    @if($a->jenis === 'masuk')
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">
                                            ↑ Masuk
                                        </span>
                                    @else
                                        <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">
                                            ↓ Keluar
                                        </span>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right font-bold text-[#172033]">
                                    {{ number_format($a->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada aktivitas transaksi terbaru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('weeklyStockChart');
            if (!canvas || typeof window.Chart === 'undefined') return;

            new window.Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($labels ?? []) !!},
                    datasets: [
                        {
                            label: 'Barang Masuk',
                            data: {!! json_encode($dataMasukChart ?? []) !!},
                            backgroundColor: '#2563EB',
                            borderRadius: 6,
                            maxBarThickness: 22
                        },
                        {
                            label: 'Barang Keluar',
                            data: {!! json_encode($dataKeluarChart ?? []) !!},
                            backgroundColor: '#DC2626',
                            borderRadius: 6,
                            maxBarThickness: 22
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#142B4A',
                            padding: 10,
                            cornerRadius: 10
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#64748B', font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#E2E8F0' },
                            ticks: { color: '#64748B', font: { size: 11 }, precision: 0 }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
