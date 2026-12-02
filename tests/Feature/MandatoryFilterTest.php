<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MandatoryFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Item $itemA;
    private Item $itemB;
    private Item $itemC;
    private Item $itemD;
    private Supplier $supPriority;
    private Supplier $supLocal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'Filter',
            'email' => 'admin.filter@slogistix.id',
            'phone' => '081200000001',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN,
            'jabatan' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        SystemSetting::setValue('default_min_stock', 5);
        SystemSetting::setValue('default_max_stock', 50);

        $this->itemA = Item::create(['kode_barang' => 'BRG001', 'nama_barang' => 'Alpha OutItem', 'kategori' => 'Elektronik', 'harga' => 100000, 'stok' => 0]);
        $this->itemB = Item::create(['kode_barang' => 'BRG002', 'nama_barang' => 'Beta LowItem', 'kategori' => 'ATK', 'harga' => 25000, 'stok' => 3]);
        $this->itemC = Item::create(['kode_barang' => 'BRG003', 'nama_barang' => 'Gamma NormalItem', 'kategori' => 'Meubel', 'harga' => 500000, 'stok' => 25]);
        $this->itemD = Item::create(['kode_barang' => 'BRG004', 'nama_barang' => 'Delta OverItem', 'kategori' => 'Fashion', 'harga' => 75000, 'stok' => 120]);

        $this->supPriority = Supplier::create([
            'kode_supplier' => 'SUP001',
            'nama_supplier' => 'Supplier Prioritas Jaya',
            'klasifikasi' => 'Prioritas',
            'status' => 'aktif',
        ]);
        $this->supLocal = Supplier::create([
            'kode_supplier' => 'SUP002',
            'nama_supplier' => 'Supplier Lokal Makmur',
            'klasifikasi' => 'Lokal',
            'status' => 'nonaktif',
        ]);

        $tx1 = Transaction::create([
            'user_id' => $this->admin->id,
            'item_id' => $this->itemC->id,
            'supplier_id' => $this->supPriority->id,
            'jenis' => 'masuk',
            'jumlah' => 15,
            'status_transaksi' => 'selesai',
            'keterangan' => 'Masuk November',
        ]);
        $tx1->created_at = '2026-11-10 10:00:00';
        $tx1->save();

        $tx2 = Transaction::create([
            'user_id' => $this->admin->id,
            'item_id' => $this->itemB->id,
            'jenis' => 'keluar',
            'jumlah' => 4,
            'status_transaksi' => 'diproses',
            'delivery_status' => 'Dalam Pengiriman',
            'delivery_personnel_name' => 'Kurir Andi',
            'shipment_reference' => 'SHP-DEC-001',
            'destination' => 'Surabaya',
        ]);
        $tx2->created_at = '2026-12-01 14:00:00';
        $tx2->save();
    }

    private function extractTbody(string $html): string
    {
        if (preg_match('/<tbody>(.*?)<\/tbody>/s', $html, $matches)) {
            return $matches[1];
        }
        return $html;
    }

    public function test_01_filter_by_valid_start_and_end_dates(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
        ]));

        $response->assertOk();
        $dateFilter = $response->viewData('dateFilter');
        $this->assertTrue($dateFilter['valid']);
        $this->assertNull($dateFilter['error']);

        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Beta LowItem', $tbody);
        $this->assertStringNotContainsString('Gamma NormalItem', $tbody);
    }

    public function test_02_filter_by_invalid_date_format_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => 'not-a-date',
            'end_date' => '2026-12-05',
        ]));

        $response->assertOk()->assertSee(DateRangeFilter::INVALID_FORMAT_MESSAGE);
        $dateFilter = $response->viewData('dateFilter');
        $this->assertFalse($dateFilter['valid']);
        $this->assertSame(DateRangeFilter::INVALID_FORMAT_MESSAGE, $dateFilter['error']);
    }

    public function test_03_filter_with_end_date_earlier_than_start_date_shows_notification(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
        ]));

        $response->assertOk()->assertSee(DateRangeFilter::INVALID_RANGE_MESSAGE);
        $dateFilter = $response->viewData('dateFilter');
        $this->assertFalse($dateFilter['valid']);
        $this->assertSame(DateRangeFilter::INVALID_RANGE_MESSAGE, $dateFilter['error']);
        $this->assertContains('end_date', $dateFilter['invalid_fields']);
    }

    public function test_04_filter_by_transaction_status(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'status_transaksi' => 'diproses',
        ]));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Beta LowItem', $tbody);
        $this->assertStringNotContainsString('Gamma NormalItem', $tbody);
    }

    public function test_05_filter_by_supplier_classification(): void
    {
        $response = $this->actingAs($this->admin)->get(route('suppliers.index', [
            'klasifikasi' => 'Prioritas',
        ]));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Supplier Prioritas Jaya', $tbody);
        $this->assertStringNotContainsString('Supplier Lokal Makmur', $tbody);
    }

    public function test_06_filter_by_product(): void
    {
        $response = $this->actingAs($this->admin)->get(route('stok.index', [
            'item_id' => $this->itemC->id,
        ]));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Gamma NormalItem', $tbody);
        $this->assertStringNotContainsString('SHP-DEC-001', $tbody);
    }

    public function test_07_filter_by_all_four_stock_levels(): void
    {
        $rOut = $this->actingAs($this->admin)->get(route('barang.index', ['stock_level' => Item::LEVEL_OUT_OF_STOCK]))->assertOk();
        $this->assertStringContainsString('Alpha OutItem', $this->extractTbody($rOut->getContent()));
        $this->assertStringNotContainsString('Beta LowItem', $this->extractTbody($rOut->getContent()));

        $rLow = $this->actingAs($this->admin)->get(route('barang.index', ['stock_level' => Item::LEVEL_LOW_STOCK]))->assertOk();
        $this->assertStringContainsString('Beta LowItem', $this->extractTbody($rLow->getContent()));
        $this->assertStringNotContainsString('Gamma NormalItem', $this->extractTbody($rLow->getContent()));

        $rNorm = $this->actingAs($this->admin)->get(route('barang.index', ['stock_level' => Item::LEVEL_NORMAL_STOCK]))->assertOk();
        $this->assertStringContainsString('Gamma NormalItem', $this->extractTbody($rNorm->getContent()));
        $this->assertStringNotContainsString('Delta OverItem', $this->extractTbody($rNorm->getContent()));

        $rOver = $this->actingAs($this->admin)->get(route('barang.index', ['stock_level' => Item::LEVEL_OVERSTOCK]))->assertOk();
        $this->assertStringContainsString('Delta OverItem', $this->extractTbody($rOver->getContent()));
        $this->assertStringNotContainsString('Alpha OutItem', $this->extractTbody($rOver->getContent()));
    }

    public function test_08_filter_by_delivery_status(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.deliveries.index', [
            'delivery_status' => 'Dalam Pengiriman',
        ]));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('SHP-DEC-001', $tbody);
        $this->assertStringContainsString('Kurir Andi', $tbody);
    }

    public function test_09_combine_multiple_filters(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'jenis' => 'masuk',
            'status_transaksi' => 'selesai',
            'supplier_id' => $this->supPriority->id,
            'item_id' => $this->itemC->id,
        ]));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Gamma NormalItem', $tbody);
        $this->assertStringNotContainsString('Beta LowItem', $tbody);
    }

    public function test_10_reset_all_filters_returns_full_dataset(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertOk();
        $tbody = $this->extractTbody($response->getContent());
        $this->assertStringContainsString('Gamma NormalItem', $tbody);
        $this->assertStringContainsString('Beta LowItem', $tbody);
    }

    public function test_11_empty_results_handled_gracefully(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => '2025-01-01',
            'end_date' => '2025-01-31',
        ]));

        $response->assertOk()
            ->assertSee('Tidak ada data laporan yang sesuai filter.');
    }

    public function test_12_database_results_match_displayed_filter_results(): void
    {
        $dbRows = Transaction::whereDate('created_at', '>=', '2026-11-01')
            ->whereDate('created_at', '<=', '2026-11-30')
            ->get();

        $this->assertCount(1, $dbRows);
        $this->assertSame(15, (int) $dbRows->where('jenis', 'masuk')->sum('jumlah'));

        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $response->assertOk()
            ->assertSee('+15')
            ->assertSee('Tabel Laporan Pergerakan Stok (' . $dbRows->count() . ')');

        $viewRows = $response->viewData('transactions');
        $this->assertCount($dbRows->count(), $viewRows);
        $this->assertSame($dbRows->first()->id, $viewRows->first()->id);
    }
}
