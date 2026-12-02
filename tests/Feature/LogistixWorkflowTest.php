<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogistixWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Admin',
            'last_name' => 'Logistix',
            'email' => 'admin@slogistix.id',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN,
            'jabatan' => User::ROLE_ADMIN,
            'is_approved' => true,
        ], $overrides));
    }

    public function test_guest_routes_render_cleanly(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Logis');
        $this->get('/register')->assertOk()->assertSee('Buat Akun Staff');
        $this->get('/forgot-password')->assertOk();
    }

    public function test_registration_creates_pending_staff_logistic_and_approval_flow_works(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'email' => 'budi@mlogistix.id',
            'phone' => '081234567899',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHas('menunggu_acc', true);

        $user = User::where('email', 'budi@mlogistix.id')->firstOrFail();
        $this->assertFalse($user->is_approved);
        $this->assertSame(User::ROLE_STAFF_LOGISTIC, $user->role);

        $this->get('/check-approval/' . $user->email)
            ->assertOk()
            ->assertJson(['is_approved' => false]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $admin = $this->createUser();

        $this->actingAs($admin)
            ->get(route('admin.approve', $user->id))
            ->assertRedirect();

        $this->assertTrue($user->fresh()->is_approved);

        $this->get('/check-approval/' . $user->email)
            ->assertOk()
            ->assertJson(['is_approved' => true]);

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('staff.dashboard', absolute: false));
    }

    public function test_admin_can_manage_users_products_suppliers_settings_and_adjustments(): void
    {
        $admin = $this->createUser();
        $staff = $this->createUser([
            'first_name' => 'Sari',
            'email' => 'sari@mlogistix.id',
            'role' => User::ROLE_STAFF_LOGISTIC,
            'jabatan' => User::ROLE_STAFF_LOGISTIC,
        ]);

        // Admin dashboard + charts + users
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inventory Stock Overview')
            ->assertSee('Stock Level Distribution')
            ->assertSee('Inbound Transactions')
            ->assertSee('Outbound Transactions')
            ->assertSee('Inventory Movement History');

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Sari');

        // System Settings (Stock Thresholds)
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'warehouse_name' => 'Gudang Utama LogisTix',
            'default_min_stock' => 10,
            'default_max_stock' => 50,
        ])->assertRedirect();

        $this->assertSame(10, SystemSetting::defaultMinStock());
        $this->assertSame(50, SystemSetting::defaultMaxStock());

        // Supplier CRUD + Classification
        $this->actingAs($admin)->post(route('suppliers.store'), [
            'nama_supplier' => 'PT Mitra Logistik',
            'klasifikasi' => 'Prioritas',
            'kontak_person' => 'Andi',
            'telepon' => '08111222333',
            'email' => 'andi@mitra.id',
            'alamat' => 'Jakarta',
            'status' => 'aktif',
        ])->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::firstOrFail();
        $this->assertSame('Prioritas', $supplier->klasifikasi);

        $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'nama_supplier' => 'PT Mitra Logistik Utama',
            'klasifikasi' => 'Internasional',
            'kontak_person' => 'Andi',
            'telepon' => '08111222333',
            'email' => 'andi@mitra.id',
            'alamat' => 'Jakarta Utara',
            'status' => 'aktif',
        ])->assertRedirect(route('suppliers.index'));

        $this->assertSame('Internasional', $supplier->fresh()->klasifikasi);
        $this->actingAs($admin)->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('PT Mitra Logistik Utama')
            ->assertSee('Internasional');

        // Product CRUD + Automatic Stock Level Classification
        $this->actingAs($admin)->post(route('barang.store'), [
            'nama_barang' => 'Scanner Barcode',
            'kategori' => 'Elektronik',
            'harga' => 1500000,
            'stok' => 5, // <= 10 (min) => LOW STOCK
        ])->assertRedirect(route('barang.index'));

        $item = Item::firstOrFail();
        $this->assertSame(Item::LEVEL_LOW_STOCK, $item->getStockLevel(10, 50));

        // Inbound + Outbound + Delivery Monitoring
        $this->actingAs($admin)->post(route('stok.store'), [
            'item_id' => $item->id,
            'supplier_id' => $supplier->id,
            'jenis' => 'masuk',
            'jumlah' => 20, // 5 + 20 = 25 => NORMAL STOCK
            'kondisi_barang' => 'Baik',
            'keterangan' => 'Restock PO-01',
        ])->assertRedirect();

        $this->assertSame(25, $item->fresh()->stok);
        $this->assertSame(Item::LEVEL_NORMAL_STOCK, $item->fresh()->getStockLevel(10, 50));

        $this->actingAs($admin)->post(route('stok.store'), [
            'item_id' => $item->id,
            'jenis' => 'keluar',
            'jumlah' => 5,
            'delivery_personnel_name' => 'Pak Joko',
            'staff_logistic_id' => $staff->id,
            'delivery_date' => now()->toDateString(),
            'destination' => 'Cabang Bandung',
            'delivery_status' => 'Dalam Pengiriman',
        ])->assertRedirect();

        $outbound = Transaction::where('jenis', 'keluar')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.deliveries.index'))
            ->assertOk()
            ->assertSee('Pak Joko')
            ->assertSee('Cabang Bandung');

        $this->actingAs($admin)->get(route('admin.deliveries.show', $outbound))
            ->assertOk()
            ->assertSee('Pak Joko');

        // Stock Adjustment Approval
        $adj = StockAdjustment::create([
            'item_id' => $item->id,
            'requested_by' => $staff->id,
            'stok_sistem' => 20,
            'stok_fisik' => 18,
            'selisih' => -2,
            'alasan' => '2 unit rusak di rak',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.adjustments.approve', $adj))
            ->assertRedirect();

        $this->assertSame('approved', $adj->fresh()->status);
        $this->assertSame(18, $item->fresh()->stok);

        // Activity Logs & CSV Export
        $this->actingAs($admin)->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Scanner Barcode');

        $export = $this->actingAs($admin)->get(route('laporan.export', 'stok'));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', $export->headers->get('content-type'));

        // User toggle & delete
        $this->actingAs($admin)->post(route('admin.user.toggle', $staff->id))->assertRedirect();
        $this->assertFalse($staff->fresh()->is_approved);

        $this->actingAs($admin)->post(route('admin.user.role', $staff->id))->assertRedirect();
        $this->assertSame(User::ROLE_ADMIN, $staff->fresh()->role);

        $this->actingAs($admin)->delete(route('admin.user.delete', $staff->id))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }
}
