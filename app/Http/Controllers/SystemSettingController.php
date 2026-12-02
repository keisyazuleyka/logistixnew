<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index()
    {
        return view('admin.settings', [
            'warehouseName' => SystemSetting::warehouseName(),
            'defaultMinStock' => SystemSetting::defaultMinStock(),
            'defaultMaxStock' => SystemSetting::defaultMaxStock(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'warehouse_name' => 'required|string|max:255',
            'default_min_stock' => 'required|integer|min:1',
            'default_max_stock' => 'required|integer|gt:default_min_stock',
        ]);

        SystemSetting::setValue('warehouse_name', $request->warehouse_name);
        SystemSetting::setValue('default_min_stock', $request->default_min_stock);
        SystemSetting::setValue('default_max_stock', $request->default_max_stock);

        ActivityLog::record(
            'update_settings',
            'settings',
            "Memperbarui ambang stok (Min: {$request->default_min_stock}, Max: {$request->default_max_stock}) & nama gudang"
        );

        return back()->with('success', 'Pengaturan sistem dan ambang batas stok berhasil disimpan!');
    }
}

