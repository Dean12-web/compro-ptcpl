<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class ProductionContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en','id'];

        foreach ($locales as $locale) {

            /*
            HERO
            */
            $hero = ContentBlock::create([
                'key' => 'production_hero_section',
                'block_type' => 'single',
                'title' => 'PRODUCTION',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id,[
                ['title','Title','text', $locale === 'id' ? 'Keunggulan Manufaktur & Jaminan Mutu' : 'Manufacturing Excellence & Quality Assurance'],
                ['description','Description','textarea', $locale === 'id' ? 'Menetapkan standar terbaik dalam produksi egg tray berkelanjutan melalui teknologi modern dan rekayasa presisi.' : 'Setting the gold standard in sustainable egg tray production through cutting-edge technology and precision engineering.'],
                ['hero_image','Hero Image','image'],
            ]);


            /*
            PRODUCTION STEPS
            */
            $steps = ContentBlock::create([
                'key' => 'production_steps_section',
                'block_type' => 'multiple',
                'title' => 'PRODUCTION',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            $stepItems = [
                'en' => [
                    ['Raw Material', '100% recycled paper pulp is sourced and filtered through multiple purification stages to ensure fiber purity.'],
                    ['Precision Molding', 'High-pressure industrial molds form the pulp into structural shapes designed for maximum shock absorption.'],
                    ['Industrial Drying', 'Automated temperature-controlled kilns remove moisture while maintaining structural rigidity and prevent warping.'],
                    ['Quality Check', 'Every batch undergoes rigorous manual and automated inspections to meet international export standards.'],
                ],
                'id' => [
                    ['Bahan Baku Pilihan', '100% pulp kertas daur ulang disortir dan disaring melalui beberapa tahap pemurnian untuk menjamin kebersihan serat.'],
                    ['Pencetakan Presisi', 'Cetakan industri bertekanan tinggi membentuk pulp menjadi struktur rongga yang dirancang untuk meredam benturan secara maksimal.'],
                    ['Pengeringan Industri', 'Kiln pengering otomatis dengan kontrol suhu menghilangkan kelembapan sekaligus menjaga kekakuan bentuk agar tidak melengkung.'],
                    ['Pemeriksaan Kualitas', 'Setiap batch produksi melewati inspeksi manual dan otomatis secara ketat guna memenuhi standar ekspor internasional.'],
                ],
            ];

            for($i=1;$i<=4;$i++){

                $this->createItems($steps->id,[
                    ["step_{$i}_title","Step {$i} Title",'text', $stepItems[$locale][$i-1][0]],
                    ["step_{$i}_description","Step {$i} Description",'textarea', $stepItems[$locale][$i-1][1]],
                ]);
            }


            /*
            FACTORY CAPACITY
            */
            $capacity = ContentBlock::create([
                'key' => 'factory_capacity_section',
                'block_type' => 'multiple',
                'title' => 'PRODUCTION',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($capacity->id,[
                ['section_title','Section Title','text', $locale === 'id' ? 'Kapasitas Pabrik Kami' : 'Our Factory Capacity'],

                ['capacity_1_value','Capacity 1 Value','text', $locale === 'id' ? '1.500.000+' : '1,500,000+'],
                ['capacity_1_label','Capacity 1 Label','text', $locale === 'id' ? 'Unit Diproduksi per Hari' : 'Units Produced Daily'],

                ['capacity_2_value','Capacity 2 Value','text', $locale === 'id' ? 'Otomatisasi Penuh' : 'Fully Automated'],
                ['capacity_2_label','Capacity 2 Label','text', $locale === 'id' ? 'Lini Mesin Modern' : 'State-of-the-art Machinery'],

                ['capacity_3_value','Capacity 3 Value','text', '24 / 7'],
                ['capacity_3_label','Capacity 3 Label','text', $locale === 'id' ? 'Siklus Operasional Pabrik' : 'Operational Lifecycle'],
            ]);


            /*
            QUALITY CONTROL
            */
            $quality = ContentBlock::create([
                'key' => 'quality_control_section',
                'block_type' => 'multiple',
                'title' => 'PRODUCTION',
                'sort_order' => 4,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($quality->id,[
                ['section_label','Section Label','text', $locale === 'id' ? 'Kontrol Kualitas' : 'Quality Control'],
                ['title','Title','text', $locale === 'id' ? 'Standar Ketat untuk Keamanan Tanpa Kompromi' : 'Rigorous Standards for Uncompromising Safety'],
                ['description','Description','textarea', $locale === 'id' ? 'Kami tidak sekadar memproduksi; kami merancang perlindungan. Laboratorium kendali mutu kami melakukan pengujian tekanan setiap jam guna memastikan produk tiba di tangan pelanggan dalam kondisi utuh.' : "We don't just manufacture; we engineer safety. Our quality control lab conducts hourly stress tests to ensure your products reach consumers intact."],

                ['check_1_title','Check 1 Title','text', $locale === 'id' ? 'Konsistensi Bobot' : 'Weight Consistency'],
                ['check_1_description','Check 1 Description','textarea', $locale === 'id' ? 'Pengukuran kepadatan pulp presisi dengan toleransi hingga 0,1 gram.' : 'Precise pulp density measurements within 0.1g tolerance.'],

                ['check_2_title','Check 2 Title','text', $locale === 'id' ? 'Uji Ketahanan Jatuh' : 'Drop Integrity Tests'],
                ['check_2_description','Check 2 Description','textarea', $locale === 'id' ? 'Verifikasi daya tahan benturan multi-sudut dari ketinggian hingga 2 meter.' : 'Multi-angle impact resistance verification from 2-meter heights.'],

                ['check_3_title','Check 3 Title','text', $locale === 'id' ? 'Kalibrasi Kadar Air' : 'Moisture Level Calibration'],
                ['check_3_description','Check 3 Description','textarea', $locale === 'id' ? 'Sensor higrometrik memastikan kadar kelembapan optimal di bawah 8%.' : 'Hygrometric sensors ensure optimal humidity (below 8%).'],
            ]);


            /*
            CTA
            */
            $cta = ContentBlock::create([
                'key' => 'production_cta_section',
                'block_type' => 'single',
                'title' => 'PRODUCTION',
                'sort_order' => 6,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($cta->id,[
                ['title','Title','text', $locale === 'id' ? 'Siap meningkatkan keandalan rantai pasok Anda?' : 'Ready to enhance your supply chain?'],
                ['description','Description','textarea', $locale === 'id' ? 'Hubungi tim produksi kami untuk menjadwalkan kunjungan pabrik atau meminta penawaran khusus sesuai kebutuhan volume Anda.' : 'Get in touch with our production team for a facility tour or a custom quotation tailored to your volume requirements.'],
            ]);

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