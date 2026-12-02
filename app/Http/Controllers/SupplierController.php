<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\SupplierClass;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::with('supplierClass')->withCount('transactions')->orderBy('nama_supplier');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_supplier', 'like', "%{$q}%")
                    ->orWhere('kode_supplier', 'like', "%{$q}%")
                    ->orWhere('kontak_person', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($request->filled('supplier_class_id') && $request->supplier_class_id !== 'all') {
            $query->where('supplier_class_id', $request->supplier_class_id);
        } elseif ($request->filled('klasifikasi') && $request->klasifikasi !== 'all') {
            $query->where('klasifikasi', $request->klasifikasi);
        }

        if ($request->filled('status') && in_array($request->status, ['aktif', 'nonaktif'], true)) {
            $query->where('status', $request->status);
        }

        return view('admin.suppliers.index', [
            'suppliers' => $query->paginate(15)->withQueryString(),
            'supplierClasses' => SupplierClass::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_supplier' => 'required|string|max:255',
            'supplier_class_id' => 'nullable|exists:supplier_classes,id',
            'klasifikasi' => 'nullable|string|max:100',
            'kontak_person' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string|max:1000',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $supplierClass = $request->filled('supplier_class_id')
            ? SupplierClass::find($request->supplier_class_id)
            : SupplierClass::where('name', $request->klasifikasi ?? 'Reguler')->first();

        $className = $supplierClass?->name ?? ($request->klasifikasi ?: 'Reguler');

        $last = Supplier::orderByDesc('id')->first();
        $nextId = $last ? (int) substr($last->kode_supplier, 3) + 1 : 1;
        $kode = 'SUP' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

        $supplier = Supplier::create([
            'kode_supplier' => $kode,
            'nama_supplier' => $request->nama_supplier,
            'klasifikasi' => $className,
            'supplier_class_id' => $supplierClass?->id,
            'kontak_person' => $request->kontak_person,
            'telepon' => $request->telepon,
            'email' => $request->email,
            'alamat' => $request->alamat,
            'status' => $request->status,
        ]);

        ActivityLog::record('supplier_create', 'suppliers', "Menambahkan supplier {$supplier->kode_supplier} ({$supplier->nama_supplier}) [{$className}]", $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil ditambahkan!');
    }

    public function show(Request $request, Supplier $supplier)
    {
        $supplier->load('supplierClass');
        $dateFilter = DateRangeFilter::parse($request);

        $txQuery = $supplier->transactions()->with(['item', 'user'])->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $txQuery->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $txQuery->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('item_id') && $request->item_id !== 'all') {
            $txQuery->where('item_id', $request->item_id);
        }

        return view('admin.suppliers.show', [
            'supplier' => $supplier,
            'transactions' => $txQuery->paginate(15)->withQueryString(),
            'dateFilter' => $dateFilter,
        ]);
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.suppliers.edit', [
            'supplier' => $supplier,
            'supplierClasses' => SupplierClass::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'nama_supplier' => 'required|string|max:255',
            'supplier_class_id' => 'nullable|exists:supplier_classes,id',
            'klasifikasi' => 'nullable|string|max:100',
            'kontak_person' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string|max:1000',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $supplierClass = $request->filled('supplier_class_id')
            ? SupplierClass::find($request->supplier_class_id)
            : SupplierClass::where('name', $request->klasifikasi ?? $supplier->klasifikasi)->first();

        $className = $supplierClass?->name ?? ($request->klasifikasi ?: $supplier->klasifikasi);

        $supplier->update([
            'nama_supplier' => $request->nama_supplier,
            'klasifikasi' => $className,
            'supplier_class_id' => $supplierClass?->id,
            'kontak_person' => $request->kontak_person,
            'telepon' => $request->telepon,
            'email' => $request->email,
            'alamat' => $request->alamat,
            'status' => $request->status,
        ]);

        ActivityLog::record('supplier_update', 'suppliers', "Memperbarui supplier {$supplier->kode_supplier} ({$supplier->nama_supplier}) [{$className}]", $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Data supplier berhasil diperbarui!');
    }

    public function destroy(Supplier $supplier)
    {
        $label = "{$supplier->kode_supplier} ({$supplier->nama_supplier})";
        $supplier->delete();

        ActivityLog::record('supplier_delete', 'suppliers', "Menghapus supplier {$label}");

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil dihapus!');
    }
}
