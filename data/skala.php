<?php
/**
 * data/skala.php
 * ------------------------------------------------------------
 * Berkas data skala nilai huruf (A/B/C/D/E).
 *
 * Dipakai halaman sebagai acuan target: pengguna bisa melihat
 * rentang nilai akhir yang harus dicapai untuk memperoleh huruf
 * tertentu. Hanya berisi data, tanpa logika hitung.
 *
 * Setiap baris berisi:
 * - huruf      : kode huruf mutu.
 * - min, maks  : rentang nilai akhir (skala 0-100).
 * - keterangan : penjelasan singkat untuk ditampilkan.
 *
 * Silakan sesuaikan ambang batas di bawah dengan aturan kampus
 * masing-masing. Rentang harus berurutan dari nilai tertinggi.
 * ------------------------------------------------------------
 */

return [
    ['huruf' => 'A', 'min' => 85, 'maks' => 100,   'keterangan' => 'Sangat baik'],
    ['huruf' => 'B', 'min' => 75, 'maks' => 84.99, 'keterangan' => 'Baik'],
    ['huruf' => 'C', 'min' => 65, 'maks' => 74.99, 'keterangan' => 'Cukup'],
    ['huruf' => 'D', 'min' => 55, 'maks' => 64.99, 'keterangan' => 'Kurang'],
    ['huruf' => 'E', 'min' => 0,  'maks' => 54.99, 'keterangan' => 'Sangat kurang'],
];
