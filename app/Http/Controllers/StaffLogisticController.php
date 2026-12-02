<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Support\DateRangeFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffLogisticController extends Controller
{
    public function dashboard(Request $request)
    {
        $userId = Auth::id();
        $globalMin = SystemSetting::defaultMinStock();
        $globalMax = SystemSetting::defaultMaxStock();

        $allItems = Item::orderBy('nama_barang')->get();
        $selectedStockLevel = $request->get('stock_level', 'all');
        $filteredItems = $allItems;

        if ($request->filled('q')) {
            $q = strtolower(trim((string) $request->q));
            $filteredItems = $filteredItems->filter(function (Item $item) use ($q) {
                return str_contains(strtolower($item->nama_barang), $q)
                    || str_contains(strtolower($item->kode_barang), $q)
                    || str_contains(strtolower($item->kategori ?? ''), $q);
            });
        }

        if ($selectedStockLevel !== 'all' && in_array($selectedStockLevel, Item::STOCK_LEVELS, true)) {
            $filteredItems = $filteredItems->filter(fn (Item $item) => $item->getStockLevel($globalMin, $globalMax) === $selectedStockLevel);
        }

        $pendingPicking = Transaction::where('jenis', 'keluar')
            ->whereIn('delivery_status', ['Menunggu Picking', 'Picking', 'Packing'])
            ->count();

        $activeDeliveries = Transaction::where('jenis', 'keluar')
            ->where(function ($q) use ($userId) {
                $q->where('staff_logistic_id', $userId)->orWhere('user_id', $userId);
            })
            ->whereIn('delivery_status', ['Siap Kirim', 'Dalam Pengiriman'])
            ->count();

        $myInboundToday = Transaction::where('jenis', 'masuk')
            ->where('user_id', $userId)
            ->whereDate('created_at', Carbon::today())
            ->sum('jumlah');

        $myOutboundToday = Transaction::where('jenis', 'keluar')
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhere('staff_logistic_id', $userId);
            })
            ->whereDate('created_at', Carbon::today())
            ->sum('jumlah');

        $myPendingAdjustments = StockAdjustment::where('requested_by', $userId)
            ->where('status', 'pending')
            ->count();

        // 7-day operational stats for current Staff Logistic
        $labels = [];
        $inboundData = array_fill(0, 7, 0);
        $outboundData = array_fill(0, 7, 0);
        $dateMap = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $labels[] = $d->format('d M');
            $dateMap[$d->toDateString()] = 6 - $i;
        }

        $recentMyTx = Transaction::selectRaw('DATE(created_at) as tx_date, jenis, SUM(jumlah) as total')
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhere('staff_logistic_id', $userId);
            })
            ->whereDate('created_at', '>=', Carbon::today()->subDays(6)->toDateString())
            ->groupBy('tx_date', 'jenis')
            ->get();

        foreach ($recentMyTx as $row) {
            $key = Carbon::parse($row->tx_date)->toDateString();
            if (isset($dateMap[$key])) {
                $idx = $dateMap[$key];
                if ($row->jenis === 'masuk') {
                    $inboundData[$idx] = (int) $row->total;
                } else {
                    $outboundData[$idx] = (int) $row->total;
                }
            }
        }

        $lowStockAlerts = $allItems->filter(fn (Item $item) => in_array(
            $item->getStockLevel($globalMin, $globalMax),
            [Item::LEVEL_OUT_OF_STOCK, Item::LEVEL_LOW_STOCK],
            true
        ));

        return view('staff.dashboard', [
            'items' => $filteredItems->values(),
            'globalMin' => $globalMin,
            'globalMax' => $globalMax,
            'selectedStockLevel' => $selectedStockLevel,
            'pendingPicking' => $pendingPicking,
            'activeDeliveries' => $activeDeliveries,
            'myInboundToday' => $myInboundToday,
            'myOutboundToday' => $myOutboundToday,
            'myPendingAdjustments' => $myPendingAdjustments,
            'lowStockAlerts' => $lowStockAlerts,
            'labels' => $labels,
            'inboundData' => $inboundData,
            'outboundData' => $outboundData,
            'myActivities' => ActivityLog::where('user_id', $userId)->latest()->take(6)->get(),
        ]);
    }

    public function incoming(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'supplier', 'user'])
            ->where('jenis', 'masuk')
            ->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        return view('staff.incoming', [
            'items' => Item::orderBy('nama_barang')->get(),
            'suppliers' => Supplier::where('status', 'aktif')->orderBy('nama_supplier')->get(),
            'allSuppliers' => Supplier::orderBy('nama_supplier')->get(),
            'transactions' => $query->get(),
            'conditions' => Transaction::CONDITIONS,
            'dateFilter' => $dateFilter,
            'globalMin' => SystemSetting::defaultMinStock(),
            'globalMax' => SystemSetting::defaultMaxStock(),
        ]);
    }

    public function storeIncoming(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'jumlah' => 'required|integer|min:1',
            'kondisi_barang' => 'required|in:' . implode(',', Transaction::CONDITIONS),
            'keterangan' => 'nullable|string|max:500',
        ]);

        $item = Item::findOrFail($request->item_id);

        $transaction = Transaction::create([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
            'supplier_id' => $request->supplier_id,
            'jenis' => 'masuk',
            'jumlah' => (int) $request->jumlah,
            'kondisi_barang' => $request->kondisi_barang,
            'keterangan' => $request->keterangan,
            'status_transaksi' => 'selesai',
        ]);

        $item->increment('stok', (int) $request->jumlah);

        ActivityLog::record(
            'inbound',
            'staff_incoming',
            "Menerima {$request->jumlah} unit {$item->nama_barang} (Kondisi: {$request->kondisi_barang})",
            $transaction
        );

        return redirect()->route('staff.incoming')->with('success', 'Penerimaan barang masuk berhasil dicatat!');
    }

    public function outgoing(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'user', 'staffLogistic'])
            ->where('jenis', 'keluar')
            ->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        return view('staff.outgoing', [
            'items' => Item::orderBy('nama_barang')->get(),
            'transactions' => $query->get(),
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'dateFilter' => $dateFilter,
            'globalMin' => SystemSetting::defaultMinStock(),
            'globalMax' => SystemSetting::defaultMaxStock(),
        ]);
    }

    public function storeOutgoing(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'jumlah' => 'required|integer|min:1',
            'delivery_personnel_name' => 'required|string|max:255',
            'delivery_date' => 'required|date',
            'shipment_reference' => 'nullable|string|max:100',
            'destination' => 'required|string|max:255',
            'delivery_status' => 'required|in:' . implode(',', Transaction::DELIVERY_STATUSES),
            'delivery_notes' => 'nullable|string|max:500',
        ]);

        $item = Item::findOrFail($request->item_id);

        if ($item->stok < (int) $request->jumlah) {
            return back()
                ->withInput()
                ->withErrors(['jumlah' => "Stok {$item->nama_barang} tidak mencukupi (tersedia: {$item->stok})."]);
        }

        $shipmentRef = $request->filled('shipment_reference')
            ? $request->shipment_reference
            : 'SHP-' . now()->format('Ymd') . '-' . str_pad((string) (Transaction::count() + 1), 3, '0', STR_PAD_LEFT);

        $transaction = Transaction::create([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
            'jenis' => 'keluar',
            'jumlah' => (int) $request->jumlah,
            'keterangan' => $request->delivery_notes,
            'status_transaksi' => $request->delivery_status === 'Terkirim' ? 'selesai' : 'diproses',
            'delivery_personnel_name' => $request->delivery_personnel_name,
            'staff_logistic_id' => Auth::id(),
            'delivery_date' => $request->delivery_date,
            'shipment_reference' => $shipmentRef,
            'destination' => $request->destination,
            'delivery_status' => $request->delivery_status,
            'delivery_notes' => $request->delivery_notes,
        ]);

        $item->decrement('stok', (int) $request->jumlah);

        DeliveryHistory::create([
            'transaction_id' => $transaction->id,
            'updated_by' => Auth::id(),
            'status' => $request->delivery_status,
            'delivery_personnel_name' => $request->delivery_personnel_name,
            'notes' => $request->delivery_notes ?: 'Pengiriman barang keluar dicatat oleh Staff Logistic',
        ]);

        ActivityLog::record(
            'outbound',
            'staff_outgoing',
            "Memproses barang keluar {$request->jumlah} unit {$item->nama_barang} ke {$request->destination} ({$shipmentRef})",
            $transaction
        );

        return redirect()->route('staff.outgoing')->with('success', "Transaksi keluar {$shipmentRef} berhasil diproses!");
    }

    public function pickingPacking(Request $request)
    {
        $query = Transaction::with(['item', 'user', 'picker', 'packer'])
            ->where('jenis', 'keluar')
            ->whereIn('delivery_status', ['Menunggu Picking', 'Picking', 'Packing', 'Siap Kirim'])
            ->latest();

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        return view('staff.picking-packing', [
            'queue' => $query->get(),
        ]);
    }

    public function markPicked(Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $transaction->update([
            'picked_by' => Auth::id(),
            'picked_at' => now(),
            'delivery_status' => 'Packing',
            'status_transaksi' => 'diproses',
        ]);

        DeliveryHistory::create([
            'transaction_id' => $transaction->id,
            'updated_by' => Auth::id(),
            'status' => 'Picking',
            'delivery_personnel_name' => $transaction->delivery_personnel_name,
            'notes' => 'Barang selesai di-picking dan masuk tahap packing',
        ]);

        ActivityLog::record(
            'picking',
            'picking_packing',
            "Menyelesaikan picking untuk {$transaction->shipment_reference}",
            $transaction
        );

        return back()->with('success', "Picking {$transaction->shipment_reference} selesai. Siap untuk packing.");
    }

    public function markPacked(Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $transaction->update([
            'picked_by' => $transaction->picked_by ?: Auth::id(),
            'picked_at' => $transaction->picked_at ?: now(),
            'packed_by' => Auth::id(),
            'packed_at' => now(),
            'delivery_status' => 'Siap Kirim',
            'status_transaksi' => 'diproses',
        ]);

        DeliveryHistory::create([
            'transaction_id' => $transaction->id,
            'updated_by' => Auth::id(),
            'status' => 'Siap Kirim',
            'delivery_personnel_name' => $transaction->delivery_personnel_name,
            'notes' => 'Barang selesai di-packing dan siap dikirim',
        ]);

        ActivityLog::record(
            'packing',
            'picking_packing',
            "Menyelesaikan packing untuk {$transaction->shipment_reference} (Siap Kirim)",
            $transaction
        );

        return back()->with('success', "Packing {$transaction->shipment_reference} selesai. Status: Siap Kirim.");
    }

    public function deliveries(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'user', 'staffLogistic', 'picker', 'packer'])
            ->where('jenis', 'keluar')
            ->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('shipment_reference', 'like', "%{$q}%")
                    ->orWhere('delivery_personnel_name', 'like', "%{$q}%")
                    ->orWhere('destination', 'like', "%{$q}%");
            });
        }

        return view('staff.deliveries', [
            'deliveries' => $query->get(),
            'items' => Item::orderBy('nama_barang')->get(),
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'dateFilter' => $dateFilter,
        ]);
    }

    public function showDelivery(Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $transaction->load(['item', 'user', 'staffLogistic', 'picker', 'packer', 'deliveryHistories.updater']);

        return view('staff.delivery-show', [
            'transaction' => $transaction,
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
        ]);
    }

    public function updateDelivery(Request $request, Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $request->validate([
            'delivery_personnel_name' => 'required|string|max:255',
            'delivery_status' => 'required|in:' . implode(',', Transaction::DELIVERY_STATUSES),
            'delivery_notes' => 'nullable|string|max:500',
            'proof_of_delivery' => 'nullable|string|max:255',
            'proof_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $proofPath = $transaction->proof_of_delivery;
        if ($request->hasFile('proof_file')) {
            $proofPath = $request->file('proof_file')->store('proofs', 'public');
        } elseif ($request->filled('proof_of_delivery')) {
            $proofPath = $request->proof_of_delivery;
        }

        $transaction->update([
            'delivery_personnel_name' => $request->delivery_personnel_name,
            'staff_logistic_id' => $transaction->staff_logistic_id ?: Auth::id(),
            'delivery_status' => $request->delivery_status,
            'delivery_notes' => $request->delivery_notes,
            'proof_of_delivery' => $proofPath,
            'status_transaksi' => $request->delivery_status === 'Terkirim' ? 'selesai' : 'diproses',
        ]);

        DeliveryHistory::create([
            'transaction_id' => $transaction->id,
            'updated_by' => Auth::id(),
            'status' => $request->delivery_status,
            'delivery_personnel_name' => $request->delivery_personnel_name,
            'notes' => $request->delivery_notes ?: 'Update pengiriman oleh Staff Logistic',
        ]);

        ActivityLog::record(
            'delivery_update',
            'deliveries',
            "Memperbarui pengiriman {$transaction->shipment_reference} menjadi {$request->delivery_status} (Kurir: {$request->delivery_personnel_name})",
            $transaction
        );

        return back()->with('success', "Status pengiriman {$transaction->shipment_reference} berhasil diperbarui!");
    }

    public function history(Request $request)
    {
        $userId = Auth::id();
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'supplier', 'staffLogistic'])
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhere('staff_logistic_id', $userId);
            })
            ->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('jenis') && in_array($request->jenis, ['masuk', 'keluar'], true)) {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('status_transaksi') && $request->status_transaksi !== 'all') {
            $query->where('status_transaksi', $request->status_transaksi);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        $myLogs = ActivityLog::where('user_id', $userId)->latest()->take(30)->get();

        return view('staff.history', [
            'transactions' => $query->get(),
            'myLogs' => $myLogs,
            'items' => Item::orderBy('nama_barang')->get(),
            'transactionStatuses' => Transaction::TRANSACTION_STATUSES,
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'dateFilter' => $dateFilter,
        ]);
    }

    public function stockChecks(Request $request)
    {
        $userId = Auth::id();
        $dateFilter = DateRangeFilter::parse($request);

        $query = StockAdjustment::with(['item', 'approver'])
            ->where('requested_by', $userId)
            ->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        return view('staff.stock-checks', [
            'items' => Item::orderBy('nama_barang')->get(),
            'adjustments' => $query->get(),
            'dateFilter' => $dateFilter,
            'globalMin' => SystemSetting::defaultMinStock(),
            'globalMax' => SystemSetting::defaultMaxStock(),
        ]);
    }

    public function storeStockCheck(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'stok_fisik' => 'required|integer|min:0',
            'alasan' => 'required|string|max:500',
        ]);

        $item = Item::findOrFail($request->item_id);
        $stokSistem = (int) $item->stok;
        $stokFisik = (int) $request->stok_fisik;

        $adjustment = StockAdjustment::create([
            'item_id' => $item->id,
            'requested_by' => Auth::id(),
            'stok_sistem' => $stokSistem,
            'stok_fisik' => $stokFisik,
            'selisih' => $stokFisik - $stokSistem,
            'alasan' => $request->alasan,
            'status' => 'pending',
        ]);

        ActivityLog::record(
            'stock_adjustment_request',
            'adjustments',
            "Mengajukan penyesuaian stok {$item->nama_barang} (Sistem: {$stokSistem}, Fisik: {$stokFisik})",
            $adjustment
        );

        return redirect()->route('staff.stock-checks')->with('success', 'Pengajuan penyesuaian stok berhasil dikirim ke Admin!');
    }
}

