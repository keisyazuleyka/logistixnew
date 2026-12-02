<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $items = Item::orderBy('nama_barang')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();
        $staffList = User::where('role', User::ROLE_STAFF_LOGISTIC)->where('is_approved', true)->get();

        $txQuery = Transaction::with(['item', 'supplier', 'user', 'staffLogistic'])->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $txQuery->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $txQuery->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('jenis') && in_array($request->jenis, ['masuk', 'keluar'], true)) {
            $txQuery->where('jenis', $request->jenis);
        }

        if ($request->filled('status_transaksi') && $request->status_transaksi !== 'all') {
            $txQuery->where('status_transaksi', $request->status_transaksi);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $txQuery->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $txQuery->where('item_id', $request->item_id);
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $txQuery->where('delivery_status', $request->delivery_status);
        }

        $transactions = $txQuery->get();

        return view('admin.stok', [
            'items' => $items,
            'suppliers' => $suppliers,
            'staffList' => $staffList,
            'transactions' => $transactions,
            'dateFilter' => $dateFilter,
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'transactionStatuses' => Transaction::TRANSACTION_STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'item_id' => 'required|exists:items,id',
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:500',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'kondisi_barang' => 'nullable|in:' . implode(',', Transaction::CONDITIONS),
            'delivery_personnel_name' => 'nullable|string|max:255',
            'staff_logistic_id' => 'nullable|exists:users,id',
            'delivery_date' => 'nullable|date',
            'shipment_reference' => 'nullable|string|max:100',
            'destination' => 'nullable|string|max:255',
            'delivery_status' => 'nullable|in:' . implode(',', Transaction::DELIVERY_STATUSES),
            'delivery_notes' => 'nullable|string|max:500',
        ];

        $request->validate($rules);

        $item = Item::findOrFail($request->item_id);

        if ($request->jenis === 'keluar' && $item->stok < (int) $request->jumlah) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['jumlah' => "Stok {$item->nama_barang} tidak mencukupi (tersedia: {$item->stok})."]);
        }

        $isOutbound = $request->jenis === 'keluar';
        $shipmentRef = $isOutbound
            ? ($request->filled('shipment_reference')
                ? $request->shipment_reference
                : 'SHP-' . now()->format('Ymd') . '-' . str_pad((string) (Transaction::count() + 1), 3, '0', STR_PAD_LEFT))
            : null;

        $deliveryStatus = $isOutbound ? ($request->delivery_status ?: 'Menunggu Picking') : null;

        $transaction = Transaction::create([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
            'supplier_id' => $request->jenis === 'masuk' ? $request->supplier_id : null,
            'jenis' => $request->jenis,
            'jumlah' => (int) $request->jumlah,
            'keterangan' => $request->keterangan,
            'kondisi_barang' => $request->jenis === 'masuk' ? ($request->kondisi_barang ?: 'Baik') : null,
            'status_transaksi' => $isOutbound ? 'diproses' : 'selesai',
            'delivery_personnel_name' => $isOutbound ? $request->delivery_personnel_name : null,
            'staff_logistic_id' => $isOutbound ? ($request->staff_logistic_id ?: Auth::id()) : null,
            'delivery_date' => $isOutbound ? ($request->delivery_date ?: now()->toDateString()) : null,
            'shipment_reference' => $shipmentRef,
            'destination' => $isOutbound ? $request->destination : null,
            'delivery_status' => $deliveryStatus,
            'delivery_notes' => $isOutbound ? $request->delivery_notes : null,
        ]);

        if ($request->jenis === 'masuk') {
            $item->increment('stok', (int) $request->jumlah);
            ActivityLog::record('inbound', 'stock', "Stok masuk {$item->nama_barang} sebanyak {$request->jumlah} unit", $transaction);
        } else {
            $item->decrement('stok', (int) $request->jumlah);
            DeliveryHistory::create([
                'transaction_id' => $transaction->id,
                'updated_by' => Auth::id(),
                'status' => $deliveryStatus,
                'delivery_personnel_name' => $request->delivery_personnel_name,
                'notes' => $request->delivery_notes ?: 'Transaksi keluar dibuat',
            ]);
            ActivityLog::record('outbound', 'stock', "Stok keluar {$item->nama_barang} sebanyak {$request->jumlah} unit ({$shipmentRef})", $transaction);
        }

        return redirect()->back()->with('success', 'Transaksi stok berhasil diperbarui!');
    }
}
