<x-app-layout title="Manajemen Pengguna">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Pengguna</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola akun Admin dan Staff Logistic, persetujuan akses, serta hak peran</p>
        </div>
    </x-slot>

    <div x-data="{ deleteModalOpen: false, deleteAction: '', deleteUserName: '' }" class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        {{-- Filter Bar --}}
        <div class="lx-card p-5">
            <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="user_q" class="lx-label">Cari Pengguna</label>
                    <input id="user_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Nama atau email...">
                </div>

                <div>
                    <label for="user_role" class="lx-label">Role</label>
                    <select id="user_role" name="role" class="lx-input">
                        <option value="">Semua Role</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="staff_logistic" {{ request('role') === 'staff_logistic' ? 'selected' : '' }}>Staff Logistic</option>
                    </select>
                </div>

                <div>
                    <label for="user_status" class="lx-label">Status Akses</label>
                    <select id="user_status" name="status" class="lx-input">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu ACC / Diblokir</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- Users Table --}}
        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Pengguna</th>
                            <th class="lx-table-th">Telepon</th>
                            <th class="lx-table-th">Role</th>
                            <th class="lx-table-th text-center">Status Akses</th>
                            <th class="lx-table-th text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($usersList as $u)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#172033]">{{ $u->full_name }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $u->email }}</div>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $u->phone ?? '-' }}</td>
                                <td class="lx-table-td">
                                    <span class="lx-badge {{ $u->isAdmin() ? 'bg-[#142B4A] text-[#38BDF8]' : 'bg-blue-50 text-[#2563EB] border border-blue-200' }}">
                                        {{ $u->isAdmin() ? 'ADMIN' : 'STAFF LOGISTIC' }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-center">
                                    @if($u->is_approved)
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">AKTIF</span>
                                    @else
                                        <span class="lx-badge bg-amber-50 text-amber-700 border border-amber-200">NONAKTIF / PENDING</span>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    @if($u->id !== Auth::id())
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <form action="{{ route('admin.user.role', $u->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[#142B4A]">
                                                    Ubah ke {{ $u->isAdmin() ? 'Staff' : 'Admin' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.user.toggle', $u->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border {{ $u->is_approved ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-[#16A34A]' }}">
                                                    {{ $u->is_approved ? 'Blokir' : 'ACC / Aktifkan' }}
                                                </button>
                                            </form>
                                            <button type="button"
                                                    @click="deleteAction = @js(route('admin.user.delete', $u->id)); deleteUserName = @js($u->full_name); deleteModalOpen = true"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#64748B] italic">Akun Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada data pengguna ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Delete Modal --}}
        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#172033]">Hapus Akun Pengguna?</h4>
                <p class="text-sm text-[#64748B] mt-1">Hapus permanen akun <span class="font-semibold text-[#172033]" x-text="deleteUserName"></span>?</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">Batal</button>
                    <form :action="deleteAction" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

