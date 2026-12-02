<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = Transaction::with(['item', 'supplier', 'user', 'staffLogistic'])->latest();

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

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('delivery_status') && $request->delivery_status !== 'all') {
            $query->where('delivery_status', $request->delivery_status);
        }

        $transactions = $query->get();

        $totalMasuk = $transactions->where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = $transactions->where('jenis', 'keluar')->sum('jumlah');
        $stokTersisa = Item::sum('stok');

        return view('admin.laporan', [
            'transactions' => $transactions,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'stokTersisa' => $stokTersisa,
            'dateFilter' => $dateFilter,
            'items' => Item::orderBy('nama_barang')->get(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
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
                'Tanggal',
                'Nama Barang',
                'Kategori',
                'Jenis',
                'Jumlah',
                'Supplier',
                'Status Transaksi',
                'Status Pengiriman',
                'Petugas Pengirim',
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
                    $row->created_at->format('d/m/Y'),
                    $row->item->nama_barang ?? 'Barang Terhapus',
                    $row->item->kategori ?? '-',
                    $row->jenis,
                    $row->jumlah,
                    $row->supplier->nama_supplier ?? '-',
                    $row->status_transaksi ?? 'selesai',
                    $row->delivery_status ?? '-',
                    $row->delivery_personnel_name ?? '-',
                    $row->keterangan ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
