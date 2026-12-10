<?php
/**
 * data/bobot.php
 * ------------------------------------------------------------
 * Berkas data bobot penilaian.
 * Berkas ini hanya menyimpan data (tanpa logika hitung), lalu
 * mengembalikan array agar mudah di-include oleh berkas lain.
 *
 * Total seluruh bobot harus 100 (%). Bila total bukan 100,
 * komponen penilaian dianggap belum valid.
 * ------------------------------------------------------------
 */

return [
    // Nama komponen penilaian => bobot dalam persen
    'kehadiran'   => 10, // Kehadiran 10%
    'tugas_kuis'  => 20, // Tugas/Kuis 20%
    'uts'         => 30, // UTS 30%
    'uas'         => 40, // UAS 40%
];

/*
 * Catatan:
 * - Format bobot memakai persen (10, 20, 30, 40), bukan desimal (0.1, 0.2, ...).
 * - Bila nanti bobot diubah, cukup ubah angka di atas; berkas lain
 *   akan otomatis mengikuti karena membaca data dari sini.
 */
