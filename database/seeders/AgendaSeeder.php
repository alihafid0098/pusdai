<?php

namespace Database\Seeders;

use App\Models\Agenda;
use Illuminate\Database\Seeder;

class AgendaSeeder extends Seeder
{
    public function run(): void
    {
        Agenda::where('judul', 'Aqidah Akhlaq')->where('is_rutin', true)->update(['judul' => 'Aqidah Akhlak']);
        Agenda::where('judul', 'Irsyad Tazkiyyah')->where('is_rutin', true)->update(['judul' => 'Irsyad Tazkiyah']);

        $kajian = [
            ['Qur\'an Tahsin', 'Dendi Abdul Aziz', 'Senin', '10.00 – 11.30 WIB', 'Ruang Multimedia PUSDAI', 'Setiap Senin. Terbuka untuk umum dan gratis.'],
            ['Qur\'an Essentia', 'Fajrin Nurul Haq', 'Selasa', '10.00 – 11.30 WIB', 'Ruang Multimedia PUSDAI', 'Setiap Selasa. Terbuka untuk umum dan gratis.'],
            ['Qur\'an Pra Tahsin', 'Eko Safar Hardianto', 'Rabu', '13.00 – 14.30 WIB', 'Ruang Multimedia PUSDAI', 'Setiap Rabu. Terbuka untuk umum dan gratis.'],
            ['Fiqih Ibadah', 'Ramdan Fauzi', 'Kamis', '08.30 – 10.00 WIB', 'Ruang Multimedia PUSDAI', 'Setiap Kamis. Terbuka untuk umum dan gratis.'],
            ['Bahasa Arab Al-Qur\'an', 'Fathurrahman M. Basyari', 'Pekan ke-2 & ke-4', '08.30 – 10.00 WIB', 'Ruang Multimedia PUSDAI', 'Kajian berlangsung pada pekan ke-2 dan ke-4 setiap bulan. Terbuka untuk umum dan gratis.'],
            ['Aqidah Akhlak', 'Reza Noor Umboro', 'Sabtu', '10.00 – 11.30 WIB', 'Ruang Multimedia PUSDAI', 'Setiap Sabtu. Terbuka untuk umum dan gratis.'],
            ['Talk Show Dhuha', null, 'Kamis', '09.00 – 11.00 WIB', 'Area Selatan PUSDAI Jawa Barat', 'Kamis pekan pertama setiap bulan. Terbuka untuk umum dan gratis.'],
            ['Irsyad Tazkiyah', null, 'Kamis', '09.00 – 11.00 WIB', 'Ruang Multimedia PUSDAI', 'Kamis pekan terakhir setiap bulan. Terbuka untuk umum dan gratis.'],
        ];

        foreach ($kajian as [$judul, $pemateri, $hari, $waktu, $lokasi, $ringkasan]) {
            Agenda::updateOrCreate(
                ['judul' => $judul, 'is_rutin' => true],
                [
                    'kategori' => 'Kajian Rutin',
                    'pemateri' => $pemateri,
                    'hari' => $hari,
                    'waktu' => $waktu,
                    'lokasi' => $lokasi,
                    'ringkasan' => $ringkasan,
                    'is_published' => true,
                ]
            );
        }
    }
}
