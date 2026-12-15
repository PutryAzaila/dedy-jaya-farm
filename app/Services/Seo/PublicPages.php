<?php

namespace App\Services\Seo;

/**
 * Every public, indexable page that is not an animal profile. Single source for the pages
 * sitemap and the page index of /llms.txt and /llms-full.txt.
 */
final class PublicPages
{
    /**
     * @return list<array{path: string, label: string, summary: string, details: string}>
     */
    public static function all(): array
    {
        return [
            [
                'path' => '/',
                'label' => 'Beranda',
                'summary' => 'profil peternakan, ternak pilihan, cara membeli, dan kontak',
                'details' => 'Halaman utama: ternak pilihan yang tersedia, jumlah ternak dan catatan perawatan, cara membeli, cara memindai QR di kandang, dan kotak pencarian yang langsung membuka halaman Sapi atau Kambing.',
            ],
            [
                'path' => '/sapi',
                'label' => 'Sapi',
                'summary' => 'katalog sapi dengan pencarian pintar, filter ras, jenis kelamin, berat, harga, umur, status, dan siap qurban',
                'details' => 'Semua sapi yang bisa dibeli (tersedia dan sudah dipesan). Pencarian memahami kata sehari-hari, singkatan, salah ketik, harga ("di bawah 25 juta"), berat, dan umur. Filter: ras, jenis kelamin, berat, harga, umur, status. Tombol "Siap qurban" menampilkan sapi berumur 2 tahun ke atas. Bisa diurutkan menurut harga, berat, atau yang terbaru.',
            ],
            [
                'path' => '/kambing',
                'label' => 'Kambing',
                'summary' => 'katalog kambing dengan pencarian pintar, filter ras, jenis kelamin, berat, harga, umur, status, dan siap qurban',
                'details' => 'Semua kambing yang bisa dibeli (tersedia dan sudah dipesan), dengan pencarian dan filter yang sama seperti halaman Sapi. "Siap qurban" menampilkan kambing berumur 1 tahun ke atas.',
            ],
            [
                'path' => '/kontak',
                'label' => 'Kontak & lokasi',
                'summary' => 'alamat, peta, jam kunjung, WhatsApp, telepon, email, cara berkunjung, cara membeli, dan tanya jawab',
                'details' => 'Alamat dan peta peternakan, tombol WhatsApp dengan pesan siap kirim, telepon, email, Instagram, jam kunjung, panduan berkunjung ke kandang, langkah membeli (pilih ternak, tanya lewat WhatsApp, booking dengan uang muka, pelunasan), dan tanya jawab seputar harga, pengantaran, kesehatan, dan qurban.',
            ],
            [
                'path' => '/terjual',
                'label' => 'Sudah terjual',
                'summary' => 'galeri ternak yang sudah dibeli, riwayatnya tetap bisa dilihat',
                'details' => 'Galeri sapi dan kambing yang sudah sampai ke pembeli. Halaman tiap ternak tetap terbuka dengan riwayat timbang dan kesehatannya.',
            ],
        ];
    }
}
