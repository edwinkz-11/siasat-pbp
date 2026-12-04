<?php

/**
 * Pilihan form Pengajuan Poin KKM: Jenis Kegiatan -> Kegiatan -> Posisi,
 * beserta daftar tingkat kegiatan dan kode hurufnya pada Transkrip KKM.
 */
$omb = 'ORIENTASI MAHASISWA BARU';
$web = 'MEMBANTU PEMBUATAN /PEMBAHARUAN WEB ATAU SISTEM DATABASE DALAM SUATU KEGIATAN/LEMBAGA';
$lain = 'KEGIATAN LAIN DILUAR RUMPUN ORIENTASI MAHASISWA BARU, KETRAMPILAN PROFESIONAL, KETRAMPILAN BERSIFAT KEMANUSIAAN, DAN KETRAMPILAN PENUNJANG';

$pengurus = ['ANGGOTA', 'SEKRETARIS/BENDAHARA/KABID ( SETARANYA )', 'KETUA'];
$lomba = ['PESERTA', 'FINALIS', 'JUARA III', 'JUARA II', 'JUARA I'];

return [
    'tree' => [
        $omb => [$omb => [$omb]],
        'KETERAMPILAN PROFESIONAL' => [
            'KOMPETISI SESUAI DENGAN BIDANG KEILMUAN' => ['PESERTA/PENDAFTAR', 'FINALIS', 'JUARA III', 'JUARA II', 'JUARA I'],
            'PENELITIAN' => ['TERLIBAT PENELITIAN DOSEN'],
            'PROGRAM PENELITIAN MAHASISWA' => ['PESERTA'],
            'KEGIATAN ILMIAH (SEMINAR, WORKSHOP, KONFERENSI, LOKAKARYA, DISKUSI)' => ['PESERTA', 'MODERATOR', 'PENYAJI POSTER', 'PENYAJI ORAL', 'NARASUMBER/PEMBICARA'],
            'PUBLIKASI' => ['PENULIS'],
            'PENGAJARAN' => ['ASISTEN'],
            'PENGABDIAN MASYARAKAT SESUAI DENGAN BIDANG KEILMUAN' => ['RUTIN', 'INSIDENTAL'],
            'KONSER / PAMERAN SESUAI BIDANG KEILMUAN' => ['KONSER/PAMERAN TUNGGAL', 'KONSER/PAMERAN BERSAMA'],
            'PENGEMBANGAN KEWIRAUSAHAAN' => ['PENGEMBANGAN KEWIRAUSAHAAN'],
            'PENGEMBANGAN KARIR' => ['CAREER WORKSHOP', 'COMPANY PRESENTATION', 'CAREER FEST', 'KULIAH TAMU'],
        ],
        'KETERAMPILAN BERSIFAT KEMANUSIAAN' => [
            'KEPEMIMPINAN' => [
                'LATIHAN DASAR KEPEMIMPINAN MAHASISWA',
                'LATIHAN MENENGAH KEPEMIMPINAN MAHASISWA',
                'LATIHAN LANJUT KEPEMIMPINAN MAHASISWA',
                'PEMATERI/PELATIH LATIHAN KEPEMIMPINAN',
            ],
            'KETERLIBATAN DALAM ORGANISASI KEMAHASISWAAN' => $pengurus,
            'KBM/PUSAT STUDI ( dinilai pada keorganisasian, bukan pengutusan )' => $pengurus,
            'KEPANITIAAN' => ['SC ( KOLEKTIF )', 'ANGGOTA', 'SEKRETARIS/BENDAHARA/KA.SIE/KOORDINATOR', 'KETUA', 'SATGAS/BADAN KERJA/PANITIA AD HOC ( KOLEKTIF )'],
            'BAKAT DAN MINAT ( meliputi : Olah Raga, Seni, Budaya/Bahasa, Lingkungan, Teknologi Informatika, dll )' => $lomba,
            'KONSER/PAMERAN DI LUAR BIDANG KEILMUAN' => ['KONSER/PAMERAN TUNGGAL', 'KONSER/PAMERAN BERSAMA'],
            'PENGABDIAN KEPADA MASYARAKAT DI LUAR BIDANG KEILMUAN' => ['RUTIN', 'INSIDENTAL'],
        ],
        'KETERAMPILAN PENUNJANG' => [
            'PESERTA PERTUKARAN MAHASISWA' => ['PESERTA'],
            $web => [$web],
            'PROMOSI FAKULTAS/UNIVERSITAS' => ['KETUA', 'ANGGOTA'],
            $lain => ['KEGIATAN LAIN DI LUAR RUMPUN ORIENTASI MAHASISWA BARU'],
        ],
        'PENGEMBANGAN KARIR' => [
            'CAREER WORKSHOP ONLINE OLEH DKK' => ['PESERTA'],
            'CAREER WORKSHOP OFFLINE OLEH DKK' => ['PESERTA'],
        ],
    ],
    'levels' => [
        'Fakultas',
        'Intern Kampus',
        'Universitas',
        'Lokal (Kabupaten/Kota)',
        'Regional (Propinsi)',
        'Nasional',
        'Internasional',
    ],
    'level_codes' => [
        'Fakultas' => 'F',
        'Intern Kampus' => 'K',
        'Universitas' => 'U',
        'Lokal (Kabupaten/Kota)' => 'L',
        'Regional (Propinsi)' => 'R',
        'Nasional' => 'N',
        'Internasional' => 'I',
    ],
];

