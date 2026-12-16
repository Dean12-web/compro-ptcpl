<?php

namespace Database\Seeders;

use App\Models\ContentBlock;
use App\Models\ContentBlockItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductDetailConteneBlockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locales = ['en', 'id'];
        foreach ($locales as $locale) {
            $features = ContentBlock::create([
                'key' => 'product_detail_features',
                'block_type' => 'multiple',
                'title' => 'PRODUCT_DETAIL',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true,
            ]);

            $featureLabels = [
                'en' => ['ECO-FRIENDLY', 'STACKABLE', 'DURABLE'],
                'id' => ['RAMAH LINGKUNGAN', 'MUDAH DITUMPUK', 'KOKOH & TAHAN LAMA'],
            ];

            for ($i = 1; $i <= 3; $i++) {
                $this->createItem($features->id, [
                    ["feature_{$i}_label", "Feature {$i} Label", 'text', $featureLabels[$locale][$i - 1]],
                ]);
            }

            $why = ContentBlock::create([
                'key' => 'product_detail_why_choose',
                'block_type' => 'multiple',
                'title' => 'PRODUCT_DETAIL',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true,
            ]);
            $this->createItem($why->id, [
                ['section_title', 'Section Title', 'text', $locale === 'id' ? 'Mengapa Memilih Kami' : 'Why Choose Us'],
                ['section_description', 'Section Description', 'textarea', $locale === 'id' ? 'Setiap egg tray PT CPL dirancang untuk memberikan perlindungan maksimal terhadap telur, efisiensi penumpukan, dan mendukung target keberlanjutan bisnis Anda.' : 'Every PT CPL egg tray is engineered to maximize egg protection, optimize stacking efficiency, and support your sustainability targets.'],
            ]);

            $whyItems = [
                'en' => [
                    ['100% Recycled & Biodegradable', 'Crafted from post-consumer recycled paper fibers that decompose naturally without harming the environment.'],
                    ['Superior Shock Absorption', 'Contoured cell geometry cushions eggs against vibration and impact during long-haul road and sea transport.'],
                    ['Precision Molded Fit', 'Consistent thickness and cell dimensions ensure compatibility with automated grading and packing lines.'],
                    ['Space-Saving Stackability', 'Nested design optimizes pallet density and container loading capacity to lower your logistics cost per unit.'],
                ],
                'id' => [
                    ['100% Daur Ulang & Terurai Alami', 'Diproduksi dari serat kertas daur ulang pilihan yang aman, higienis, dan dapat terurai secara alami.'],
                    ['Daya Redam Benturan Optimal', 'Struktur sel yang presisi meredam getaran dan benturan selama distribusi jarak jauh via darat maupun laut.'],
                    ['Presisi Cetakan Konsisten', 'Ketebalan dan ukuran rongga seragam sehingga kompatibel dengan mesin sortir dan pengemasan otomatis.'],
                    ['Hemat Ruang Penyimpanan', 'Desain bertumpuk (nestable) memaksimalkan kapasitas palet dan kontainer guna menekan biaya logistik.'],
                ],
            ];

            for ($i = 1; $i <= 4; $i++) {
                $this->createItem($why->id, [
                    ["why_{$i}_content_title", "Why {$i} Content Title", 'text', $whyItems[$locale][$i - 1][0]],
                    ["why_{$i}_content_description", "Why {$i} Content Description", 'textarea', $whyItems[$locale][$i - 1][1]],
                ]);
            }
        }
    }

    private function createItem($blockId, $fields)
    {
        $order = 1;
        foreach ($fields as $field) {
            ContentBlockItem::create([
                'block_id' => $blockId,
                'field_key' => $field[0],
                'field_label' => $field[1],
                'field_type' => $field[2],
                'field_value' => $field[3] ?? null,
                'sort_order' => $order++,
            ]);
        }
    }
}
