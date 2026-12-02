<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeliveryController extends Controller
{
    public function index(Request $request)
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

        if ($request->filled('staff_logistic_id') && $request->staff_logistic_id !== 'all') {
            $query->where('staff_logistic_id', $request->staff_logistic_id);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('transaction_code', 'like', "%{$q}%")
                    ->orWhere('shipment_reference', 'like', "%{$q}%")
                    ->orWhere('delivery_personnel_name', 'like', "%{$q}%")
                    ->orWhere('destination', 'like', "%{$q}%");
            });
        }

        $deliveries = $query->paginate(15)->withQueryString();

        return view('admin.deliveries.index', [
            'deliveries' => $deliveries,
            'items' => Item::orderBy('nama_barang')->get(),
            'staffList' => User::where('role', User::ROLE_STAFF_LOGISTIC)->orderBy('first_name')->get(),
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'dateFilter' => $dateFilter,
        ]);
    }

    public function show(Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $transaction->load(['item', 'user', 'staffLogistic', 'picker', 'packer', 'deliveryHistories.updater']);

        return view('admin.deliveries.show', [
            'transaction' => $transaction,
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Transaction $transaction)
    {
        if ($transaction->jenis !== 'keluar') {
            abort(404);
        }

        $request->validate([
            'delivery_status' => 'required|in:' . implode(',', Transaction::DELIVERY_STATUSES),
            'delivery_personnel_name' => 'nullable|string|max:255',
            'delivery_notes' => 'nullable|string|max:500',
        ]);

        $transaction->update([
            'delivery_status' => $request->delivery_status,
            'delivery_personnel_name' => $request->filled('delivery_personnel_name')
                ? $request->delivery_personnel_name
                : $transaction->delivery_personnel_name,
            'delivery_notes' => $request->delivery_notes ?? $transaction->delivery_notes,
            'status_transaksi' => $request->delivery_status === 'Terkirim' ? 'selesai' : 'diproses',
        ]);

        DeliveryHistory::create([
            'transaction_id' => $transaction->id,
            'updated_by' => Auth::id(),
            'status' => $request->delivery_status,
            'delivery_personnel_name' => $transaction->delivery_personnel_name,
            'notes' => $request->delivery_notes ?: 'Status diperbarui oleh Admin',
        ]);

        ActivityLog::record(
            'delivery_update',
            'deliveries',
            "Status pengiriman {$transaction->shipment_reference} diperbarui menjadi {$request->delivery_status}",
            $transaction
        );

        return back()->with('success', 'Status pengiriman berhasil diperbarui.');
    }
}

