<?php
/**
 * includes/hitung.php
 * ------------------------------------------------------------
 * Berkas kumpulan fungsi bantu (helper) untuk aplikasi
 * "Kalkulator Nilai Akhir dan Target UAS".
 *
 * Fungsi utama:
 * 1. hitungKontribusiNonUAS() - jumlah kontribusi Kehadiran, Tugas/Kuis, UTS.
 * 2. hitungUASMinimum()       - nilai UAS minimal agar target tercapai.
 * 3. tentukanStatus()         - status ketercapaian target.
 *
 * Semua bobot diambil dari data/bobot.php agar tidak ada angka
 * yang ditulis ulang di sini.
 * ------------------------------------------------------------
 */

/**
 * Mengambil bobot penilaian dari data/bobot.php.
 * Hasil di-cache (static) supaya berkas data cukup dibaca sekali.
 *
 * @return array Bobot tiap komponen dalam persen.
 */
function ambil_bobot(): array
{
    // Simpan hasil pembacaan agar tidak berulang kali require.
    static $bobot = null;

    if ($bobot === null) {
        $bobot = require __DIR__ . '/../data/bobot.php';
    }

    return $bobot;
}

/**
 * Menghitung total kontribusi komponen non-UAS terhadap nilai akhir.
 *
 * Kontribusi = (kehadiran x bobot kehadiran / 100)
 *            + (tugasKuis x bobot tugas/kuis / 100)
 *            + (uts x bobot UTS / 100)
 *
 * Contoh data contoh: 90, 80, 70 -> 9 + 16 + 21 = 46.
 *
 * @param float $kehadiran Nilai kehadiran (skala 0-100).
 * @param float $tugasKuis Nilai tugas/kuis (skala 0-100).
 * @param float $uts Nilai UTS (skala 0-100).
 * @return float Kontribusi non-UAS (skala 0-100), dibulatkan 2 desimal.
 */
function hitungKontribusiNonUAS(float $kehadiran, float $tugasKuis, float $uts): float
{
    $bobot = ambil_bobot();

    $kontribusi = ($kehadiran * $bobot['kehadiran'] / 100)
        + ($tugasKuis * $bobot['tugas_kuis'] / 100)
        + ($uts * $bobot['uts'] / 100);

    // Dibulatkan agar hasil tampilan bebas dari sisa pecahan biner.
    return round($kontribusi, 2);
}

/**
 * Menghitung nilai UAS minimal yang dibutuhkan untuk mencapai target.
 *
 * Rumus: (target - kontribusiNonUAS) / bobot UAS
 * Bobot UAS dari data/bobot.php diubah dulu ke bentuk pecahan
 * (40% -> 0,4) karena rumus memakai skala 0-100.
 *
 * Nilai negatif dijadikan 0, artinya target sudah tercapai tanpa UAS.
 *
 * Contoh data contoh: (80 - 46) / 0,4 = 85.
 *
 * @param float $target Target nilai akhir (skala 0-100).
 * @param float $kontribusiNonUAS Kontribusi Kehadiran + Tugas/Kuis + UTS.
 * @return float Nilai UAS minimal (skala 0-100), minimal 0.
 * @throws InvalidArgumentException Bila bobot UAS tidak lebih dari 0.
 */
function hitungUASMinimum(float $target, float $kontribusiNonUAS): float
{
    // Persen (40) diubah menjadi pecahan (0,4) agar sesuai rumus.
    $bobotUAS = ambil_bobot()['uas'] / 100;

    // Cegah pembagian dengan nol bila data bobot salah diisi.
    if ($bobotUAS <= 0) {
        throw new InvalidArgumentException('Bobot UAS harus lebih dari 0.');
    }

    $uasMinimum = ($target - $kontribusiNonUAS) / $bobotUAS;

    // Nilai negatif berarti target sudah tercapai, jadi cukup 0.
    return max(0.0, round($uasMinimum, 2));
}

/**
 * Menentukan status ketercapaian target berdasarkan nilai UAS minimal.
 *
 * - 0        -> "Tercapai" (target sudah terpenuhi tanpa UAS)
 * - 1 - 100  -> "Masih mungkin tercapai" (masih dalam skala nilai)
 * - > 100    -> "Tidak mungkin tercapai" (melebihi nilai maksimal)
 *
 * @param float $uasMinimum Nilai UAS minimal hasil hitungUASMinimum().
 * @return string Status ketercapaian target.
 */
function tentukanStatus(float $uasMinimum): string
{
    if ($uasMinimum <= 0) {
        return 'Tercapai';
    }

    if ($uasMinimum <= 100) {
        return 'Masih mungkin tercapai';
    }

    return 'Tidak mungkin tercapai';
}

/**
 * Memvalidasi bahwa total bobot komponen sama dengan 100%.
 * Berguna untuk mencegah salah input data bobot.
 *
 * @param array $bobot Bobot tiap komponen dalam persen.
 * @return bool True bila total bobot tepat 100.
 */
function bobot_valid(array $bobot): bool
{
    // TODO: jumlahkan seluruh bobot lalu bandingkan dengan 100.
    return false;
}
