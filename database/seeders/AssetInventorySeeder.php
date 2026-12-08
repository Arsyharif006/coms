<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Employee;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceTask;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AssetInventorySeeder extends Seeder
{
    public function run(): void
    {
        // Role inventory_staff
        $inv = Role::firstOrCreate(['name' => 'inventory_staff'], ['display_name' => 'Inventory Staff']);
        $inv->permissions()->syncWithoutDetaching(Permission::whereIn('name', ['inventory.view', 'inventory.manage'])->pluck('id'));

        $invUser = User::firstOrCreate(
            ['email' => 'inventory@cinema.local'],
            ['name' => 'Inventory Staff', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $invUser->roles()->syncWithoutDetaching([$inv->id]);

        if ($s = Role::where('name', 'supervisor')->first()) {
            $s->permissions()->syncWithoutDetaching(Permission::whereIn('name', ['assets.view', 'inventory.view'])->pluck('id'));
        }
        if ($m = Role::where('name', 'maintenance_staff')->first()) {
            $m->permissions()->syncWithoutDetaching(Permission::whereIn('name', ['assets.view', 'inventory.view'])->pluck('id'));
        }

        $adminUser = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first() ?? User::first();
        $techEmployee = Employee::whereHas('position', fn ($q) => $q->where('name', 'like', '%Technician%'))->first() ?? Employee::first();

        // 1. Kategori Aset
        $assetCats = [
            'Projector' => 'Proyektor digital 4K & sistem proyeksi studio',
            'Audio System' => 'Speaker surround, subwoofer, & amplifier Dolby',
            'Computer & POS' => 'Terminal kasir loket, scanner tiket, & display jadwal',
            'Studio Equipment' => 'Layar silver screen, kursi recliner, & AC sentral',
            'Electrical & Server' => 'UPS, panel listrik, & Cinema Server DCP',
            'Lobby & Concession' => 'Mesin popcorn, display menu digital, & gate scanner',
        ];
        foreach ($assetCats as $n => $d) {
            AssetCategory::firstOrCreate(['name' => $n], ['description' => $d]);
        }
        $ac = fn ($n) => AssetCategory::where('name', $n)->first()->id;

        // 2. Data Aset Bioskop
        $assets = [
            ['Sony 4K Digital Projector VPL', 'Projector', 'Studio 1', 'good', 'in_use', 'Proyektor utama Studio 1 Regular dengan resolusi 4K DCI.'],
            ['Epson EB-L200 Laser Projector', 'Projector', 'Studio 2', 'good', 'in_use', 'Proyektor laser Studio 2 Regular dengan kontras tinggi.'],
            ['Christie CP4420-RGB VIP Projector', 'Projector', 'Studio 3 VIP', 'good', 'in_use', 'Proyektor RGB Laser khusus Studio 3 VIP.'],
            ['Barco IMAX Dual 4K Laser System', 'Projector', 'Studio 4 IMAX', 'good', 'in_use', 'Sistem proyektor ganda untuk layar raksasa Studio 4 IMAX.'],
            ['JBL Cinema Surround 7.1 Set', 'Audio System', 'Studio 1', 'fair', 'in_use', 'Paket speaker surround & subwoofer Studio 1.'],
            ['Dolby Atmos Processor CP950', 'Audio System', 'Studio 4 IMAX', 'good', 'in_use', 'Prosesor audio imersif Dolby Atmos untuk Studio IMAX.'],
            ['Kasir POS Terminal 01', 'Computer & POS', 'Lobby Counter', 'good', 'in_use', 'Komputer kasir utama penjualan tiket loket 1.'],
            ['Ticket Barcode Scanner 01', 'Computer & POS', 'Lobby Gate', 'fair', 'in_use', 'Scanner QR/barcode tiket penonton di pintu masuk studio.'],
            ['Monitor Jadwal Lobby 55"', 'Computer & POS', 'Lobby Utama', 'good', 'in_use', 'Layar display jadwal tayang real-time di area lobby.'],
            ['AC Daikin 2PK Studio 3', 'Studio Equipment', 'Studio 3 VIP', 'poor', 'under_maintenance', 'Unit pendingin ruangan area kursi VIP bagian belakang.'],
            ['Kursi Leather Recliner VIP (Set)', 'Studio Equipment', 'Studio 3 VIP', 'good', 'in_use', '48 unit kursi kulit recliner elektrik Studio 3 VIP.'],
            ['Layar Silver Screen 14m', 'Studio Equipment', 'Studio 4 IMAX', 'good', 'in_use', 'Layar melengkung high-gain khusus penayangan IMAX.'],
            ['UPS APC Smart-UPS 3000VA', 'Electrical & Server', 'Ruang Server', 'fair', 'in_use', 'Backup daya listrik untuk server DCP dan sistem POS.'],
            ['Mesin Popcorn Commercial 16oz', 'Lobby & Concession', 'Concession Bar', 'good', 'available', 'Mesin pembuat popcorn cadangan di area F&B lobby.'],
        ];

        $i = 1;
        foreach ($assets as $a) {
            Asset::firstOrCreate(
                ['asset_name' => $a[0]],
                [
                    'asset_code' => 'AST-' . str_pad($i++, 3, '0', STR_PAD_LEFT),
                    'asset_category_id' => $ac($a[1]),
                    'location' => $a[2],
                    'purchase_date' => now()->subMonths(random_int(3, 24)),
                    'condition' => $a[3],
                    'status' => $a[4],
                    'description' => $a[5],
                ]
            );
        }

        // 3. Laporan & Tugas Maintenance
        $maintData = [
            [
                'code' => 'MNT-20261208-001',
                'asset' => 'AC Daikin 2PK Studio 3',
                'date' => now()->toDateString(),
                'priority' => 'high',
                'status' => 'in_progress',
                'problem' => 'Hembusan AC di baris belakang Studio 3 VIP terasa kurang dingin menjelang jadwal sore.',
                'task_status' => 'in_progress',
                'notes' => 'Pengecekan tekanan freon dan pembersihan filter evaporator sedang berlangsung.',
            ],
            [
                'code' => 'MNT-20261208-002',
                'asset' => 'Ticket Barcode Scanner 01',
                'date' => now()->toDateString(),
                'priority' => 'medium',
                'status' => 'pending',
                'problem' => 'Sensor scanner terkadang lambat membaca barcode tiket kertas dari jarak dekat.',
                'task_status' => null,
                'notes' => null,
            ],
            [
                'code' => 'MNT-20261207-003',
                'asset' => 'JBL Cinema Surround 7.1 Set',
                'date' => now()->subDay()->toDateString(),
                'priority' => 'medium',
                'status' => 'assigned',
                'problem' => 'Speaker surround kanan belakang Studio 1 terdengar sedikit berdengung pada volume tinggi.',
                'task_status' => 'pending',
                'notes' => 'Jadwalkan pengecekan kabel audio & kalibrasi amplifier sebelum jam buka.',
            ],
            [
                'code' => 'MNT-20261205-004',
                'asset' => 'UPS APC Smart-UPS 3000VA',
                'date' => now()->subDays(3)->toDateString(),
                'priority' => 'critical',
                'status' => 'completed',
                'problem' => 'Indikator baterai UPS berkedip merah saat uji beban listrik ruang server.',
                'task_status' => 'completed',
                'notes' => 'Modul baterai sudah diganti dan lolos uji backup daya 30 menit.',
            ],
            [
                'code' => 'MNT-20261204-005',
                'asset' => 'Barco IMAX Dual 4K Laser System',
                'date' => now()->subDays(4)->toDateString(),
                'priority' => 'low',
                'status' => 'completed',
                'problem' => 'Pembersihan rutin filter debu proyektor dan kalibrasi fokus lensa IMAX.',
                'task_status' => 'completed',
                'notes' => 'Filter dibersihkan, kalibrasi fokus dan alignment sudah optimal.',
            ],
        ];

        foreach ($maintData as $idx => $md) {
            $assetModel = Asset::where('asset_name', $md['asset'])->first();
            if (!$assetModel || !$adminUser) {
                continue;
            }

            $report = MaintenanceReport::firstOrCreate(
                ['report_code' => $md['code']],
                [
                    'asset_id' => $assetModel->id,
                    'reported_by' => $adminUser->id,
                    'report_date' => $md['date'],
                    'problem_description' => $md['problem'],
                    'priority' => $md['priority'],
                    'status' => $md['status'],
                ]
            );

            if ($md['task_status'] && $techEmployee && $report->tasks()->count() === 0) {
                MaintenanceTask::create([
                    'task_code' => 'TSK-' . str_replace('MNT-', '', $md['code']),
                    'report_id' => $report->id,
                    'assigned_employee_id' => $techEmployee->id,
                    'assigned_by' => $adminUser->id,
                    'assigned_date' => $md['date'],
                    'due_date' => now()->addDays(2)->toDateString(),
                    'task_status' => $md['task_status'],
                    'priority' => $md['priority'],
                    'notes' => $md['notes'],
                    'started_at' => in_array($md['task_status'], ['in_progress', 'completed']) ? now()->subHours(4) : null,
                    'completed_at' => $md['task_status'] === 'completed' ? now()->subHour() : null,
                ]);
            }
        }

        // 4. Kategori & Barang Inventori Bioskop
        $invCats = [
            'Ticketing Supplies' => 'Kertas tiket thermal, struk kasir, & perlengkapan loket',
            'Electrical' => 'Kabel, konektor, baterai, & perlengkapan listrik',
            'Lamps & Optics' => 'Lampu proyektor, bohlam lobby, & pembersih lensa',
            'Cleaning' => 'Cairan pembersih layar, disinfektan kursi, & sanitasi studio',
            'Spareparts' => 'Suku cadang ringan perangkat studio & loket',
            'Tools' => 'Peralatan teknis & perlengkapan maintenance',
        ];
        foreach ($invCats as $n => $d) {
            InventoryCategory::firstOrCreate(['name' => $n], ['description' => $d]);
        }
        $ic = fn ($n) => InventoryCategory::where('name', $n)->first()->id;

        // [nama, kategori, satuan, stok_awal, min_stok, stok_keluar_hari_ini, catatan_keluar]
        $items = [
            ['Kertas Tiket Thermal XXI', 'Ticketing Supplies', 'Roll', 40, 10, 6, 'Pemakaian loket tiket 1 & 2'],
            ['Kertas Struk Kasir 80mm', 'Ticketing Supplies', 'Roll', 30, 8, 4, 'Pengisian printer kasir lobby'],
            ['Kacamata 3D RealD (Pack)', 'Ticketing Supplies', 'Pack', 18, 5, 2, 'Distribusi pintu masuk Studio 4 IMAX'],
            ['Kabel HDMI 10m 4K', 'Electrical', 'Pcs', 12, 4, 1, 'Cadangan ruang proyektor Studio 2'],
            ['Kabel Power Roll 15m', 'Electrical', 'Roll', 8, 3, 0, null],
            ['Lampu Proyektor Xenon Cadangan', 'Lamps & Optics', 'Pcs', 3, 4, 1, 'Penggantian unit cadangan Studio 1 (Low Stock)'],
            ['Bohlam Lobby LED 12W', 'Lamps & Optics', 'Pcs', 25, 10, 3, 'Penggantian lampu koridor studio'],
            ['Baterai AA Alkaline', 'Spareparts', 'Pack', 6, 8, 4, 'Pemakaian mic wireless & remote proyektor'],
            ['Remote Proyektor Universal', 'Spareparts', 'Pcs', 4, 2, 0, null],
            ['Obeng & Toolkit Teknisi', 'Tools', 'Set', 5, 2, 0, null],
            ['Cairan Pembersih Layar & Lensa', 'Cleaning', 'Liter', 2, 5, 2, 'Pembersihan rutin ruang proyektor (Habis)'],
            ['Disinfektan Kursi Studio 5L', 'Cleaning', 'Liter', 20, 6, 5, 'Sanitasi rutin kursi antar jadwal tayang'],
        ];

        $j = 1;
        $creatorId = $invUser->id ?? $adminUser?->id ?? 1;
        foreach ($items as $it) {
            $item = InventoryItem::firstOrCreate(
                ['item_name' => $it[0]],
                [
                    'item_code' => 'ITM-' . str_pad($j++, 3, '0', STR_PAD_LEFT),
                    'inventory_category_id' => $ic($it[1]),
                    'unit' => $it[2],
                    'current_stock' => 0,
                    'minimum_stock' => $it[4],
                ]
            );

            if ($item->stockTransactions()->count() === 0 && $it[3] > 0) {
                StockTransaction::create([
                    'transaction_code' => 'ST-IN-' . $item->item_code,
                    'inventory_item_id' => $item->id,
                    'transaction_type' => 'stock_in',
                    'quantity' => $it[3],
                    'stock_before' => 0,
                    'stock_after' => $it[3],
                    'transaction_date' => now()->toDateString(),
                    'notes' => 'Stok awal & pengadaan gudang bioskop',
                    'created_by' => $creatorId,
                ]);
                $current = $it[3];

                if ($it[5] > 0 && $it[5] <= $current) {
                    $after = $current - $it[5];
                    StockTransaction::create([
                        'transaction_code' => 'ST-OUT-' . $item->item_code,
                        'inventory_item_id' => $item->id,
                        'transaction_type' => 'stock_out',
                        'quantity' => $it[5],
                        'stock_before' => $current,
                        'stock_after' => $after,
                        'transaction_date' => now()->toDateString(),
                        'notes' => $it[6] ?? 'Pemakaian operasional harian',
                        'created_by' => $creatorId,
                    ]);
                    $current = $after;
                }

                $item->update(['current_stock' => $current]);
            }
        }
    }
}
