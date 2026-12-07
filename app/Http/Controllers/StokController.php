<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Supplier;
use App\Models\SupplierClass;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StockTransactionService;
use App\Services\TransactionCodeGenerator;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StokController extends Controller
{
    public function __construct(
        private StockTransactionService $stockTransactionService,
        private TransactionCodeGenerator $codeGenerator
    ) {
    }

    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $items = Item::orderBy('nama_barang')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();
        $supplierClasses = SupplierClass::orderBy('name')->get();
        $staffList = User::where('role', User::ROLE_STAFF_LOGISTIC)->where('is_approved', true)->get();

        $txQuery = Transaction::with(['item', 'supplier.supplierClass', 'user', 'staffLogistic'])->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $txQuery->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $txQuery->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $txQuery->where(function ($sub) use ($q) {
                $sub->where('transaction_code', 'like', "%{$q}%")
                    ->orWhere('shipment_reference', 'like', "%{$q}%")
                    ->orWhere('delivery_personnel_name', 'like', "%{$q}%");
            });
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

        return view('admin.stok', [
            'items' => $items,
            'suppliers' => $suppliers,
            'supplierClasses' => $supplierClasses,
            'staffList' => $staffList,
            'transactions' => $txQuery->paginate(15)->withQueryString(),
            'dateFilter' => $dateFilter,
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'transactionStatuses' => Transaction::TRANSACTION_STATUSES,
            'nextInboundCode' => $this->codeGenerator->previewNext('masuk'),
            'nextOutboundCode' => $this->codeGenerator->previewNext('keluar'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:500',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'kondisi_barang' => 'nullable|in:' . implode(',', Transaction::CONDITIONS),
            'delivery_personnel_name' => 'nullable|string|max:255',
            'delivery_company' => 'nullable|string|max:255',
            'delivery_contact' => 'nullable|string|max:100',
            'staff_logistic_id' => 'nullable|exists:users,id',
            'delivery_date' => 'nullable|date',
            'shipment_reference' => 'nullable|string|max:100',
            'destination' => 'nullable|string|max:255',
            'delivery_status' => 'nullable|in:' . implode(',', Transaction::DELIVERY_STATUSES),
            'delivery_notes' => 'nullable|string|max:500',
        ]);

        if ($request->jenis === 'masuk') {
            $tx = $this->stockTransactionService->recordInbound($request->all(), Auth::user());
            return redirect()->back()->with('success', "Transaksi masuk {$tx->transaction_code} berhasil dicatat!");
        }

        $tx = $this->stockTransactionService->recordOutbound($request->all(), Auth::user());
        return redirect()->back()->with('success', "Transaksi keluar {$tx->transaction_code} berhasil dicatat!");
    }
}
