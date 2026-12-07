<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SupplierClass;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\TransactionHistory;
use App\Models\User;
use App\Services\StockTransactionService;
use App\Services\TransactionCodeGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WmsMasterFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staffA;
    private User $staffB;
    private Item $item;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        SystemSetting::setValue('default_min_stock', 5);

        $this->admin = User::create([
            'first_name' => 'Keisya',
            'last_name' => 'Admin',
            'email' => 'admin@logistix',
            'phone' => '0811111111',
            'password' => Hash::make('admin'),
            'role' => User::ROLE_ADMIN,
            'jabatan' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        $this->staffA = User::create([
            'first_name' => 'Rina',
            'last_name' => 'StaffA',
            'email' => 'staf@logistix',
            'phone' => '0822222222',
            'password' => Hash::make('staff'),
            'role' => User::ROLE_STAFF_LOGISTIC,
            'jabatan' => User::ROLE_STAFF_LOGISTIC,
            'is_approved' => true,
        ]);

        $this->staffB = User::create([
            'first_name' => 'Dika',
            'last_name' => 'StaffB',
            'email' => 'dika@logistix',
            'phone' => '0833333333',
            'password' => Hash::make('staff'),
            'role' => User::ROLE_STAFF_LOGISTIC,
            'jabatan' => User::ROLE_STAFF_LOGISTIC,
            'is_approved' => true,
        ]);

        $class = SupplierClass::firstOrFail();
        $this->supplier = Supplier::create([
            'kode_supplier' => 'SUP001',
            'nama_supplier' => 'PT Logistik Sentosa',
            'klasifikasi' => $class->name,
            'supplier_class_id' => $class->id,
            'status' => 'aktif',
        ]);

        $this->item = Item::create([
            'kode_barang' => 'BRG001',
            'nama_barang' => 'Mouse Wireless Logitech',
            'kategori' => 'Elektronik',
            'deskripsi' => 'Mouse wireless kantor',
            'supplier_id' => $this->supplier->id,
            'harga' => 150000,
            'stok' => 10,
            'min_stok' => 5,
            'stock_alert_state' => 'normal',
        ]);
    }

    public function test_no_id_domain_login_works_for_both_roles(): void
    {
        $this->post('/login', [
            'email' => 'admin@logistix',
            'password' => 'admin',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'staf@logistix',
            'password' => 'staff',
        ])->assertRedirect(route('staff.dashboard', absolute: false));
    }

    public function test_automatic_transaction_code_independent_sequences_daily_reset_and_immutability(): void
    {
        $generator = app(TransactionCodeGenerator::class);

        $day1 = Carbon::create(2026, 12, 2, 10, 0, 0, config('app.timezone'));
        $this->assertSame('IN-20261202-001', $generator->generate('masuk', $day1));
        $this->assertSame('OUT-20261202-001', $generator->generate('keluar', $day1));
        $this->assertSame('IN-20261202-002', $generator->generate('masuk', $day1));
        $this->assertSame('OUT-20261202-002', $generator->generate('keluar', $day1));
        $this->assertSame('IN-20261202-003', $generator->generate('masuk', $day1));

        // New date resets independent sequences to 001
        $day2 = Carbon::create(2026, 12, 3, 9, 0, 0, config('app.timezone'));
        $this->assertSame('IN-20261203-001', $generator->generate('masuk', $day2));
        $this->assertSame('OUT-20261203-001', $generator->generate('keluar', $day2));

        // Real inbound & outbound via service
        $service = app(StockTransactionService::class);
        $inTx = $service->recordInbound([
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 5,
            'delivery_personnel_name' => 'Pak Slamet',
            'delivery_company' => 'JNE Cargo',
            'delivery_contact' => '0812340000',
        ], $this->staffA);

        $this->assertMatchesRegularExpression('/^IN-\d{8}-\d{3}$/', $inTx->transaction_code);

        // Code is immutable after creation
        $originalCode = $inTx->transaction_code;
        $inTx->update(['transaction_code' => 'HACK-000']);
        $this->assertSame($originalCode, $inTx->fresh()->transaction_code);
    }

    public function test_automatic_transaction_history_and_rollback_on_insufficient_stock(): void
    {
        $service = app(StockTransactionService::class);

        $inTx = $service->recordInbound([
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 5,
            'delivery_personnel_name' => 'Driver A',
            'delivery_company' => 'Internal',
        ], $this->staffA);

        $history = TransactionHistory::where('transaction_id', $inTx->id)->firstOrFail();
        $this->assertSame(10, $history->previous_stock);
        $this->assertSame(15, $history->new_stock);
        $this->assertSame('Driver A', $history->delivery_personnel_name);
        $this->assertSame($this->staffA->id, $history->user_id);

        // Attempt outbound exceeding stock (15 -> request 999)
        $historyCountBefore = TransactionHistory::count();
        try {
            $service->recordOutbound([
                'item_id' => $this->item->id,
                'jumlah' => 999,
                'delivery_personnel_name' => 'Kurir X',
                'destination' => 'Bandung',
            ], $this->staffA);
            $this->fail('Expected ValidationException for insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jumlah', $e->errors());
        }

        // No history or stock change created for failed transaction
        $this->assertSame($historyCountBefore, TransactionHistory::count());
        $this->assertSame(15, $this->item->fresh()->stok);
    }

    public function test_notifications_state_transitions_recipients_and_isolation(): void
    {
        $service = app(StockTransactionService::class);

        // 1. Outbound drops stock from 10 -> 3 (min is 5) => LOW_STOCK + OUTBOUND_COMPLETED
        $service->recordOutbound([
            'item_id' => $this->item->id,
            'jumlah' => 7,
            'delivery_personnel_name' => 'Kurir A',
            'destination' => 'Jakarta',
        ], $this->staffA);

        $this->assertSame('low', $this->item->fresh()->stock_alert_state);
        $this->assertTrue(AppNotification::where('recipient_id', $this->admin->id)->where('type', AppNotification::TYPE_LOW_STOCK)->exists());
        $this->assertTrue(AppNotification::where('recipient_id', $this->staffA->id)->where('type', AppNotification::TYPE_LOW_STOCK)->exists());
        $this->assertTrue(AppNotification::where('recipient_id', $this->staffA->id)->where('type', AppNotification::TYPE_OUTBOUND_COMPLETED)->exists());
        // Staff B must NOT receive Staff A's OUTBOUND_COMPLETED notification
        $this->assertFalse(AppNotification::where('recipient_id', $this->staffB->id)->where('type', AppNotification::TYPE_OUTBOUND_COMPLETED)->exists());

        // 2. Outbound drops stock from 3 -> 2 (still low) => NO duplicate LOW_STOCK notification
        $lowCountBefore = AppNotification::where('type', AppNotification::TYPE_LOW_STOCK)->count();
        $service->recordOutbound([
            'item_id' => $this->item->id,
            'jumlah' => 1,
            'delivery_personnel_name' => 'Kurir A',
            'destination' => 'Jakarta',
        ], $this->staffA);
        $this->assertSame($lowCountBefore, AppNotification::where('type', AppNotification::TYPE_LOW_STOCK)->count());

        // 3. Outbound drops stock from 2 -> 0 => OUT_OF_STOCK notification
        $service->recordOutbound([
            'item_id' => $this->item->id,
            'jumlah' => 2,
            'delivery_personnel_name' => 'Kurir A',
            'destination' => 'Jakarta',
        ], $this->staffA);
        $this->assertSame('out', $this->item->fresh()->stock_alert_state);
        $this->assertTrue(AppNotification::where('recipient_id', $this->admin->id)->where('type', AppNotification::TYPE_OUT_OF_STOCK)->exists());

        // 4. Inbound restores stock 0 -> 10 => alert state resets to normal
        $service->recordInbound([
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 10,
        ], $this->staffA);
        $this->assertSame('normal', $this->item->fresh()->stock_alert_state);

        // 5. Staff B cannot mark Staff A's private notification as read
        $staffANotif = AppNotification::where('recipient_id', $this->staffA->id)
            ->where('type', AppNotification::TYPE_OUTBOUND_COMPLETED)
            ->firstOrFail();

        $this->actingAs($this->staffB)
            ->post(route('notifications.read', $staffANotif))
            ->assertForbidden();

        // Staff A marks own notification as read & mark all as read works
        $this->actingAs($this->staffA)
            ->post(route('notifications.read', $staffANotif))
            ->assertRedirect();
        $this->assertTrue($staffANotif->fresh()->is_read);

        $this->actingAs($this->staffA)
            ->post(route('notifications.read-all'))
            ->assertRedirect();
        $this->assertSame(0, AppNotification::where('recipient_id', $this->staffA->id)->where('is_read', false)->count());
    }

    public function test_stock_adjustment_notifications_and_rejection_reason(): void
    {
        // Staff submits request -> stock does NOT change yet
        $this->actingAs($this->staffA)->post(route('staff.stock-checks.store'), [
            'item_id' => $this->item->id,
            'stok_fisik' => 8,
            'alasan' => '2 unit hilang',
        ])->assertRedirect();

        $this->assertSame(10, $this->item->fresh()->stok);
        $adj = StockAdjustment::firstOrFail();

        $this->assertTrue(AppNotification::where('recipient_id', $this->admin->id)->where('type', AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST)->exists());

        // Admin rejects with reason -> Staff receives rejection notification with reason
        $this->actingAs($this->admin)->post(route('admin.adjustments.reject', $adj), [
            'admin_notes' => 'Perlu hitung ulang rak B',
        ])->assertRedirect();

        $this->assertSame('rejected', $adj->fresh()->status);
        $this->assertSame(10, $this->item->fresh()->stok);

        $rejNotif = AppNotification::where('recipient_id', $this->staffA->id)
            ->where('type', AppNotification::TYPE_STOCK_ADJUSTMENT_REJECTED)
            ->firstOrFail();
        $this->assertStringContainsString('Perlu hitung ulang rak B', $rejNotif->message);
    }

    public function test_class_supplier_and_category_safe_deletion(): void
    {
        // Used Class Supplier cannot be deleted
        $usedClass = SupplierClass::findOrFail($this->supplier->supplier_class_id);
        $this->actingAs($this->admin)
            ->delete(route('admin.supplier-classes.destroy', $usedClass))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('supplier_classes', ['id' => $usedClass->id]);

        // Unused Class Supplier can be created and deleted
        $this->actingAs($this->admin)->post(route('admin.supplier-classes.store'), [
            'name' => 'Sementara',
            'badge_color' => 'slate',
        ])->assertRedirect();
        $unusedClass = SupplierClass::where('name', 'Sementara')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.supplier-classes.destroy', $unusedClass))->assertRedirect();
        $this->assertDatabaseMissing('supplier_classes', ['id' => $unusedClass->id]);

        // Used Category cannot be deleted
        $usedCat = Category::where('name', 'Elektronik')->firstOrFail();
        $this->item->update(['category_id' => $usedCat->id]);
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $usedCat))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $usedCat->id]);
    }

    public function test_staff_read_only_catalog_daily_mutation_report_and_sequential_in_out_codes(): void
    {
        $todayKey = Carbon::now(config('app.timezone', 'UTC'))->format('Ymd');

        // 1. Staff views read-only item catalog (cek stok) & cannot create/edit/delete master items
        $this->actingAs($this->staffA)
            ->get(route('staff.items'))
            ->assertOk()
            ->assertSee('Daftar Barang (Cek Stok)')
            ->assertSee('Mode Hanya Baca')
            ->assertSee('Mouse Wireless Logitech');

        $this->actingAs($this->staffA)->post(route('barang.store'), ['nama_barang' => 'X'])->assertForbidden();
        $this->actingAs($this->staffA)->put(route('barang.update', $this->item->id), ['nama_barang' => 'X'])->assertForbidden();
        $this->actingAs($this->staffA)->delete(route('barang.destroy', $this->item->id))->assertForbidden();

        // 2. Preview shows IN-YYYYMMDD-001 and OUT-YYYYMMDD-001 before first transactions
        $this->actingAs($this->staffA)
            ->get(route('staff.incoming'))
            ->assertOk()
            ->assertSee("IN-{$todayKey}-001");

        $this->actingAs($this->staffA)
            ->get(route('staff.outgoing'))
            ->assertOk()
            ->assertSee("OUT-{$todayKey}-001");

        // 3. Submit 2 inbound & 2 outbound transactions via Staff HTTP endpoints
        $this->actingAs($this->staffA)->post(route('staff.incoming.store'), [
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 5, // 10 -> 15
            'kondisi_barang' => 'Baik',
        ])->assertRedirect(route('staff.incoming'));

        $this->actingAs($this->staffA)->post(route('staff.outgoing.store'), [
            'item_id' => $this->item->id,
            'jumlah' => 3, // 15 -> 12
            'delivery_personnel_name' => 'Pak Budi',
            'delivery_date' => now()->toDateString(),
            'destination' => 'Divisi Operasional',
            'delivery_status' => 'Menunggu Picking',
        ])->assertRedirect(route('staff.outgoing'));

        $this->actingAs($this->staffA)->post(route('staff.incoming.store'), [
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 8, // 12 -> 20
            'kondisi_barang' => 'Baik',
        ])->assertRedirect(route('staff.incoming'));

        $this->actingAs($this->staffA)->post(route('staff.outgoing.store'), [
            'item_id' => $this->item->id,
            'jumlah' => 4, // 20 -> 16
            'delivery_personnel_name' => 'Kurir Andi',
            'delivery_date' => now()->toDateString(),
            'destination' => 'Cabang Bekasi',
            'delivery_status' => 'Siap Kirim',
        ])->assertRedirect(route('staff.outgoing'));

        $codes = Transaction::orderBy('id')->pluck('transaction_code')->all();
        $this->assertSame([
            "IN-{$todayKey}-001",
            "OUT-{$todayKey}-001",
            "IN-{$todayKey}-002",
            "OUT-{$todayKey}-002",
        ], $codes);

        // Next preview advances to 003
        $generator = app(TransactionCodeGenerator::class);
        $this->assertSame("IN-{$todayKey}-003", $generator->previewNext('masuk'));
        $this->assertSame("OUT-{$todayKey}-003", $generator->previewNext('keluar'));

        // 4. Automatic Transaction History is complete & immutable on core stock fields
        $this->assertSame(4, TransactionHistory::count());
        $firstHistory = TransactionHistory::where('transaction_code', "IN-{$todayKey}-001")->firstOrFail();
        $this->assertSame(10, $firstHistory->previous_stock);
        $this->assertSame(15, $firstHistory->new_stock);

        $firstHistory->update(['previous_stock' => 999, 'new_stock' => 999, 'transaction_code' => 'TAMPER']);
        $this->assertSame(10, $firstHistory->fresh()->previous_stock);
        $this->assertSame(15, $firstHistory->fresh()->new_stock);
        $this->assertSame("IN-{$todayKey}-001", $firstHistory->fresh()->transaction_code);

        $this->actingAs($this->staffA)
            ->get(route('staff.history'))
            ->assertOk()
            ->assertSee("IN-{$todayKey}-001")
            ->assertSee("OUT-{$todayKey}-001")
            ->assertSee("IN-{$todayKey}-002")
            ->assertSee("OUT-{$todayKey}-002");

        // 5. Daily Mutation Report (Lihat / Cetak & CSV Export)
        $this->actingAs($this->staffA)
            ->get(route('staff.daily-report'))
            ->assertOk()
            ->assertSee('Laporan Mutasi Harian')
            ->assertSee('Cetak Laporan')
            ->assertSee("IN-{$todayKey}-001")
            ->assertSee("OUT-{$todayKey}-002");

        $csvResp = $this->actingAs($this->staffA)->get(route('staff.daily-report.export'));
        $csvResp->assertOk();
        $this->assertStringContainsString('text/csv', $csvResp->headers->get('content-type'));
    }

    public function test_formatted_nominal_harga_and_no_currency_conversion(): void
    {
        $this->actingAs($this->admin)->post(route('barang.store'), [
            'nama_barang' => 'Lakban Industri',
            'kategori' => 'Elektronik',
            'harga' => '57,000',
            'stok' => 25,
        ])->assertRedirect(route('barang.index'));

        $created = Item::where('nama_barang', 'Lakban Industri')->firstOrFail();
        $this->assertSame(57000.0, (float) $created->harga);

        $this->actingAs($this->admin)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('Rp 57,000')
            ->assertDontSee('Mata Uang');
    }
}

