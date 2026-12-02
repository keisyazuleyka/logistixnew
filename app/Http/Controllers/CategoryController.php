<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('items')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:255',
        ]);

        $cat = Category::create($request->only('name', 'description'));
        ActivityLog::record('category_create', 'categories', "Menambahkan kategori {$cat->name}", $cat);

        return back()->with('success', "Kategori {$cat->name} berhasil ditambahkan!");
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id,
            'description' => 'nullable|string|max:255',
        ]);

        $oldName = $category->name;
        $category->update($request->only('name', 'description'));
        $category->items()->update(['kategori' => $category->name]);

        ActivityLog::record('category_update', 'categories', "Memperbarui kategori {$oldName} menjadi {$category->name}", $category);

        return back()->with('success', 'Kategori berhasil diperbarui!');
    }

    public function destroy(Category $category)
    {
        if ($category->items()->exists()) {
            return back()->with('error', "Kategori {$category->name} tidak dapat dihapus karena masih digunakan oleh produk.");
        }

        $name = $category->name;
        $category->delete();
        ActivityLog::record('category_delete', 'categories', "Menghapus kategori {$name}");

        return back()->with('success', "Kategori {$name} berhasil dihapus.");
    }
}

