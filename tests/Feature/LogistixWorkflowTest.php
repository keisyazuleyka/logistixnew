<?php

namespace Tests\Feature;

use App\Models\Item;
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
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'admin@mlogistix.id',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'jabatan' => 'admin',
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

    public function test_registration_creates_pending_user_and_approval_flow_works(): void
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
        $this->assertSame('admin', $user->role);

        $this->get('/check-approval/' . $user->email)
            ->assertOk()
            ->assertJson(['is_approved' => false]);

        // Unapproved user cannot log in
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        // Superadmin approves user
        $superadmin = $this->createUser([
            'email' => 'head@slogistix.id',
            'role' => 'superadmin',
            'jabatan' => 'superadmin',
        ]);

        $this->actingAs($superadmin)
            ->get(route('admin.approve', $user->id))
            ->assertRedirect();

        $this->assertTrue($user->fresh()->is_approved);

        $this->get('/check-approval/' . $user->email)
            ->assertOk()
            ->assertJson(['is_approved' => true]);

        // Logout superadmin before testing approved user login
        $this->post('/logout');

        // Approved user can log in and is redirected to staff operational dashboard
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect('/admin/admdash');
    }

    public function test_role_permissions_and_dashboards_render(): void
    {
        $superadmin = $this->createUser([
            'first_name' => 'Keisya',
            'email' => 'owner@slogistix.id',
            'role' => 'superadmin',
            'jabatan' => 'superadmin',
        ]);

        $admin = $this->createUser([
            'first_name' => 'Rina',
            'email' => 'rina@mlogistix.id',
            'role' => 'admin',
            'jabatan' => 'admin',
        ]);

        $staf = $this->createUser([
            'first_name' => 'Dika',
            'email' => 'dika@logistix.id',
            'role' => 'staf',
            'jabatan' => 'staf',
        ]);

        // Superadmin can access both superadmin and operational dashboards
        $this->actingAs($superadmin)->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Executive Control Center')
            ->assertSee('Manajemen Pengguna');

        $this->actingAs($superadmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Operasional');

        // Admin can access operational dashboard, blocked from superadmin dashboard
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pergerakan Stok Mingguan');

        $this->actingAs($admin)->get(route('superadmin.dashboard'))
            ->assertRedirect('/dashboard');

        // Staf can access admdash and profile
        $this->actingAs($staf)->get(route('admin.admdash'))
            ->assertOk()
            ->assertSee('Dashboard Operasional');

        $this->actingAs($staf)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Informasi Profil');
    }

    public function test_barang_crud_and_validation(): void
    {
        $admin = $this->createUser();

        // Validation failure
        $this->actingAs($admin)->post(route('barang.store'), [
            'nama_barang' => '',
            'kategori' => 'InvalidCat',
            'harga' => -10,
            'stok' => -1,
        ])->assertSessionHasErrors(['nama_barang', 'kategori', 'harga', 'stok']);

        // Create
        $this->actingAs($admin)->post(route('barang.store'), [
            'nama_barang' => 'Laptop Dell Latitude',
            'kategori' => 'Elektronik',
            'harga' => 12500000,
            'stok' => 10,
        ])->assertRedirect(route('barang.index'));

        $item = Item::firstOrFail();
        $this->assertSame('BRG001', $item->kode_barang);

        // Index renders
        $this->actingAs($admin)->get(route('barang.index'))
            ->assertOk()
            ->assertSee('BRG001')
            ->assertSee('Laptop Dell Latitude');

        // Edit renders & update works
        $this->actingAs($admin)->get(route('barang.edit', $item->id))
            ->assertOk()
            ->assertSee('Laptop Dell Latitude');

        $this->actingAs($admin)->put(route('barang.update', $item->id), [
            'nama_barang' => 'Laptop Dell Latitude Pro',
            'kategori' => 'Elektronik',
            'harga' => 13500000,
            'stok' => 12,
        ])->assertRedirect(route('barang.index'));

        $this->assertSame('Laptop Dell Latitude Pro', $item->fresh()->nama_barang);
        $this->assertSame(12, $item->fresh()->stok);

        // Delete works
        $this->actingAs($admin)->delete(route('barang.destroy', $item->id))
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_stok_transactions_and_laporan_filter_and_export(): void
    {
        $admin = $this->createUser();

        $item = Item::create([
            'kode_barang' => 'BRG001',
            'nama_barang' => 'Meja Kerja',
            'kategori' => 'Meubel',
            'harga' => 750000,
            'stok' => 10,
        ]);

        // Stok masuk
        $this->actingAs($admin)->post(route('stok.store'), [
            'item_id' => $item->id,
            'jenis' => 'masuk',
            'jumlah' => 5,
            'keterangan' => 'Restock supplier',
        ])->assertRedirect();

        $this->assertSame(15, $item->fresh()->stok);

        // Stok keluar
        $this->actingAs($admin)->post(route('stok.store'), [
            'item_id' => $item->id,
            'jenis' => 'keluar',
            'jumlah' => 3,
            'keterangan' => 'Pengiriman cabang',
        ])->assertRedirect();

        $this->assertSame(12, $item->fresh()->stok);
        $this->assertSame(2, Transaction::count());

        // Stok page renders
        $this->actingAs($admin)->get(route('stok.index'))
            ->assertOk()
            ->assertSee('Meja Kerja')
            ->assertSee('MASUK')
            ->assertSee('KELUAR');

        // Laporan page & date filter render
        $today = now()->toDateString();
        $this->actingAs($admin)->get(route('laporan.index', [
            'start_date' => $today,
            'end_date' => $today,
        ]))
            ->assertOk()
            ->assertSee('Meja Kerja');

        // CSV Exports work
        foreach (['stok', 'masuk', 'keluar'] as $type) {
            $export = $this->actingAs($admin)->get(route('laporan.export', $type));
            $export->assertOk();
            $this->assertStringContainsString('text/csv', $export->headers->get('content-type'));
        }
    }

    public function test_superadmin_can_toggle_and_delete_users(): void
    {
        $superadmin = $this->createUser([
            'email' => 'owner@slogistix.id',
            'role' => 'superadmin',
            'jabatan' => 'superadmin',
        ]);

        $target = $this->createUser([
            'first_name' => 'Target',
            'email' => 'target@mlogistix.id',
            'role' => 'admin',
            'jabatan' => 'admin',
            'is_approved' => true,
        ]);

        $this->actingAs($superadmin)->post(route('admin.user.toggle', $target->id))
            ->assertRedirect();
        $this->assertFalse($target->fresh()->is_approved);

        $this->actingAs($superadmin)->delete(route('admin.user.delete', $target->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}

