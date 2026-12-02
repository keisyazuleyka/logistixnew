<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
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

class AdminController extends Controller
{
    /**
     * Consolidated Admin Executive & Operations Dashboard.
     */
    public function dashboard(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);
        $globalMin = SystemSetting::defaultMinStock();
        $globalMax = SystemSetting::defaultMaxStock();

        // Default chart window: last 14 days when no valid filter is set
        $chartStart = $dateFilter['valid'] && $dateFilter['start_date']
            ? Carbon::parse($dateFilter['start_date'])->startOfDay()
            : Carbon::today()->subDays(13)->startOfDay();

        $chartEnd = $dateFilter['valid'] && $dateFilter['end_date']
            ? Carbon::parse($dateFilter['end_date'])->endOfDay()
            : Carbon::today()->endOfDay();

        if ($chartEnd->lt($chartStart)) {
            $chartEnd = $chartStart->copy()->endOfDay();
        }

        // Clamp display window to max 60 days so chart labels stay readable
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
        $totalTransaksi = (clone $txQuery)->count();

        // Items & Stock Level Distribution (real DB counts)
        $allItems = Item::orderBy('stok', 'asc')->get();
        $levelCounts = [
            Item::LEVEL_OUT_OF_STOCK => 0,
            Item::LEVEL_LOW_STOCK => 0,
            Item::LEVEL_NORMAL_STOCK => 0,
            Item::LEVEL_OVERSTOCK => 0,
        ];
        $lowStockItems = collect();

        foreach ($allItems as $item) {
            $lvl = $item->getStockLevel($globalMin, $globalMax);
            $levelCounts[$lvl]++;
            if (in_array($lvl, [Item::LEVEL_OUT_OF_STOCK, Item::LEVEL_LOW_STOCK], true)) {
                $lowStockItems->push($item);
            }
        }

        // Chart 1: Inventory Stock Overview (top 10 items by stock or low stock)
        $overviewItems = Item::orderByDesc('stok')->take(10)->get();
        $stockOverviewLabels = $overviewItems->pluck('nama_barang')->toArray();
        $stockOverviewQty = $overviewItems->pluck('stok')->map(fn ($v) => (int) $v)->toArray();

        // Charts 2, 3, 5: Daily Inbound, Outbound, and Combined Movement History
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

        $data = [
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
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'pending_adjustments' => StockAdjustment::where('status', 'pending')->count(),
            'active_deliveries' => Transaction::where('jenis', 'keluar')
                ->whereNotIn('delivery_status', ['Terkirim', 'Gagal / Retur'])
                ->count(),
            'levelCounts' => $levelCounts,
            'lowStockItems' => $lowStockItems->take(8),
            'stockOverviewLabels' => $stockOverviewLabels,
            'stockOverviewQty' => $stockOverviewQty,
            'movementLabels' => $movementLabels,
            'inboundSeries' => $inboundSeries,
            'outboundSeries' => $outboundSeries,
            'aktivitas' => (clone $txQuery)->with(['item', 'user', 'supplier'])->latest()->take(6)->get(),
            'recentLogs' => ActivityLog::with('user')->latest()->take(6)->get(),
        ];

        return view('admin.dashboard', $data);
    }

    /**
     * Backward-compatible aliases for legacy routes.
     */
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

    /**
     * User management page (Admin + Staff Logistic).
     */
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

        $usersList = $query->get();
        $pendingUsers = User::where('is_approved', false)->get();

        return view('admin.users', [
            'usersList' => $usersList,
            'pendingUsers' => $pendingUsers,
        ]);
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

        $statusLabel = $user->is_approved ? 'diaktifkan' : 'diblokir';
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
