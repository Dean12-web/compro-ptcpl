<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class ContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en','id'];

        foreach ($locales as $locale) {

            /*
            |----------------------------------
            | HERO SECTION
            |----------------------------------
            */
            $hero = ContentBlock::create([
                'key' => 'home_hero_section',
                'block_type' => 'single',
                'title' => 'HOME',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id,[
                ['badge','Badge','text', $locale === 'id' ? 'MANUFAKTUR RAMAH LINGKUNGAN TERDEPAN' : 'LEADING ECO-FRIENDLY MANUFACTURING'],
                ['title','Title','text', $locale === 'id' ? 'Kemasan Berkelanjutan Untuk Pasar Global' : 'Sustainable Packaging For Global Markets'],
                ['description','Description','textarea', $locale === 'id' ? 'Perjalanan CPL Group dimulai dari upaya menghubungkan pertumbuhan sektor agrikultur dengan rekayasa teknik yang ramah lingkungan. Berbekal pengalaman panjang sebagai perwakilan solusi DARMAWAN Machinery, pendiri kami melihat kebutuhan mendesak akan infrastruktur efisien di sektor peternakan telur yang berkembang pesat di Sumatera Utara. Melalui kemitraan strategis dengan rekan pendiri dari industri perkayuan, mereka merancang sistem pengeringan inovatif berbiaya rendah yang memanfaatkan limbah potongan kayu dan serbuk gergaji. Terobosan berkelanjutan inilah yang menjadi fondasi berdirinya CPL Group hingga hari ini.' : "The journey of CPL Group began by connecting agricultural growth with eco-friendly engineering. Drawing on years of experience as a DARMAWAN Machinery solutions representative, our founder identified a critical need for efficient infrastructure in North Sumatra's rapidly growing egg farming sector. In strategic partnership with our co-founder from the woodworking industry, they developed an innovative, low-cost drying system fueled by wood offcuts and sawdust. This sustainable breakthrough laid the foundation for CPL Group’s launch and ongoing mission."],
                ['hero_image','Hero Image','image'],
            ]);


            /*
            |----------------------------------
            | HIGHLIGHTS / STATS
            |----------------------------------
            */
            $highlight = ContentBlock::create([
                'key' => 'home_highlights_section',
                'block_type' => 'multiple',
                'title' => 'HOME',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            $highlights = [
                'en' => [
                    ['Production Capacity', '30,000,000+ Units', 'Scale Ready Infrastructure'],
                    ['Export Network', '20+ Countries', 'Across 4 Continents'],
                    ['Industry Presence', '30+ Years', 'Certified Quality Standards'],
                ],
                'id' => [
                    ['Kapasitas Produksi', '30.000.000+ Unit', 'Infrastruktur Siap Skala Besar'],
                    ['Jaringan Ekspor', '20+ Negara', 'Menjangkau 4 Benua'],
                    ['Pengalaman Industri', '30+ Tahun', 'Standar Kualitas Tersertifikasi'],
                ],
            ];

            for($i=1;$i<=3;$i++){

                $this->createItems($highlight->id,[
                    ["item_{$i}_title","Item {$i} Title",'text', $highlights[$locale][$i-1][0]],
                    ["item_{$i}_value","Item {$i} Value",'text', $highlights[$locale][$i-1][1]],
                    ["item_{$i}_description","Item {$i} Description",'text', $highlights[$locale][$i-1][2]]
                ]);
            }


            /*
            |----------------------------------
            | GLOBAL REACH
            |----------------------------------
            */
            $global = ContentBlock::create([
                'key' => 'home_global_reach_section',
                'block_type' => 'single',
                'title' => 'HOME',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($global->id,[
                ['title','Title','text', $locale === 'id' ? 'Jangkauan Global, Solusi Lokal' : 'Global Reach, Local Solutions'],
                ['description','Description','textarea', $locale === 'id' ? 'Berlokasi strategis di Sumatera Utara, Indonesia, pusat manufaktur kami melayani pasar utama di Asia, Australia, dan Timur Tengah dengan logistik yang efisien serta pengiriman tepat waktu.' : 'Strategically located in Indonesia, our manufacturing hub serves major markets across Asia, Australia, and the Middle East with efficient logistics and timely delivery.'],
            ]);


            /*
            |----------------------------------
            | CONTACT CTA
            |----------------------------------
            */
            $contact = ContentBlock::create([
                'key' => 'contact_cta_section',
                'block_type' => 'single',
                'title' => 'HOME',
                'sort_order' => 4,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($contact->id,[
                ['title','Title','text',$locale === 'id' ? 'Siap beralih ke kemasan ramah lingkungan?' : 'Ready to switch to sustainable packaging?'],
                ['description','Description','textarea', $locale === 'id' ? 'Hubungi tim spesialis ekspor kami untuk mendiskusikan kebutuhan volume, desain tray khusus, maupun penawaran harga grosir. Kami siap mendukung kelancaran logistik Anda.' : 'Get in touch with our export specialists to discuss your requirements, custom tray designs, or bulk order pricing. We provide end-to-end support for global logistics.'],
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