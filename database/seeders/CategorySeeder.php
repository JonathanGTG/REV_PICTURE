<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categoryTree = [
            'Kamera' => [
                'Kamera Sony',
                'Kamera Canon',
                'Kamera Nikon',
                'Kamera Fujifilm',
                'Kamera Lumix',
                'Camcorder',
                'Action Cam',
            ],
            'Lensa' => [
                'Lensa Sony',
                'Lensa APS-C Sony',
                'Lensa Canon',
                'Lensa Nikon',
                'Lensa Fujifilm',
                'Lensa Lumix',
            ],
            'Stabilizer & Grip' => [
                'Gimbal & Ronin',
                'Rig, Slider & Arm Support',
                'Follow Focus & Accs Grip',
            ],
            'Lighting & Studio' => [
                'Continuous LED High Power',
                'Tube & Pocket RGB LED',
                'Background & Stand Support',
            ],
            'Audio & Communication' => [
                'Shotgun & Wireless Mic',
                'Intercom & Headset System',
                'Sound Speaker Aktif',
            ],
            'Broadcast & Streaming' => [
                'Video Switcher & Hub',
                'Wireless Video Transmitter',
                'Capture Card & Converter',
                'Studio PC & Monitor',
                'Broadcast & PTZ Camera',
            ],
            'Utilitas & Transportasi' => [
                'Genset Daya Tinggi',
                'Kabel & Distribusi Daya',
                'Internet Satelit',
                'Mobil Box Logistik',
            ],
            'Aksesoris & Daya' => [
                'Baterai & Charger',
                'Media Penyimpanan (Memory)',
                'Adapter & Converter',
            ],
            'Paket Multimedia & Bundle' => [],
        ];

        $order = 1;
        foreach ($categoryTree as $parentName => $children) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($parentName)],
                [
                    'name' => $parentName,
                    'parent_id' => null,
                    'sort_order' => $order++,
                ]
            );

            $childOrder = 1;
            foreach ($children as $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->id,
                        'sort_order' => $childOrder++,
                    ]
                );
            }
        }
    }
}
