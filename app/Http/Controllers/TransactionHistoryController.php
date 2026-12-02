<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionHistory;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransactionHistoryController extends Controller
{
    public function adminIndex(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = TransactionHistory::with(['item', 'supplier', 'user'])->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('transaction_code', 'like', "%{$q}%")
                    ->orWhere('product_name', 'like', "%{$q}%")
                    ->orWhere('product_code', 'like', "%{$q}%")
                    ->orWhere('delivery_personnel_name', 'like', "%{$q}%");
            });
        }

        if ($request->filled('transaction_type') && $request->transaction_type !== 'all') {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }

        return view('admin.transaction-history', [
            'histories' => $query->paginate(15)->withQueryString(),
            'items' => Item::orderBy('nama_barang')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'users' => User::orderBy('first_name')->get(),
            'dateFilter' => $dateFilter,
        ]);
    }

    public function show(Transaction $transaction)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && (int) $transaction->user_id !== (int) $user->id && (int) $transaction->staff_logistic_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke detail transaksi ini.');
        }

        $transaction->load(['item', 'supplier.supplierClass', 'user', 'staffLogistic', 'picker', 'packer', 'history', 'deliveryHistories.updater']);

        return view('transactions.show', [
            'transaction' => $transaction,
        ]);
    }
}

