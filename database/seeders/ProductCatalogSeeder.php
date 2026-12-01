<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PackageItem;
use App\Models\Product;
use App\Models\ProductInclusion;
use App\Models\ProductRate;
use App\Models\ProductUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductCatalogSeeder extends Seeder
{
    private function resolveThumbnailUrl(string $category, string $brand, string $name): string
    {
        $n = strtolower($name);
        $b = strtolower($brand);
        $c = strtolower($category);

        // 1. Kamera per merek & tipe spesifik
        if ($c === 'kamera sony') {
            if (str_contains($n, 'fx6') || str_contains($n, 'fs7')) {
                return 'https://images.unsplash.com/photo-1779896412253-b5c31454aed9';
            }
            if (str_contains($n, 'fx3')) {
                return 'https://images.unsplash.com/photo-1612548403247-aa2873e9422d';
            }
            if (str_contains($n, 'a6400') || str_contains($n, 'a6300')) {
                return 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32';
            }

            return 'https://images.unsplash.com/photo-1761062176618-b7659da625fc';
        }

        if ($c === 'kamera canon') {
            if (str_contains($n, 'eos r')) {
                return 'https://images.unsplash.com/photo-1500634245200-e5245c7574ef';
            }
            if (str_contains($n, '7d')) {
                return 'https://images.unsplash.com/photo-1502920917128-1aa500764cbd';
            }

            return 'https://images.unsplash.com/photo-1495707902641-75cac588d2e9';
        }

        if ($c === 'kamera nikon') {
            return str_contains($n, 'z6')
                ? 'https://images.unsplash.com/photo-1614108830714-74f0e4c8cd7e'
                : 'https://images.unsplash.com/photo-1763089040164-7b6a26ff98da';
        }

        if ($c === 'kamera fujifilm') {
            return str_contains($n, 'x-h2s')
                ? 'https://images.unsplash.com/photo-1536632087471-3cf3f2986328'
                : 'https://images.unsplash.com/photo-1454179659346-524fcc7bd5e7';
        }

        if ($c === 'kamera lumix') {
            return 'https://images.unsplash.com/photo-1632384102888-13c1a48c801d';
        }

        if ($c === 'camcorder') {
            return (str_contains($n, 'pxw') || str_contains($n, 'nx5r'))
                ? 'https://images.unsplash.com/photo-1619099619226-f96e319e3732'
                : 'https://images.unsplash.com/photo-1612548403247-aa2873e9422d';
        }

        if ($c === 'action cam') {
            if (str_contains($n, 'pocket')) {
                return 'https://images.unsplash.com/photo-1503071866712-4af2112f609b';
            }
            if (str_contains($n, 'insta360 x') || str_contains($n, 'max')) {
                return 'https://images.unsplash.com/photo-1612638466977-b5a8f0f34aa1';
            }
            if (str_contains($n, 'luna') || str_contains($n, 'pro 5')) {
                return 'https://images.unsplash.com/photo-1689435505430-b4fda78d10ff';
            }

            return str_contains($n, 'hero 13') || str_contains($n, 'hero 10')
                ? 'https://images.unsplash.com/photo-1577486092192-59ded63a8dbd'
                : 'https://images.unsplash.com/photo-1562878671-b3efe27953b9';
        }

        // 2. Seluruh Kategori Lensa
        if (str_starts_with($c, 'lensa')) {
            if (
                str_contains($n, '70-200') ||
                str_contains($n, '200-600') ||
                str_contains($n, '400-800') ||
                str_contains($n, '150-600') ||
                str_contains($n, '70-300')
            ) {
                return ($b === 'sigma')
                    ? 'https://images.unsplash.com/photo-1617005082133-548c4dd27f35'
                    : 'https://images.unsplash.com/photo-1555006912-7e6b8709412c';
            }

            if ($b === 'sigma' || $b === 'tamron') {
                return 'https://images.unsplash.com/photo-1617005082133-548c4dd27f35';
            }

            if ($b === 'canon') {
                return 'https://images.unsplash.com/photo-1512790182412-b19e6d62bc39';
            }

            if (str_contains($n, '-')) {
                return 'https://images.unsplash.com/photo-1758109683112-de123797b54a';
            }

            return 'https://images.unsplash.com/photo-1582996582165-a0fa38015e45';
        }

        // 3. Stabilizer, Lighting, Audio, Broadcast, Utilitas, Aksesoris
        return match ($category) {
            'Baterai & Charger' => 'https://images.unsplash.com/photo-1772289447269-000078170963',
            'Media Penyimpanan (Memory)' => str_contains($n, 'microsd')
                ? 'https://images.unsplash.com/photo-1779896411979-35844de55d13'
                : 'https://images.unsplash.com/photo-1779896412317-5768a1911afb',
            'Gimbal & Ronin' => str_contains($n, 'rs 4')
                ? 'https://images.unsplash.com/photo-1776658901346-5e39a5932ad4'
                : 'https://images.unsplash.com/photo-1611239579666-3c58b449bdc6',
            'Rig, Slider & Arm Support' => 'https://images.unsplash.com/photo-1776294435314-53c9dcdedf6a',
            'Continuous LED High Power' => 'https://images.unsplash.com/photo-1471341971476-ae15ff5dd4ea',
            'Tube & Pocket RGB LED' => 'https://images.unsplash.com/photo-1492201525730-cfe83d133645',
            'Shotgun & Wireless Mic' => str_contains($n, 'shotgun')
                ? 'https://images.unsplash.com/photo-1580493783887-8c874c534e93'
                : 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc',
            'Sound Speaker Aktif' => 'https://images.unsplash.com/photo-1545454675-3531b543be5d',
            'Intercom & Headset System' => 'https://images.unsplash.com/photo-1673669231301-09baa4d7761b',
            'Broadcast & PTZ Camera' => 'https://images.unsplash.com/photo-1619099619226-f96e319e3732',
            'Video Switcher & Hub', 'Adapter & Converter', 'Kabel & Distribusi Daya' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04',
            'Studio PC & Monitor' => 'https://images.unsplash.com/photo-1547082299-de196ea013d6',
            'Internet Satelit' => 'https://images.unsplash.com/photo-1756573346001-6c3ab30e837b',
            'Genset Daya Tinggi' => 'https://images.unsplash.com/photo-1780445392484-38a4852a1fd8',
            'Mobil Box Logistik' => 'https://images.unsplash.com/photo-1742858492775-8f58f645aa12',
            default => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32',
        };
    }

    private function cameraItem(
        string $category,
        string $brand,
        string $name,
        string $prefix,
        int $price8h,
        int $price1d,
        int $stock,
        array $specs,
        array $inclusions,
        string $aliases = '',
        bool $isWaterProhibited = false
    ): array {
        return [
            'category' => $category,
            'brand' => $brand,
            'name' => $name,
            'prefix' => $prefix,
            'description' => 'Peralatan resmi profesional REV PICTURE Medan.'.($aliases ? " Kata kunci: {$aliases}." : ''),
            'specs' => $specs,
            'rates' => ['8_hours' => $price8h, '1_day' => $price1d],
            'inclusions' => $inclusions,
            'is_water_prohibited' => $isWaterProhibited,
            'stock' => $stock,
        ];
    }

    private function lensItem(
        string $category,
        string $brand,
        string $name,
        string $prefix,
        int $price8h,
        int $price1d,
        int $stock,
        string $mount,
        string $aperture,
        string $aliases = ''
    ): array {
        return [
            'category' => $category,
            'brand' => $brand,
            'name' => $name,
            'prefix' => $prefix,
            'description' => 'Lensa profesional resmi REV PICTURE Medan.'.($aliases ? " Kata kunci: {$aliases}." : ''),
            'specs' => [
                'mount' => $mount,
                'aperture' => $aperture,
            ],
            'rates' => ['8_hours' => $price8h, '1_day' => $price1d],
            'inclusions' => [
                ['item' => 'Front & Rear Lens Cap', 'qty' => 1],
                ['item' => 'Lens Hood', 'qty' => 1],
                ['item' => 'Tas / Pouch Lensa', 'qty' => 1],
            ],
            'stock' => $stock,
        ];
    }

    public function run(): void
    {
        $categories = Category::pluck('id', 'name');

        $incSonyFw50 = [
            ['item' => 'Battery Sony NP-FW50', 'qty' => 2, 'standalone_slug' => 'sony-battery-np-fw50'],
            ['item' => 'Dual Fast Charger Kit', 'qty' => 1, 'standalone_slug' => 'dual-fast-charger-kit'],
            ['item' => 'Tas Kamera', 'qty' => 1],
        ];
        $incSonyFz100 = [
            ['item' => 'Battery Sony NP-FZ100', 'qty' => 2, 'standalone_slug' => 'sony-battery-np-fz100'],
            ['item' => 'Dual Fast Charger Kit', 'qty' => 1, 'standalone_slug' => 'dual-fast-charger-kit'],
            ['item' => 'Tas Kamera', 'qty' => 1],
        ];
        $incSonyCine = [
            ['item' => 'Battery Cinema Pack', 'qty' => 2],
            ['item' => 'Charger Unit', 'qty' => 1],
            ['item' => 'Tripod & Tas Hardcase', 'qty' => 1],
        ];
        $incCanonLpe6 = [
            ['item' => 'Battery Canon LP-E6N', 'qty' => 2, 'standalone_slug' => 'canon-battery-lp-e6n'],
            ['item' => 'Dual Fast Charger Kit', 'qty' => 1, 'standalone_slug' => 'dual-fast-charger-kit'],
            ['item' => 'Tas Kamera', 'qty' => 1],
        ];
        $incStandardCam = [
            ['item' => 'Battery Kamera', 'qty' => 2],
            ['item' => 'Dual Fast Charger Kit', 'qty' => 1, 'standalone_slug' => 'dual-fast-charger-kit'],
            ['item' => 'Tas Kamera', 'qty' => 1],
        ];
        $incCamcorder = [
            ['item' => 'Battery NP-F970 / InfoLithium', 'qty' => 2],
            ['item' => 'Charger Kit', 'qty' => 1],
            ['item' => 'Tas Camcorder', 'qty' => 1],
        ];
        $incActionCam = [
            ['item' => 'Battery Action Cam', 'qty' => 2],
            ['item' => 'SanDisk Extreme Pro MicroSD 128GB', 'qty' => 1, 'standalone_slug' => 'sandisk-extreme-pro-microsd-128gb'],
            ['item' => 'Charger Kit', 'qty' => 1],
            ['item' => 'Tas / Case', 'qty' => 1],
        ];
        $incGoProEnduro = [
            ['item' => 'GoPro Enduro Battery', 'qty' => 2, 'standalone_slug' => 'gopro-enduro-battery'],
            ['item' => 'SanDisk Extreme Pro MicroSD 128GB', 'qty' => 1, 'standalone_slug' => 'sandisk-extreme-pro-microsd-128gb'],
            ['item' => 'Dual Fast Charger Kit', 'qty' => 1, 'standalone_slug' => 'dual-fast-charger-kit'],
            ['item' => 'Case & Tas', 'qty' => 1],
        ];
        $incPocket = [
            ['item' => 'Kabel Cas Type-C', 'qty' => 1],
            ['item' => 'Mini Tripod & Handle', 'qty' => 1],
            ['item' => 'Tas / Hard Case', 'qty' => 1],
        ];

        $catalog = [
            // ==================== AKSESORIS, GRIP, LIGHTING, AUDIO, BROADCAST & UTILITAS ====================
            [
                'category' => 'Baterai & Charger',
                'brand' => 'Sony',
                'name' => 'Sony Battery NP-FW50',
                'prefix' => 'BAT-FW50',
                'specs' => ['type' => 'Lithium-Ion NP-FW50', 'capacity' => '1020 mAh', 'compatible' => 'Sony A6300, A6400, A7 II, A7S II'],
                'rates' => ['8_hours' => 15000, '1_day' => 25000],
                'inclusions' => [['item' => 'Pouch Baterai', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Baterai & Charger',
                'brand' => 'Sony',
                'name' => 'Sony Battery NP-FZ100',
                'prefix' => 'BAT-FZ100',
                'specs' => ['type' => 'Lithium-Ion NP-FZ100', 'capacity' => '2280 mAh High Capacity', 'compatible' => 'Sony FX3, A7 III, A7 IV'],
                'rates' => ['8_hours' => 25000, '1_day' => 35000],
                'inclusions' => [['item' => 'Pouch Baterai', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Baterai & Charger',
                'brand' => 'Canon',
                'name' => 'Canon Battery LP-E6N',
                'prefix' => 'BAT-LPE6',
                'specs' => ['type' => 'Lithium-Ion LP-E6N', 'capacity' => '1865 mAh', 'compatible' => 'Canon EOS R, 6D, 6D Mark II, 7D'],
                'rates' => ['8_hours' => 20000, '1_day' => 30000],
                'inclusions' => [['item' => 'Pouch Baterai', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Baterai & Charger',
                'brand' => 'GoPro',
                'name' => 'GoPro Enduro Battery',
                'prefix' => 'BAT-GOPRO',
                'specs' => ['type' => 'Enduro High Performance 1720mAh', 'compatible' => 'GoPro Hero 9, 10, 11, 12, 13'],
                'rates' => ['8_hours' => 15000, '1_day' => 25000],
                'inclusions' => [['item' => 'Case Mika Baterai', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Baterai & Charger',
                'brand' => 'SmallRig',
                'name' => 'V-Mount Battery 99Wh Mini',
                'prefix' => 'BAT-VMOUNT',
                'specs' => ['capacity' => '99Wh 6700mAh', 'ports' => 'D-Tap, USB-C 65W PD, USB-A, DC Out', 'purpose' => 'Rig Cinema & Lampu LED'],
                'rates' => ['8_hours' => 50000, '1_day' => 75000],
                'inclusions' => [['item' => 'Kabel D-Tap to DC', 'qty' => 1], ['item' => 'Pouch Tas', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Baterai & Charger',
                'brand' => 'KingMa',
                'name' => 'Dual Fast Charger Kit',
                'prefix' => 'CHG-DUAL',
                'specs' => ['type' => 'Dual Slot Simultaneous Charger', 'screen' => 'LCD Power Display', 'input' => 'USB-C PD'],
                'rates' => ['8_hours' => 15000, '1_day' => 25000],
                'inclusions' => [['item' => 'Kabel USB-C', 'qty' => 1], ['item' => 'Pouch', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Media Penyimpanan (Memory)',
                'brand' => 'SanDisk',
                'name' => 'SanDisk Extreme Pro SD Card 128GB',
                'prefix' => 'MEM-SD128',
                'specs' => ['speed' => 'Up to 200 MB/s Read', 'speed_class' => 'UHS-I, V30, U3 4K Ready'],
                'rates' => ['8_hours' => 20000, '1_day' => 35000],
                'inclusions' => [['item' => 'Case Mika SD', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Media Penyimpanan (Memory)',
                'brand' => 'SanDisk',
                'name' => 'SanDisk Extreme Pro MicroSD 128GB',
                'prefix' => 'MEM-MSD128',
                'specs' => ['speed' => 'Up to 200 MB/s Read A2', 'type' => 'MicroSDXC for Action Cam / Drone'],
                'rates' => ['8_hours' => 15000, '1_day' => 25000],
                'inclusions' => [['item' => 'SD Card Adapter', 'qty' => 1], ['item' => 'Case Mika', 'qty' => 1]],
                'stock' => 4,
            ],
            [
                'category' => 'Gimbal & Ronin',
                'brand' => 'DJI',
                'name' => 'DJI Ronin RS 3 Gimbal Stabilizer',
                'prefix' => 'GIMBAL-RS3',
                'specs' => ['payload' => '3.0 Kg', 'screen' => '1.8 Inch OLED Touchscreen', 'axis' => 'Automated Axis Locks'],
                'rates' => ['8_hours' => 250000, '1_day' => 300000],
                'inclusions' => [['item' => 'Briefcase Handle', 'qty' => 1], ['item' => 'Quick Release Plate', 'qty' => 1], ['item' => 'Tas Box Busa', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Gimbal & Ronin',
                'brand' => 'DJI',
                'name' => 'DJI Ronin RS 4 Pro Combo',
                'prefix' => 'GIMBAL-RS4PRO',
                'specs' => ['payload' => '4.5 Kg Carbon Fiber', 'motor' => 'High Torque Gen 4', 'battery' => 'BG30 Grip'],
                'rates' => ['8_hours' => 350000, '1_day' => 400000],
                'inclusions' => [['item' => 'Briefcase Handle', 'qty' => 1], ['item' => 'Focus Pro Motor', 'qty' => 1], ['item' => 'Quick Release Plate', 'qty' => 1], ['item' => 'Carrying Case', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Rig, Slider & Arm Support',
                'brand' => 'Tilta',
                'name' => 'Tilta Float Handheld Support System',
                'prefix' => 'RIG-TILTAFLOAT',
                'specs' => ['payload' => 'Gimbal + Camera Rig up to 10kg', 'post' => 'Carbon Fiber Support Post'],
                'rates' => ['8_hours' => 500000, '1_day' => 600000],
                'inclusions' => [['item' => 'DJI Ronin RS 3 Gimbal Stabilizer', 'qty' => 1, 'standalone_slug' => 'dji-ronin-rs-3-gimbal-stabilizer'], ['item' => 'Vest & Support Arm Tilta Float', 'qty' => 1], ['item' => 'Hard Case Box', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Rig, Slider & Arm Support',
                'brand' => 'EasyRig',
                'name' => 'EasyRig Vario 5 Support Vest',
                'prefix' => 'RIG-EASYRIG',
                'specs' => ['capacity' => '5-17 Kg Payload', 'vest' => 'Breathable Gimbal Vest'],
                'rates' => ['8_hours' => 200000, '1_day' => 275000],
                'inclusions' => [['item' => 'EasyRig Vest + Bar', 'qty' => 1], ['item' => 'Tas EasyRig Jumbo', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Continuous LED High Power',
                'brand' => 'Nanlux',
                'name' => 'Nanlux Evoke 2400B Bi-Color Spot Light',
                'prefix' => 'LIGHT-EVOKE2400',
                'specs' => ['power' => '2400W Ultra High Output', 'color_temp' => '2700K-6500K', 'mount' => 'NL Mount'],
                'rates' => ['8_hours' => 900000, '1_day' => 1100000],
                'inclusions' => [['item' => 'Power Supply Unit (Ballast)', 'qty' => 1], ['item' => 'Reflector 45 Degree', 'qty' => 1], ['item' => 'Flight Case Box Roda', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Tube & Pocket RGB LED',
                'brand' => 'Nanlite',
                'name' => 'Nanlite PavoTube II 30X (Kit 4 Unit)',
                'prefix' => 'LIGHT-PAVOTUBE4',
                'specs' => ['kit' => '4 Tube Light 120cm', 'rgb' => 'Full RGBWW Pixel Control', 'internal_battery' => 'Yes'],
                'rates' => ['8_hours' => 350000, '1_day' => 400000],
                'inclusions' => [['item' => 'PavoTube 30X', 'qty' => 4], ['item' => 'Power Adapter Multi', 'qty' => 4], ['item' => 'Soft Carrying Bag', 'qty' => 1]],
                'stock' => 3,
            ],
            [
                'category' => 'Shotgun & Wireless Mic',
                'brand' => 'Saramonic',
                'name' => 'Wireless Microphone Saramonic Dual Set',
                'prefix' => 'AUDIO-WLMIC',
                'specs' => ['channel' => '2 Transmitter + 1 Receiver', 'wireless' => '2.4 GHz 100M Range'],
                'rates' => ['8_hours' => 75000, '1_day' => 100000],
                'inclusions' => [['item' => 'Lavalier Clip-on', 'qty' => 2], ['item' => 'Kabel 3.5mm TRS', 'qty' => 1], ['item' => 'Tas Pouch', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Shotgun & Wireless Mic',
                'brand' => 'Saramonic',
                'name' => 'Saramonic Soundbird V6 Shotgun Microphone',
                'prefix' => 'AUDIO-V6MIC',
                'specs' => ['type' => 'XLR Supercardioid Condenser', 'phantom_power' => '48V'],
                'rates' => ['8_hours' => 100000, '1_day' => 150000],
                'inclusions' => [['item' => 'Shockmount', 'qty' => 1], ['item' => 'Foam Windscreen', 'qty' => 1], ['item' => 'Kabel XLR 5M', 'qty' => 1], ['item' => 'Tas Zipper', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Sound Speaker Aktif',
                'brand' => 'Huper',
                'name' => 'Speaker Aktif Huper 15 Inch',
                'prefix' => 'AUDIO-HUPER15',
                'specs' => ['power' => '500 Watt RMS', 'speaker' => '15 Inch Woofer', 'include' => 'Termasuk 2 Wireless Mic'],
                'rates' => ['8_hours' => 300000, '1_day' => 350000],
                'inclusions' => [['item' => 'Wireless Microphone Saramonic Dual Set', 'qty' => 1, 'standalone_slug' => 'wireless-microphone-saramonic-dual-set'], ['item' => 'Kabel Power Speaker & Stand Tripod', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Intercom & Headset System',
                'brand' => 'Hollyland',
                'name' => 'Hollyland Solidcom / Hollyvox 8 CH Intercom',
                'prefix' => 'AUDIO-HOLLYVOX8',
                'specs' => ['range' => '350m Full Duplex', 'headset_count' => '8 Wireless Beltpacks/Headsets'],
                'rates' => ['8_hours' => 3000000, '1_day' => 3500000],
                'inclusions' => [['item' => 'Base Station', 'qty' => 1], ['item' => 'Beltpack & Headset', 'qty' => 8], ['item' => 'Battery Kit & Charger', 'qty' => 16], ['item' => 'Hardcase Box', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Broadcast & PTZ Camera',
                'brand' => 'Feelworld',
                'name' => 'Feelworld PTZ Camera 4K (3 Cam + Controller Kit)',
                'prefix' => 'PTZ-FEELWORLD',
                'specs' => ['kit' => '3x PTZ 4K Camera + 1x Joystick Controller', 'output' => 'NDI / SDI / HDMI'],
                'rates' => ['8_hours' => 1000000, '1_day' => 1000000],
                'inclusions' => [['item' => 'Camera PTZ 4K', 'qty' => 3], ['item' => 'Joystick Controller', 'qty' => 1], ['item' => 'Power Adapter Kit', 'qty' => 4], ['item' => 'Hardcase Box', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Video Switcher & Hub',
                'brand' => 'Blackmagic',
                'name' => 'Blackmagic Switcher ATEM 10 CH + ATEM Micro Panel',
                'prefix' => 'SW-ATEM10CH',
                'specs' => ['inputs' => '10x 3G-SDI Inputs', 'controller' => 'Hardware ATEM Micro Panel'],
                'rates' => ['8_hours' => 1200000, '1_day' => 1500000],
                'inclusions' => [['item' => 'ATEM 10 CH Engine', 'qty' => 1], ['item' => 'ATEM Micro Panel', 'qty' => 1], ['item' => 'Power Supply & USB-C Cable', 'qty' => 1], ['item' => 'Flight Hardcase', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Studio PC & Monitor',
                'brand' => 'Custom Pro',
                'name' => 'PC Broadcast + Monitor MSI Curved 34 + Decklink 8K',
                'prefix' => 'PC-STREAMING8K',
                'specs' => ['cpu' => 'Intel Core i7 Ultra', 'gpu' => 'NVIDIA RTX 5070', 'ram' => '64 GB DDR5', 'capture' => 'Blackmagic DeckLink 8K Pro', 'monitor' => 'MSI Ultrawide 34 Inch Curved'],
                'rates' => ['8_hours' => 1700000, '1_day' => 2000000],
                'inclusions' => [['item' => 'CPU Rig Broadcast', 'qty' => 1], ['item' => 'Monitor 34 Inch Ultrawide', 'qty' => 1], ['item' => 'Kabel Power & DisplayPort', 'qty' => 2], ['item' => 'Flight Box Roda', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Adapter & Converter',
                'brand' => 'Blackmagic',
                'name' => 'SDI to Fiber Optic Mini Extender Kit',
                'prefix' => 'CONV-SDIFIBER',
                'specs' => ['input' => '3G/6G/12G SDI', 'optical' => 'LC Optical Fiber Single Mode', 'range' => 'Up to 20 Km'],
                'rates' => ['8_hours' => 100000, '1_day' => 150000],
                'inclusions' => [['item' => 'Transceiver Kit (TX/RX)', 'qty' => 2], ['item' => 'Power Adapter 12V', 'qty' => 2], ['item' => 'Tas Pouch', 'qty' => 1]],
                'stock' => 2,
            ],
            [
                'category' => 'Kabel & Distribusi Daya',
                'brand' => 'Optical Pro',
                'name' => 'Kabel Fiber Optik 200M (Include SDI Extender)',
                'prefix' => 'UTIL-FIBER200',
                'specs' => ['length' => '200 Meter Tactical Armored Fiber', 'reach' => 'Lossless 4K Broadcast Transmission'],
                'rates' => ['8_hours' => 700000, '1_day' => 800000],
                'inclusions' => [['item' => 'SDI to Fiber Optic Mini Extender Kit', 'qty' => 1, 'standalone_slug' => 'sdi-to-fiber-optic-mini-extender-kit'], ['item' => 'Drum Roll Kabel', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Internet Satelit',
                'brand' => 'Starlink',
                'name' => 'Starlink Internet Satellite High Speed',
                'prefix' => 'UTIL-STARLINK',
                'requires_operator' => true,
                'specs' => ['dish' => 'Standard Actuated', 'speed' => 'Up to 220 Mbps Low Latency', 'include' => 'Include Operator Lapangan'],
                'rates' => ['8_hours' => 750000, '1_day' => 750000],
                'inclusions' => [['item' => 'Antena Starlink', 'qty' => 1], ['item' => 'Router Gen 2 / Gen 3', 'qty' => 1], ['item' => 'Kabel Data 25M', 'qty' => 1], ['item' => 'Tripod Stand', 'qty' => 1]],
                'stock' => 1,
            ],
            [
                'category' => 'Genset Daya Tinggi',
                'brand' => 'Silent Pro',
                'name' => 'Genset Silent 7000 Watt',
                'prefix' => 'UTIL-GENSET7K',
                'exclusion_note' => 'Tidak termasuk Solar dan Operator',
                'specs' => ['power_rated' => '7000 Watt Max', 'fuel' => 'Solar/Diesel', 'noise' => 'Super Silent Box'],
                'rates' => ['8_hours' => 550000, '1_day' => 650000],
                'inclusions' => [['item' => 'Kunci Kontak Genset', 'qty' => 1], ['item' => 'Steker Colokan Industri', 'qty' => 2]],
                'stock' => 2,
            ],
            [
                'category' => 'Mobil Box Logistik',
                'brand' => 'Daihatsu',
                'name' => 'Mobil Box Grandmax Operasional',
                'prefix' => 'UTIL-MOBILBOX',
                'specs' => ['capacity' => 'Box Aluminium 1.5L', 'purpose' => 'Transportasi Alat Event'],
                'rates' => ['8_hours' => 300000, '1_day' => 350000],
                'inclusions' => [['item' => 'Kunci Mobil & STNK', 'qty' => 1]],
                'stock' => 2,
            ],

            // ==================== KAMERA SONY (9 Tipe — 31 Unit) ====================
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A7 Mark II', 'CAM-SNY-A7M2', 200000, 250000, 8, ['sensor' => 'Full Frame 24.3 MP', 'mount' => 'Sony E-Mount', 'stabilizer' => '5-Axis IBIS'], $incSonyFw50, 'a7ii, a72, a7 mark 2'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A7 Mark III', 'CAM-SNY-A7M3', 300000, 400000, 4, ['sensor' => 'Full Frame 24.2 MP BSI', 'mount' => 'Sony E-Mount', 'video' => '4K HDR HLG / S-Log3'], $incSonyFz100, 'a7iii, a73, a7 mark 3'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A7 Mark IV', 'CAM-SNY-A7M4', 400000, 450000, 2, ['sensor' => 'Full Frame 33 MP', 'mount' => 'Sony E-Mount', 'video' => '4K 60p 10-bit 4:2:2'], $incSonyFz100, '7iv, a7iv, a74, a7 mark 4'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony FX3 Cinema Line', 'CAM-SNY-FX3', 600000, 700000, 3, ['sensor' => 'Full Frame Cinema 4K 120p', 'mount' => 'Sony E-Mount', 'audio' => 'XLR Handle Unit'], $incSonyFz100, 'fx3, fx-3'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A6400', 'CAM-SNY-A6400', 150000, 200000, 4, ['sensor' => 'APS-C 24.2 MP', 'mount' => 'Sony E-Mount', 'focus' => 'Real-time Eye AF'], $incSonyFw50, 'a6400, alpha 6400'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A6300', 'CAM-SNY-A6300', 125000, 175000, 2, ['sensor' => 'APS-C 24.2 MP', 'mount' => 'Sony E-Mount', 'video' => '4K 30fps S-Log'], $incSonyFw50, 'a6300, 6300, 63000, alpha 6300'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony Alpha A7S Mark II', 'CAM-SNY-A7SM2', 200000, 250000, 1, ['sensor' => 'Full Frame 12.2 MP Low-Light', 'mount' => 'Sony E-Mount', 'video' => '4K Internal S-Log3'], $incSonyFw50, 'a7sii, a7s2, a7s mark 2'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony FX6 Cinema Line', 'CAM-SNY-FX6', 700000, 800000, 6, ['sensor' => 'Full Frame 4K 120p Cinema', 'nd_filter' => 'Electronic Variable ND', 'output' => '12G-SDI & HDMI'], $incSonyCine, 'fx6, fx-6'),
            $this->cameraItem('Kamera Sony', 'Sony', 'Sony PXW-FS7 Cinema Camera', 'CAM-SNY-FS7', 600000, 700000, 1, ['sensor' => 'Super 35mm 4K Exmor CMOS', 'mount' => 'Sony E-Mount', 'codec' => 'XAVC-I / XAVC-L'], $incSonyCine, 'fs7, fs-7'),

            // ==================== KAMERA CANON (5 Tipe — 12 Unit) ====================
            $this->cameraItem('Kamera Canon', 'Canon', 'Canon EOS R', 'CAM-CNN-EOSR', 300000, 350000, 6, ['sensor' => 'Full Frame 30.3 MP', 'mount' => 'Canon RF (+ Adapter EF)', 'video' => '4K C-Log'], $incCanonLpe6, 'eos r, canon r'),
            $this->cameraItem('Kamera Canon', 'Canon', 'Canon EOS RP', 'CAM-CNN-EOSRP', 250000, 300000, 1, ['sensor' => 'Full Frame 26.2 MP', 'mount' => 'Canon RF (+ Adapter EF)', 'af' => 'Dual Pixel CMOS AF'], $incStandardCam, 'eos rp, canon rp'),
            $this->cameraItem('Kamera Canon', 'Canon', 'Canon EOS 6D Mark II', 'CAM-CNN-6DM2', 250000, 300000, 3, ['sensor' => 'Full Frame 26.2 MP', 'mount' => 'Canon EF', 'af' => 'Dual Pixel CMOS AF'], $incCanonLpe6, '6d mark2, 6d mark ii, 6dii'),
            $this->cameraItem('Kamera Canon', 'Canon', 'Canon EOS 6D Mark I', 'CAM-CNN-6DM1', 200000, 250000, 1, ['sensor' => 'Full Frame 20.2 MP', 'mount' => 'Canon EF', 'connectivity' => 'Built-in Wi-Fi'], $incCanonLpe6, '6d mark1, 6d mark i, 6d'),
            $this->cameraItem('Kamera Canon', 'Canon', 'Canon EOS 7D Mark I', 'CAM-CNN-7DM1', 150000, 200000, 1, ['sensor' => 'APS-C 18 MP Dual DIGIC 4', 'mount' => 'Canon EF / EF-S', 'burst' => '8 fps Continuous'], $incCanonLpe6, '7d mark 1, 7d, eos 7d'),

            // ==================== KAMERA NIKON (2 Tipe — 2 Unit) ====================
            $this->cameraItem('Kamera Nikon', 'Nikon', 'Nikon Z6', 'CAM-NKN-Z6', 300000, 350000, 1, ['sensor' => 'Full Frame 24.5 MP BSI', 'mount' => 'Nikon Z (+ FTZ Adapter)', 'video' => '4K UHD Full-Frame'], $incStandardCam, 'nikonz6, nikon z-6'),
            $this->cameraItem('Kamera Nikon', 'Nikon', 'Nikon D750', 'CAM-NKN-D750', 250000, 300000, 1, ['sensor' => 'Full Frame FX 24.3 MP', 'mount' => 'Nikon F', 'video' => 'Full HD 60p'], $incStandardCam, 'nikon d750, d-750'),

            // ==================== KAMERA FUJIFILM (2 Tipe — 2 Unit) ====================
            $this->cameraItem('Kamera Fujifilm', 'Fujifilm', 'Fujifilm X-S10', 'CAM-FUJI-XS10', 200000, 250000, 1, ['sensor' => 'APS-C X-Trans CMOS 4 26.1 MP', 'mount' => 'Fujifilm X-Mount', 'stabilizer' => '5-Axis IBIS'], $incStandardCam, 'fuji xs10, xs-10'),
            $this->cameraItem('Kamera Fujifilm', 'Fujifilm', 'Fujifilm X-H2S', 'CAM-FUJI-XH2S', 400000, 450000, 1, ['sensor' => 'APS-C X-Trans 5 HS Stacked 26.1 MP', 'mount' => 'Fujifilm X-Mount', 'video' => '6.2K 30p / 4K 120p'], $incStandardCam, 'fuji xh2s, x-h2s'),

            // ==================== KAMERA LUMIX (1 Tipe — 1 Unit) ====================
            $this->cameraItem('Kamera Lumix', 'Lumix', 'Lumix S1', 'CAM-LMX-S1', 250000, 300000, 1, ['sensor' => 'Full Frame 24.2 MP', 'mount' => 'L-Mount (+ Converter EF)', 'video' => '4K 60p 10-bit V-Log'], $incStandardCam, 'lumix s1, lumix s-1, panasonic s1'),

            // ==================== CAMCORDER (5 Tipe — 15 Unit) ====================
            $this->cameraItem('Camcorder', 'Sony', 'Sony HXR-NX100 Camcorder', 'CAMC-NX100', 175000, 250000, 9, ['sensor' => '1.0-type Exmor R CMOS', 'zoom' => '12x Optical / 24x Clear Image Zoom', 'audio' => 'Dual XLR Input'], $incCamcorder, 'nx100, nx-100'),
            $this->cameraItem('Camcorder', 'Sony', 'Sony PXW-Z150 Camcorder', 'CAMC-PXW150', 400000, 500000, 3, ['sensor' => '1.0-type Stacked CMOS 4K', 'output' => '3G-SDI & HDMI', 'codec' => '4K XAVC Long GOP'], $incCamcorder, 'pxw 150, pxw z-150, pxw-150'),
            $this->cameraItem('Camcorder', 'Sony', 'Sony HXR-NX5R Camcorder', 'CAMC-NX5R', 350000, 400000, 1, ['sensor' => '3x 1/2.8-inch Exmor CMOS', 'zoom' => '20x Optical G Lens', 'output' => '3G-SDI & HDMI'], $incCamcorder, 'nx5r, nx-5r'),
            $this->cameraItem('Camcorder', 'Sony', 'Sony HXR-NX80 Camcorder', 'CAMC-NX80', 350000, 375000, 1, ['sensor' => '1.0-type Stacked Exmor RS 4K', 'af' => 'Fast Hybrid AF', 'audio' => 'XLR Handle'], $incCamcorder, 'nx80, nx-80'),
            $this->cameraItem('Camcorder', 'Sony', 'Sony FDR-AX700 Camcorder', 'CAMC-AX700', 250000, 300000, 1, ['sensor' => '1.0-type Stacked CMOS 4K HDR', 'zoom' => '12x Zeiss Vario-Sonnar T*', 'af' => '273-Point Phase AF'], $incCamcorder, 'ax700, ax-700'),

            // ==================== ACTION CAM (11 Tipe — 15 Unit) ====================
            $this->cameraItem('Action Cam', 'GoPro', 'GoPro Hero 10 Black', 'ACT-GP10', 250000, 275000, 1, ['video' => '5.3K 60fps / 4K 120fps', 'stabilization' => 'HyperSmooth 4.0'], $incGoProEnduro, 'gopro hero 10', true),
            $this->cameraItem('Action Cam', 'GoPro', 'GoPro Hero 9 Black', 'ACT-GP9', 200000, 250000, 2, ['video' => '5K 30fps / 4K 60fps', 'stabilization' => 'HyperSmooth 3.0'], $incGoProEnduro, 'gopro hero 9', true),
            $this->cameraItem('Action Cam', 'GoPro', 'GoPro Hero 8 Black', 'ACT-GP8', 150000, 200000, 1, ['video' => '4K 60fps / 1080p 240fps', 'stabilization' => 'HyperSmooth 2.0'], $incActionCam, 'gopro hero 8', true),
            $this->cameraItem('Action Cam', 'GoPro', 'GoPro Hero 13 Black', 'ACT-GP13', 250000, 300000, 1, ['video' => '5.3K 60fps HDR HLG', 'stabilization' => 'HyperSmooth 6.0'], $incGoProEnduro, 'gopro hero 13', true),
            $this->cameraItem('Action Cam', 'Insta360', 'Insta360 X3', 'ACT-INSTAX3', 200000, 250000, 2, ['video' => '5.7K 360 Active HDR', 'feature' => 'Invisible Selfie Stick Support'], $incActionCam, 'insta 360 x3, insta x3', true),
            $this->cameraItem('Action Cam', 'Insta360', 'Insta360 X5', 'ACT-INSTAX5', 250000, 300000, 2, ['video' => '8K 360 Panoramic Capture', 'feature' => 'FlowState Stabilization'], $incActionCam, 'insta 360 x5, insta x5', true),
            $this->cameraItem('Action Cam', 'GoPro', 'GoPro MAX 360', 'ACT-GPMAX', 150000, 200000, 1, ['video' => '5.6K 360 Spherical Video', 'stabilization' => 'Max HyperSmooth'], $incActionCam, 'gopro max', true),
            $this->cameraItem('Action Cam', 'DJI', 'DJI Osmo Pocket 3', 'ACT-POCKET3', 150000, 200000, 2, ['sensor' => '1-Inch CMOS 4K 120fps', 'gimbal' => '3-Axis Mechanical Gimbal'], $incPocket, 'dji pocket 3, osmo pocket 3', true),
            $this->cameraItem('Action Cam', 'DJI', 'DJI Osmo Pocket 4', 'ACT-POCKET4', 250000, 300000, 1, ['sensor' => '1-Inch Next-Gen CMOS 4K', 'gimbal' => '3-Axis Mechanical Gimbal'], $incPocket, 'dji pocket 4, osmo pocket 4', true),
            $this->cameraItem('Action Cam', 'Insta360', 'Insta360 Luna Ultra', 'ACT-INSTALUNA', 250000, 350000, 1, ['video' => 'Ultra 4K Low-Light Action', 'stabilization' => 'FlowState Horizon Lock'], $incActionCam, 'insta 360 luna, insta luna ultra', true),
            $this->cameraItem('Action Cam', 'Insta360', 'Insta Pro 5 Action Cam', 'ACT-INSTAPRO5', 150000, 175000, 1, ['video' => '4K 120fps High Dynamic Range', 'stabilization' => '360 HorizonSteady'], $incActionCam, 'insta pro 5, action 5 pro', true),

            // ==================== LIST LENSA SONY FULL FRAME (27 Tipe — 60 Unit) ====================
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 24-70mm F2.8 GM', 'LNS-SNY-2470GM', 225000, 275000, 4, 'Sony FE Full-Frame', 'F2.8 Constant G-Master', '24-70GM, 24-70 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 16-35mm F2.8 GM', 'LNS-SNY-1635GM', 225000, 275000, 2, 'Sony FE Full-Frame', 'F2.8 Constant G-Master', '16-35GM, 16-35 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 24mm F1.4 GM', 'LNS-SNY-24GM', 225000, 275000, 1, 'Sony FE Full-Frame', 'F1.4 Prime G-Master', '24GM, 24 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 35mm F1.4 GM', 'LNS-SNY-35GM', 225000, 275000, 1, 'Sony FE Full-Frame', 'F1.4 Prime G-Master', '35GM, 35 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 50mm F1.2 GM', 'LNS-SNY-50GM', 225000, 275000, 1, 'Sony FE Full-Frame', 'F1.2 Prime G-Master', '50GM, 50 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 85mm F1.4 GM', 'LNS-SNY-85GM', 225000, 275000, 1, 'Sony FE Full-Frame', 'F1.4 Prime G-Master', '85GM, 85 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 70-200mm F2.8 GM OSS', 'LNS-SNY-70200GM', 250000, 300000, 3, 'Sony FE Full-Frame', 'F2.8 Telephoto G-Master', '70-200GM, 70-200 gm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 70-200mm F2.8 GM OSS Mark II', 'LNS-SNY-70200GM2', 300000, 350000, 2, 'Sony FE Full-Frame', 'F2.8 Telephoto G-Master II', '70-200GM mark ii, 70-200 gm ii'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 70-200mm F4 G OSS', 'LNS-SNY-70200F4', 150000, 175000, 3, 'Sony FE Full-Frame', 'F4 Constant G OSS', '70-200 f4'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 24-70mm F2.8 DG DN Art for Sony', 'LNS-SNY-SG2470', 150000, 175000, 4, 'Sony FE Full-Frame', 'F2.8 Constant Art', '24-70 sigma'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 24-70mm F2.8 DG DN Art Mark II for Sony', 'LNS-SNY-SG2470M2', 150000, 200000, 2, 'Sony FE Full-Frame', 'F2.8 Constant Art II', '24-70 sigma mark ii'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 85mm F1.4 DG DN Art for Sony', 'LNS-SNY-SG85', 150000, 175000, 1, 'Sony FE Full-Frame', 'F1.4 Prime Art', '85 sigma sony'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 35mm F1.4 DG DN Art for Sony', 'LNS-SNY-SG35', 150000, 175000, 5, 'Sony FE Full-Frame', 'F1.4 Prime Art', '35 sigma sony'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 24mm F1.4 DG DN Art for Sony', 'LNS-SNY-SG24', 100000, 150000, 1, 'Sony FE Full-Frame', 'F1.4 Prime Art', '24 sigma sony'),
            $this->lensItem('Lensa Sony', 'Samyang', 'Samyang AF 50mm F1.4 II FE for Sony', 'LNS-SNY-SY50', 100000, 125000, 1, 'Sony FE Full-Frame', 'F1.4 Autofocus Prime', '50 samyang'),
            $this->lensItem('Lensa Sony', 'Zeiss', 'Sony Zeiss FE 24-70mm F4 ZA OSS', 'LNS-SNY-ZS2470', 100000, 150000, 1, 'Sony FE Full-Frame', 'F4 Vario-Tessar T*', '24-70 zeiss'),
            $this->lensItem('Lensa Sony', 'Zeiss', 'Sony Zeiss FE 16-35mm F4 ZA OSS', 'LNS-SNY-ZS1635', 100000, 150000, 1, 'Sony FE Full-Frame', 'F4 Vario-Tessar T*', '16-35 zeiss'),
            $this->lensItem('Lensa Sony', 'Zeiss', 'Sony Zeiss Sonnar FE 35mm F2.8 ZA', 'LNS-SNY-ZS35F28', 100000, 150000, 1, 'Sony FE Full-Frame', 'F2.8 Sonnar T*', '35 f2.8 zeiss'),
            $this->lensItem('Lensa Sony', 'Zeiss', 'Sony Zeiss Distagon FE 35mm F1.4 ZA', 'LNS-SNY-ZS35F14', 150000, 175000, 2, 'Sony FE Full-Frame', 'F1.4 Distagon T*', '35 f1.4 zeiss'),
            $this->lensItem('Lensa Sony', 'Zeiss', 'Sony Zeiss Sonnar FE 55mm F1.8 ZA', 'LNS-SNY-ZS55', 100000, 150000, 1, 'Sony FE Full-Frame', 'F1.8 Sonnar T*', '55 zeiss'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 28mm F2', 'LNS-SNY-28F2', 100000, 150000, 1, 'Sony FE Full-Frame', 'F2 Wide Prime', '28 mm, sony 28mm'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 85mm F1.8', 'LNS-SNY-85F18', 100000, 125000, 2, 'Sony FE Full-Frame', 'F1.8 Portrait Prime', '85 f1.8'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 200-600mm F5.6-6.3 G OSS', 'LNS-SNY-200600', 275000, 300000, 2, 'Sony FE Full-Frame', 'F5.6-6.3 Super Telephoto G', '200-600'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 28-70mm F3.5-5.6 OSS', 'LNS-SNY-2870', 75000, 100000, 4, 'Sony FE Full-Frame', 'F3.5-5.6 Standard Zoom', '28-70'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 50mm F1.8', 'LNS-SNY-50F18', 75000, 100000, 6, 'Sony FE Full-Frame', 'F1.8 Standard Prime', '50mm sony'),
            $this->lensItem('Lensa Sony', 'Sigma', 'Sigma 28-105mm F2.8 DG DN Art for Sony', 'LNS-SNY-SG28105', 175000, 200000, 4, 'Sony FE Full-Frame', 'F2.8 Constant Zoom Art', '28-105sigma, 28-105 sigma'),
            $this->lensItem('Lensa Sony', 'Sony', 'Sony FE 400-800mm F6.3-8 G OSS', 'LNS-SNY-400800', 350000, 400000, 1, 'Sony FE Full-Frame', 'F6.3-8 Ultra Telephoto G', '400-800sony, 400-800'),

            // ==================== LENSA APS-C SONY (6 Tipe — 10 Unit) ====================
            $this->lensItem('Lensa APS-C Sony', 'Sigma', 'Sigma 16mm F1.4 DC DN for Sony APS-C', 'LNS-APSC-SG16', 100000, 150000, 2, 'Sony E APS-C', 'F1.4 Contemporary', '16 sigma apsc'),
            $this->lensItem('Lensa APS-C Sony', 'Sigma', 'Sigma 30mm F1.4 DC DN for Sony APS-C', 'LNS-APSC-SG30', 100000, 150000, 1, 'Sony E APS-C', 'F1.4 Contemporary', '30 sigma apsc'),
            $this->lensItem('Lensa APS-C Sony', 'Sony', 'Sony E 35mm F1.8 OSS APS-C', 'LNS-APSC-35F18', 75000, 100000, 4, 'Sony E APS-C', 'F1.8 Prime OSS', '35 apsc sony'),
            $this->lensItem('Lensa APS-C Sony', 'Sony', 'Sony E 50mm F1.8 OSS APS-C', 'LNS-APSC-50F18', 75000, 100000, 1, 'Sony E APS-C', 'F1.8 Portrait OSS', '50 apsc sony'),
            $this->lensItem('Lensa APS-C Sony', 'Sony', 'Sony E 10-18mm F4 OSS APS-C', 'LNS-APSC-1018', 75000, 100000, 1, 'Sony E APS-C', 'F4 Ultra-Wide OSS', '10-18 apsc sony'),
            $this->lensItem('Lensa APS-C Sony', 'Sony', 'Sony E PZ 18-105mm F4 G OSS APS-C', 'LNS-APSC-18105', 100000, 125000, 1, 'Sony E APS-C', 'F4 Power Zoom G OSS', '18-105 apsc sony'),

            // ==================== LIST LENSA CANON (14 Tipe — 30 Unit) ====================
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 70-200mm F2.8L USM', 'LNS-CNN-70200L', 125000, 175000, 6, 'Canon EF', 'F2.8 L-Series Telephoto', '70-200 canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 70-300mm F4-5.6 IS USM', 'LNS-CNN-70300', 100000, 150000, 1, 'Canon EF', 'F4-5.6 Telephoto IS', '70-300 canon'),
            $this->lensItem('Lensa Canon', 'Sigma', 'Sigma 150-600mm F5-6.3 DG OS HSM for Canon', 'LNS-CNN-SG150600', 200000, 250000, 1, 'Canon EF', 'F5-6.3 Super Telephoto', '150-600 sigma canon'),
            $this->lensItem('Lensa Canon', 'Tamron', 'Tamron SP 24-70mm F2.8 Di VC USD for Canon', 'LNS-CNN-TM2470', 100000, 150000, 2, 'Canon EF', 'F2.8 Constant VC', '24-70 tamron canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 24-70mm F2.8L USM', 'LNS-CNN-2470L', 100000, 150000, 2, 'Canon EF', 'F2.8 L-Series Zoom', '24-70 L canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 16-35mm F2.8L USM', 'LNS-CNN-1635L', 100000, 150000, 1, 'Canon EF', 'F2.8 L-Series Ultra-Wide', '16-35 L canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 17-40mm F4L USM', 'LNS-CNN-1740L', 100000, 150000, 2, 'Canon EF', 'F4 L-Series Wide Zoom', '17-40 L canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 100mm F2.8L Macro IS USM', 'LNS-CNN-100MAC', 100000, 150000, 1, 'Canon EF', 'F2.8 L-Series Macro 1:1', '100 macro canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 85mm F1.2L USM', 'LNS-CNN-85L', 200000, 250000, 1, 'Canon EF', 'F1.2 L-Series Portrait', '85 L canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 50mm F1.2L USM', 'LNS-CNN-50L', 150000, 175000, 1, 'Canon EF', 'F1.2 L-Series Prime', '50 L canon'),
            $this->lensItem('Lensa Canon', 'Canon', 'Canon EF 35mm F1.4L USM', 'LNS-CNN-35L', 150000, 175000, 1, 'Canon EF', 'F1.4 L-Series Wide Prime', '35 L canon'),
            $this->lensItem('Lensa Canon', 'Sigma', 'Sigma 35mm F1.4 DG HSM Art for Canon', 'LNS-CNN-SG35', 100000, 150000, 7, 'Canon EF', 'F1.4 Prime Art', '35 sigma canon'),
            $this->lensItem('Lensa Canon', 'Sigma', 'Sigma 50mm F1.4 DG HSM Art for Canon', 'LNS-CNN-SG50', 150000, 175000, 2, 'Canon EF', 'F1.4 Prime Art', '50 sigma canon'),
            $this->lensItem('Lensa Canon', 'Sigma', 'Sigma 85mm F1.4 DG HSM Art for Canon', 'LNS-CNN-SG85', 150000, 175000, 2, 'Canon EF', 'F1.4 Prime Art', '85 sigma canon'),

            // ==================== LIST LENSA NIKON (6 Tipe — 7 Unit) ====================
            $this->lensItem('Lensa Nikon', 'Sigma', 'Sigma 35mm F1.4 DG HSM Art for Nikon', 'LNS-NKN-SG35', 100000, 150000, 2, 'Nikon F', 'F1.4 Prime Art', '35 sigma nikon'),
            $this->lensItem('Lensa Nikon', 'Sigma', 'Sigma 50mm F1.4 DG HSM Art for Nikon', 'LNS-NKN-SG50', 100000, 150000, 1, 'Nikon F', 'F1.4 Prime Art', '50 sigma nikon'),
            $this->lensItem('Lensa Nikon', 'Sigma', 'Sigma 85mm F1.4 DG HSM Art for Nikon', 'LNS-NKN-SG85', 150000, 175000, 1, 'Nikon F', 'F1.4 Prime Art', '85 sigma nikon'),
            $this->lensItem('Lensa Nikon', 'Nikon', 'Nikon AF-S 24-70mm F2.8G ED VR', 'LNS-NKN-2470', 150000, 200000, 1, 'Nikon F', 'F2.8 Constant VR', '24-70 nikon'),
            $this->lensItem('Lensa Nikon', 'Nikon', 'Nikon AF-S 70-200mm F2.8G ED VR II', 'LNS-NKN-70200', 150000, 200000, 1, 'Nikon F', 'F2.8 Telephoto VR II', '70-200 nikon'),
            $this->lensItem('Lensa Nikon', 'Nikon', 'Nikon AF-S 24-120mm F4G ED VR', 'LNS-NKN-24120', 100000, 125000, 1, 'Nikon F', 'F4 Constant VR', '24-120 nikon'),

            // ==================== LIST LENSA FUJIFILM (8 Tipe — 9 Unit) ====================
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 10-24mm F4 R OIS', 'LNS-FUJI-1024', 125000, 150000, 1, 'Fujifilm X-Mount', 'F4 Ultra-Wide OIS', '10-24 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 16-55mm F2.8 R LM WR', 'LNS-FUJI-1655', 125000, 150000, 1, 'Fujifilm X-Mount', 'F2.8 Red Badge Zoom', '16-55 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 50-140mm F2.8 R LM OIS WR', 'LNS-FUJI-50140', 150000, 200000, 1, 'Fujifilm X-Mount', 'F2.8 Telephoto OIS', '50-140 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 23mm F1.4 R', 'LNS-FUJI-23F14', 125000, 150000, 1, 'Fujifilm X-Mount', 'F1.4 Prime', '23 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 35mm F1.4 R', 'LNS-FUJI-35F14', 125000, 150000, 1, 'Fujifilm X-Mount', 'F1.4 Standard Prime', '35 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Fujifilm', 'Fujinon XF 56mm F1.2 R', 'LNS-FUJI-56F12', 125000, 150000, 2, 'Fujifilm X-Mount', 'F1.2 Portrait Prime', '56 fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Sigma', 'Sigma 16mm F1.4 DC DN for Fujifilm', 'LNS-FUJI-SG16', 100000, 125000, 1, 'Fujifilm X-Mount', 'F1.4 Contemporary', '16 sigma fujifilm'),
            $this->lensItem('Lensa Fujifilm', 'Sigma', 'Sigma 56mm F1.4 DC DN for Fujifilm', 'LNS-FUJI-SG56', 100000, 125000, 1, 'Fujifilm X-Mount', 'F1.4 Contemporary', '56 sigma fujifilm'),

            // ==================== LIST LENSA LUMIX (5 Tipe — 6 Unit) ====================
            $this->lensItem('Lensa Lumix', 'Sigma', 'Sigma 35mm F1.4 DG DN Art for Lumix', 'LNS-LMX-SG35', 150000, 175000, 1, 'Leica/Lumix L-Mount', 'F1.4 Prime Art', '35sigma lumix'),
            $this->lensItem('Lensa Lumix', 'Sigma', 'Sigma 50mm F1.2 DG DN Art for Lumix', 'LNS-LMX-SG50', 150000, 175000, 1, 'Leica/Lumix L-Mount', 'F1.2 Prime Art', '50sigma lumix'),
            $this->lensItem('Lensa Lumix', 'Sigma', 'Sigma 24-70mm F2.8 DG DN Art for Lumix', 'LNS-LMX-SG2470', 150000, 200000, 1, 'Leica/Lumix L-Mount', 'F2.8 Constant Art', '24-70sigma lumix'),
            $this->lensItem('Lensa Lumix', 'Sigma', 'Sigma 28-105mm F2.8 DG DN Art for Lumix', 'LNS-LMX-SG28105', 175000, 200000, 2, 'Leica/Lumix L-Mount', 'F2.8 Constant Zoom Art', '28-105sigma, 28-108sigma lumix'),
            $this->lensItem('Lensa Lumix', 'Sigma', 'Sigma 70-200mm F2.8 DG DN OS Sports for Lumix', 'LNS-LMX-SG70200', 250000, 275000, 1, 'Leica/Lumix L-Mount', 'F2.8 Telephoto Sports', '70-200 sigma lumix'),
        ];

        // Pass 1: Create / update all standalone products, rates, and physical units
        foreach ($catalog as $item) {
            $catId = $categories[$item['category']] ?? null;
            if (! $catId) {
                continue;
            }

            $product = Product::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'category_id' => $catId,
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'description' => $item['description'] ?? 'Peralatan resmi profesional REV PICTURE Medan.',
                    'thumbnail_path' => $this->resolveThumbnailUrl($item['category'], $item['brand'], $item['name']),
                    'specifications' => $item['specs'],
                    'is_package' => false,
                    'is_water_prohibited' => $item['is_water_prohibited'] ?? false,
                    'requires_operator' => $item['requires_operator'] ?? false,
                    'exclusion_note' => $item['exclusion_note'] ?? null,
                    'is_active' => true,
                ]
            );

            foreach ($item['rates'] as $rateCode => $price) {
                ProductRate::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'rate_code' => $rateCode,
                    ],
                    [
                        'rate_label' => $rateCode === '8_hours' ? 'Sewa 8 Jam' : ($rateCode === '7_days' ? 'Sewa 7 Hari' : 'Sewa 1 Hari'),
                        'duration_hours' => $rateCode === '8_hours' ? 8 : ($rateCode === '7_days' ? 168 : 24),
                        'price' => $price,
                        'is_active' => true,
                    ]
                );
            }

            $expectedCodes = [];
            for ($i = 1; $i <= ($item['stock'] ?? 1); $i++) {
                $code = sprintf('%s-%02d', $item['prefix'], $i);
                $expectedCodes[] = $code;

                ProductUnit::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'unit_code' => $code,
                    ],
                    [
                        'serial_number' => ProductUnit::where('product_id', $product->id)->where('unit_code', $code)->value('serial_number')
                            ?? ('SN-'.strtoupper(Str::random(8))),
                        'condition_status' => 'available',
                        'default_buffer_minutes' => 60,
                        'acquired_at' => now()->subMonths(2),
                        'notes' => 'Unit resmi siap pakai.',
                    ]
                );
            }

            ProductUnit::where('product_id', $product->id)
                ->whereNotIn('unit_code', $expectedCodes)
                ->delete();
        }

        // Pass 2: Clean and Re-create Inclusions with JOIN to standalone products
        ProductInclusion::query()->delete();

        foreach ($catalog as $item) {
            $product = Product::where('slug', Str::slug($item['name']))->first();
            if (! $product) {
                continue;
            }

            foreach ($item['inclusions'] as $inc) {
                $includedProductId = null;
                if (! empty($inc['standalone_slug'])) {
                    $standaloneProduct = Product::where('slug', $inc['standalone_slug'])->first();
                    $includedProductId = $standaloneProduct?->id;
                }

                ProductInclusion::create([
                    'product_id' => $product->id,
                    'item_name' => $inc['item'],
                    'quantity' => $inc['qty'],
                    'included_product_id' => $includedProductId,
                ]);
            }
        }

        // Pass 3: Re-link Paket Bundling components to the updated catalog
        $packageComponentsMap = [
            'paket-live-streaming-multi-cam-basic' => [
                ['slug' => 'sony-alpha-a6400', 'qty' => 2],
                ['slug' => 'blackmagic-switcher-atem-10-ch-atem-micro-panel', 'qty' => 1],
                ['slug' => 'wireless-microphone-saramonic-dual-set', 'qty' => 1],
            ],
            'paket-podcast-studio-pro-2-host' => [
                ['slug' => 'sony-alpha-a6300', 'qty' => 2],
                ['slug' => 'nanlite-pavotube-ii-30x-kit-4-unit', 'qty' => 1],
                ['slug' => 'wireless-microphone-saramonic-dual-set', 'qty' => 1],
            ],
            'paket-multimedia-broadcast-event-akbar' => [
                ['slug' => 'feelworld-ptz-camera-4k-3-cam-controller-kit', 'qty' => 1],
                ['slug' => 'pc-broadcast-monitor-msi-curved-34-decklink-8k', 'qty' => 1],
                ['slug' => 'starlink-internet-satellite-high-speed', 'qty' => 1],
                ['slug' => 'genset-silent-7000-watt', 'qty' => 1],
                ['slug' => 'hollyland-solidcom-hollyvox-8-ch-intercom', 'qty' => 1],
                ['slug' => 'speaker-aktif-huper-15-inch', 'qty' => 2],
            ],
            'paket-liputan-wedding-sinematik-2-cam' => [
                ['slug' => 'sony-fx3-cinema-line', 'qty' => 1],
                ['slug' => 'canon-eos-r', 'qty' => 1],
                ['slug' => 'dji-ronin-rs-4-pro-combo', 'qty' => 1],
                ['slug' => 'wireless-microphone-saramonic-dual-set', 'qty' => 1],
            ],
            'paket-fx-6-lens-dzo-film-set' => [
                ['slug' => 'sony-fx6-cinema-line', 'qty' => 1],
                ['slug' => 'v-mount-battery-99wh-mini', 'qty' => 2],
                ['slug' => 'sandisk-extreme-pro-sd-card-128gb', 'qty' => 2],
            ],
            'paket-fx-3-lens-g-master-set' => [
                ['slug' => 'sony-fx3-cinema-line', 'qty' => 1],
                ['slug' => 'sony-fe-24mm-f14-gm', 'qty' => 1],
                ['slug' => 'sony-fe-35mm-f14-gm', 'qty' => 1],
                ['slug' => 'sony-fe-50mm-f12-gm', 'qty' => 1],
                ['slug' => 'sony-fe-85mm-f14-gm', 'qty' => 1],
                ['slug' => 'sony-battery-np-fz100', 'qty' => 2],
                ['slug' => 'v-mount-battery-99wh-mini', 'qty' => 2],
            ],
            'paket-grip-setengah-ton-mobil-box' => [
                ['slug' => 'mobil-box-grandmax-operasional', 'qty' => 1],
            ],
            'paket-grip-1-ton-full-truck' => [
                ['slug' => 'mobil-box-grandmax-operasional', 'qty' => 1],
            ],
            'paket-lighting-iklan-crew-4-orang-car-van' => [
                ['slug' => 'nanlux-evoke-2400b-bi-color-spot-light', 'qty' => 1],
                ['slug' => 'nanlite-pavotube-ii-30x-kit-4-unit', 'qty' => 1],
                ['slug' => 'genset-silent-7000-watt', 'qty' => 1],
                ['slug' => 'mobil-box-grandmax-operasional', 'qty' => 1],
            ],
            'paket-lighting-interview-crew-4-orang-car-van' => [
                ['slug' => 'nanlite-pavotube-ii-30x-kit-4-unit', 'qty' => 1],
                ['slug' => 'mobil-box-grandmax-operasional', 'qty' => 1],
            ],
        ];

        $packageThumbnailsMap = [
            'paket-live-streaming-multi-cam-basic' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04',
            'paket-podcast-studio-pro-2-host' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc',
            'paket-multimedia-broadcast-event-akbar' => 'https://images.unsplash.com/photo-1619099619226-f96e319e3732',
            'paket-liputan-wedding-sinematik-2-cam' => 'https://images.unsplash.com/photo-1776658901346-5e39a5932ad4',
            'paket-fx-6-lens-dzo-film-set' => 'https://images.unsplash.com/photo-1779896412253-b5c31454aed9',
            'paket-fx-3-lens-g-master-set' => 'https://images.unsplash.com/photo-1612548403247-aa2873e9422d',
            'paket-grip-setengah-ton-mobil-box' => 'https://images.unsplash.com/photo-1742858492775-8f58f645aa12',
            'paket-grip-1-ton-full-truck' => 'https://images.unsplash.com/photo-1742858492775-8f58f645aa12',
            'paket-lighting-iklan-crew-4-orang-car-van' => 'https://images.unsplash.com/photo-1471341971476-ae15ff5dd4ea',
            'paket-lighting-interview-crew-4-orang-car-van' => 'https://images.unsplash.com/photo-1768818928341-3b31b8965c6d',
        ];

        foreach ($packageComponentsMap as $pkgSlug => $components) {
            $pkg = Product::where('slug', $pkgSlug)->where('is_package', true)->first();
            if (! $pkg) {
                continue;
            }

            if (isset($packageThumbnailsMap[$pkgSlug])) {
                $pkg->update(['thumbnail_path' => $packageThumbnailsMap[$pkgSlug]]);
            }

            PackageItem::where('package_product_id', $pkg->id)->delete();
            foreach ($components as $comp) {
                $compProd = Product::where('slug', $comp['slug'])->first();
                if ($compProd) {
                    PackageItem::create([
                        'package_product_id' => $pkg->id,
                        'component_product_id' => $compProd->id,
                        'quantity' => $comp['qty'],
                    ]);
                }
            }
        }
    }
}
