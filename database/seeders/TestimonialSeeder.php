<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $testimonials = [
            [
                'name' => 'John Smith',
                'company' => 'Global Trading Ltd',
                'country' => 'USA',
                'message' => [
                    'en' => 'PT CPL has been a dependable partner for our container shipments. Every batch arrives dry, uniform in weight, and ready for high-speed packing lines.',
                    'id' => 'PT CPL adalah mitra yang sangat andal untuk pengiriman kontainer kami. Setiap batch tiba dalam kondisi kering, bobot seragam, dan siap untuk lini pengemasan berkecepatan tinggi.',
                ],
                'sort_order' => 1,
            ],
            [
                'name' => 'Yuki Tanaka',
                'company' => 'Nippon Foods',
                'country' => 'Japan',
                'message' => [
                    'en' => 'The cell precision and cushioning strength of PT CPL pulp trays significantly reduced breakage during distribution to our retail partners.',
                    'id' => 'Presisi sel dan daya redam benturan dari egg tray pulp PT CPL berhasil menekan angka telur pecah secara signifikan selama distribusi ke jaringan ritel kami.',
                ],
                'sort_order' => 2,
            ],
            [
                'name' => 'Ahmed Hassan',
                'company' => 'ME Packaging',
                'country' => 'UAE',
                'message' => [
                    'en' => 'Consistent export documentation, responsive sales support, and palletized wrapping that holds up smoothly through long sea transit.',
                    'id' => 'Dokumen ekspor selalu rapi, tim penjualan responsif, dan pengemasan palet tetap kokoh meski menempuh pelayaran jarak jauh.',
                ],
                'sort_order' => 3,
            ],
            [
                'name' => 'Daniel Tan',
                'company' => 'Straits Poultry Supply',
                'country' => 'Singapore',
                'message' => [
                    'en' => 'Short transit times from Belawan Port and reliable weekly replenishment keep our poultry farm operations running without stock interruptions.',
                    'id' => 'Waktu transit yang singkat dari Pelabuhan Belawan dan pasokan mingguan yang konsisten menjaga operasional peternakan kami tetap berjalan tanpa kendala stok.',
                ],
                'sort_order' => 4,
            ],
            [
                'name' => 'Sarah Mitchell',
                'company' => 'Southern Harvest Farms',
                'country' => 'Australia',
                'message' => [
                    'en' => 'Transitioning to PT CPL 100% recycled paper trays helped us meet supermarket sustainability requirements without sacrificing tray rigidity.',
                    'id' => 'Beralih ke egg tray kertas daur ulang 100% dari PT CPL membantu kami memenuhi standar keberlanjutan supermarket tanpa mengorbankan kekuatan tray.',
                ],
                'sort_order' => 5,
            ],
            [
                'name' => 'Budi Santoso',
                'company' => 'Sumatra Agro Mandiri',
                'country' => 'Indonesia',
                'message' => [
                    'en' => 'Molding quality is consistently neat and easy to stack in our warehouse. Direct dispatch support from the Tanjung Morawa factory keeps our distribution running smoothly.',
                    'id' => 'Kualitas cetakan selalu konsisten dan mudah ditumpuk di gudang. Dukungan pengiriman langsung dari pabrik Tanjung Morawa sangat membantu kelancaran distribusi kami.',
                ],
                'sort_order' => 6,
            ],
        ];

        foreach ($testimonials as $item) {
            Testimonial::create([
                'name' => $item['name'],
                'company' => $item['company'],
                'country' => $item['country'],
                'message' => $item['message'],
                'is_active' => true,
                'sort_order' => $item['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
