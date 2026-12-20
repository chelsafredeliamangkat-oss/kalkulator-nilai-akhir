<?php
/**
 * uji/uji_cari_skala.php
 * ------------------------------------------------------------
 * Uji white-box (jalur dasar) untuk fungsi cari_skala() di
 * includes/hitung.php.
 *
 * Cara menjalankan (dari folder proyek):
 *   php uji/uji_cari_skala.php            -> uji kode SEBELUM perbaikan
 *   php uji/uji_cari_skala.php sesudah    -> uji kode SESUDAH perbaikan
 *
 * Hasil AKTUAL diambil dari fungsi asli cari_skala() / nilai_ke_huruf().
 * Jalur (urutan simpul CFG) dilacak dengan replika logika fungsi yang
 * diberi penanda simpul, lalu dicek sama dengan hasil fungsi asli.
 *
 * Simpul CFG:
 *   1 = foreach: masih ada baris skala berikutnya?
 *   2 = if ($nilai >= $baris['min'])
 *   3 = if ($nilai <= $baris['maks'])       (hanya kode lama)
 *   4 = return $baris
 *   5 = return null
 * ------------------------------------------------------------
 */

require __DIR__ . '/../includes/hitung.php';

$mode = ($argv[1] ?? 'sebelum') === 'sesudah' ? 'sesudah' : 'sebelum';

/** Replika kode LAMA dengan penanda simpul. */
function jejak_sebelum(float $nilai): array
{
    $jejak = [];
    foreach (ambil_skala() as $baris) {
        $jejak[] = 1;
        $jejak[] = 2;
        if ($nilai >= $baris['min']) {
            $jejak[] = 3;
            if ($nilai <= $baris['maks']) {
                $jejak[] = 4;
                return [$baris['huruf'], $jejak];
            }
        }
    }
    $jejak[] = 1;
    $jejak[] = 5;
    return [null, $jejak];
}

/** Replika kode BARU (setelah perbaikan) dengan penanda simpul. */
function jejak_sesudah(float $nilai): array
{
    $jejak = [];
    // Simpul 0 = pemeriksaan di luar skala 0-100 (kode baru).
    if ($nilai < 0 || $nilai > 100) {
        $jejak[] = 0;
        $jejak[] = 5;
        return [null, $jejak];
    }
    foreach (ambil_skala() as $baris) {
        $jejak[] = 1;
        $jejak[] = 2;
        if ($nilai >= $baris['min']) {
            $jejak[] = 4;
            return [$baris['huruf'], $jejak];
        }
    }
    $jejak[] = 1;
    $jejak[] = 5;
    return [null, $jejak];
}

/** Menyingkat urutan simpul panjang agar mudah dibaca. */
function tampil_jejak(array $j): string
{
    return implode('-', $j);
}

// Kasus uji: [id, jalur, nilai, huruf yang diharapkan (null = tidak ada huruf)]
// "Hasil yang diharapkan" ditetapkan dari aturan skala sebelum uji dijalankan:
// setiap nilai 0-100 harus punya tepat satu huruf, dan di luar 0-100 tidak ada.
$kasus = [
    ['K1', 'J1', 90,     'A'],
    ['K2', 'J2', 80,     'B'],
    ['K3', 'J3', 84.995, 'B'],
    ['K4', 'T',  85,     'A'],
    ['K5', 'T',  84.99,  'B'],
    ['K6', 'T',  0,      'E'],
    ['K7', 'T',  -1,     null],
    ['K8', 'T',  101,    null],
];

echo "Mode: {$mode} perbaikan\n";
echo str_repeat('=', 92), "\n";
printf("%-4s %-4s %-8s %-9s %-9s %-7s %-6s %s\n",
    'No', 'Jlr', 'Nilai', 'Diharap', 'Aktual', 'Status', 'Replika', 'Jalur (simpul CFG)');
echo str_repeat('-', 92), "\n";

$lulus = 0;
foreach ($kasus as [$id, $jalur, $nilai, $harap]) {
    $aktual = nilai_ke_huruf((float) $nilai);
    [$huruf, $jejak] = $mode === 'sesudah' ? jejak_sesudah((float) $nilai) : jejak_sebelum((float) $nilai);

    $status  = ($aktual === $harap) ? 'LULUS' : 'GAGAL';
    $replika = ($huruf === $aktual) ? 'cocok' : 'BEDA';
    if ($status === 'LULUS') {
        $lulus++;
    }

    printf("%-4s %-4s %-8s %-9s %-9s %-7s %-6s %s\n",
        $id, $jalur, $nilai,
        $harap ?? 'null', $aktual ?? 'null', $status, $replika, tampil_jejak($jejak));
}

echo str_repeat('=', 92), "\n";
printf("Ringkasan: %d dari %d kasus lulus, %d gagal.\n", $lulus, count($kasus), count($kasus) - $lulus);
echo "Jalur J4 (loop tidak pernah masuk, langsung 1-5) tidak dapat dijalankan: lihat laporan.\n";
