<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;

class ItemController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $globalMin = SystemSetting::defaultMinStock();
        $globalMax = SystemSetting::defaultMaxStock();

        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();

        $query = Item::with(['category', 'supplier'])->orderBy('kode_barang');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('kode_barang', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        $selectedStockLevel = $request->get('stock_level', 'all');

        if ($selectedStockLevel !== 'all' && in_array($selectedStockLevel, Item::STOCK_LEVELS, true)) {
            $filtered = $query->get()
                ->filter(fn (Item $item) => $item->getStockLevel($globalMin, $globalMax) === $selectedStockLevel)
                ->values();

            $perPage = 15;
            $page = LengthAwarePaginator::resolveCurrentPage();
            $items = new LengthAwarePaginator(
                $filtered->forPage($page, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $items = $query->paginate(15)->withQueryString();
        }

        $currency = $request->get('currency', 'IDR');
        $rate = 1;

        if ($currency !== 'IDR') {
            try {
                $response = Http::timeout(4)->get('https://api.frankfurter.dev/v1/latest', [
                    'base' => 'IDR',
                    'symbols' => $currency,
                ]);
                if ($response->successful() && isset($response->json()['rates'][$currency])) {
                    $rate = $response->json()['rates'][$currency];
                }
            } catch (\Throwable $e) {
                $currency = 'IDR';
                $rate = 1;
            }
        }

        return view('admin.barang.barang', compact(
            'items',
            'categories',
            'suppliers',
            'currency',
            'rate',
            'globalMin',
            'globalMax',
            'selectedStockLevel'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kategori' => 'required|string|exists:categories,name',
            'deskripsi' => 'nullable|string|max:1000',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'min_stok' => 'nullable|integer|min:0',
            'max_stok' => 'nullable|integer|min:1|gt:min_stok',
        ]);

        $category = Category::where('name', $request->kategori)->first();
        $lastItem = Item::orderBy('id', 'desc')->first();
        $nextId = $lastItem ? (int) substr($lastItem->kode_barang, 3) + 1 : 1;
        $kodeOtomatis = 'BRG' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

        $item = Item::create([
            'kode_barang' => $kodeOtomatis,
            'nama_barang' => $request->nama_barang,
            'kategori' => $request->kategori,
            'category_id' => $category?->id,
            'deskripsi' => $request->deskripsi,
            'supplier_id' => $request->supplier_id,
            'harga' => $request->harga,
            'stok' => $request->stok,
            'min_stok' => $request->filled('min_stok') ? (int) $request->min_stok : null,
            'max_stok' => $request->filled('max_stok') ? (int) $request->max_stok : null,
            'stock_alert_state' => 'normal',
        ]);

        $this->notificationService->checkAndDispatchStockAlert($item);

        ActivityLog::record('item_create', 'items', "Menambahkan barang {$item->kode_barang} ({$item->nama_barang}) dengan stok {$item->stok}", $item);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $item = Item::findOrFail($id);
        $globalMin = SystemSetting::defaultMinStock();
        $globalMax = SystemSetting::defaultMaxStock();
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();

        return view('admin.barang.edit', compact('item', 'globalMin', 'globalMax', 'categories', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kategori' => 'required|string|exists:categories,name',
            'deskripsi' => 'nullable|string|max:1000',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'min_stok' => 'nullable|integer|min:0',
            'max_stok' => 'nullable|integer|min:1|gt:min_stok',
        ]);

        $item = Item::findOrFail($id);
        $category = Category::where('name', $request->kategori)->first();

        $item->update([
            'nama_barang' => $request->nama_barang,
            'kategori' => $request->kategori,
            'category_id' => $category?->id,
            'deskripsi' => $request->deskripsi,
            'supplier_id' => $request->supplier_id,
            'harga' => $request->harga,
            'stok' => $request->stok,
            'min_stok' => $request->filled('min_stok') ? (int) $request->min_stok : null,
            'max_stok' => $request->filled('max_stok') ? (int) $request->max_stok : null,
        ]);

        $this->notificationService->checkAndDispatchStockAlert($item->fresh());

        ActivityLog::record('item_update', 'items', "Memperbarui barang {$item->kode_barang} ({$item->nama_barang})", $item);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $item = Item::findOrFail($id);
        $label = "{$item->kode_barang} ({$item->nama_barang})";
        $item->delete();

        ActivityLog::record('item_delete', 'items', "Menghapus barang {$label}");

        return redirect()->route('barang.index')->with('success', 'Barang berhasil dihapus!');
    }
}
