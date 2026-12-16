<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class SustainabilityContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en','id'];

        foreach ($locales as $locale) {

            /*
            HERO
            */
            $hero = ContentBlock::create([
                'key' => 'sustainability_hero_section',
                'block_type' => 'single',
                'title' => 'SUSTAINABILITY',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id,[
                ['title','Title','text', $locale === 'id' ? 'Keberlanjutan di Inti Bisnis Kami' : 'Our Commitment to Sustainability'],
                ['description','Description','textarea', $locale === 'id' ? 'Menghadirkan solusi kemasan telur 100% dapat terurai alami dan berbasis daur ulang. Kami tidak hanya melindungi telur, tetapi juga menjaga kelestarian bumi.' : "Revolutionizing egg packaging with 100% biodegradable and recycled solutions. We don't just protect eggs; we protect the planet."],
                ['hero_image','Hero Image','image'],
            ]);


            /*
            CONSCIOUS SOURCING
            */
            $sourcing = ContentBlock::create([
                'key' => 'sustainability_conscious_sourcing_section',
                'block_type' => 'single',
                'title' => 'SUSTAINABILITY',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($sourcing->id,[
                ['badge','Badge','text', $locale === 'id' ? 'Sumber Bahan Baku' : 'Conscious Sourcing'],
                ['title','Title','text', $locale === 'id' ? '100% Pulp Kertas Daur Ulang Berkualitas Tinggi' : 'High-Quality 100% Recycled Paper Pulp'],
                ['description','Description','textarea', $locale === 'id' ? 'Di PT CPL, kami meyakini prinsip ekonomi sirkular. Setiap egg tray yang kami produksi berawal dari limbah kertas pasca-konsumsi seperti koran bekas, kardus, dan kertas kantor. Teknologi pulping kami mengubah limbah tersebut menjadi kemasan pelindung bernilai tinggi.' : 'At PT CPL, we believe in circularity. Every tray we produce starts as post-consumer waste—discarded newspapers, cardboard, and office paper. Our advanced pulping technology transforms this "waste" into premium protective packaging.'],
                ['feature_1','Feature 1','text', $locale === 'id' ? 'Tanpa menggunakan serat kayu primer (virgin wood) dalam produksi.' : 'Zero virgin wood fibers used in production.'],
                ['feature_2','Feature 2','text', $locale === 'id' ? 'Dapat terurai secara alami (kompos) dalam 90 hari.' : 'Fully compostable within 90 days.'],
                ['section_image','Section Image','image'],
            ]);


            /*
            CIRCULAR PRODUCTION LOOP
            */
            $loop = ContentBlock::create([
                'key' => 'sustainability_circular_production_section',
                'block_type' => 'multiple',
                'title' => 'SUSTAINABILITY',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($loop->id,[
                ['title','Title','text', $locale === 'id' ? 'Siklus Produksi Sirkular Kami' : 'Our Circular Production Loop'],
                ['subtitle','Subtitle','textarea', $locale === 'id' ? 'Lihat bagaimana kami mengolah kertas bekas menjadi pelindung telur berstandar industri melalui proses manufaktur yang efisien dan rendah emisi.' : 'Watch how we transform discarded paper into industrial-grade egg protection through our efficient, low-impact manufacturing process.'],
            ]);

            $loopSteps = [
                'en' => [
                    ['Collection', 'Strategic gathering of post-consumer paper and cardboard from local communities and industries.'],
                    ['Pulping', 'Breaking down fibers in a heavy-duty hydraulic pulper with specialized water filtration systems.'],
                    ['Forming', 'Precision-molded vacuum technology shapes the pulp into durable, shock-absorbent tray structures.'],
                    ['Drying', 'Energy-efficient heat tunnels remove moisture, ensuring maximum structural integrity and lifespan.'],
                ],
                'id' => [
                    ['Pengumpulan', 'Pengumpulan terstruktur kertas dan kardus bekas dari mitra industri serta jaringan daur ulang lokal.'],
                    ['Pembuatan Pulp', 'Penguraian serat menggunakan mesin hydro-pulper berkapasitas tinggi dengan sistem filtrasi air tertutup.'],
                    ['Pembentukan', 'Teknologi cetak vakum presisi membentuk bubur pulp menjadi struktur tray yang kokoh dan tahan benturan.'],
                    ['Pengeringan', 'Terowongan pemanas hemat energi berbahan biomassa menghilangkan kadar air untuk menjaga kekuatan tray.'],
                ],
            ];

            for($i=1;$i<=4;$i++){

                $this->createItems($loop->id,[
                    ["step_{$i}_title","Step {$i} Title",'text', $loopSteps[$locale][$i-1][0]],
                    ["step_{$i}_description","Step {$i} Description",'textarea', $loopSteps[$locale][$i-1][1]],
                ]);
            }


            /*
            CTA
            */
            $cta = ContentBlock::create([
                'key' => 'sustainability_cta_section',
                'block_type' => 'single',
                'title' => 'SUSTAINABILITY',
                'sort_order' => 5,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($cta->id,[
                ['title','Title','text', $locale === 'id' ? 'Bergabunglah dalam Langkah Hijau Kami' : 'Join Our Green Journey'],
                ['description','Description','textarea', $locale === 'id' ? 'Bermitra dengan PT CPL untuk mengalihkan rantai pasok telur Anda ke kemasan ramah lingkungan berkinerja tinggi.' : 'Partner with PT CPL to transition your egg supply chain to truly sustainable, high-performance packaging.'],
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