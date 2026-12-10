<?php

namespace Database\Seeders;

use App\Models\StockItem;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MoroccanStockSeeder extends Seeder
{
    /**
     * Seed un catalogue réaliste de consommables dentaires marocains dans la base du tenant actif.
     */
    public static function seedForCabinet(?int $cabinetId = null): int
    {
        $resolvedCabinetId = $cabinetId;
        if ($resolvedCabinetId === null && app()->bound('current_tenant')) {
            $resolvedCabinetId = (int) app('current_tenant')->id;
        }

        $today = Carbon::today();

        $items = [
            [
                'name' => 'Septanest 4% Adrénaliné (Boîte 50 cartouches)',
                'sku' => 'ANS-SEP-04',
                'category' => 'anesthesie',
                'quantity' => 12,
                'min_threshold' => 4,
                'unit' => 'boite',
                'unit_price' => 280.00,
                'expiry_date' => $today->copy()->addMonths(10)->toDateString(),
                'supplier_name' => 'Dental Maroc',
            ],
            [
                'name' => 'Aiguilles Dentaires Courtes 30G (Boîte 100)',
                'sku' => 'ANS-AIG-30G',
                'category' => 'anesthesie',
                'quantity' => 9,
                'min_threshold' => 3,
                'unit' => 'boite',
                'unit_price' => 85.00,
                'expiry_date' => $today->copy()->addMonths(14)->toDateString(),
                'supplier_name' => 'Dental Maroc',
            ],
            [
                'name' => 'Gants Nitrile Non Poudrés (Taille M)',
                'sku' => 'HYG-GNT-M',
                'category' => 'hygiene_sterilisation',
                'quantity' => 25,
                'min_threshold' => 8,
                'unit' => 'boite',
                'unit_price' => 65.00,
                'expiry_date' => $today->copy()->addMonths(18)->toDateString(),
                'supplier_name' => 'Sopro',
            ],
            [
                'name' => 'Gants Latex Examen (Taille S)',
                'sku' => 'HYG-GLX-S',
                'category' => 'hygiene_sterilisation',
                'quantity' => 14,
                'min_threshold' => 5,
                'unit' => 'boite',
                'unit_price' => 50.00,
                'expiry_date' => $today->copy()->addMonths(15)->toDateString(),
                'supplier_name' => 'Dental Maroc',
            ],
            [
                'name' => 'Masques Chirurgicaux 3 Plis (Boîte 50)',
                'sku' => 'HYG-MSK-50',
                'category' => 'hygiene_sterilisation',
                'quantity' => 18,
                'min_threshold' => 6,
                'unit' => 'boite',
                'unit_price' => 35.00,
                'expiry_date' => $today->copy()->addMonths(24)->toDateString(),
                'supplier_name' => 'Dental Maroc',
            ],
            [
                'name' => 'Sachets de Stérilisation Auto-scellants (x200)',
                'sku' => 'HYG-STE-200',
                'category' => 'hygiene_sterilisation',
                'quantity' => 6,
                'min_threshold' => 3,
                'unit' => 'paquet',
                'unit_price' => 120.00,
                'expiry_date' => null,
                'supplier_name' => 'Promodent',
            ],
            [
                'name' => 'Composite 3M Filtek Z350 XT (Teinte A2)',
                'sku' => 'RES-3M-A2',
                'category' => 'restaurateur_composite',
                'quantity' => 3,
                'min_threshold' => 4,
                'unit' => 'seringue',
                'unit_price' => 420.00,
                'expiry_date' => $today->copy()->addMonths(8)->toDateString(),
                'supplier_name' => '3M Dental Maroc',
            ],
            [
                'name' => 'Hypochlorite de Sodium 2,5% (Flacon 1L)',
                'sku' => 'END-NAOCL-1L',
                'category' => 'endodontie',
                'quantity' => 7,
                'min_threshold' => 3,
                'unit' => 'flacon',
                'unit_price' => 55.00,
                'expiry_date' => $today->copy()->addDays(20)->toDateString(),
                'supplier_name' => 'Sopro',
            ],
            [
                'name' => 'Limes Endodontiques K-Files 25mm (Assortiment)',
                'sku' => 'END-KF-25',
                'category' => 'endodontie',
                'quantity' => 10,
                'min_threshold' => 4,
                'unit' => 'boite',
                'unit_price' => 95.00,
                'expiry_date' => null,
                'supplier_name' => 'Dentsply Maroc',
            ],
            [
                'name' => 'Fils de Suture Résorbables 4/0',
                'sku' => 'CHR-SUT-40',
                'category' => 'chirurgie_implant',
                'quantity' => 5,
                'min_threshold' => 2,
                'unit' => 'boite',
                'unit_price' => 340.00,
                'expiry_date' => $today->copy()->addMonths(12)->toDateString(),
                'supplier_name' => 'Implantis Maroc',
            ],
        ];

        $createdCount = 0;

        foreach ($items as $item) {
            $record = StockItem::withoutGlobalScopes()->firstOrCreate(
                [
                    'cabinet_id' => $resolvedCabinetId,
                    'name' => $item['name'],
                ],
                array_merge($item, ['cabinet_id' => $resolvedCabinetId])
            );

            if ($record->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    public function run(): void
    {
        self::seedForCabinet();
    }
}
