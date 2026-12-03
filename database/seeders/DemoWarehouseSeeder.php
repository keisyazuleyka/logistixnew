<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SupplierClass;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\TransactionHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoWarehouseSeeder extends Seeder
{
    public function run(): void
    {
        // Guard so demo transactions aren't duplicated if run twice
        if (Transaction::count() >= 12 && Item::count() >= 10) {
            return;
        }

        DB::transaction(function () {
            SystemSetting::setValue('warehouse_name', 'LogisTix Gudang Utama');
            SystemSetting::setValue('default_min_stock', 5);
            SystemSetting::setValue('default_max_stock', 100);

            // 1. Pastikan akun demo utama tetap konsisten dengan password baru
            $admin = User::updateOrCreate(
                ['email' => 'admin@logistix'],
                [
                    'first_name' => 'Keisya',
                    'last_name' => 'Admin',
                    'phone' => '08123456789',
                    'password' => Hash::make('admin'),
                    'role' => User::ROLE_ADMIN,
                    'jabatan' => User::ROLE_ADMIN,
                    'is_approved' => true,
                ]
            );

            $staff = User::updateOrCreate(
                ['email' => 'staf@logistix'],
                [
                    'first_name' => 'Rina',
                    'last_name' => 'Gudang',
                    'phone' => '08129876543',
                    'password' => Hash::make('staff'),
                    'role' => User::ROLE_STAFF_LOGISTIC,
                    'jabatan' => User::ROLE_STAFF_LOGISTIC,
                    'is_approved' => true,
                ]
            );

            $staff2 = User::firstOrCreate(
                ['email' => 'dika@logistix'],
                [
                    'first_name' => 'Dika',
                    'last_name' => 'Pratama',
                    'phone' => '08137778899',
                    'password' => Hash::make('staff'),
                    'role' => User::ROLE_STAFF_LOGISTIC,
                    'jabatan' => User::ROLE_STAFF_LOGISTIC,
                    'is_approved' => true,
                ]
            );

            // Rapikan relasi user lama (id 1/2) ke akun aktif agar riwayat lama terbaca
            $validUserIds = User::pluck('id')->all();
            Transaction::whereNotIn('user_id', $validUserIds)->whereNotNull('user_id')->update(['user_id' => $staff->id]);
            Transaction::whereNull('user_id')->where('jenis', 'keluar')->update(['user_id' => $staff->id, 'staff_logistic_id' => $staff->id]);
            Transaction::whereNotIn('staff_logistic_id', $validUserIds)->whereNotNull('staff_logistic_id')->update(['staff_logistic_id' => $staff->id]);
            Transaction::whereNotIn('picked_by', $validUserIds)->whereNotNull('picked_by')->update(['picked_by' => $staff->id]);
            Transaction::whereNotIn('packed_by', $validUserIds)->whereNotNull('packed_by')->update(['packed_by' => $staff->id]);
            StockAdjustment::whereNotIn('requested_by', $validUserIds)->update(['requested_by' => $staff->id]);
            DeliveryHistory::whereNotIn('updated_by', $validUserIds)->update(['updated_by' => $staff->id]);
            TransactionHistory::whereNotIn('user_id', $validUserIds)->update([
                'user_id' => $staff->id,
                'user_name' => $staff->full_name,
                'user_role' => $staff->role,
            ]);

            // 2. Kategori Barang
            $categoriesData = [
                'Elektronik' => 'Perangkat elektronik, pemindai, dan printer gudang',
                'Meubel' => 'Peralatan kantor dan rak penyimpanan',
                'ATK' => 'Alat tulis kantor, kertas label, dan perlengkapan administrasi',
                'Kemasan' => 'Kardus, lakban, bubble wrap, dan plastik pembungkus',
                'Perlengkapan Gudang' => 'Pallet, timbangan, dan alat angkut barang',
            ];
            $categories = [];
            foreach ($categoriesData as $name => $desc) {
                $categories[$name] = Category::firstOrCreate(['name' => $name], ['description' => $desc]);
            }

            // 3. Kelas Supplier & Data Supplier
            $clsPrioritas = SupplierClass::firstOrCreate(['name' => 'Prioritas'], ['badge_color' => 'amber', 'description' => 'Mitra pemasok utama']);
            $clsReguler = SupplierClass::firstOrCreate(['name' => 'Reguler'], ['badge_color' => 'slate', 'description' => 'Mitra pemasok reguler']);
            $clsLokal = SupplierClass::firstOrCreate(['name' => 'Lokal'], ['badge_color' => 'green', 'description' => 'Pemasok dalam negeri']);

            $sup1 = Supplier::first();
            $sup2 = Supplier::skip(1)->first() ?? $sup1;
            $sup4 = Supplier::firstOrCreate(
                ['kode_supplier' => 'SUP004'],
                [
                    'nama_supplier' => 'PT Sinar Logistik Barat',
                    'klasifikasi' => $clsPrioritas->name,
                    'supplier_class_id' => $clsPrioritas->id,
                    'kontak_person' => 'Bapak Teguh',
                    'telepon' => '021-8899110',
                    'email' => 'order@sinarbarat.id',
                    'alamat' => 'Kawasan Industri Jababeka Blok C-4, Bekasi',
                    'status' => 'aktif',
                ]
            );
            $sup5 = Supplier::firstOrCreate(
                ['kode_supplier' => 'SUP005'],
                [
                    'nama_supplier' => 'UD Sumber Kemasan Jaya',
                    'klasifikasi' => $clsReguler->name,
                    'supplier_class_id' => $clsReguler->id,
                    'kontak_person' => 'Ibu Ratna',
                    'telepon' => '031-7712345',
                    'email' => 'sales@sumberkemasan.id',
                    'alamat' => 'Jl. Rungkut Industri III No. 19, Surabaya',
                    'status' => 'aktif',
                ]
            );

            // 4. Tambahan Produk untuk Demo Lengkap (Tersedia, Menipis, Habis)
            $extraItems = [
                [
                    'kode_barang' => 'BRG006',
                    'nama_barang' => 'Printer Label Thermal USB',
                    'kategori' => 'Elektronik',
                    'category_id' => $categories['Elektronik']->id,
                    'supplier_id' => $sup1?->id,
                    'deskripsi' => 'Printer resi & barcode ukuran 100x150mm',
                    'harga' => 1250000,
                    'stok' => 14,
                    'min_stok' => 5,
                    'stock_alert_state' => 'normal',
                ],
                [
                    'kode_barang' => 'BRG007',
                    'nama_barang' => 'Scanner Barcode Wireless 2D',
                    'kategori' => 'Elektronik',
                    'category_id' => $categories['Elektronik']->id,
                    'supplier_id' => $sup4->id,
                    'deskripsi' => 'Pemindai barcode QR jarak jauh nirkabel',
                    'harga' => 780000,
                    'stok' => 4,
                    'min_stok' => 5,
                    'stock_alert_state' => 'low',
                ],
                [
                    'kode_barang' => 'BRG008',
                    'nama_barang' => 'Kardus Packing Besar 60x40cm',
                    'kategori' => 'Kemasan',
                    'category_id' => $categories['Kemasan']->id,
                    'supplier_id' => $sup5->id,
                    'deskripsi' => 'Kardus tebal double-wall untuk pengiriman luar kota',
                    'harga' => 18500,
                    'stok' => 92,
                    'min_stok' => 20,
                    'stock_alert_state' => 'normal',
                ],
                [
                    'kode_barang' => 'BRG009',
                    'nama_barang' => 'Bubble Wrap Roll 50 Meter',
                    'kategori' => 'Kemasan',
                    'category_id' => $categories['Kemasan']->id,
                    'supplier_id' => $sup5->id,
                    'deskripsi' => 'Pelindung barang pecah belah lebar 125cm',
                    'harga' => 95000,
                    'stok' => 6,
                    'min_stok' => 10,
                    'stock_alert_state' => 'low',
                ],
                [
                    'kode_barang' => 'BRG010',
                    'nama_barang' => 'Pallet Plastik Heavy Duty',
                    'kategori' => 'Perlengkapan Gudang',
                    'category_id' => $categories['Perlengkapan Gudang']->id,
                    'supplier_id' => $sup4->id,
                    'deskripsi' => 'Pallet plastik kapasitas beban 1.500 kg',
                    'harga' => 420000,
                    'stok' => 26,
                    'min_stok' => 6,
                    'stock_alert_state' => 'normal',
                ],
                [
                    'kode_barang' => 'BRG011',
                    'nama_barang' => 'Timbangan Digital 150kg',
                    'kategori' => 'Perlengkapan Gudang',
                    'category_id' => $categories['Perlengkapan Gudang']->id,
                    'supplier_id' => $sup2?->id,
                    'deskripsi' => 'Timbangan duduk digital bahan stainless',
                    'harga' => 950000,
                    'stok' => 0,
                    'min_stok' => 2,
                    'stock_alert_state' => 'out',
                ],
                [
                    'kode_barang' => 'BRG012',
                    'nama_barang' => 'Stretch Film Industri 50cm',
                    'kategori' => 'Kemasan',
                    'category_id' => $categories['Kemasan']->id,
                    'supplier_id' => $sup5->id,
                    'deskripsi' => 'Plastik wrapping pallet anti sobek',
                    'harga' => 68000,
                    'stok' => 38,
                    'min_stok' => 10,
                    'stock_alert_state' => 'normal',
                ],
            ];

            $itemsByCode = Item::all()->keyBy('kode_barang');
            foreach ($extraItems as $row) {
                if (!$itemsByCode->has($row['kode_barang'])) {
                    $created = Item::create($row);
                    $itemsByCode->put($created->kode_barang, $created);
                }
            }

            // Sinkronkan supplier_id untuk item awal yang masih null
            if ($itemsByCode->has('BRG001') && !$itemsByCode['BRG001']->supplier_id) {
                $itemsByCode['BRG001']->update(['supplier_id' => $sup1?->id, 'deskripsi' => 'Monitor operasional admin & pos pengecekan']);
            }
            if ($itemsByCode->has('BRG004') && !$itemsByCode['BRG004']->supplier_id) {
                $itemsByCode['BRG004']->update(['supplier_id' => $sup5->id, 'deskripsi' => 'Lakban bening 48mm x 90 yard']);
            }

            // 5. Seed Transaksi Multi-Hari (Masuk & Keluar + Riwayat + Pengiriman)
            $seqCounter = [];
            $nextCode = function (string $jenis, Carbon $date) use (&$seqCounter): string {
                $prefix = $jenis === 'masuk' ? 'IN' : 'OUT';
                $dateKey = $date->format('Ymd');
                $key = "{$prefix}:{$dateKey}";

                if (!isset($seqCounter[$key])) {
                    $existing = (int) DB::table('transaction_sequences')
                        ->where('type', $prefix)
                        ->where('date_key', $dateKey)
                        ->value('last_number');
                    $seqCounter[$key] = $existing;
                }

                $seqCounter[$key]++;
                DB::table('transaction_sequences')->updateOrInsert(
                    ['type' => $prefix, 'date_key' => $dateKey],
                    ['last_number' => $seqCounter[$key], 'created_at' => now(), 'updated_at' => now()]
                );

                return sprintf('%s-%s-%03d', $prefix, $dateKey, $seqCounter[$key]);
            };

            $now = Carbon::now();

            $demoTransactions = [
                [
                    'days_ago' => 6,
                    'jenis' => 'masuk',
                    'code_item' => 'BRG008',
                    'qty' => 120,
                    'prev' => 12,
                    'new' => 132,
                    'user' => $admin,
                    'supplier' => $sup5,
                    'courier' => 'Pak Slamet',
                    'company' => 'Armada Sumber Kemasan',
                    'contact' => '081255001122',
                    'ref' => 'SJ-SKJ-201',
                    'notes' => 'Stok bulanan kardus packing diterima lengkap',
                ],
                [
                    'days_ago' => 5,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG008',
                    'qty' => 40,
                    'prev' => 132,
                    'new' => 92,
                    'user' => $staff,
                    'courier' => 'Kurir Hendra',
                    'company' => 'JNE Cargo',
                    'contact' => '081344556677',
                    'dest' => 'Gudang Cabang Bandung',
                    'delivery_status' => 'Terkirim',
                    'proof' => 'Resi #JNE-88412 (Diterima: Bapak Agus)',
                    'notes' => 'Pengiriman kardus packing untuk cabang Bandung',
                ],
                [
                    'days_ago' => 4,
                    'jenis' => 'masuk',
                    'code_item' => 'BRG010',
                    'qty' => 30,
                    'prev' => 6,
                    'new' => 36,
                    'user' => $staff,
                    'supplier' => $sup4,
                    'courier' => 'Mas Wahyu',
                    'company' => 'Sinar Barat Express',
                    'contact' => '081299887766',
                    'ref' => 'SJ-SLB-109',
                    'notes' => 'Penerimaan pallet plastik zona B',
                ],
                [
                    'days_ago' => 3,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG010',
                    'qty' => 10,
                    'prev' => 36,
                    'new' => 26,
                    'user' => $staff2,
                    'courier' => 'Pak Joko (Kurir 01)',
                    'company' => 'Armada Internal LogisTix',
                    'contact' => '081211223344',
                    'dest' => 'Depo Pelabuhan Tanjung Priok',
                    'delivery_status' => 'Terkirim',
                    'proof' => 'Diterima Pos Keamanan Depo (Ibu Nia)',
                    'notes' => 'Pengiriman pallet operasional pelabuhan',
                ],
                [
                    'days_ago' => 2,
                    'jenis' => 'masuk',
                    'code_item' => 'BRG006',
                    'qty' => 16,
                    'prev' => 2,
                    'new' => 18,
                    'user' => $staff,
                    'supplier' => $sup1,
                    'courier' => 'Kurir Adi',
                    'company' => 'SiCepat Kargo',
                    'contact' => '081566778899',
                    'ref' => 'SJ-NLP-440',
                    'notes' => 'Kondisi segel utuh dan lulus uji nyala',
                ],
                [
                    'days_ago' => 2,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG006',
                    'qty' => 4,
                    'prev' => 18,
                    'new' => 14,
                    'user' => $staff,
                    'courier' => 'Pak Joko (Kurir 01)',
                    'company' => 'Armada Internal LogisTix',
                    'contact' => '081211223344',
                    'dest' => 'Kantor Cabang Semarang',
                    'delivery_status' => 'Dalam Pengiriman',
                    'notes' => 'Dikirim bersama unit printer cadangan',
                ],
                [
                    'days_ago' => 1,
                    'jenis' => 'masuk',
                    'code_item' => 'BRG012',
                    'qty' => 45,
                    'prev' => 5,
                    'new' => 50,
                    'user' => $staff,
                    'supplier' => $sup5,
                    'courier' => 'Pak Slamet',
                    'company' => 'Armada Sumber Kemasan',
                    'contact' => '081255001122',
                    'ref' => 'SJ-SKJ-219',
                    'notes' => 'Stretch film kualitas standar gudang',
                ],
                [
                    'days_ago' => 1,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG012',
                    'qty' => 12,
                    'prev' => 50,
                    'new' => 38,
                    'user' => $staff,
                    'courier' => 'Kurir Bagus',
                    'company' => 'Anteraja Logistik',
                    'contact' => '081399001122',
                    'dest' => 'Pusat Distribusi Bekasi',
                    'delivery_status' => 'Siap Kirim',
                    'notes' => 'Sudah dikemas rapi, menunggu penjemputan kurir',
                ],
                [
                    'days_ago' => 0,
                    'jenis' => 'masuk',
                    'code_item' => 'BRG004',
                    'qty' => 50,
                    'prev' => 95,
                    'new' => 145,
                    'user' => $staff,
                    'supplier' => $sup5,
                    'courier' => 'Mas Rudi',
                    'company' => 'Armada Sumber Kemasan',
                    'contact' => '081233445566',
                    'ref' => 'SJ-SKJ-230',
                    'notes' => 'Penambahan stok lakban harian',
                ],
                [
                    'days_ago' => 0,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG007',
                    'qty' => 3,
                    'prev' => 7,
                    'new' => 4,
                    'user' => $staff,
                    'courier' => 'Kurir Hendra',
                    'company' => 'Armada Internal LogisTix',
                    'contact' => '081344556677',
                    'dest' => 'Gudang Timur Surabaya',
                    'delivery_status' => 'Packing',
                    'notes' => 'Sedang dikemas dengan bubble wrap tambahan',
                ],
                [
                    'days_ago' => 0,
                    'jenis' => 'keluar',
                    'code_item' => 'BRG009',
                    'qty' => 4,
                    'prev' => 10,
                    'new' => 6,
                    'user' => $staff,
                    'courier' => 'Kurir Bagus',
                    'company' => 'JNE Cargo',
                    'contact' => '081399001122',
                    'dest' => 'Outlet LogisTix Tangerang',
                    'delivery_status' => 'Menunggu Picking',
                    'notes' => 'Permintaan prioritas pengiriman sore',
                ],
            ];

            foreach ($demoTransactions as $spec) {
                $dt = $now->copy()->subDays($spec['days_ago'])->setTime(9 + ($spec['days_ago'] % 6), 15, 0);
                $item = $itemsByCode[$spec['code_item']];
                $txCode = $nextCode($spec['jenis'], $dt);
                $actor = $spec['user'];

                if ($spec['jenis'] === 'masuk') {
                    $supplier = $spec['supplier'];
                    $tx = Transaction::create([
                        'transaction_code' => $txCode,
                        'user_id' => $actor->id,
                        'item_id' => $item->id,
                        'supplier_id' => $supplier?->id,
                        'jenis' => 'masuk',
                        'jumlah' => $spec['qty'],
                        'kondisi_barang' => 'Baik',
                        'keterangan' => $spec['notes'],
                        'status_transaksi' => 'selesai',
                        'delivery_personnel_name' => $spec['courier'],
                        'delivery_company' => $spec['company'],
                        'delivery_contact' => $spec['contact'],
                        'shipment_reference' => $spec['ref'],
                        'delivery_notes' => $spec['notes'],
                        'created_at' => $dt,
                        'updated_at' => $dt,
                    ]);

                    TransactionHistory::create([
                        'transaction_id' => $tx->id,
                        'transaction_code' => $txCode,
                        'transaction_type' => 'inbound',
                        'item_id' => $item->id,
                        'product_name' => $item->nama_barang,
                        'product_code' => $item->kode_barang,
                        'quantity' => $spec['qty'],
                        'previous_stock' => $spec['prev'],
                        'new_stock' => $spec['new'],
                        'user_id' => $actor->id,
                        'user_name' => $actor->full_name,
                        'user_role' => $actor->role,
                        'supplier_id' => $supplier?->id,
                        'supplier_name' => $supplier?->nama_supplier,
                        'delivery_personnel_name' => $spec['courier'],
                        'delivery_company' => $spec['company'],
                        'delivery_contact' => $spec['contact'],
                        'delivery_reference' => $spec['ref'],
                        'status' => 'selesai',
                        'notes' => $spec['notes'],
                        'created_at' => $dt,
                        'updated_at' => $dt,
                    ]);
                } else {
                    $status = $spec['delivery_status'];
                    $txStatus = $status === 'Terkirim' ? 'selesai' : 'diproses';
                    $pickedAt = in_array($status, ['Packing', 'Siap Kirim', 'Dalam Pengiriman', 'Terkirim'], true) ? $dt->copy()->addMinutes(20) : null;
                    $packedAt = in_array($status, ['Siap Kirim', 'Dalam Pengiriman', 'Terkirim'], true) ? $dt->copy()->addMinutes(45) : null;
                    $shipRef = 'SHP-' . $dt->format('Ymd') . '-' . substr($txCode, -3);

                    $tx = Transaction::create([
                        'transaction_code' => $txCode,
                        'user_id' => $actor->id,
                        'item_id' => $item->id,
                        'jenis' => 'keluar',
                        'jumlah' => $spec['qty'],
                        'keterangan' => $spec['notes'],
                        'status_transaksi' => $txStatus,
                        'picked_by' => $pickedAt ? $actor->id : null,
                        'picked_at' => $pickedAt,
                        'packed_by' => $packedAt ? $actor->id : null,
                        'packed_at' => $packedAt,
                        'delivery_personnel_name' => $spec['courier'],
                        'delivery_company' => $spec['company'],
                        'delivery_contact' => $spec['contact'],
                        'staff_logistic_id' => $actor->id,
                        'delivery_date' => $dt->toDateString(),
                        'shipment_reference' => $shipRef,
                        'destination' => $spec['dest'],
                        'delivery_status' => $status,
                        'delivery_notes' => $spec['notes'],
                        'proof_of_delivery' => $spec['proof'] ?? null,
                        'created_at' => $dt,
                        'updated_at' => $dt,
                    ]);

                    DeliveryHistory::create([
                        'transaction_id' => $tx->id,
                        'updated_by' => $actor->id,
                        'status' => $status,
                        'delivery_personnel_name' => $spec['courier'],
                        'notes' => $spec['notes'],
                        'created_at' => $dt,
                        'updated_at' => $dt,
                    ]);

                    TransactionHistory::create([
                        'transaction_id' => $tx->id,
                        'transaction_code' => $txCode,
                        'transaction_type' => 'outbound',
                        'item_id' => $item->id,
                        'product_name' => $item->nama_barang,
                        'product_code' => $item->kode_barang,
                        'quantity' => $spec['qty'],
                        'previous_stock' => $spec['prev'],
                        'new_stock' => $spec['new'],
                        'user_id' => $actor->id,
                        'user_name' => $actor->full_name,
                        'user_role' => $actor->role,
                        'delivery_personnel_name' => $spec['courier'],
                        'delivery_company' => $spec['company'],
                        'delivery_contact' => $spec['contact'],
                        'delivery_reference' => $shipRef,
                        'status' => $txStatus,
                        'notes' => $spec['notes'],
                        'created_at' => $dt,
                        'updated_at' => $dt,
                    ]);
                }
            }

            // 6. Tambah Pengajuan Penyesuaian Stok (Pending, Approved, Rejected)
            if (StockAdjustment::count() < 3) {
                StockAdjustment::create([
                    'item_id' => $itemsByCode['BRG009']->id,
                    'requested_by' => $staff->id,
                    'stok_sistem' => 6,
                    'stok_fisik' => 5,
                    'selisih' => -1,
                    'alasan' => '1 roll plastik terpakai untuk pengemasan darurat',
                    'status' => 'pending',
                    'created_at' => $now->copy()->subHours(5),
                    'updated_at' => $now->copy()->subHours(5),
                ]);

                StockAdjustment::create([
                    'item_id' => $itemsByCode['BRG008']->id,
                    'requested_by' => $staff->id,
                    'approved_by' => $admin->id,
                    'stok_sistem' => 90,
                    'stok_fisik' => 92,
                    'selisih' => 2,
                    'alasan' => 'Ditemukan 2 kardus tambahan di rak C1 saat cek fisik',
                    'status' => 'approved',
                    'admin_notes' => 'Sudah diverifikasi sesuai catatan gudang',
                    'reviewed_at' => $now->copy()->subDay(),
                    'created_at' => $now->copy()->subDays(2),
                    'updated_at' => $now->copy()->subDay(),
                ]);

                StockAdjustment::create([
                    'item_id' => $itemsByCode['BRG007']->id,
                    'requested_by' => $staff2->id,
                    'approved_by' => $admin->id,
                    'stok_sistem' => 4,
                    'stok_fisik' => 3,
                    'selisih' => -1,
                    'alasan' => 'Selisih hitung rak elektronik',
                    'status' => 'rejected',
                    'admin_notes' => '1 unit sedang di meja pengecekan depan, harap hitung ulang',
                    'reviewed_at' => $now->copy()->subHours(10),
                    'created_at' => $now->copy()->subDay(),
                    'updated_at' => $now->copy()->subHours(10),
                ]);
            }

            // 7. Tambah Notifikasi Realistis Berbahasa Indonesia (untuk Admin & Staff)
            if (AppNotification::count() === 0) {
                $notifSpecs = [
                    [
                        'recipient_id' => $admin->id,
                        'type' => AppNotification::TYPE_OUT_OF_STOCK,
                        'title' => 'Peringatan Stok Habis',
                        'message' => 'Stok barang Timbangan Digital 150kg saat ini habis.',
                        'category' => 'stock',
                        'action_url' => route('barang.index', ['stock_level' => Item::LEVEL_OUT_OF_STOCK], false),
                        'is_read' => false,
                        'at' => $now->copy()->subMinutes(45),
                    ],
                    [
                        'recipient_id' => $admin->id,
                        'type' => AppNotification::TYPE_LOW_STOCK,
                        'title' => 'Peringatan Stok Menipis',
                        'message' => 'Stok barang Scanner Barcode Wireless 2D tersisa 4 unit. Batas minimum adalah 5 unit.',
                        'category' => 'stock',
                        'action_url' => route('barang.index', ['stock_level' => Item::LEVEL_LOW_STOCK], false),
                        'is_read' => false,
                        'at' => $now->copy()->subHours(2),
                    ],
                    [
                        'recipient_id' => $admin->id,
                        'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST,
                        'title' => 'Pengajuan Penyesuaian Stok',
                        'message' => 'Rina Gudang mengajukan penyesuaian stok untuk Bubble Wrap Roll 50 Meter (Sistem: 6, Fisik: 5).',
                        'category' => 'adjustment',
                        'action_url' => route('admin.adjustments.index', [], false),
                        'is_read' => false,
                        'at' => $now->copy()->subHours(5),
                    ],
                    [
                        'recipient_id' => $admin->id,
                        'type' => AppNotification::TYPE_INBOUND_COMPLETED,
                        'title' => 'Barang Masuk Tercatat',
                        'message' => 'Transaksi barang masuk Lakban Bening Packing (50 unit) berhasil dicatat oleh Rina Gudang.',
                        'category' => 'inbound',
                        'action_url' => route('admin.transactions.history', [], false),
                        'is_read' => true,
                        'at' => $now->copy()->subHours(6),
                    ],
                    [
                        'recipient_id' => $staff->id,
                        'type' => AppNotification::TYPE_OUT_OF_STOCK,
                        'title' => 'Peringatan Stok Habis',
                        'message' => 'Stok barang Timbangan Digital 150kg saat ini habis.',
                        'category' => 'stock',
                        'action_url' => route('staff.dashboard', ['stock_level' => Item::LEVEL_OUT_OF_STOCK], false),
                        'is_read' => false,
                        'at' => $now->copy()->subMinutes(45),
                    ],
                    [
                        'recipient_id' => $staff->id,
                        'type' => AppNotification::TYPE_LOW_STOCK,
                        'title' => 'Peringatan Stok Menipis',
                        'message' => 'Stok barang Scanner Barcode Wireless 2D tersisa 4 unit. Segera koordinasi isi ulang.',
                        'category' => 'stock',
                        'action_url' => route('staff.dashboard', ['stock_level' => Item::LEVEL_LOW_STOCK], false),
                        'is_read' => false,
                        'at' => $now->copy()->subHours(2),
                    ],
                    [
                        'recipient_id' => $staff->id,
                        'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_APPROVED,
                        'title' => 'Penyesuaian Stok Disetujui',
                        'message' => 'Pengajuan stok untuk Kardus Packing Besar 60x40cm menjadi 92 unit telah disetujui oleh Keisya Admin.',
                        'category' => 'adjustment',
                        'action_url' => route('staff.stock-checks', [], false),
                        'is_read' => true,
                        'at' => $now->copy()->subDay(),
                    ],
                ];

                foreach ($notifSpecs as $n) {
                    AppNotification::create([
                        'recipient_id' => $n['recipient_id'],
                        'type' => $n['type'],
                        'title' => $n['title'],
                        'message' => $n['message'],
                        'category' => $n['category'],
                        'action_url' => $n['action_url'],
                        'is_read' => $n['is_read'],
                        'read_at' => $n['is_read'] ? $n['at']->copy()->addMinutes(10) : null,
                        'created_at' => $n['at'],
                        'updated_at' => $n['at'],
                    ]);
                }
            }

            // 8. Tambah Log Aktivitas Ringkas Bahasa Indonesia
            ActivityLog::create([
                'user_id' => $staff->id,
                'role' => $staff->role,
                'action' => 'inbound',
                'module' => 'transactions',
                'description' => 'Mencatat barang masuk Lakban Bening Packing sebanyak 50 unit dari UD Sumber Kemasan Jaya',
                'created_at' => $now->copy()->subHours(6),
                'updated_at' => $now->copy()->subHours(6),
            ]);
            ActivityLog::create([
                'user_id' => $staff->id,
                'role' => $staff->role,
                'action' => 'picking',
                'module' => 'picking_packing',
                'description' => 'Menyelesaikan penyiapan Scanner Barcode Wireless 2D (3 unit) untuk Gudang Timur Surabaya',
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ]);
            ActivityLog::create([
                'user_id' => $admin->id,
                'role' => $admin->role,
                'action' => 'stock_adjustment_approve',
                'module' => 'adjustments',
                'description' => 'Menyetujui penyesuaian stok Kardus Packing Besar 60x40cm (90 -> 92 unit)',
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ]);
        });
    }
}
