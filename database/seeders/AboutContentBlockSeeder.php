<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class AboutContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en', 'id'];

        foreach ($locales as $locale) {

            /*
            HERO ABOUT
            */
            $hero = ContentBlock::create([
                'key' => 'about_hero_section',
                'block_type' => 'single',
                'title' => 'ABOUT',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id, [
                ['badge', 'Badge', 'text', $locale === 'id' ? 'Sejak 1995' : 'Since 1995'],
                ['title', 'Title', 'text', $locale === 'id' ? 'Membangun Masa Depan Kemasan Pulp Ramah Lingkungan' : 'Building the Future of Sustainable Egg Packaging'],
                ['hero_image', 'Hero Image', 'image'],
            ]);





            /*
            COMPANY PROFILE
            */
            $profile = ContentBlock::create([
                'key' => 'about_company_profile_section',
                'block_type' => 'single',
                'title' => 'ABOUT',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($profile->id, [
                ['title', 'Title', 'text', $locale === 'id' ? 'Komitmen Berkelanjutan pada Inovasi dan Keunggulan' : 'A Legacy of Innovation and Excellence.'],
                ['description_1', 'Description Paragraph 1', 'textarea', $locale === 'id' ? 'Berdiri sejak 1995, PT Cendana Putera Lestari (PT CPL) berperan di garis depan industri kemasan pulp cetak ramah lingkungan di Indonesia. Selama tiga dekade, kami berkembang dari produsen regional di Sumatera Utara menjadi mitra industri terpercaya bagi rantai pasok peternakan domestik maupun ekspor.' : 'Founded in 1995, PT Cendana Putera Lestari (PT CPL) stands at the forefront of eco-friendly molded pulp packaging in Indonesia. For three decades, we have evolved from a regional producer in North Sumatra into a trusted industrial partner supplying domestic and international poultry supply chains.'],
                ['description_2', 'Description Paragraph 2', 'textarea', $locale === 'id' ? 'Dengan memadukan teknologi pencetakan presisi, 100% bahan pulp kertas daur ulang, serta sistem pengeringan biomassa hemat energi, kami menghadirkan egg tray yang kokoh, memiliki sirkulasi udara optimal, dan ramah lingkungan.' : 'By combining precision molding technology, 100% recycled paper pulp, and energy-efficient biomass drying systems, we deliver durable, breathable egg trays that protect agricultural harvests while reducing environmental impact.'],
                ['mission_description', 'Mission Description', 'textarea', $locale === 'id' ? 'Menghasilkan kemasan egg tray kertas daur ulang berpresisi tinggi dengan dampak lingkungan minimal melalui proses manufaktur yang inovatif dan efisien.' : 'To deliver precision-engineered, 100% recycled paper egg trays while minimizing environmental impact through innovative and energy-efficient manufacturing.'],
                ['vision_description', 'Vision Description', 'textarea', $locale === 'id' ? 'Menjadi tolok ukur global dalam industri kemasan pulp berkelanjutan serta mitra paling terpercaya bagi rantai pasok unggas internasional.' : 'To be the global benchmark for sustainable molded pulp packaging and the most trusted partner for poultry logistics worldwide.']
            ]);


            /*
            CORE VALUES
            */
            $values = ContentBlock::create([
                'key' => 'about_core_values_section',
                'block_type' => 'multiple',
                'title' => 'ABOUT',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $coreValues = [
                'en' => [
                    'We adhere to the highest international standards, ensuring every product meets our "Zero Defect" quality policy.',
                    'Implementing circular economy principles and renewable biomass energy across all our production facilities.',
                    'Operating with absolute transparency and ethical standards in all business relationships and operations.'
                ],
                'id' => [
                    'Kami menerapkan standar internasional tertinggi dan memastikan setiap produk memenuhi kebijakan mutu tanpa cacat.',
                    'Mengimplementasikan prinsip ekonomi sirkular dan pemanfaatan energi biomassa terbarukan di seluruh fasilitas produksi.',
                    'Menjalankan seluruh proses bisnis dan kemitraan dengan transparansi penuh serta etika profesional yang tinggi.'
                ]
            ];

            for ($i = 1; $i <= 3; $i++) {

                $this->createItems($values->id, [
                    ["value_{$i}_description", "Value {$i} Description", 'textarea',$coreValues[$locale][$i-1]]
                ]);
            }
        }
    }


    private function createItems($blockId, $fields)
    {
        $order = 1;

        foreach ($fields as $field) {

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
