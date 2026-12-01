<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('agendas')
            ->where('judul', 'Aqidah Akhlaq')
            ->where('is_rutin', true)
            ->update(['judul' => 'Aqidah Akhlak']);

        DB::table('agendas')
            ->where('judul', 'Irsyad Tazkiyyah')
            ->where('is_rutin', true)
            ->update(['judul' => 'Irsyad Tazkiyah']);

        $kajian = [
            ['judul' => 'Qur\'an Tahsin', 'pemateri' => 'Dendi Abdul Aziz', 'hari' => 'Senin', 'waktu' => '10.00 – 11.30 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Setiap Senin. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Qur\'an Essentia', 'pemateri' => 'Fajrin Nurul Haq', 'hari' => 'Selasa', 'waktu' => '10.00 – 11.30 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Setiap Selasa. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Qur\'an Pra Tahsin', 'pemateri' => 'Eko Safar Hardianto', 'hari' => 'Rabu', 'waktu' => '13.00 – 14.30 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Setiap Rabu. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Fiqih Ibadah', 'pemateri' => 'Ramdan Fauzi', 'hari' => 'Kamis', 'waktu' => '08.30 – 10.00 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Setiap Kamis. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Bahasa Arab Al-Qur\'an', 'pemateri' => 'Fathurrahman M. Basyari', 'hari' => 'Pekan ke-2 & ke-4', 'waktu' => '08.30 – 10.00 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Kajian berlangsung pada pekan ke-2 dan ke-4 setiap bulan. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Aqidah Akhlak', 'pemateri' => 'Reza Noor Umboro', 'hari' => 'Sabtu', 'waktu' => '10.00 – 11.30 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Setiap Sabtu. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Talk Show Dhuha', 'pemateri' => null, 'hari' => 'Kamis', 'waktu' => '09.00 – 11.00 WIB', 'lokasi' => 'Area Selatan PUSDAI Jawa Barat', 'ringkasan' => 'Kamis pekan pertama setiap bulan. Terbuka untuk umum dan gratis.'],
            ['judul' => 'Irsyad Tazkiyah', 'pemateri' => null, 'hari' => 'Kamis', 'waktu' => '09.00 – 11.00 WIB', 'lokasi' => 'Ruang Multimedia PUSDAI', 'ringkasan' => 'Kamis pekan terakhir setiap bulan. Terbuka untuk umum dan gratis.'],
        ];

        foreach ($kajian as $item) {
            DB::table('agendas')->updateOrInsert(
                ['judul' => $item['judul'], 'is_rutin' => true],
                $item + [
                    'kategori' => 'Kajian Rutin',
                    'tanggal' => null,
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        // Keep these schedule records so a rollback cannot erase admin changes.
    }
};
