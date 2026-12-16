<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentBlock;
use App\Models\ContentBlockItem;

class ExportContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $locales = ['en', 'id'];

        foreach ($locales as $locale) {

            /*
            HERO
            */
            $hero = ContentBlock::create([
                'key' => 'export_hero',
                'block_type' => 'single',
                'title' => 'EXPORT',
                'sort_order' => 1,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($hero->id, [
                ['title', 'Title', 'text', $locale === 'id' ? 'Logistik Global & Keunggulan Ekspor' : 'Global Exports, Local Solutions'],
                ['description', 'Description', 'textarea', $locale === 'id' ? 'Mengirimkan solusi egg tray berkualitas ke 20+ negara dengan standar pengiriman yang andal, efisien, dan aman.' : 'Delivering reliable, export-grade molded pulp egg trays to 20+ countries with efficient port logistics.'],
                ['hero_image','Hero Image','image'],
            ]);


            /*
            EXPORT STATS
            */
            $stats = ContentBlock::create([
                'key' => 'export_stats',
                'block_type' => 'multiple',
                'title' => 'EXPORT',
                'sort_order' => 2,
                'locale' => $locale,
                'is_active' => true
            ]);

            for ($i = 1; $i <= 3; $i++) {
                $this->createItems($stats->id, [
                    ["stat_{$i}_title", "Stat {$i} Title", 'text', $locale === 'id' ? ["Negara Tujuan", "Volume Ekspor Tahunan", "Waktu Pengiriman Rata-rata"][$i-1] : ["Destination Countries", "Annual Export Volume", "Average Transit Time"][$i-1]],
                    ["stat_{$i}_value", "Stat {$i} Value", 'number', $i === 1 ? '20+' : ($i === 2 ? ($locale === 'id' ? '100.000+ Ton' : '100,000+ Tons') : ($locale === 'id' ? '7-14 Hari' : '7-14 Days'))],
                    ["stat_{$i}_description", "Stat {$i} Description", 'text', $locale === 'id' ? ["Negara tujuan utama", "Volume ekspor tahunan", "Waktu pengiriman rata-rata"][$i-1] : ["Main destination countries", "Annual export volume", "Average transit time"][$i-1]],
                ]);
            }


            /*
            EXPORT MARKETS
            */
            $markets = ContentBlock::create([
                'key' => 'export_markets',
                'block_type' => 'single',
                'title' => 'EXPORT',
                'sort_order' => 3,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($markets->id, [
                ['title', 'Title', 'text', $locale === 'id' ? 'Jangkauan Pasar Global' : 'Global Market Reach'],
                ['description', 'Description', 'textarea', $locale === 'id' ? 'Berangkat dari Pelabuhan Belawan, Sumatera Utara, layanan ekspor kami menghubungkan PT CPL langsung ke pusat distribusi unggas di Asia Tenggara, Australia, Timur Tengah, dan Eropa.' : 'Departing from Belawan Port in North Sumatra, our export logistics connect PT CPL directly to major poultry hubs across Southeast Asia, Australia, the Middle East, and Europe.'],

                ['market_1', 'Market 1', 'text', $locale === 'id' ? 'Asia Tenggara' : 'Southeast Asia'],
                ['market_2', 'Market 2', 'text', $locale === 'id' ? 'Australia & Oseania' : 'Australia & Oceania'],
                ['market_3', 'Market 3', 'text', $locale === 'id' ? 'Timur Tengah' : 'Middle East'],
                ['market_4', 'Market 4', 'text', $locale === 'id' ? 'Eropa' : 'Europe'],
            ]);


            /*
            SHIPPING METHODS
            */
            $shipping = ContentBlock::create([
                'key' => 'shipping_methods',
                'block_type' => 'multiple',
                'title' => 'EXPORT',
                'sort_order' => 4,
                'locale' => $locale,
                'is_active' => true
            ]);
            $this->createItems($shipping->id, [
                ["shipping_subtitle", "Shipping Subtitle", 'textarea', $locale === 'id' ? 'Kami menyediakan beragam solusi pengiriman fleksibel sesuai kebutuhan volume Anda untuk menjamin efisiensi biaya dan keamanan produk.' : 'We offer versatile shipping solutions tailored to your volume requirements, ensuring cost-effectiveness and product safety.'],
            ]);
            $shippingItems = [
                'en' => [
                    ['Sea Freight (FCL)', 'Full Container Load (20ft / 40ft / 40ft HC). Ideal for bulk orders, providing the most economical rate per unit with direct sealing at our factory, max volume utilization, and reduced handling risk.'],
                    ['Sea Freight (LCL)', 'Less than Container Load. Perfect for smaller trial orders or supplemental stock. Palletized and shrink-wrapped for shared container safety with flexible quantities and weekly departure schedules.'],
                    ['Land Transport', 'Cross-border trucking solutions available for neighboring countries and domestic distribution across Indonesia with door-to-door service and real-time GPS tracking.'],
                ],
                'id' => [
                    ['Pengiriman Laut (FCL)', 'Full Container Load (20ft / 40ft / 40ft HC). Ideal untuk pemesanan grosir dengan tarif per unit paling ekonomis, penyegelan langsung di pabrik, utilisasi volume maksimal, serta risiko bongkar muat minimal.'],
                    ['Pengiriman Laut (LCL)', 'Less than Container Load. Cocok untuk pesanan uji coba maupun penambahan stok berkala. Dikemas di atas palet dengan shrink-wrap pelindung dan jadwal keberangkatan mingguan.'],
                    ['Transportasi Darat', 'Layanan truk lintas batas dan distribusi domestik ke seluruh wilayah Indonesia dengan pengiriman door-to-door serta pelacakan GPS secara real-time.'],
                ],
            ];
            for ($i = 1; $i <= 3; $i++) {
                $this->createItems($shipping->id, [
                    ["shipping_{$i}_title", "Shipping {$i} Title", 'text', $shippingItems[$locale][$i-1][0]],
                    ["shipping_{$i}_description", "Shipping {$i} Description", 'textarea', $shippingItems[$locale][$i-1][1]],
                ]);
            }


            /*
            LEAD TIMES
            */
            $lead = ContentBlock::create([
                'key' => 'lead_times',
                'block_type' => 'multiple',
                'title' => 'EXPORT',
                'sort_order' => 5,
                'locale' => $locale,
                'is_active' => true
            ]);

            $leadItems = [
                'en' => [
                    ['Southeast Asia', 'Singapore, Port Klang, Manila', '3 - 7 Days'],
                    ['Australia', 'Sydney, Melbourne, Fremantle', '10 - 18 Days'],
                    ['Middle East', 'Jebel Ali, Jeddah, Dammam', '18 - 25 Days'],
                    ['Europe', 'Rotterdam, Hamburg, Felixstowe', '28 - 35 Days'],
                ],
                'id' => [
                    ['Asia Tenggara', 'Singapura, Port Klang, Manila', '3 - 7 Hari'],
                    ['Australia', 'Sydney, Melbourne, Fremantle', '10 - 18 Hari'],
                    ['Timur Tengah', 'Jebel Ali, Jeddah, Dammam', '18 - 25 Hari'],
                    ['Eropa', 'Rotterdam, Hamburg, Felixstowe', '28 - 35 Hari'],
                ],
            ];

            for ($i = 1; $i <= 4; $i++) {
                $this->createItems($lead->id, [
                    ["region_{$i}", "Region {$i}", 'text', $leadItems[$locale][$i-1][0]],
                    ["ports_{$i}", "Ports {$i}", 'text', $leadItems[$locale][$i-1][1]],
                    ["transit_time_{$i}", "Transit Time {$i}", 'text', $leadItems[$locale][$i-1][2]],
                ]);
            }


            $packaging = ContentBlock::create([
                'key' => 'packaging_standards',
                'block_type' => 'multiple',
                'title' => 'EXPORT',
                'sort_order' => 6,
                'locale' => $locale,
                'is_active' => true
            ]);
            $this->createItems($packaging->id, [
                ["packaging_subtitle", "Packaging Subtitle", 'textarea', $locale === 'id' ? 'Kami mengutamakan keutuhan produk Anda. Sistem pengemasan berlapis kami menjaga keamanan egg tray selama pelayaran jarak jauh.' : 'We prioritize the integrity of your product. Our multi-layer packaging system ensures zero damage during long-haul transit.'],
            ]);

            $packagingItems = [
                'en' => [
                    ['Palletized & Shrink Wrapped', 'Industrial-grade wrapping for moisture protection.'],
                    ['Optimized Container Loading', 'Computer-aided loading plans to maximize space.'],
                ],
                'id' => [
                    ['Paletisasi & Shrink Wrap', 'Pembungkusan standar industri untuk melindungi dari kelembapan selama pengiriman laut.'],
                    ['Optimalisasi Pemuatan Kontainer', 'Perencanaan pemuatan terukur untuk memaksimalkan kapasitas ruang kontainer.'],
                ],
            ];

            for ($i = 1; $i <= 2; $i++) {
                $this->createItems($packaging->id, [
                    ["packaging_{$i}_image", "Packaging {$i} Image", 'image'],
                    ["packaging_{$i}_title", "Packaging {$i} Title", 'text', $packagingItems[$locale][$i-1][0]],
                    ["packaging_{$i}_description", "Packaging {$i} Description", 'textarea', $packagingItems[$locale][$i-1][1]],
                ]);
            }


            /*
            CTA
            */
            $cta = ContentBlock::create([
                'key' => 'export_cta',
                'block_type' => 'single',
                'title' => 'EXPORT',
                'sort_order' => 7,
                'locale' => $locale,
                'is_active' => true
            ]);

            $this->createItems($cta->id, [
                ['title', 'Title', 'text', $locale === 'id' ? 'Siap Mengirim ke Negara Anda?' : 'Ready to Ship Worldwide?'],
                ['description', 'Description', 'textarea', $locale === 'id' ? 'Hubungi tim ekspor kami untuk penawaran detail termasuk estimasi biaya pengiriman ke pelabuhan tujuan Anda. Kami merespons dalam 24 jam.' : 'Contact our export team for a detailed quotation including freight estimates to your destination port. We respond within 24 hours.'],
            ]);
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
