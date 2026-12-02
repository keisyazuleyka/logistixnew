<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Consolidate roles into strictly TWO roles: 'admin' and 'staff_logistic'
        DB::table('users')->where('role', 'superadmin')->update([
            'role' => 'admin',
            'jabatan' => 'admin',
        ]);
        DB::table('users')->whereIn('role', ['staf', 'staff'])->update([
            'role' => 'staff_logistic',
            'jabatan' => 'staff_logistic',
        ]);

        // 1. System settings table (stock thresholds & preferences)
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('system_settings')->insert([
            ['key' => 'warehouse_name', 'value' => 'LogisTix Central Warehouse', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'default_min_stock', 'value' => '5', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'default_max_stock', 'value' => '100', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 2. Suppliers table with classification
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('kode_supplier')->unique();
            $table->string('nama_supplier');
            $table->string('klasifikasi')->default('Reguler'); // Prioritas, Reguler, Lokal, Internasional, Cadangan
            $table->string('kontak_person')->nullable();
            $table->string('telepon')->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->string('status')->default('aktif'); // aktif, nonaktif
            $table->timestamps();
        });

        // 3. Per-item optional min/max stock threshold overrides
        Schema::table('items', function (Blueprint $table) {
            $table->integer('min_stok')->nullable()->after('stok');
            $table->integer('max_stok')->nullable()->after('min_stok');
        });

        // 4. Extend transactions for staff ownership, supplier link, picking/packing, & delivery tracking
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->unsignedBigInteger('supplier_id')->nullable()->after('item_id');
            $table->text('keterangan')->nullable()->after('jumlah');
            $table->string('kondisi_barang')->nullable()->after('keterangan');
            $table->string('status_transaksi')->default('selesai')->after('kondisi_barang');

            // Picking & packing
            $table->unsignedBigInteger('picked_by')->nullable()->after('status_transaksi');
            $table->timestamp('picked_at')->nullable()->after('picked_by');
            $table->unsignedBigInteger('packed_by')->nullable()->after('picked_at');
            $table->timestamp('packed_at')->nullable()->after('packed_by');

            // Delivery personnel tracking
            $table->string('delivery_personnel_name')->nullable()->after('packed_at');
            $table->unsignedBigInteger('staff_logistic_id')->nullable()->after('delivery_personnel_name');
            $table->date('delivery_date')->nullable()->after('staff_logistic_id');
            $table->string('shipment_reference')->nullable()->after('delivery_date');
            $table->string('destination')->nullable()->after('shipment_reference');
            $table->string('delivery_status')->nullable()->after('destination');
            $table->text('delivery_notes')->nullable()->after('delivery_status');
            $table->string('proof_of_delivery')->nullable()->after('delivery_notes');
        });

        // 5. Delivery histories table
        Schema::create('delivery_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('status');
            $table->string('delivery_personnel_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Stock adjustment requests (physical stock check vs system stock)
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih');
            $table->text('alasan');
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // 7. Complete activity logs
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('role')->nullable();
            $table->string('action');
            $table->string('module');
            $table->text('description');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('delivery_histories');

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'user_id',
                'supplier_id',
                'keterangan',
                'kondisi_barang',
                'status_transaksi',
                'picked_by',
                'picked_at',
                'packed_by',
                'packed_at',
                'delivery_personnel_name',
                'staff_logistic_id',
                'delivery_date',
                'shipment_reference',
                'destination',
                'delivery_status',
                'delivery_notes',
                'proof_of_delivery',
            ]);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['min_stok', 'max_stok']);
        });

        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('system_settings');
    }
};

