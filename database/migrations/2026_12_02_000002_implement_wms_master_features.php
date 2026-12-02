<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Product Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $defaultCategories = ['Elektronik', 'Fashion', 'Meubel', 'ATK', 'Aksesoris', 'Makeup'];
        foreach ($defaultCategories as $cat) {
            DB::table('categories')->insert([
                'name' => $cat,
                'description' => "Kategori produk {$cat}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Class Supplier
        Schema::create('supplier_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->string('badge_color')->default('blue');
            $table->timestamps();
        });

        $defaultClasses = [
            ['name' => 'Prioritas', 'badge_color' => 'blue', 'description' => 'Mitra pemasok utama prioritas tinggi'],
            ['name' => 'Reguler', 'badge_color' => 'slate', 'description' => 'Mitra pemasok reguler standar'],
            ['name' => 'Lokal', 'badge_color' => 'green', 'description' => 'Pemasok dalam negeri / lokal'],
            ['name' => 'Internasional', 'badge_color' => 'sky', 'description' => 'Pemasok impor / lintas negara'],
            ['name' => 'Cadangan', 'badge_color' => 'amber', 'description' => 'Pemasok alternatif / cadangan'],
        ];
        foreach ($defaultClasses as $cls) {
            DB::table('supplier_classes')->insert(array_merge($cls, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 3. Link suppliers to supplier_classes
        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('supplier_class_id')->nullable()->after('klasifikasi')->constrained('supplier_classes')->nullOnDelete();
        });

        $classMap = DB::table('supplier_classes')->pluck('id', 'name');
        foreach (DB::table('suppliers')->get() as $sup) {
            if (isset($classMap[$sup->klasifikasi])) {
                DB::table('suppliers')->where('id', $sup->id)->update([
                    'supplier_class_id' => $classMap[$sup->klasifikasi],
                ]);
            }
        }

        // 4. Extend items with description, supplier_id, category_id, stock_alert_state
        Schema::table('items', function (Blueprint $table) {
            $table->text('deskripsi')->nullable()->after('kategori');
            $table->foreignId('supplier_id')->nullable()->after('deskripsi')->constrained('suppliers')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->after('kategori')->constrained('categories')->nullOnDelete();
            $table->string('stock_alert_state')->default('normal')->after('max_stok');
        });

        $catMap = DB::table('categories')->pluck('id', 'name');
        $minDefault = (int) (DB::table('system_settings')->where('key', 'default_min_stock')->value('value') ?? 5);
        foreach (DB::table('items')->get() as $item) {
            $min = $item->min_stok !== null ? (int) $item->min_stok : $minDefault;
            $alertState = ((int) $item->stok <= 0) ? 'out' : (((int) $item->stok <= $min) ? 'low' : 'normal');
            DB::table('items')->where('id', $item->id)->update([
                'category_id' => $catMap[$item->kategori] ?? null,
                'stock_alert_state' => $alertState,
            ]);
        }

        // 5. Extend transactions with immutable transaction_code & full delivery personnel info
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('transaction_code')->nullable()->unique()->after('id');
            $table->string('delivery_company')->nullable()->after('delivery_personnel_name');
            $table->string('delivery_contact')->nullable()->after('delivery_company');
            $table->index('created_at');
            $table->index('jenis');
        });

        // 6. Atomic transaction_sequences table
        Schema::create('transaction_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // IN or OUT
            $table->string('date_key', 8); // YYYYMMDD
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['type', 'date_key']);
        });

        // Backfill unique IN-YYYYMMDD-XXX / OUT-YYYYMMDD-XXX for any existing transactions
        $counters = [];
        foreach (DB::table('transactions')->orderBy('created_at')->orderBy('id')->get() as $tx) {
            $prefix = $tx->jenis === 'masuk' ? 'IN' : 'OUT';
            $dateKey = date('Ymd', strtotime($tx->created_at ?? now()));
            $combo = $prefix . '_' . $dateKey;
            $counters[$combo] = ($counters[$combo] ?? 0) + 1;
            $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $counters[$combo]);

            DB::table('transactions')->where('id', $tx->id)->update([
                'transaction_code' => $code,
            ]);
        }

        foreach ($counters as $combo => $lastNum) {
            [$type, $dateKey] = explode('_', $combo);
            DB::table('transaction_sequences')->insert([
                'type' => $type,
                'date_key' => $dateKey,
                'last_number' => $lastNum,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 7. Automatic Transaction Histories table
        Schema::create('transaction_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained('transactions')->cascadeOnDelete();
            $table->string('transaction_code')->index();
            $table->string('transaction_type', 20)->index(); // inbound, outbound, adjustment
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('product_name');
            $table->string('product_code')->nullable();
            $table->integer('quantity');
            $table->integer('previous_stock');
            $table->integer('new_stock');
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name');
            $table->string('user_role')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable()->index();
            $table->string('supplier_name')->nullable();
            $table->string('delivery_personnel_name')->nullable();
            $table->string('delivery_company')->nullable();
            $table->string('delivery_contact')->nullable();
            $table->string('delivery_reference')->nullable();
            $table->string('status')->default('selesai');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Backfill transaction_histories for pre-existing transactions so history is complete
        foreach (DB::table('transactions')->orderBy('id')->get() as $tx) {
            $item = DB::table('items')->where('id', $tx->item_id)->first();
            $user = $tx->user_id ? DB::table('users')->where('id', $tx->user_id)->first() : null;
            $supplier = $tx->supplier_id ? DB::table('suppliers')->where('id', $tx->supplier_id)->first() : null;
            $currStock = $item ? (int) $item->stok : 0;

            DB::table('transaction_histories')->insert([
                'transaction_id' => $tx->id,
                'transaction_code' => $tx->transaction_code,
                'transaction_type' => $tx->jenis === 'masuk' ? 'inbound' : 'outbound',
                'item_id' => $tx->item_id,
                'product_name' => $item->nama_barang ?? 'Produk Terhapus',
                'product_code' => $item->kode_barang ?? '-',
                'quantity' => (int) $tx->jumlah,
                'previous_stock' => $currStock,
                'new_stock' => $currStock,
                'user_id' => $tx->user_id,
                'user_name' => $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'Sistem',
                'user_role' => $user->role ?? 'system',
                'supplier_id' => $tx->supplier_id,
                'supplier_name' => $supplier->nama_supplier ?? null,
                'delivery_personnel_name' => $tx->delivery_personnel_name,
                'delivery_company' => $tx->delivery_company,
                'delivery_contact' => $tx->delivery_contact,
                'delivery_reference' => $tx->shipment_reference,
                'status' => $tx->status_transaksi ?? 'selesai',
                'notes' => $tx->keterangan,
                'created_at' => $tx->created_at ?? now(),
                'updated_at' => $tx->updated_at ?? now(),
            ]);
        }

        // 8. Centralized Notifications table
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('type')->index(); // LOW_STOCK, OUT_OF_STOCK, INBOUND_COMPLETED, OUTBOUND_COMPLETED, STOCK_ADJUSTMENT_REQUEST, STOCK_ADJUSTMENT_APPROVED, STOCK_ADJUSTMENT_REJECTED
            $table->string('title');
            $table->text('message');
            $table->string('category')->index(); // stock, inbound, outbound, adjustment
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('action_url')->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('transaction_histories');
        Schema::dropIfExists('transaction_sequences');

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['jenis']);
            $table->dropUnique(['transaction_code']);
            $table->dropColumn(['transaction_code', 'delivery_company', 'delivery_contact']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['deskripsi', 'stock_alert_state']);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_class_id');
        });

        Schema::dropIfExists('supplier_classes');
        Schema::dropIfExists('categories');
    }
};

