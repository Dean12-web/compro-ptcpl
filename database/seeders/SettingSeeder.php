<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::create([
            'company_name' => 'PT Cendana Putera Lestari',
            'company_email' => 'sales@eggtraycpl.com',
            'company_phone' => '+62 823-8237-8818',
            'whatsapp' => '+6282382378818',
            'company_address' => 'Jalan Batang Kuis no 8A, Telaga Sari, Kec. Tanjung Morawa, Kabupaten Deli Serdang, Sumatera utara, 20362',
            'facebook' => 'https://www.facebook.com/profile.php?id=61595323313823',
            'instagram' => 'https://www.instagram.com/eggtraycpl/',
            'tiktok' => 'https://www.tiktok.com/@eggtraycpl',
            'linkedin' => 'https://linkedin.com/company/ptcpl',
            'google_maps' => 'https://www.google.com/maps/search/?api=1&query=Jalan+Batang+Kuis+No+8A+Telaga+Sari+Tanjung+Morawa+Deli+Serdang+Sumatera+Utara+20362'
        ]);
    }
}
