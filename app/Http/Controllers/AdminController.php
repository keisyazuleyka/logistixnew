<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\DateRangeFilter;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);
        $globalMin = SystemSetting::defaultMinStock();
        $globalMax = SystemSetting::defaultMaxStock();

        $chartStart = $dateFilter['valid'] && $dateFilter['start_date']
            ? Carbon::parse($dateFilter['start_date'])->startOfDay()
            : Carbon::today()->subDays(13)->startOfDay();

        $chartEnd = $dateFilter['valid'] && $dateFilter['end_date']
            ? Carbon::parse($dateFilter['end_date'])->endOfDay()
            : Carbon::today()->endOfDay();

        if ($chartEnd->lt($chartStart)) {
            $chartEnd = $chartStart->copy()->endOfDay();
        }
        if ($chartStart->diffInDays($chartEnd) > 60) {
            $chartStart = $chartEnd->copy()->subDays(60)->startOfDay();
        }

        $txQuery = Transaction::query();
        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $txQuery->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $txQuery->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        $totalMasuk = (clone $txQuery)->where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = (clone $txQuery)->where('jenis', 'keluar')->sum('jumlah');
        $totalInboundCount = (clone $txQuery)->where('jenis', 'masuk')->count();
        $totalOutboundCount = (clone $txQuery)->where('jenis', 'keluar')->count();
        $totalTransaksi = (clone $txQuery)->count();

        $allItems = Item::with(['category', 'supplier'])->orderBy('stok', 'asc')->get();
        $levelCounts = [
            Item::LEVEL_IN_STOCK => 0,
            Item::LEVEL_LOW_STOCK => 0,
            Item::LEVEL_OUT_OF_STOCK => 0,
        ];
        $lowStockItems = collect();
        $outOfStockItems = collect();

        foreach ($allItems as $item) {
            $lvl = $item->getStockLevel($globalMin, $globalMax);
            $levelCounts[$lvl]++;
            if ($lvl === Item::LEVEL_LOW_STOCK) {
                $lowStockItems->push($item);
            } elseif ($lvl === Item::LEVEL_OUT_OF_STOCK) {
                $outOfStockItems->push($item);
            }
        }

        $overviewItems = Item::orderByDesc('stok')->take(10)->get();
        $stockOverviewLabels = $overviewItems->pluck('nama_barang')->toArray();
        $stockOverviewQty = $overviewItems->pluck('stok')->map(fn ($v) => (int) $v)->toArray();

        $period = CarbonPeriod::create($chartStart->toDateString(), $chartEnd->toDateString());
        $movementLabels = [];
        $inboundSeries = [];
        $outboundSeries = [];
        $dateIndexMap = [];

        foreach ($period as $i => $date) {
            $key = $date->toDateString();
            $movementLabels[] = $date->format('d M');
            $inboundSeries[] = 0;
            $outboundSeries[] = 0;
            $dateIndexMap[$key] = $i;
        }

        $dailyRows = Transaction::selectRaw('DATE(created_at) as tx_date, jenis, SUM(jumlah) as total')
            ->whereDate('created_at', '>=', $chartStart->toDateString())
            ->whereDate('created_at', '<=', $chartEnd->toDateString())
            ->groupBy('tx_date', 'jenis')
            ->get();

        foreach ($dailyRows as $row) {
            $d = Carbon::parse($row->tx_date)->toDateString();
            if (isset($dateIndexMap[$d])) {
                $idx = $dateIndexMap[$d];
                if ($row->jenis === 'masuk') {
                    $inboundSeries[$idx] = (int) $row->total;
                } elseif ($row->jenis === 'keluar') {
                    $outboundSeries[$idx] = (int) $row->total;
                }
            }
        }

        $pendingAdjustmentsList = StockAdjustment::with(['item', 'requester'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recentNotifications = AppNotification::where('recipient_id', Auth::id())
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'dateFilter' => $dateFilter,
            'globalMin' => $globalMin,
            'globalMax' => $globalMax,
            'total_users' => User::count(),
            'total_staff' => User::where('role', User::ROLE_STAFF_LOGISTIC)->count(),
            'total_admins' => User::where('role', User::ROLE_ADMIN)->count(),
            'pending_users' => User::where('is_approved', false)->get(),
            'total_items' => $allItems->count(),
            'total_stock' => $allItems->sum('stok'),
            'total_suppliers' => Supplier::count(),
            'total_transaksi' => $totalTransaksi,
            'totalInboundCount' => $totalInboundCount,
            'totalOutboundCount' => $totalOutboundCount,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'pending_adjustments' => StockAdjustment::where('status', 'pending')->count(),
            'pendingAdjustmentsList' => $pendingAdjustmentsList,
            'active_deliveries' => Transaction::where('jenis', 'keluar')
                ->whereNotIn('delivery_status', ['Terkirim', 'Gagal / Retur'])
                ->count(),
            'levelCounts' => $levelCounts,
            'lowStockItems' => $lowStockItems,
            'outOfStockItems' => $outOfStockItems,
            'stockOverviewLabels' => $stockOverviewLabels,
            'stockOverviewQty' => $stockOverviewQty,
            'movementLabels' => $movementLabels,
            'inboundSeries' => $inboundSeries,
            'outboundSeries' => $outboundSeries,
            'aktivitas' => (clone $txQuery)->with(['item', 'user', 'supplier'])->latest()->take(6)->get(),
            'recentLogs' => ActivityLog::with('user')->latest()->take(6)->get(),
            'recentNotifications' => $recentNotifications,
            'unreadNotificationsCount' => AppNotification::where('recipient_id', Auth::id())->where('is_read', false)->count(),
        ]);
    }

    public function superAdminDashboard(Request $request)
    {
        return $this->dashboard($request);
    }

    public function dashboardTeman(Request $request)
    {
        if (Auth::user()->isStaffLogistic()) {
            return redirect()->route('staff.dashboard');
        }

        return $this->dashboard($request);
    }

    public function users(Request $request)
    {
        $query = User::query()->orderBy('is_approved', 'asc')->orderBy('created_at', 'desc');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role') && in_array($request->role, [User::ROLE_ADMIN, User::ROLE_STAFF_LOGISTIC], true)) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_approved', true);
            } elseif ($request->status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        return view('admin.users', [
            'usersList' => $query->get(),
            'pendingUsers' => User::where('is_approved', false)->get(),
        ]);
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:admin,staff_logistic',
            'password' => 'required|string|min:4',
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name ?? '',
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'jabatan' => $request->role,
            'password' => Hash::make($request->password),
            'is_approved' => true,
        ]);

        ActivityLog::record('create_user', 'users', "Admin membuat akun {$user->full_name} ({$user->role})", $user);

        return back()->with('success', "Akun {$user->full_name} berhasil dibuat!");
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:admin,staff_logistic',
            'password' => 'nullable|string|min:4',
        ]);

        if ($user->id === Auth::id() && $request->role !== User::ROLE_ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $data = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name ?? '',
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'jabatan' => $request->role,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        ActivityLog::record('update_user', 'users', "Admin memperbarui akun {$user->full_name} ({$user->role})", $user);

        return back()->with('success', "Akun {$user->full_name} berhasil diperbarui!");
    }

    public function updateJabatan(Request $request, $id)
    {
        $request->validate(['jabatan' => 'required|in:admin,staff_logistic']);
        $user = User::findOrFail($id);

        if ($user->id === Auth::id() && $request->jabatan !== User::ROLE_ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $user->jabatan = $request->jabatan;
        $user->role = $request->jabatan;
        $user->save();

        ActivityLog::record('update_role', 'users', "Role {$user->full_name} diubah menjadi {$user->role}", $user);

        return back()->with('success', 'Role pengguna diperbarui.');
    }

    public function toggle($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat memblokir akun Anda sendiri.');
        }

        $user->is_approved = !$user->is_approved;
        $user->save();

        $statusLabel = $user->is_approved ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::record('toggle_user', 'users', "Akun {$user->full_name} {$statusLabel}", $user);

        return back()->with('success', "Status akses {$user->full_name} berhasil {$statusLabel}.");
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->full_name;
        $user->delete();

        ActivityLog::record('delete_user', 'users', "Akun {$name} dihapus oleh Admin");

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function role($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $user->role = ($user->role === User::ROLE_ADMIN) ? User::ROLE_STAFF_LOGISTIC : User::ROLE_ADMIN;
        $user->jabatan = $user->role;
        $user->save();

        ActivityLog::record('toggle_role', 'users', "Role {$user->full_name} diubah menjadi {$user->role}", $user);

        return back()->with('success', "Role {$user->full_name} diubah menjadi " . ($user->isAdmin() ? 'Admin' : 'Staff Logistic') . '.');
    }
}
