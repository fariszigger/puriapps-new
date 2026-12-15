<?php

namespace Database\Seeders;

use App\Models\Office;
use App\Models\OfficeAoReport;
use App\Models\OfficeExpenseType;
use App\Models\OfficeFinancialReport;
use App\Models\OfficeSavingProduct;
use App\Models\OfficeSavingReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class KantorKasMojosariMonitoringSeeder extends Seeder
{
    public function run(): void
    {
        $office = Office::firstOrCreate(
            ['name' => 'Kantor Kas Mojosari'],
            [
                'type' => 'Kantor Kas',
                'address' => 'Jln. Airlangga No. 55 Ruko Royal RB 06 Mojosari, Mojokerto',
            ]
        );

        $officeId = $office->id;

        // 1. Seed Credit (per AO)
        $anggradia = User::where('name', 'like', '%Anggradia%')->first();
        $hendrik = User::where('name', 'like', '%Hendrik%')->first();

        $creditMonths = [
            [2025, 12], [2026, 1], [2026, 2], [2026, 3],
            [2026, 4], [2026, 5], [2026, 6], [2026, 7],
            [2026, 8], [2026, 9], [2026, 10], [2026, 11],
        ];

        $custA = [108, 107, 105, 104, 106, 104, 103, 105, 106, 106, 102, 102];
        $custH = [119, 119, 120, 124, 122, 124, 123, 130, 127, 129, 130, 129];

        $bakiA = [6223224385, 5831949702, 5705695241, 5605510242, 5631596713, 5585585137, 5541236433, 5539192462, 5502064994, 5948571489, 5779032473, 5703647354];
        $bakiH = [5124578628, 6140643476, 6267976886, 6073642476, 6155942033, 6124990496, 6087708981, 6231833439, 6100278331, 6013891024, 5935670281, 5736013121];

        $nplA = [811843191, 896562729, 1004220988, 996284619, 981334965, 1073751104, 1039065723, 1116513561, 1091390325, 1147218983, 1186272839, 1242316056];
        $nplH = [417406648, 529995735, 592536311, 502431579, 515915449, 475368256, 556118235, 673199654, 750684030, 886801856, 1026238677, 912110587];

        foreach ($creditMonths as $i => [$y, $m]) {
            if ($anggradia) {
                OfficeAoReport::updateOrCreate(
                    ['office_id' => $officeId, 'user_id' => $anggradia->id, 'year' => $y, 'month' => $m],
                    ['customer_count' => $custA[$i], 'bakidebet' => $bakiA[$i], 'npl_amount' => $nplA[$i]]
                );
            }
            if ($hendrik) {
                OfficeAoReport::updateOrCreate(
                    ['office_id' => $officeId, 'user_id' => $hendrik->id, 'year' => $y, 'month' => $m],
                    ['customer_count' => $custH[$i], 'bakidebet' => $bakiH[$i], 'npl_amount' => $nplH[$i]]
                );
            }
        }

        // 2. Seed Saving (per product)
        $savingData = [
            'Simade' => [
                'counts' => [373, 376, 379, 381, 382, 386, 395, 401, 405, 407, 409, 411],
                'amounts' => [288360665, 357989072, 401992497, 312705814, 356633733, 333722893, 341509895, 349174663, 340664435, 370862367, 360800255, 308005974],
            ],
            'Tarensa' => [
                'counts' => [6, 6, 4, 4, 5, 5, 5, 6, 5, 5, 5, 5],
                'amounts' => [69363960, 70829979, 40597752, 41108565, 42423527, 42540463, 43558092, 44180263, 42119367, 42220431, 42517168, 42714605],
            ],
            'Deposito' => [
                'counts' => [4, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3],
                'amounts' => [401285021, 401481575, 401678729, 401857349, 402055652, 402248146, 402447644, 402641298, 402841999, 403043313, 403238729, 403441256],
            ],
        ];

        foreach ($savingData as $productName => $series) {
            OfficeSavingProduct::firstOrCreate([
                'office_id' => $officeId,
                'name' => $productName,
            ]);

            foreach ($creditMonths as $i => [$y, $m]) {
                OfficeSavingReport::updateOrCreate(
                    ['office_id' => $officeId, 'product_name' => $productName, 'year' => $y, 'month' => $m],
                    ['account_count' => $series['counts'][$i], 'amount' => $series['amounts'][$i]]
                );
            }
        }

        // 3. Seed Pendapatan & Pengeluaran (2026)
        $year = 2026;
        $pendapatanBunga = [187169000, 173343884, 164707537, 184791567, 172122371, 163893639, 153685063, 165083260, 174346462, 151575802, 157156830, 0];
        $bebanTabungan   = [541564, 412602, 425116, 407258, 453938, 434471, 468329, 441421, 446680, 463530, 414929, 0];
        $bebanDeposito   = [1391320, 1257357, 1392756, 1348562, 1394250, 1350012, 1395753, 1396520, 1352215, 1398036, 1353687, 0];
        $gajiKaryawan    = [22101517, 22101517, 22101517, 22101517, 21184902, 21184902, 21184902, 21184902, 21184902, 21184902, 21184902, 21184902];

        $expenses = [
            'Biaya Sewa Gedung'                => [1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000, 1650000],
            'Biaya Listrik'                    => [407000, 407000, 0, 409000, 204500, 409000, 409000, 409000, 407000, 203500, 407000, 0],
            'Biaya Air'                        => [80500, 80500, 80500, 80500, 80500, 81000, 81000, 81000, 81000, 81500, 81500, 0],
            'Biaya keamanan'                   => [200000, 200000, 200000, 200000, 200000, 200000, 200000, 200000, 200000, 200000, 200000, 200000],
            'Biaya rumah tangga kantor'        => [559400, 220200, 1667400, 369800, 636800, 1288700, 603600, 772600, 483500, 464800, 462000, 0],
            'Biaya BBM'                        => [90000, 90000, 90000, 90000, 90000, 90000, 90000, 90000, 90000, 90000, 90000, 0],
            'Biaya tenaga kebersihan dan umum' => [1500000, 1500000, 1500000, 1500000, 1500000, 2000000, 2000000, 2000000, 2000000, 2260900, 0, 1600000],
            'Biaya Telepon'                    => [380400, 380400, 380400, 380400, 383500, 380400, 380400, 380400, 380400, 380400, 380400, 0],
            'Biaya Reklame'                    => [228667, 228667, 228667, 228667, 228667, 228667, 228667, 228667, 228667, 228667, 228667, 228667],
        ];

        foreach (array_keys($expenses) as $eName) {
            OfficeExpenseType::firstOrCreate(['office_id' => $officeId, 'name' => $eName]);
        }

        for ($i = 0; $i < 12; $i++) {
            $m = $i + 1;

            if ($pendapatanBunga[$i] > 0) {
                OfficeFinancialReport::updateOrCreate(
                    ['office_id' => $officeId, 'category' => 'revenue', 'year' => $year, 'month' => $m, 'item_name' => 'Pendapatan Bunga'],
                    ['amount' => $pendapatanBunga[$i]]
                );
            }

            foreach ([
                'Beban Bunga Tabungan' => $bebanTabungan[$i],
                'Beban Bunga Deposito' => $bebanDeposito[$i],
                'Gaji Karyawan' => $gajiKaryawan[$i],
            ] as $name => $amt) {
                if ($amt > 0) {
                    OfficeFinancialReport::updateOrCreate(
                        ['office_id' => $officeId, 'category' => 'cost', 'year' => $year, 'month' => $m, 'item_name' => $name],
                        ['amount' => $amt]
                    );
                }
            }

            foreach ($expenses as $eName => $vals) {
                if ($vals[$i] > 0) {
                    OfficeFinancialReport::updateOrCreate(
                        ['office_id' => $officeId, 'category' => 'cost', 'year' => $year, 'month' => $m, 'item_name' => $eName],
                        ['amount' => $vals[$i]]
                    );
                }
            }
        }
    }
}
