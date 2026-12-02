<x-app-layout title="Manajemen Pengguna">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Pengguna</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Buat, ubah, aktifkan/nonaktifkan, dan kelola akun Admin dan Staff Logistic</p>
        </div>
    </x-slot>

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        editId: null,
        editFirst: '',
        editLast: '',
        editEmail: '',
        editPhone: '',
        editRole: 'staff_logistic',
        deleteModalOpen: false,
        deleteAction: '',
        deleteUserName: ''
    }" class="space-y-6">

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Top Action & Filter Bar --}}
        <div class="lx-card p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-bold text-[#172033]">Daftar Akun Sistem</h2>
                <button type="button" @click="createModalOpen = true" class="lx-btn-primary !py-2 !px-4 !text-xs">
                    + Buat Akun Staff / Admin
                </button>
            </div>

            <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end pt-2 border-t border-[#E2E8F0]">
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
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu ACC / Nonaktif</option>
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
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="editId = {{ $u->id }}; editFirst = @js($u->first_name); editLast = @js($u->last_name ?? ''); editEmail = @js($u->email); editPhone = @js($u->phone ?? ''); editRole = @js($u->role); editModalOpen = true"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[#2563EB]">
                                            Edit
                                        </button>

                                        @if($u->id !== Auth::id())
                                            <form action="{{ route('admin.user.toggle', $u->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border {{ $u->is_approved ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-[#16A34A]' }}">
                                                    {{ $u->is_approved ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <button type="button"
                                                    @click="deleteAction = @js(route('admin.user.delete', $u->id)); deleteUserName = @js($u->full_name); deleteModalOpen = true"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada data pengguna ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Create User Modal --}}
        <div x-show="createModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="createModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h3 class="text-base font-bold text-[#172033] mb-4">Buat Akun Pengguna Baru</h3>
                <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="lx-label">Nama Depan</label>
                            <input type="text" name="first_name" class="lx-input" required>
                        </div>
                        <div>
                            <label class="lx-label">Nama Belakang</label>
                            <input type="text" name="last_name" class="lx-input">
                        </div>
                    </div>
                    <div>
                        <label class="lx-label">Email</label>
                        <input type="email" name="email" class="lx-input" placeholder="staf@logistix" required>
                    </div>
                    <div>
                        <label class="lx-label">No. Telepon</label>
                        <input type="text" name="phone" class="lx-input">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="lx-label">Role</label>
                            <select name="role" class="lx-input" required>
                                <option value="staff_logistic">Staff Logistic</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="lx-label">Password</label>
                            <input type="password" name="password" class="lx-input" required>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createModalOpen = false" class="lx-btn-secondary">Batal</button>
                        <button type="submit" class="lx-btn-primary">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit User Modal --}}
        <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="editModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h3 class="text-base font-bold text-[#172033] mb-4">Edit Akun Pengguna</h3>
                <form :action="'/admin/users/' + editId" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="lx-label">Nama Depan</label>
                            <input type="text" name="first_name" x-model="editFirst" class="lx-input" required>
                        </div>
                        <div>
                            <label class="lx-label">Nama Belakang</label>
                            <input type="text" name="last_name" x-model="editLast" class="lx-input">
                        </div>
                    </div>
                    <div>
                        <label class="lx-label">Email</label>
                        <input type="email" name="email" x-model="editEmail" class="lx-input" required>
                    </div>
                    <div>
                        <label class="lx-label">No. Telepon</label>
                        <input type="text" name="phone" x-model="editPhone" class="lx-input">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="lx-label">Role</label>
                            <select name="role" x-model="editRole" class="lx-input" required>
                                <option value="staff_logistic">Staff Logistic</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="lx-label">Password Baru (Ops)</label>
                            <input type="password" name="password" class="lx-input" placeholder="Kosongkan jika tetap">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editModalOpen = false" class="lx-btn-secondary">Batal</button>
                        <button type="submit" class="lx-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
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
