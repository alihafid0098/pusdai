<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Article;
use Illuminate\Support\Str;

/**
 * Mesin jawaban cerdas "Asisten PUSDAI" (aktif saat tidak ada API AI eksternal
 * atau sebagai cadangan ketika provider gagal).
 *
 * Menggunakan normalisasi bahasa Indonesia sehari-hari, pencocokan berbasis skor
 * (frasa, kata utuh, dan akar kata), konteks riwayat percakapan, serta data
 * dinamis dari database (Agenda, Berita, Pengumuman).
 */
class PusdaiAssistant
{
    /**
     * @param  array<int, array{role: string, text: string}>  $history
     */
    public function answer(string $message, array $history = []): string
    {
        $normalized = $this->normalize($message);

        if ($normalized === '') {
            return $this->greetingAnswer();
        }

        // Tangani pertanyaan lanjutan yang sangat singkat dengan melihat konteks sebelumnya
        if ($this->isShortFollowUp($normalized) && ! empty($history)) {
            $contextual = $this->resolveFollowUp($normalized, $history);
            if ($contextual !== null) {
                return $contextual;
            }
        }

        $bestIntent = null;
        $bestScore = 0;

        foreach ($this->intents() as $intent) {
            $score = $this->scoreIntent($normalized, $intent);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIntent = $intent;
            }
        }

        if ($bestIntent !== null && $bestScore > 0) {
            $answer = $bestIntent['answer'];

            return is_callable($answer) ? $answer($normalized, $history) : $answer;
        }

        return $this->fallback($normalized);
    }

    /**
     * Normalisasi teks input: huruf kecil, hapus tanda baca berlebih,
     * dan ubah singkatan/slang umum menjadi kata baku.
     */
    private function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = str_replace(["'", '’', '"', '?', '!', ',', '.', ';', ':', '(', ')'], ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        $replacements = [
            '/\bbrp\b/u' => 'berapa',
            '/\bdmn\b/u' => 'dimana',
            '/\bdi mana\b/u' => 'dimana',
            '/\bkpn\b/u' => 'kapan',
            '/\bgmn\b/u' => 'gimana',
            '/\bbgm\b/u' => 'bagaimana',
            '/\bgimana\b/u' => 'bagaimana',
            '/\bga\b/u' => 'tidak',
            '/\bgak\b/u' => 'tidak',
            '/\bnggak\b/u' => 'tidak',
            '/\btdk\b/u' => 'tidak',
            '/\byg\b/u' => 'yang',
            '/\butk\b/u' => 'untuk',
            '/\bdgn\b/u' => 'dengan',
            '/\bdr\b/u' => 'dari',
            '/\bsholat\b/u' => 'shalat',
            '/\bsalat\b/u' => 'shalat',
            '/\bsolat\b/u' => 'shalat',
            '/\bjumat\b/u' => 'jumat',
            '/\bjumatan\b/u' => 'shalat jumat',
            '/\bzuhur\b/u' => 'dzuhur',
            '/\basar\b/u' => 'ashar',
            '/\bmagrib\b/u' => 'maghrib',
            '/\bwudu\b/u' => 'wudhu',
            '/\binfak\b/u' => 'infaq',
            '/\bramadan\b/u' => 'ramadhan',
            '/\bumroh\b/u' => 'umrah',
            '/\btelpon\b/u' => 'telepon',
            '/\btlp\b/u' => 'telepon',
            '/\bno\b/u' => 'nomor',
            '/\bwa\b/u' => 'whatsapp',
            '/\big\b/u' => 'instagram',
            '/\byt\b/u' => 'youtube',
            '/\brek\b/u' => 'rekening',
            '/\bmesjid\b/u' => 'masjid',
            '/\bperpus\b/u' => 'perpustakaan',
            '/\bustad\b/u' => 'ustadz',
            '/\bpukul\b/u' => 'jam',
        ];

        return trim((string) preg_replace(array_keys($replacements), array_values($replacements), $text));
    }

    /**
     * Hitung skor kecocokan antara input user dan definisi intent.
     *
     * @param  array{phrases?: array<int, string>, keywords: array<int, string>, stems?: array<int, string>, weight?: int}  $intent
     */
    private function scoreIntent(string $text, array $intent): int
    {
        $score = 0;

        foreach ($intent['phrases'] ?? [] as $phrase) {
            if (str_contains($text, $phrase)) {
                $score += 8 + substr_count($phrase, ' ') * 2;
            }
        }

        foreach ($intent['keywords'] as $keyword) {
            if (str_contains($keyword, ' ')) {
                if (str_contains($text, $keyword)) {
                    $score += 6;
                }
            } elseif ($this->matchesWholeWord($text, $keyword)) {
                $score += 4;
            }
        }

        foreach ($intent['stems'] ?? [] as $stem) {
            if (mb_strlen($stem) >= 4 && str_contains($text, $stem)) {
                $score += 2;
            }
        }

        if ($score > 0 && isset($intent['weight'])) {
            $score += $intent['weight'];
        }

        return $score;
    }

    private function matchesWholeWord(string $text, string $word): bool
    {
        return (bool) preg_match('/(?<![a-z0-9])'.preg_quote($word, '/').'(?![a-z0-9])/u', $text);
    }

    private function isShortFollowUp(string $normalized): bool
    {
        $wordCount = count(explode(' ', $normalized));

        return $wordCount <= 4 && (bool) preg_match(
            '/\b(berapa|kapan|dimana|bagaimana|syarat|cara|daftar|biaya|gratis|jam|buka|kontak|lokasi)\b/u',
            $normalized
        );
    }

    /**
     * @param  array<int, array{role: string, text: string}>  $history
     */
    private function resolveFollowUp(string $normalized, array $history): ?string
    {
        $lastUserMessages = array_values(array_filter(
            $history,
            fn ($item) => ($item['role'] ?? '') === 'user'
        ));

        if (empty($lastUserMessages)) {
            return null;
        }

        $previous = $this->normalize((string) end($lastUserMessages)['text']);
        if ($previous === '' || $previous === $normalized) {
            return null;
        }

        $combined = trim($previous.' '.$normalized);

        $bestIntent = null;
        $bestScore = 0;

        foreach ($this->intents() as $intent) {
            $score = $this->scoreIntent($combined, $intent);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIntent = $intent;
            }
        }

        if ($bestIntent !== null && $bestScore >= 6) {
            $answer = $bestIntent['answer'];

            return is_callable($answer) ? $answer($combined, $history) : $answer;
        }

        return null;
    }

    /**
     * @return array<int, array{
     *   phrases?: array<int, string>,
     *   keywords: array<int, string>,
     *   stems?: array<int, string>,
     *   weight?: int,
     *   answer: string|callable
     * }>
     */
    private function intents(): array
    {
        return [
            // 1. JAM BUKA & OPERASIONAL MASJID / SEKRETARIAT
            [
                'phrases' => [
                    'buka jam berapa', 'jam buka', 'tutup jam berapa', 'jam tutup',
                    'jam operasional', 'jam pelayanan', 'buka setiap hari',
                    'masjid buka', 'pusdai buka', 'sekretariat buka',
                ],
                'keywords' => ['operasional', 'buka', 'tutup', 'jam', 'pelayanan', 'libur', 'weekend', 'sabtu', 'minggu'],
                'stems' => ['operasional'],
                'weight' => 1,
                'answer' => "🕌 **Jam Buka Masjid & Pelayanan PUSDAI Jawa Barat:**\n\n"
                    ."• **Area Ibadah Masjid:** Terbuka **setiap hari** untuk jamaah melaksanakan shalat fardhu 5 waktu (dari sebelum Subuh sekitar pukul 04.00 WIB hingga selesai Isya/malam hari).\n"
                    ."• **Sekretariat & Pelayanan Administrasi:** Buka **Senin – Jumat, pukul 08.00 – 16.00 WIB**.\n"
                    ."• **Layanan Jenazah & Ambulans:** Siaga **24 jam** setiap hari di nomor **0812-3456-7890**.\n\n"
                    .'Jika ingin menghubungi sekretariat di jam kerja, silakan telepon **(022) 7217530/31**.',
            ],

            // 2. SHALAT JUMAT
            [
                'phrases' => ['shalat jumat', 'khotbah jumat', 'khutbah jumat', 'khatib jumat'],
                'keywords' => ['jumat', 'khotbah', 'khutbah', 'khatib'],
                'answer' => "🕌 **Shalat Jumat di Masjid Raya PUSDAI:**\n\n"
                    ."Masjid Raya PUSDAI menyelenggarakan shalat Jumat berjamaah setiap hari Jumat di ruang utama masjid (kapasitas hingga 4.000 jamaah).\n\n"
                    ."Waktu Dzuhur Bandung berkisar pukul **11.55 WIB** (menyesuaikan jadwal shalat harian). Disarankan datang lebih awal agar mendapat shaf di ruang utama dan area parkir yang nyaman.",
            ],

            // 3. FASILITAS UMUM (PARKIR, WUDHU, TOILET, MUKENA, DISABILITAS)
            [
                'phrases' => [
                    'ada parkir', 'tempat parkir', 'parkir luas', 'tempat wudhu',
                    'kamar mandi', 'ramah disabilitas', 'kursi roda', 'bawa anak',
                ],
                'keywords' => ['parkir', 'parkiran', 'toilet', 'wc', 'mukena', 'sarung', 'disabilitas', 'kantin', 'wifi', 'ac', 'itikaf'],
                'stems' => ['parkir', 'wudhu', 'toilet', 'itikaf'],
                'answer' => "✨ **Fasilitas Umum Masjid Raya PUSDAI:**\n\n"
                    ."• **Area Parkir:** Tersedia area parkir luas untuk motor, mobil, maupun bus rombongan.\n"
                    ."• **Tempat Wudhu & Toilet:** Terpisah antara jamaah ikhwan (putra) dan akhwat (putri), bersih serta terawat.\n"
                    ."• **Perlengkapan Shalat:** Tersedia mukena, sarung, dan Al-Qur'an di area masjid.\n"
                    ."• **Ruang Utama & Plaza:** Ruang shalat utama berkapasitas ~4.000 orang, serta selasar/plaza yang nyaman untuk keluarga dan kegiatan keumatan.\n\n"
                    .'Untuk kegiatan khusus seperti i\'tikaf Ramadhan atau peminjaman ruangan acara, silakan cek halaman **Agenda** atau **Penggunaan Fasilitas**.',
            ],

            // 4. RUTE & TRANSPORTASI MENUJU PUSDAI
            [
                'phrases' => [
                    'cara ke pusdai', 'naik apa', 'rute ke pusdai', 'dari stasiun',
                    'dekat mana', 'sebelah mana', 'arah ke pusdai',
                ],
                'keywords' => ['rute', 'angkot', 'kereta', 'stasiun', 'bandara', 'terminal', 'gedung sate', 'gasibu', 'transportasi', 'ojek'],
                'answer' => "📍 **Akses & Rute ke PUSDAI Jawa Barat:**\n\n"
                    ."Masjid Raya PUSDAI beralamat di **Jl. Diponegoro No. 63, Bandung** — kawasan strategis dekat **Lapangan Gasibu** dan **Gedung Sate**.\n\n"
                    ."• **Dari Stasiun Bandung:** Sekitar 15–20 menit berkendara via Jl. Wastukencana / Jl. Diponegoro.\n"
                    ."• **Transportasi Umum:** Dapat dijangkau dengan angkutan kota/Trans Metro Pasundan rute arah Gedung Sate/Diponegoro atau ojek/taksi online.\n\n"
                    .'Buka petunjuk arah langsung di Google Maps: https://maps.google.com/?q=Pusdai+Jawa+Barat',
            ],

            // 5. ALAMAT & LOKASI
            [
                'phrases' => ['alamat pusdai', 'lokasi pusdai', 'dimana pusdai'],
                'keywords' => ['alamat', 'lokasi', 'dimana', 'maps', 'peta', 'diponegoro'],
                'answer' => "📍 **Alamat Masjid Raya PUSDAI Jawa Barat:**\n"
                    ."Jl. Diponegoro No. 63, Cihaur Geulis, Kec. Cibeunying Kaler, Kota Bandung, Jawa Barat 40122.\n\n"
                    .'Buka di Google Maps: https://maps.google.com/?q=Pusdai+Jawa+Barat',
            ],

            // 6. KONTAK & SEKRETARIAT
            [
                'phrases' => ['hubungi pusdai', 'kontak pusdai', 'nomor telepon', 'nomor whatsapp'],
                'keywords' => ['telepon', 'nomor', 'kontak', 'hubungi', 'email', 'whatsapp', 'sekretariat', 'admin'],
                'answer' => "📞 **Kontak Sekretariat PUSDAI Jawa Barat:**\n\n"
                    ."• **Telepon:** (022) 7217530 / 31\n"
                    ."• **Email:** pusdaijabar@gmail.com\n"
                    ."• **Jam Pelayanan:** Senin – Jumat, 08.00 – 16.00 WIB\n"
                    ."• **Sekretariat Kajian (UPP. AQSA):** 0851-4336-4323 (Ruang Adum Lt. 2)\n"
                    .'• **Hotline Jenazah & Ambulans 24 Jam:** 0812-3456-7890',
            ],

            // 7. LAYANAN JENAZAH & AMBULANS
            [
                'phrases' => ['layanan jenazah', 'mobil jenazah', 'orang meninggal'],
                'keywords' => ['jenazah', 'ambulans', 'wafat', 'meninggal', 'kafan', 'pemakaman', 'takziah'],
                'stems' => ['jenazah', 'ambulan'],
                'answer' => "🚑 **Layanan Amil & Pengurusan Jenazah PUSDAI (Siaga 24 Jam):**\n\n"
                    ."Melayani ambulans, pemandian, pengkafanan, pensholatan, hingga pendampingan pemakaman. **Bebas biaya (gratis) bagi kaum dhuafa.**\n\n"
                    ."• **Hotline 24 Jam:** 0812-3456-7890\n"
                    .'• Pengajuan juga bisa diisi langsung melalui halaman **Layanan Jenazah** di situs ini.',
            ],

            // 8. JADWAL SHALAT
            [
                'phrases' => ['jadwal shalat', 'waktu shalat', 'jam shalat', 'adzan'],
                'keywords' => ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya', 'imsak', 'adzan', 'kiblat'],
                'answer' => "🕐 **Jadwal Shalat Bandung (Perkiraan):**\n\n"
                    ."• Imsak: **04.30** WIB\n"
                    ."• Subuh: **04.40** WIB\n"
                    ."• Dzuhur: **11.55** WIB\n"
                    ."• Ashar: **15.17** WIB\n"
                    ."• Maghrib: **17.48** WIB\n"
                    ."• Isya: **19.02** WIB\n\n"
                    .'Jam waktu shalat langsung juga tampil di kartu **Jadwal Shalat Bandung** pada halaman Beranda.',
            ],

            // 9. BERITA & PENGUMUMAN TERBARU (DINAMIS DARI DATABASE)
            [
                'phrases' => ['berita terbaru', 'kabar terbaru', 'artikel terbaru', 'info terbaru', 'ada pengumuman'],
                'keywords' => ['berita', 'artikel', 'pengumuman', 'kabar', 'informasi', 'terbaru', 'update'],
                'answer' => fn () => $this->latestNewsAndAnnouncementsAnswer(),
            ],

            // 10. AGENDA & KEGIATAN (DINAMIS DARI DATABASE)
            [
                'phrases' => ['agenda terdekat', 'acara terbaru', 'kegiatan terbaru', 'jadwal acara', 'agenda bulan'],
                'keywords' => ['agenda', 'kegiatan', 'acara', 'event', 'tablig', 'milad'],
                'answer' => fn () => $this->latestAgendaAnswer(),
            ],

            // 11. KAJIAN RUTIN & PUSDAI ACADEMY
            [
                'phrases' => ['jadwal kajian', 'kajian rutin', 'ikut kajian', 'daftar kajian', 'pusdai academy'],
                'keywords' => ['kajian', 'tahsin', 'fiqih', 'aqidah', 'akhlak', 'bahasa arab', 'talk show', 'tazkiyyah', 'academy', 'kelas', 'ngaji', 'pengajian', 'ustadz'],
                'stems' => ['kajian', 'ngaji'],
                'answer' => "📖 **Jadwal Kajian Rutin PUSDAI (Gratis untuk Umum):**\n\n"
                    ."• **Senin** 09.00–11.30: Qur'an Tahsin (Ust. Denoi Abdul Aziz)\n"
                    ."• **Selasa** 10.00–11.30: Qur'an Essentia (Ust. Fajrin Nurul Haq)\n"
                    ."• **Selasa** 13.00–14.30: Qur'an Pra Tahsin (Ust. Eko Safar Hardianto)\n"
                    ."• **Kamis** 07.00–07.45: Talk Show Dhuha\n"
                    ."• **Kamis** 07.30–10.00: Fiqih Ibadah (Ust. Ramdan Fauzi)\n"
                    ."• **Kamis pekan ke-3** 09.00–11.00: Irsyad Tazkiyyah\n"
                    ."• **Jum'at** 08.30–10.00: Bahasa Arab Al-Qur'an (Ust. Fathurrahman M. Basyari)\n"
                    ."• **Sabtu** 09.00–11.00: Aqidah Akhlaq (Ust. Reza Noor Umboro)\n\n"
                    .'Cukup datang langsung ke Ruang Multimedia PUSDAI. Info lanjut: **Sekretariat UPP. AQSA (0851-4336-4323)** atau halaman **Pusdai Academy**.',
            ],

            // 12. LAYANAN UMUM (RINGKASAN SEMUA LAYANAN)
            [
                'phrases' => ['layanan apa saja', 'ada layanan apa', 'layanan di pusdai', 'daftar layanan'],
                'keywords' => ['layanan', 'fasilitas umat', 'program'],
                'weight' => -1,
                'answer' => "🕌 **Layanan Utama Masjid Raya PUSDAI Jawa Barat:**\n\n"
                    ."1. **Layanan Akad Nikah** — Prosesi akad syar'i di Masjid PUSDAI\n"
                    ."2. **Pembinaan Mualaf** — Pendampingan & bimbingan akidah\n"
                    ."3. **Perpustakaan PUSDAI** — Literasi Islam & koleksi kitab\n"
                    ."4. **KBIHU Haji & Umrah** — Bimbingan manasik terakreditasi\n"
                    ."5. **Seminar & Kajian Islam** — Kajian rutin mingguan gratis\n"
                    ."6. **Layanan Jenazah 24 Jam** — Ambulans & pengurusan jenazah\n"
                    ."7. **Konsultasi Syariah** — Konsultasi hukum Islam bersama asatidzah\n"
                    ."8. **Kalkulator Faraid** — Hitung pembagian waris sesuai syariat\n"
                    ."9. **Donasi Pusdai Care** — ZIS, Zakat Maal, & Wakaf Jariyah\n"
                    ."10. **Penggunaan Fasilitas** — Ruang seminar, multimedia, & plaza\n\n"
                    .'Mau tanya detail tentang layanan yang mana?',
            ],

            // 13. AKAD NIKAH
            [
                'phrases' => ['akad nikah', 'nikah di pusdai', 'syarat nikah', 'biaya nikah'],
                'keywords' => ['akad', 'nikah', 'pernikahan', 'walimah', 'resepsi', 'menikah'],
                'stems' => ['nikah'],
                'answer' => "💍 **Layanan Akad Nikah PUSDAI:**\n\n"
                    ."PUSDAI menyediakan fasilitas pelaksanaan akad nikah yang khidmat dan syar'i di Masjid Raya PUSDAI (serta opsi penyewaan ruang/plaza bila diperlukan untuk acara keluarga).\n\n"
                    .'Untuk pengecekan jadwal kosong, persyaratan berkas KUA, dan rincian biaya, silakan hubungi Sekretariat di **(022) 7217530/31** pada jam kerja (Senin–Jumat, 08.00–16.00 WIB).',
            ],

            // 14. PEMBINAAN MUALAF
            [
                'phrases' => ['masuk islam', 'syahadat', 'pembinaan mualaf', 'saudara baru'],
                'keywords' => ['mualaf', 'syahadat'],
                'answer' => "🤲 **Pembinaan Mualaf PUSDAI:**\n\n"
                    ."PUSDAI mendampingi proses ikrar syahadat serta memberikan pembinaan keislaman berkelanjutan bagi saudara baru (akidah, tata cara wudhu, shalat, dan baca Al-Qur'an).\n\n"
                    .'Silakan hubungi Sekretariat **(022) 7217530/31** untuk penjadwalan pendampingan.',
            ],

            // 15. PERPUSTAKAAN & MUSHAF
            [
                'phrases' => ['perpustakaan digital', 'pinjam buku', 'jam perpustakaan'],
                'keywords' => ['perpustakaan', 'buku', 'literasi', 'kitab', 'mushaf', 'baca'],
                'stems' => ['pustaka'],
                'answer' => "📚 **Perpustakaan PUSDAI:**\n\n"
                    ."Perpustakaan PUSDAI menyediakan koleksi buku keislaman, kitab kuning, referensi tafsir, serta dokumentasi Mushaf Al-Qur'an khas PUSDAI Jabar.\n\n"
                    .'Katalog bacaan juga dapat dijelajahi melalui halaman **Perpustakaan Digital** di situs ini. Untuk kunjungan langsung, ikuti jam pelayanan Senin–Jumat pukul 08.00–16.00 WIB.',
            ],

            // 16. KBIHU HAJI & UMRAH
            [
                'phrases' => ['daftar haji', 'bimbingan manasik', 'haji dan umrah'],
                'keywords' => ['haji', 'umrah', 'kbihu', 'manasik'],
                'answer' => "🕋 **KBIHU Haji & Umrah PUSDAI:**\n\n"
                    ."KBIHU PUSDAI melayani bimbingan manasik haji dan umrah secara terarah, profesional, dan terakreditasi sesuai tuntunan syariat.\n\n"
                    .'Informasi pendaftaran gelombang dan jadwal manasik dapat ditanyakan langsung ke Sekretariat **(022) 7217530/31**.',
            ],

            // 17. WARIS / FARAID
            [
                'phrases' => ['kalkulator faraid', 'hitung waris', 'pembagian warisan'],
                'keywords' => ['waris', 'faraid', 'warisan', 'harta', 'ahli waris'],
                'answer' => "⚖️ **Kalkulator Faraid (Waris Islam):**\n\n"
                    ."Anda dapat menggunakan fitur **Kalkulator Faraid** di situs ini untuk menyimulasikan pembagian harta warisan sesuai ketentuan syariat Islam.\n\n"
                    .'Untuk kasus keluarga yang kompleks atau sengketa, sangat disarankan berkonsultasi langsung lewat layanan **Konsultasi Syariah PUSDAI**.',
            ],

            // 18. KONSULTASI SYARIAH
            [
                'phrases' => ['konsultasi syariah', 'tanya ustadz', 'tanya hukum'],
                'keywords' => ['konsultasi', 'syariah', 'hukum', 'fatwa'],
                'answer' => "💬 **Konsultasi Syariah PUSDAI:**\n\n"
                    ."Layanan ini terbuka bagi jamaah yang ingin menanyakan persoalan hukum Islam, ibadah, muamalah, maupun keluarga.\n\n"
                    .'Silakan kirim pertanyaan melalui halaman **Konsultasi Syariah** di situs ini atau hubungi Sekretariat **(022) 7217530/31**.',
            ],

            // 19. SEWA FASILITAS & TARIF
            [
                'phrases' => ['sewa ruang', 'sewa gedung', 'penggunaan fasilitas', 'harga sewa', 'tarif sewa', 'kapasitas ruang'],
                'keywords' => ['sewa', 'fasilitas', 'ruang', 'aula', 'seminar', 'plaza', 'multimedia', 'gedung', 'tarif', 'kapasitas'],
                'answer' => "🏛️ **Penggunaan & Penyewaan Fasilitas PUSDAI:**\n\n"
                    ."• **Masjid / Ruang Utama:** Kapasitas ±4.000 orang (infaq sukarela untuk kegiatan ibadah)\n"
                    ."• **Ruang Multimedia:** Kapasitas 60 orang — Rp 2.500.000 / hari\n"
                    ."• **Ruang Seminar Besar:** Kapasitas 100 orang — Rp 2.000.000 / hari\n"
                    ."• **Ruang Seminar Kecil A/B:** Kapasitas 40 orang — Rp 1.000.000 / hari\n"
                    ."• **Plaza PUSDAI:** Kapasitas 1.000 orang — Rp 10.000.000 / hari\n\n"
                    .'Pengajuan jadwal dan surat izin silakan melalui halaman **Penggunaan Fasilitas** atau Sekretariat **(022) 7217530/31**.',
            ],

            // 20. DONASI & ZISWAF
            [
                'phrases' => ['cara donasi', 'pusdai care', 'nomor rekening', 'bayar zakat', 'salurkan infaq'],
                'keywords' => ['donasi', 'infaq', 'sedekah', 'wakaf', 'rekening', 'transfer', 'qris'],
                'stems' => ['donas'],
                'answer' => "❤️ **Donasi & Pusdai Care:**\n\n"
                    ."Salurkan ZIS (Zakat, Infak, Sedekah), Zakat Maal 2,5%, dan Wakaf Jariyah Anda secara amanah melalui program **Pusdai Care**.\n\n"
                    .'Detail rekening resmi, QRIS, serta **Kalkulator Zakat instan** tersedia lengkap di halaman **Donasi**. Konfirmasi donasi: **(022) 7217530/31**.',
            ],

            // 21. ZAKAT (FITRAH, PROFESI, MAAL, UMUM)
            [
                'phrases' => ['zakat fitrah'],
                'keywords' => ['fitrah'],
                'answer' => "🌾 **Zakat Fitrah:**\n\n"
                    ."Wajib ditunaikan setiap muslim yang mampu menjelang Idul Fitri sebesar 1 sha' makanan pokok (±2,5–3 kg beras per jiwa).\n\n"
                    .'PUSDAI menerima dan menyalurkan zakat fitrah melalui **Pusdai Care** menjelang akhir Ramadhan.',
            ],
            [
                'phrases' => ['zakat profesi', 'zakat penghasilan', 'zakat gaji'],
                'keywords' => ['profesi', 'penghasilan', 'gaji'],
                'answer' => "💼 **Zakat Profesi / Penghasilan:**\n\n"
                    ."Dihitung **2,5%** dari penghasilan yang telah mencapai nisab (setara 85 gram emas per tahun atau kisaran Rp 7,5 juta per bulan).\n\n"
                    .'Gunakan **Kalkulator Zakat** di halaman **Donasi** untuk menghitung nominalnya secara otomatis.',
            ],
            [
                'phrases' => ['zakat maal', 'zakat harta', 'hitung zakat'],
                'keywords' => ['zakat', 'maal', 'nisab', 'haul'],
                'answer' => "⚖️ **Tentang Zakat:**\n\n"
                    ."• **Zakat Maal / Harta:** 2,5% dari tabungan, emas, atau aset yang mencapai nisab (85 gr emas) dan haul (1 tahun).\n"
                    ."• **Zakat Profesi:** 2,5% dari penghasilan yang mencapai nisab.\n"
                    ."• **Zakat Fitrah:** ±2,5–3 kg beras per jiwa menjelang Idul Fitri.\n\n"
                    .'Anda dapat menghitungnya langsung menggunakan **Kalkulator Zakat** di halaman **Donasi** PUSDAI.',
            ],

            // 22. STREAMING / PUSDAI TV / SOSMED
            [
                'phrases' => ['pusdai tv', 'live streaming', 'sosial media', 'media sosial'],
                'keywords' => ['streaming', 'youtube', 'instagram', 'facebook', 'live', 'podcast', 'siaran', 'sosmed'],
                'answer' => "📺 **Pusdai TV & Media Sosial Resmi:**\n\n"
                    ."• **YouTube (Live Kajian):** https://www.youtube.com/@PusdaiJabar\n"
                    ."• **Instagram:** @pusdaijabar\n"
                    ."• **Facebook:** pusdaijabar\n\n"
                    .'Anda juga bisa mengakses tautan langsung siaran melalui halaman **Pusdai TV** di situs ini.',
            ],

            // 23. GALERI FOTO
            [
                'phrases' => ['galeri foto', 'foto masjid'],
                'keywords' => ['galeri', 'foto', 'gambar', 'arsitektur'],
                'answer' => "📸 **Galeri Foto PUSDAI:**\n\n"
                    .'Dokumentasi arsitektur masjid, kegiatan kajian, bimbingan manasik, dan bakti sosial tersedia lengkap di halaman **Galeri Foto**.',
            ],

            // 24. PROFIL DKM & SEJARAH
            [
                'phrases' => ['profil dkm', 'struktur dkm', 'ketua dkm', 'imam besar', 'pengurus pusdai'],
                'keywords' => ['profil', 'dkm', 'pengurus', 'ketua', 'struktur', 'imam'],
                'answer' => "🏛️ **Profil & Struktur DKM PUSDAI Jawa Barat:**\n\n"
                    ."• **Imam Besar:** Prof. Dr. KH. Rahmat Syafei (Wakil: Prof. Dr. H. Rosihon Anwar, M.Ag)\n"
                    ."• **Ketua DKM:** Dr. KH. Jujun Junaedi, M.A\n"
                    ."• **Sekretaris:** Dr. H. Ijang Falsal\n"
                    ."• **Bendahara:** H. Agus Salman, M.Ag\n"
                    ."• **Bidang Kerja:** Idarah, Imarah, dan Riayah\n\n"
                    .'Daftar lengkap pengurus dan tupoksi tersedia di halaman **Profil & Struktur DKM**.',
            ],
            [
                'phrases' => ['sejarah pusdai', 'tahun berdiri', 'kapan berdiri', 'apa itu pusdai', 'tentang pusdai'],
                'keywords' => ['sejarah', 'berdiri', 'didirikan', '1982', 'pusdai'],
                'weight' => -2,
                'answer' => "📜 **Tentang & Sejarah PUSDAI Jawa Barat:**\n\n"
                    ."Masjid Raya Pusat Dakwah Islam (**PUSDAI**) Jawa Barat digagas sejak **1982** dan menjadi ikon pusat syiar dakwah, pendidikan, ekonomi syariah, serta pelayanan umat Islam di Bandung dan Jawa Barat.\n\n"
                    .'Baca selengkapnya di halaman **Sejarah** di situs ini.',
            ],

            // 25. PENGETAHUAN IBADAH & ISLAM DASAR
            [
                'phrases' => ['rukun islam', 'rukun iman', 'dasar islam', 'belajar islam'],
                'keywords' => ['rukun', 'syahadat', 'iman'],
                'answer' => "📖 **Rukun Islam & Rukun Iman:**\n\n"
                    ."• **5 Rukun Islam:** Syahadat, Shalat 5 waktu, Zakat, Puasa Ramadhan, dan Haji bagi yang mampu.\n"
                    ."• **6 Rukun Iman:** Iman kepada Allah, Malaikat, Kitab-kitab, Rasul, Hari Akhir, serta Qada & Qadar.\n\n"
                    .'Bagi yang ingin mendalami dasar Islam, PUSDAI menyelenggarakan kajian rutin gratis setiap pekan dan program **Pembinaan Mualaf**.',
            ],
            [
                'phrases' => ['tata cara shalat', 'shalat wajib', 'shalat sunnah', 'shalat tahajud', 'shalat dhuha'],
                'keywords' => ['shalat', 'tahajud', 'dhuha', 'rawatib', 'qiyamul', 'subuh'],
                'weight' => -1,
                'answer' => "🕌 **Ibadah Shalat:**\n\n"
                    ."Shalat fardhu 5 waktu (Subuh, Dzuhur, Ashar, Maghrib, Isya) adalah tiang agama, dilengkapi shalat sunnah seperti Tahajud, Dhuha, dan Rawatib.\n\n"
                    .'Masjid PUSDAI terbuka untuk shalat berjamaah setiap hari. Untuk pendalaman fiqih shalat, ikuti kajian **Fiqih Ibadah** (Kamis 07.30 WIB) atau **Talk Show Dhuha** (Kamis 07.00 WIB).',
            ],
            [
                'phrases' => ['cara wudhu', 'batal wudhu', 'tata cara wudhu'],
                'keywords' => ['wudhu', 'tayamum', 'bersuci', 'najis'],
                'answer' => "💧 **Wudhu & Bersuci:**\n\n"
                    ."Rukun wudhu meliputi: niat, membasuh wajah, membasuh kedua tangan hingga siku, mengusap sebagian kepala, membasuh kedua kaki hingga mata kaki, dan tertib. Jika berhalangan menggunakan air atau sakit, diperbolehkan tayamum.\n\n"
                    .'Pembahasan fiqih bersuci dibahas dalam kajian **Fiqih Ibadah** setiap Kamis pukul 07.30 WIB di PUSDAI.',
            ],
            [
                'phrases' => ['puasa ramadhan', 'puasa sunnah', 'senin kamis', 'buka puasa'],
                'keywords' => ['puasa', 'ramadhan', 'shaum', 'sahur', 'berbuka', 'syawal'],
                'answer' => "🌙 **Ibadah Puasa:**\n\n"
                    ."Puasa Ramadhan wajib bagi setiap muslim yang baligh, berakal, sehat, dan mampu. Puasa sunnah yang dianjurkan antara lain Senin–Kamis, Ayyamul Bidh (tanggal 13–15 Hijriah), dan puasa Syawal.\n\n"
                    .'Selama Ramadhan, PUSDAI rutin mengadakan kajian, buka puasa bersama, dan qiyamul lail; infonya diperbarui di halaman **Agenda**.',
            ],
            [
                'phrases' => ['doa sehari hari', 'doa agar', 'minta doa'],
                'keywords' => ['doa', 'berdoa', 'dzikir', 'wirid', 'istighfar', 'sholawat', 'taubat', 'sabar', 'syukur'],
                'answer' => "🤲 **Doa, Dzikir & Ketenteraman Hati:**\n\n"
                    ."Allah memerintahkan hamba-Nya untuk berdoa, memperbanyak dzikir, istighfar, sholawat, serta menjaga kesabaran dan rasa syukur.\n\n"
                    .'Tema penyucian jiwa dibahas dalam kajian **Aqidah Akhlaq** (Sabtu 09.00 WIB) dan **Irsyad Tazkiyyah** (Kamis pekan ke-3, 09.00 WIB). Untuk bimbingan persoalan pribadi, silakan hubungi layanan **Konsultasi Syariah**.',
            ],

            // 26. APA YANG BISA DIBANTU / MENU / SAPAAN / TERIMA KASIH
            [
                'phrases' => ['bisa bantu apa', 'bisa tanya apa', 'kamu siapa', 'siapa kamu', 'cara pakai'],
                'keywords' => ['bantu', 'fitur', 'menu', 'panduan', 'bantuan'],
                'weight' => -2,
                'answer' => $this->greetingAnswer(),
            ],
            [
                'phrases' => ['assalamu alaikum', 'selamat pagi', 'selamat siang', 'selamat sore', 'selamat malam'],
                'keywords' => ['assalam', 'salam', 'halo', 'hai', 'hello', 'pagi', 'siang', 'sore', 'malam'],
                'weight' => -2,
                'answer' => $this->greetingAnswer(),
            ],
            [
                'phrases' => ['terima kasih', 'makasih banyak'],
                'keywords' => ['makasih', 'thanks', 'syukron', 'jazakallah', 'jazakumullah'],
                'answer' => "Afwan, sama-sama! 😊 Semoga Allah senantiasa memudahkan urusan Anda.\n\nJika ada hal lain yang ingin ditanyakan seputar PUSDAI atau ibadah sehari-hari, silakan tulis saja di sini. 🕌",
            ],
        ];
    }

    private function greetingAnswer(): string
    {
        return "Wa'alaikumussalam warahmatullahi wabarakatuh! 🕌\n\n"
            ."Saya **Asisten PUSDAI**, siap membantu Anda dengan berbagai informasi:\n"
            ."• **Operasional & Lokasi:** Jam buka masjid/sekretariat, parkir, fasilitas, & rute ke Jl. Diponegoro No. 63\n"
            ."• **Jadwal & Acara:** Jadwal shalat, shalat Jumat, kajian rutin, agenda, berita & pengumuman terbaru\n"
            ."• **Layanan Umat:** Akad nikah, mualaf, perpustakaan, KBIHU haji-umrah, jenazah 24 jam, konsultasi syariah, faraid, sewa ruang\n"
            ."• **ZISWAF & Ibadah Dasar:** Donasi Pusdai Care, zakat, shalat, wudhu, puasa, dan doa\n\n"
            .'Silakan ketik pertanyaan Anda dengan bahasa sehari-hari!';
    }

    private function latestAgendaAnswer(): string
    {
        try {
            $agendas = Agenda::terbit()
                ->kegiatan()
                ->orderBy('tanggal')
                ->take(4)
                ->get();

            if ($agendas->isNotEmpty()) {
                $lines = ["📅 **Agenda Kegiatan PUSDAI Terbaru:**\n"];
                foreach ($agendas as $agenda) {
                    $tanggal = $agenda->tanggal ? $agenda->tanggal->translatedFormat('d M Y') : ($agenda->hari ?? 'Segera');
                    $waktu = $agenda->waktu ? " ({$agenda->waktu})" : '';
                    $lines[] = "• **{$agenda->judul}** — {$tanggal}{$waktu}";
                }
                $lines[] = "\nLihat rincian dan jadwal kajian rutin mingguan gratis di halaman **Agenda** atau **Pusdai Academy**.";

                return implode("\n", $lines);
            }
        } catch (\Throwable) {
            // Abaikan jika tabel belum tersedia (misal pada test tanpa migrasi)
        }

        return "📅 **Agenda & Kegiatan PUSDAI:**\n\n"
            ."Daftar tablig akbar, kajian akbar, santunan, dan kegiatan keumatan terbaru tersedia di halaman **Agenda** di situs ini.\n\n"
            .'Untuk kajian mingguan rutin (gratis untuk umum), silakan cek halaman **Pusdai Academy** atau hubungi Sekretariat UPP. AQSA di **0851-4336-4323**.';
    }

    private function latestNewsAndAnnouncementsAnswer(): string
    {
        try {
            $articles = Article::terbit()
                ->latest('published_at')
                ->take(3)
                ->get();

            $announcements = Announcement::where('is_active', true)
                ->latest()
                ->take(2)
                ->get();

            if ($articles->isNotEmpty() || $announcements->isNotEmpty()) {
                $lines = [];

                if ($announcements->isNotEmpty()) {
                    $lines[] = '📢 **Pengumuman Penting:**';
                    foreach ($announcements as $item) {
                        $lines[] = "• **{$item->judul}:** ".Str::limit(strip_tags((string) $item->isi), 100);
                    }
                    $lines[] = '';
                }

                if ($articles->isNotEmpty()) {
                    $lines[] = '📰 **Berita Terbaru PUSDAI:**';
                    foreach ($articles as $article) {
                        $lines[] = "• **{$article->judul}** ({$article->kategori})";
                    }
                }

                $lines[] = "\nBaca selengkapnya di halaman **Berita** pada menu utama.";

                return implode("\n", $lines);
            }
        } catch (\Throwable) {
            // Abaikan jika tabel belum tersedia
        }

        return "📰 **Berita & Informasi PUSDAI:**\n\n"
            .'Berita syiar, artikel keislaman, serta pengumuman resmi DKM PUSDAI dapat Anda baca di halaman **Berita** di situs ini.';
    }

    private function fallback(string $normalized): string
    {
        return "Mohon maaf, saya belum menemukan jawaban pasti untuk \"{$normalized}\" pada database informasi cepat saya. 🕌\n\n"
            ."Anda bisa menanyakan topik berikut dengan bebas:\n"
            ."• **Masjid & Fasilitas:** Jam buka masjid/sekretariat, shalat Jumat, parkir, wudhu, alamat & rute\n"
            ."• **Jadwal & Info:** Jadwal shalat, kajian rutin, agenda kegiatan, berita & pengumuman terbaru\n"
            ."• **Layanan:** Akad nikah, mualaf, perpustakaan, KBIHU, layanan jenazah 24 jam, sewa ruang, faraid\n"
            ."• **Donasi & Ibadah:** Donasi Pusdai Care, zakat, shalat, wudhu, puasa, doa\n\n"
            .'Untuk pertanyaan khusus/kasus pribadi, silakan hubungi **Konsultasi Syariah** atau Sekretariat di **(022) 7217530/31** (`pusdaijabar@gmail.com`).';
    }
}
