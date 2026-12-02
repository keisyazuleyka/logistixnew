<?php

namespace Tests\Feature;

use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffLogisticAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private User $admin;
    private Item $item;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'Utama',
            'email' => 'admin.sec@slogistix.id',
            'phone' => '081111111111',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN,
            'jabatan' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        $this->staff = User::create([
            'first_name' => 'Rudi',
            'last_name' => 'Staff',
            'email' => 'rudi@mlogistix.id',
            'phone' => '082222222222',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_STAFF_LOGISTIC,
            'jabatan' => User::ROLE_STAFF_LOGISTIC,
            'is_approved' => true,
        ]);

        $this->item = Item::create([
            'kode_barang' => 'BRG001',
            'nama_barang' => 'Pallet Kayu',
            'kategori' => 'Meubel',
            'harga' => 150000,
            'stok' => 20,
        ]);

        $this->supplier = Supplier::create([
            'kode_supplier' => 'SUP001',
            'nama_supplier' => 'CV Kayu Jaya',
            'klasifikasi' => 'Lokal',
            'status' => 'aktif',
        ]);
    }

    public function test_staff_logistic_cannot_access_admin_only_routes(): void
    {
        $adminGetRoutes = [
            route('dashboard'),
            route('superadmin.dashboard'),
            route('admin.users.index'),
            route('barang.index'),
            route('suppliers.index'),
            route('stok.index'),
            route('admin.deliveries.index'),
            route('admin.adjustments.index'),
            route('laporan.index'),
            route('admin.activity-logs.index'),
            route('admin.settings.index'),
        ];

        foreach ($adminGetRoutes as $url) {
            $this->actingAs($this->staff)->get($url)->assertForbidden();
        }

        // Backend POST/DELETE authorization blocked too
        $this->actingAs($this->staff)->post(route('barang.store'), ['nama_barang' => 'Hack'])->assertForbidden();
        $this->actingAs($this->staff)->post(route('suppliers.store'), ['nama_supplier' => 'Hack'])->assertForbidden();
        $this->actingAs($this->staff)->post(route('admin.settings.update'), ['warehouse_name' => 'Hack'])->assertForbidden();
        $this->actingAs($this->staff)->delete(route('admin.user.delete', $this->admin->id))->assertForbidden();
    }

    public function test_admin_cannot_bypass_into_staff_only_routes(): void
    {
        $this->actingAs($this->admin)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('staff.incoming'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('staff.outgoing'))->assertForbidden();
    }

    public function test_staff_logistic_complete_operational_workflow(): void
    {
        // 1. Staff dashboard
        $this->actingAs($this->staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Workspace Operasional Gudang')
            ->assertSee('Pallet Kayu');

        // 2. Incoming goods recording with condition inspection
        $this->actingAs($this->staff)->get(route('staff.incoming'))->assertOk();
        $this->actingAs($this->staff)->post(route('staff.incoming.store'), [
            'item_id' => $this->item->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 10,
            'kondisi_barang' => 'Baik',
            'keterangan' => 'Diterima lengkap',
        ])->assertRedirect(route('staff.incoming'));

        $this->assertSame(30, $this->item->fresh()->stok);

        // 3. Outgoing goods with delivery personnel tracking
        $this->actingAs($this->staff)->get(route('staff.outgoing'))->assertOk();
        $this->actingAs($this->staff)->post(route('staff.outgoing.store'), [
            'item_id' => $this->item->id,
            'jumlah' => 6,
            'delivery_personnel_name' => 'Kurir Hendra',
            'delivery_date' => now()->toDateString(),
            'shipment_reference' => 'SHP-STAFF-001',
            'destination' => 'Gudang Semarang',
            'delivery_status' => 'Menunggu Picking',
            'delivery_notes' => 'Kirim segera',
        ])->assertRedirect(route('staff.outgoing'));

        $this->assertSame(24, $this->item->fresh()->stok);
        $tx = Transaction::where('shipment_reference', 'SHP-STAFF-001')->firstOrFail();

        // 4. Picking & Packing workflow
        $this->actingAs($this->staff)->get(route('staff.picking'))
            ->assertOk()
            ->assertSee('SHP-STAFF-001');

        $this->actingAs($this->staff)->post(route('staff.picking.pick', $tx))->assertRedirect();
        $this->assertNotNull($tx->fresh()->picked_at);
        $this->assertSame('Packing', $tx->fresh()->delivery_status);

        $this->actingAs($this->staff)->post(route('staff.picking.pack', $tx))->assertRedirect();
        $this->assertNotNull($tx->fresh()->packed_at);
        $this->assertSame('Siap Kirim', $tx->fresh()->delivery_status);

        // 5. Delivery status update + proof of delivery + delivery history
        $this->actingAs($this->staff)->get(route('staff.deliveries'))->assertOk()->assertSee('SHP-STAFF-001');
        $this->actingAs($this->staff)->get(route('staff.deliveries.show', $tx))->assertOk();

        $this->actingAs($this->staff)->post(route('staff.deliveries.update', $tx), [
            'delivery_personnel_name' => 'Kurir Hendra',
            'delivery_status' => 'Terkirim',
            'delivery_notes' => 'Sudah diterima gudang Semarang',
            'proof_of_delivery' => 'Resi #SMG-9981 (Penerima: Agus)',
        ])->assertRedirect();

        $this->assertSame('Terkirim', $tx->fresh()->delivery_status);
        $this->assertSame('selesai', $tx->fresh()->status_transaksi);
        $this->assertSame(4, DeliveryHistory::where('transaction_id', $tx->id)->count());

        // 6. Personal transaction history & activity feed
        $this->actingAs($this->staff)->get(route('staff.history'))
            ->assertOk()
            ->assertSee('Pallet Kayu')
            ->assertSee('Terkirim');

        // 7. Physical stock check & discrepancy request
        $this->actingAs($this->staff)->get(route('staff.stock-checks'))->assertOk();
        $this->actingAs($this->staff)->post(route('staff.stock-checks.store'), [
            'item_id' => $this->item->id,
            'stok_fisik' => 22,
            'alasan' => '2 pallet retak saat pemindahan',
        ])->assertRedirect(route('staff.stock-checks'));

        $adj = StockAdjustment::firstOrFail();
        $this->assertSame('pending', $adj->status);
        $this->assertSame(-2, $adj->selisih);
    }
}

