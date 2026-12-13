<?php
/**
 * data/contoh.php
 * ------------------------------------------------------------
 * Berkas data contoh (dummy) untuk mengisi form saat pertama kali
 * dibuka, sekaligus menjadi bahan uji coba perhitungan nanti.
 *
 * Nilai memakai skala 0-100. Berkas ini juga hanya berisi data,
 * tanpa logika perhitungan.
 * ------------------------------------------------------------
 */

return [
    'kehadiran'   => 90, // Nilai Kehadiran contoh
    'tugas_kuis'  => 80, // Nilai Tugas/Kuis contoh
    'uts'         => 70, // Nilai UTS contoh
    'target'      => 80, // Target nilai akhir yang ingin dicapai
    'nilai_akhir' => 85, // Nilai akhir contoh untuk fitur konversi huruf
    'uas_rencana' => 75, // Rencana nilai UAS untuk fitur simulasi nilai akhir
];

/*
 * Catatan:
 * - 'target' bukan komponen penilaian, melainkan target nilai akhir
 *   yang dipakai untuk menghitung kebutuhan nilai UAS nanti.
 * - Nilai UAS sengaja belum diisi karena UAS adalah nilai yang
 *   dicari (komponen yang nilainya ingin diketahui).
 * - 'nilai_akhir' hanya dipakai fitur "Konversi Nilai Huruf"; angkanya
 *   tidak memengaruhi perhitungan target UAS.
 * - 'uas_rencana' hanya dipakai fitur "Simulasi Nilai UAS"; angkanya juga
 *   tidak memengaruhi perhitungan target UAS, karena target UAS mencari
 *   nilai UAS minimal, bukan memakai nilai UAS yang sudah direncanakan.
 */
