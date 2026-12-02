<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SupplierClass;
use Illuminate\Http\Request;

class SupplierClassController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierClass::withCount('suppliers')->orderBy('name');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where('name', 'like', "%{$q}%");
        }

        return view('admin.supplier-classes.index', [
            'classes' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:supplier_classes,name',
            'description' => 'nullable|string|max:255',
            'badge_color' => 'required|in:blue,slate,green,sky,amber,red',
        ]);

        $cls = SupplierClass::create($request->only('name', 'description', 'badge_color'));
        ActivityLog::record('supplier_class_create', 'suppliers', "Menambahkan Class Supplier: {$cls->name}", $cls);

        return back()->with('success', "Class Supplier {$cls->name} berhasil ditambahkan!");
    }

    public function update(Request $request, SupplierClass $supplierClass)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:supplier_classes,name,' . $supplierClass->id,
            'description' => 'nullable|string|max:255',
            'badge_color' => 'required|in:blue,slate,green,sky,amber,red',
        ]);

        $supplierClass->update($request->only('name', 'description', 'badge_color'));
        $supplierClass->suppliers()->update(['klasifikasi' => $supplierClass->name]);

        ActivityLog::record('supplier_class_update', 'suppliers', "Memperbarui Class Supplier: {$supplierClass->name}", $supplierClass);

        return back()->with('success', "Class Supplier {$supplierClass->name} berhasil diperbarui!");
    }

    public function destroy(SupplierClass $supplierClass)
    {
        if ($supplierClass->suppliers()->exists()) {
            return back()->with('error', "Class Supplier '{$supplierClass->name}' tidak dapat dihapus karena masih digunakan oleh supplier aktif.");
        }

        $name = $supplierClass->name;
        $supplierClass->delete();
        ActivityLog::record('supplier_class_delete', 'suppliers', "Menghapus Class Supplier: {$name}");

        return back()->with('success', "Class Supplier {$name} berhasil dihapus.");
    }
}

