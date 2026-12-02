<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = StockAdjustment::with(['item', 'requester', 'approver'])->latest();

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

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        $adjustments = $query->get();

        return view('admin.adjustments', [
            'adjustments' => $adjustments,
            'items' => Item::orderBy('nama_barang')->get(),
            'dateFilter' => $dateFilter,
        ]);
    }

    public function approve(Request $request, StockAdjustment $adjustment)
    {
        if ($adjustment->status !== 'pending') {
            return back()->with('error', 'Permintaan penyesuaian stok ini sudah diproses.');
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $item = $adjustment->item;
        $item->update(['stok' => $adjustment->stok_fisik]);

        $adjustment->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            'stock_adjustment_approve',
            'adjustments',
            "Menyetujui penyesuaian stok {$item->nama_barang} dari {$adjustment->stok_sistem} menjadi {$adjustment->stok_fisik}",
            $adjustment
        );

        return back()->with('success', "Penyesuaian stok {$item->nama_barang} disetujui.");
    }

    public function reject(Request $request, StockAdjustment $adjustment)
    {
        if ($adjustment->status !== 'pending') {
            return back()->with('error', 'Permintaan penyesuaian stok ini sudah diproses.');
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $adjustment->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            'stock_adjustment_reject',
            'adjustments',
            "Menolak penyesuaian stok {$adjustment->item->nama_barang}",
            $adjustment
        );

        return back()->with('success', 'Permintaan penyesuaian stok ditolak.');
    }
}

