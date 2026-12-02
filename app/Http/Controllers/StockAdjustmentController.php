<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Services\NotificationService;
use App\Services\StockTransactionService;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StockAdjustmentController extends Controller
{
    public function __construct(
        private StockTransactionService $stockTransactionService,
        private NotificationService $notificationService
    ) {
    }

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

        return view('admin.adjustments', [
            'adjustments' => $query->paginate(15)->withQueryString(),
            'items' => Item::orderBy('nama_barang')->get(),
            'dateFilter' => $dateFilter,
        ]);
    }

    public function approve(Request $request, StockAdjustment $adjustment)
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        if ($adjustment->status !== 'pending') {
            return back()->with('error', 'Permintaan penyesuaian stok ini sudah diproses.');
        }

        $approved = $this->stockTransactionService->approveAdjustment($adjustment, Auth::user(), $request->admin_notes);

        return back()->with('success', "Penyesuaian stok {$approved->item->nama_barang} disetujui.");
    }

    public function reject(Request $request, StockAdjustment $adjustment)
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        if ($adjustment->status !== 'pending') {
            return back()->with('error', 'Permintaan penyesuaian stok ini sudah diproses.');
        }

        $adjustment->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now(),
        ]);

        $adjustment->load(['item', 'requester']);

        $this->notificationService->notifyStockAdjustmentRejected($adjustment, Auth::user());

        ActivityLog::record(
            'stock_adjustment_reject',
            'adjustments',
            "Menolak penyesuaian stok {$adjustment->item->nama_barang}",
            $adjustment
        );

        return back()->with('success', 'Permintaan penyesuaian stok ditolak.');
    }
}
