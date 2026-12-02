<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\SupplierClass;
use App\Models\Transaction;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'supplier.supplierClass', 'user', 'staffLogistic'])->latest();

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
                    ->orWhere('shipment_reference', 'like', "%{$q}%")
                    ->orWhere('delivery_personnel_name', 'like', "%{$q}%")
                    ->orWhereHas('item', fn ($iq) => $iq->where('nama_barang', 'like', "%{$q}%")->orWhere('kode_barang', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('jenis') && in_array($request->jenis, ['masuk', 'keluar'], true)) {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('status_transaksi') && $request->status_transaksi !== 'all') {
            $query->where('status_transaksi', $request->status_transaksi);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('supplier_class_id') && $request->supplier_class_id !== 'all') {
            $classId = $request->supplier_class_id;
            $query->whereHas('supplier', fn ($sq) => $sq->where('supplier_class_id', $classId));
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('category_name') && $request->category_name !== 'all') {
            $cat = $request->category_name;
            $query->whereHas('item', fn ($iq) => $iq->where('kategori', $cat));
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $uid = $request->user_id;
            $query->where(fn ($uq) => $uq->where('user_id', $uid)->orWhere('staff_logistic_id', $uid));
        }

        $totalMasuk = (clone $query)->where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = (clone $query)->where('jenis', 'keluar')->sum('jumlah');
        $stokTersisa = Item::sum('stok');

        $transactions = $query->paginate(15)->withQueryString();

        return view('admin.laporan', [
            'transactions' => $transactions,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'stokTersisa' => $stokTersisa,
            'dateFilter' => $dateFilter,
            'items' => Item::orderBy('nama_barang')->get(),
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'supplierClasses' => SupplierClass::orderBy('name')->get(),
            'users' => User::orderBy('first_name')->get(),
            'deliveryStatuses' => Transaction::DELIVERY_STATUSES,
            'transactionStatuses' => Transaction::TRANSACTION_STATUSES,
        ]);
    }

    public function export(Request $request, $type)
    {
        $filename = 'Laporan_' . $type . '_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $dateFilter = DateRangeFilter::parse($request);

        $callback = function () use ($type, $request, $dateFilter) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Kode Transaksi',
                'Tanggal',
                'Nama Barang',
                'Kategori',
                'Jenis',
                'Jumlah',
                'Supplier',
                'Status Transaksi',
                'Status Pengiriman',
                'Petugas Pengirim',
                'Perusahaan Kurir',
                'Keterangan',
            ]);

            $query = Transaction::with(['item', 'supplier'])->latest();

            if ($type === 'masuk') {
                $query->where('jenis', 'masuk');
            } elseif ($type === 'keluar') {
                $query->where('jenis', 'keluar');
            }

            if ($dateFilter['valid']) {
                if ($dateFilter['start_date']) {
                    $query->whereDate('created_at', '>=', $dateFilter['start_date']);
                }
                if ($dateFilter['end_date']) {
                    $query->whereDate('created_at', '<=', $dateFilter['end_date']);
                }
            }

            if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
                $query->where('supplier_id', $request->supplier_id);
            }

            if ($request->filled('item_id') && $request->item_id !== 'all') {
                $query->where('item_id', $request->item_id);
            }

            foreach ($query->get() as $row) {
                fputcsv($file, [
                    $row->transaction_code ?? '-',
                    $row->created_at->format('d/m/Y H:i'),
                    $row->item->nama_barang ?? 'Barang Terhapus',
                    $row->item->kategori ?? '-',
                    $row->jenis,
                    $row->jumlah,
                    $row->supplier->nama_supplier ?? '-',
                    $row->status_transaksi ?? 'selesai',
                    $row->delivery_status ?? '-',
                    $row->delivery_personnel_name ?? '-',
                    $row->delivery_company ?? '-',
                    $row->keterangan ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
