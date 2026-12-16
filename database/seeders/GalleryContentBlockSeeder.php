<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class GalleryContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en','id'];

        foreach ($locales as $locale) {

            /*
            HERO
            */
            $hero = ContentBlock::create([
                'key' => 'gallery_hero_section',
                'block_type' => 'single',
                'title' => 'GALLERY',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id,[
                ['title','Title','text', $locale === 'id' ? 'Galeri Pabrik & Proses Produksi' : 'Factory & Production Process Gallery'],
                ['description','Description','textarea', $locale === 'id' ? 'Jelajahi komitmen kami terhadap kualitas, kebersihan, dan ketelitian di seluruh fasilitas manufaktur egg tray PT CPL.' : 'Discover our commitment to quality and precision across our world-class egg tray manufacturing facilities.'],
                ['hero_image','Hero Image','image']
            ]);


            /*
            FACTORY FACILITIES
            */
            $factory = ContentBlock::create([
                'key' => 'gallery_factory_facilities_section',
                'block_type' => 'multiple',
                'title' => 'GALLERY',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($factory->id,[
                ['factory_facilities_title','Factory Facilities Title','text', $locale === 'id' ? 'Fasilitas Pabrik Kami' : 'Factory Facilities'],
                ['factory_facilities_subtitle','Factory Facilities Subtitle','textarea', $locale === 'id' ? 'Mesin berteknologi tinggi dan area industri luas yang dirancang untuk efisiensi produksi maksimal.' : 'Advanced machinery and expansive industrial spaces designed for maximum output efficiency.'],
            ]);

            $factoryItems = [
                'en' => [
                    ['Central Pulping Hub', 'High-capacity hydro-pulping system refining recycled fibers into uniform pulp slurry.'],
                    ['Automated Molding Line', 'Precision rotary vacuum molding machines ensuring consistent tray thickness and cell geometry.'],
                    ['Biomass Drying & Warehouse', 'Clean, spacious factory floor with energy-efficient multi-tier drying tunnels and finished goods storage.'],
                ],
                'id' => [
                    ['Pusat Pembuatan Pulp', 'Sistem hydro-pulping berkapasitas besar untuk mengolah serat kertas daur ulang menjadi bubur pulp yang homogen.'],
                    ['Lini Pencetakan Otomatis', 'Mesin cetak vakum presisi tinggi yang menjaga keseragaman ketebalan dan kekuatan setiap rak telur.'],
                    ['Area Pengeringan & Gudang', 'Lantai produksi yang bersih dengan terowongan pengering hemat energi serta area penyimpanan tertata.'],
                ],
            ];

            for($i=1;$i<=3;$i++){

                $this->createItems($factory->id,[
                    ["factory_facility_{$i}_image","Factory Facility {$i} Image",'image'],
                    ["factory_facility_{$i}_section","Factory Facility {$i} Section",'text', $factoryItems[$locale][$i-1][0]],
                    ["factory_facility_{$i}_description","Factory Facility {$i} Description",'textarea', $factoryItems[$locale][$i-1][1]],
                ]);
            }


            /*
            PRODUCTION PROCESS GALLERY
            */
            $process = ContentBlock::create([
                'key' => 'gallery_production_process_section',
                'block_type' => 'multiple',
                'title' => 'GALLERY',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($process->id,[
                ['production_process_title','Production Process Title','text', $locale === 'id' ? 'Proses Produksi Kami' : 'Our Production Process'],
                ['production_process_subtitle','Production Process Subtitle','textarea', $locale === 'id' ? 'Tahapan transformasi kertas daur ulang menjadi kemasan egg tray siap ekspor.' : 'Step-by-step transformation from recycled paper fiber to export-ready egg trays.'],
            ]);

            $processItems = [
                'en' => [
                    ['Fiber Preparation', 'Sorting and pulping 100% post-consumer paper with filtered water.'],
                    ['Mechanical Molding', 'Vacuum forming presses pulp slurry into precision 30-cell and 100-cell trays.'],
                    ['High-Temp Drying', 'Controlled multi-layer heat tunnels cure trays to optimal moisture levels below 8%.'],
                    ['Quality Inspection', 'Hourly weight, compression, and visual checks before bundling.'],
                ],
                'id' => [
                    ['Persiapan Serat', 'Penyortiran dan penghancuran 100% kertas daur ulang menggunakan air tersaring.'],
                    ['Pencetakan Mekanis', 'Proses cetak vakum membentuk bubur pulp menjadi tray presisi berkapasitas 10 hingga 100 butir.'],
                    ['Pengeringan Suhu Tinggi', 'Terowongan pemanas bertingkat mengeringkan tray hingga kadar air optimal di bawah 8%.'],
                    ['Inspeksi Kualitas', 'Pemeriksaan bobot, ketahanan tekan, dan kondisi visual setiap jam sebelum pengemasan.'],
                ],
            ];

            for($i=1;$i<=4;$i++){

                $this->createItems($process->id,[
                    ["production_process_{$i}_image","Production Process {$i} Image",'image'],
                    ["production_process_{$i}_section","Production Process {$i} Section",'text', $processItems[$locale][$i-1][0]],
                    ["production_process_{$i}_description","Production Process {$i} Description",'textarea', $processItems[$locale][$i-1][1]],
                ]);
            }


            /*
            PACKAGING & LOADING
            */
            $packaging = ContentBlock::create([
                'key' => 'gallery_packaging_loading_section',
                'block_type' => 'multiple',
                'title' => 'GALLERY',
                'sort_order' => 4,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($packaging->id,[
                ['packaging_title','Packaging Title','text', $locale === 'id' ? 'Pengemasan & Pemuatan' : 'Packaging & Loading'],
                ['packaging_subtitle','Packaging Subtitle','textarea', $locale === 'id' ? 'Pengikatan, paletisasi, dan pemuatan kontainer yang aman untuk pengiriman jarak jauh.' : 'Secure bundling, palletizing, and container loading built for long-haul transit.'],
            ]);

            $packagingItems = [
                'en' => [
                    ['Bundling & Palletizing', 'Stacked trays compressed, strapped, and shrink-wrapped on export-grade pallets.'],
                    ['Container Loading', 'Systematic 20ft and 40ft HC container stuffing to maximize volume and prevent shifting.'],
                ],
                'id' => [
                    ['Pengikatan & Paletisasi', 'Tumpukan tray dipadatkan, diikat, dan dibungkus shrink-wrap di atas palet standar ekspor.'],
                    ['Pemuatan Kontainer', 'Penataan sistematis ke dalam kontainer 20ft maupun 40ft HC guna memaksimalkan volume muatan.'],
                ],
            ];

            for($i=1;$i<=2;$i++){

                $this->createItems($packaging->id,[
                    ["packaging_{$i}_image","Packaging {$i} Image",'image'],
                    ["packaging_{$i}_section","Packaging {$i} Section",'text', $packagingItems[$locale][$i-1][0]],
                    ["packaging_{$i}_description","Packaging {$i} Description",'textarea', $packagingItems[$locale][$i-1][1]],
                ]);
            }

             $quality_control = ContentBlock::create([
                'key' => 'gallery_quality_control_section',
                'block_type' => 'multiple',
                'title' => 'GALLERY',
                'sort_order' => 5,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($quality_control->id,[
                ['quality_control_title','Quality Control Title','text', $locale === 'id' ? 'Kontrol Kualitas' : 'Quality Control'],
                ['quality_control_subtitle','Quality Control Subtitle','textarea', $locale === 'id' ? 'Pengujian laboratorium dan inspeksi lini produksi untuk menjamin ketahanan setiap batch.' : 'Strict laboratory and line inspections guaranteeing durability across every batch.'],
            ]);

            $qcItems = [
                'en' => [
                    'Drop & Load Compression Testing: Simulating multi-tier stacking loads and transit impacts to verify structural strength.',
                    'Moisture & Weight Verification: Digital scale and moisture meter checks ensuring uniform gramature and dryness.',
                ],
                'id' => [
                    'Uji Tekan & Ketahanan Jatuh: Simulasi beban tumpukan bertingkat dan benturan pengiriman untuk memastikan kekuatan struktur tray.',
                    'Verifikasi Kadar Air & Bobot: Pemeriksaan timbangan digital dan alat ukur kelembapan agar gramatur serta kekeringan tetap konsisten.',
                ],
            ];

            for($i=1;$i<=2;$i++){

                $this->createItems($quality_control->id,[
                    ["quality_{$i}_image","Quality Control {$i} Image",'image'],
                    ["quality_{$i}_description","Quality Control {$i} Description",'textarea', $qcItems[$locale][$i-1]],
                ]);
            }

        }
    }

    private function createItems($blockId,$fields)
    {
        $order = 1;

        foreach ($fields as $field){

            ContentBlockItem::create([
                'block_id' => $blockId,
                'field_key' => $field[0],
                'field_label' => $field[1],
                'field_type' => $field[2],
                'field_value' => $field[3] ?? null,
                'sort_order' => $order++
            ]);

        }
    }
}