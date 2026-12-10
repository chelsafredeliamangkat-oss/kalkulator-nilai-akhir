<?php
/**
 * index.php
 * ------------------------------------------------------------
 * Halaman utama "Kalkulator Nilai Akhir dan Target UAS".
 *
 * Alur:
 * - Saat halaman pertama dibuka (GET), form otomatis terisi data
 *   contoh dan hasil langsung dihitung serta ditampilkan.
 * - Saat form dikirim (POST), semua field divalidasi di sisi server
 *   (wajib isi, harus angka, rentang 0-100). Pesan galat tampil
 *   berwarna merah tepat di bawah field yang bermasalah.
 * - Tombol "Isi Data Contoh" mengembalikan form ke data contoh.
 *
 * Logika hitung seluruhnya ada di includes/hitung.php.
 * ------------------------------------------------------------
 */

// Muat fungsi hitung (ambil_bobot diambil dari sini juga).
require __DIR__ . '/includes/hitung.php';

// Data contoh untuk isian awal form.
$contoh = require __DIR__ . '/data/contoh.php';

// Skala nilai huruf sebagai acuan target.
$skala = require __DIR__ . '/data/skala.php';

// Bobot penilaian untuk tabel acuan.
$bobot = ambil_bobot();

// Label tiap field. Dipakai untuk form, validasi, dan tabel bobot.
$labelField = [
    'kehadiran'  => 'Kehadiran',
    'tugas_kuis' => 'Tugas / Kuis',
    'uts'        => 'UTS',
    'target'     => 'Target Nilai Akhir',
];

// Isian awal form = data contoh. Disimpan sebagai teks agar saat
// validasi gagal, ketikan pengguna tetap tampil di form.
$isian = [
    'kehadiran'  => (string) $contoh['kehadiran'],
    'tugas_kuis' => (string) $contoh['tugas_kuis'],
    'uts'        => (string) $contoh['uts'],
    'target'     => (string) $contoh['target'],
];

$galat     = [];    // Pesan galat per field: ['target' => 'Target ...'].
$nilai     = [];    // Nilai numerik yang sudah lolos validasi.
$pakaiForm = false; // True bila halaman hasil kiriman form (POST).

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hitung') {
    $pakaiForm = true;

    foreach ($labelField as $kunci => $label) {
        $mentah = trim((string) ($_POST[$kunci] ?? ''));
        $isian[$kunci] = $mentah; // Pertahankan ketikan pengguna.

        // Aturan 1: field wajib diisi.
        if ($mentah === '') {
            $galat[$kunci] = "{$label} wajib diisi.";
            continue;
        }

        // Aturan 2: isian harus berupa angka.
        if (!is_numeric($mentah)) {
            $galat[$kunci] = "{$label} harus berupa angka.";
            continue;
        }

        $angka = (float) $mentah;

        // Aturan 3: nilai harus berada pada skala 0-100.
        if ($angka < 0 || $angka > 100) {
            $galat[$kunci] = "{$label} harus berada di antara 0 dan 100.";
            continue;
        }

        $nilai[$kunci] = $angka;
    }
} else {
    // Kunjungan pertama atau tombol "Isi Data Contoh":
    // seluruh field memakai angka dari data contoh.
    foreach ($labelField as $kunci => $label) {
        $nilai[$kunci] = (float) $contoh[$kunci];
    }
}

// Hitung hasil hanya bila seluruh field valid.
// Hasil tetap tampil pada kunjungan pertama karena nilai awal = data contoh.
$kontribusi = null;
$uasMinimum = null;
$status     = null;

if ($galat === []) {
    $kontribusi = hitungKontribusiNonUAS($nilai['kehadiran'], $nilai['tugas_kuis'], $nilai['uts']);
    $uasMinimum = hitungUASMinimum($nilai['target'], $kontribusi);
    $status     = tentukanStatus($uasMinimum);
}

// Warna status: hijau untuk tercapai, kuning masih mungkin, merah tidak mungkin.
$kelasStatus = 'merah';
if ($status === 'Tercapai') {
    $kelasStatus = 'hijau';
} elseif ($status === 'Masih mungkin tercapai') {
    $kelasStatus = 'kuning';
}

// Format angka gaya Indonesia: 46 -> "46,00", 122.5 -> "122,50".
function format_angka(float $angka): string
{
    return number_format($angka, 2, ',', '.');
}

// Format angka ringkas untuk rentang: 85 -> "85", 84.99 -> "84,99".
function angka_rapi(float $angka): string
{
    return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
}

// Target yang dipakai untuk menandai skala nilai (hanya bila isian valid).
$targetAktif = $galat === [] ? $nilai['target'] : null;
$hurufTarget = null;

if ($targetAktif !== null) {
    foreach ($skala as $barisSkala) {
        if ($targetAktif >= $barisSkala['min'] && $targetAktif <= $barisSkala['maks']) {
            $hurufTarget = $barisSkala['huruf'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator Nilai Akhir dan Target UAS</title>
    <!-- Berkas gaya (CSS) aplikasi -->
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <main class="wadah">
        <!-- Judul aplikasi -->
        <header class="kepala">
            <h1>Kalkulator Nilai Akhir dan Target UAS</h1>
            <p class="subjudul">
                Masukkan nilai Kehadiran, Tugas/Kuis, UTS, dan target nilai akhir
                untuk mengetahui nilai UAS minimal yang dibutuhkan.
            </p>
        </header>

        <!-- Form input nilai (method POST) -->
        <section class="kartu">
            <h2>Nilai Komponen</h2>

            <form action="index.php" method="post" class="form-nilai" novalidate>
                <?php foreach ($labelField as $kunci => $label): ?>
                    <?php $adaGalat = isset($galat[$kunci]); ?>
                    <div class="field<?= $adaGalat ? ' field-galat' : '' ?>">
                        <label for="<?= htmlspecialchars($kunci) ?>">
                            <?= htmlspecialchars($label) ?>
                            <?php if ($kunci === 'target'): ?>
                                <span class="bobot">(skala 0-100)</span>
                            <?php endif; ?>
                        </label>

                        <div class="field-kontrol">
                            <input
                                type="number"
                                id="<?= htmlspecialchars($kunci) ?>"
                                name="<?= htmlspecialchars($kunci) ?>"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                value="<?= htmlspecialchars($isian[$kunci]) ?>"
                                <?= $adaGalat ? 'aria-invalid="true"' : '' ?>
                                <?php if ($adaGalat): ?>
                                    aria-describedby="galat-<?= htmlspecialchars($kunci) ?>"
                                <?php endif; ?>
                            >

                            <?php if ($adaGalat): ?>
                                <!-- Pesan galat merah di bawah field -->
                                <p class="galat-field" id="galat-<?= htmlspecialchars($kunci) ?>">
                                    <?= htmlspecialchars($galat[$kunci]) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="aksi">
                    <button type="submit" name="aksi" value="hitung" class="tombol-utama">Hitung</button>
                    <button type="submit" name="aksi" value="contoh" class="tombol-sekunder">Isi Data Contoh</button>
                </div>
            </form>
        </section>

        <!-- Hasil perhitungan -->
        <section class="kartu hasil">
            <h2>Hasil</h2>

            <?php if ($galat !== []): ?>
                <p class="catatan">
                    Hasil belum dapat dihitung karena masih ada isian yang belum valid.
                    Perbaiki isian yang ditandai merah pada form.
                </p>
            <?php else: ?>
                <div class="hasil-baris">
                    <span class="hasil-label">Kontribusi Non-UAS</span>
                    <span class="hasil-nilai"><?= htmlspecialchars(format_angka($kontribusi)) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Nilai UAS Minimal</span>
                    <span class="hasil-nilai"><?= htmlspecialchars(format_angka($uasMinimum)) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Status</span>
                    <span class="lencana status-<?= $kelasStatus ?>"><?= htmlspecialchars($status) ?></span>
                </div>

                <?php if ($uasMinimum === 0.0): ?>
                    <p class="catatan">
                        Target sudah tercapai dari nilai non-UAS, sehingga nilai UAS berapa pun tetap aman.
                    </p>
                <?php elseif ($uasMinimum > 100.0): ?>
                    <p class="catatan">
                        Nilai UAS minimal melebihi 100, artinya target tidak mungkin dicapai
                        meskipun UAS mendapat nilai sempurna.
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- Tabel skala nilai huruf sebagai acuan target -->
        <section class="kartu">
            <h2>Skala Nilai (Acuan Target)</h2>
            <table class="tabel tabel-skala">
                <thead>
                    <tr>
                        <th scope="col">Huruf</th>
                        <th scope="col">Rentang Nilai</th>
                        <th scope="col">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($skala as $barisSkala): ?>
                        <?php
                        // Baris yang memuat nilai target ditandai agar mudah dibaca.
                        $kenaTarget = $targetAktif !== null
                            && $targetAktif >= $barisSkala['min']
                            && $targetAktif <= $barisSkala['maks'];
                        ?>
                        <tr class="<?= $kenaTarget ? 'baris-target' : '' ?>">
                            <td><strong><?= htmlspecialchars($barisSkala['huruf']) ?></strong></td>
                            <td>
                                <?= htmlspecialchars(angka_rapi((float) $barisSkala['min'])) ?>
                                &ndash;
                                <?= htmlspecialchars(angka_rapi((float) $barisSkala['maks'])) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($barisSkala['keterangan']) ?>
                                <?php if ($kenaTarget): ?>
                                    <span class="tanda-target">target Anda</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($targetAktif !== null && $hurufTarget !== null): ?>
                <p class="catatan">
                    Target nilai akhir saat ini <strong><?= htmlspecialchars(format_angka($targetAktif)) ?></strong>
                    termasuk rentang huruf <strong><?= htmlspecialchars($hurufTarget) ?></strong>.
                </p>
            <?php endif; ?>
        </section>

        <!-- Tabel bobot penilaian sebagai acuan -->
        <section class="kartu">
            <h2>Bobot Penilaian</h2>
            <table class="tabel-bobot">
                <thead>
                    <tr>
                        <th scope="col">Komponen</th>
                        <th scope="col">Bobot</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Tampilkan bobot sesuai urutan komponen penilaian.
                    $labelSemua = [
                        'kehadiran'  => $labelField['kehadiran'],
                        'tugas_kuis' => $labelField['tugas_kuis'],
                        'uts'        => $labelField['uts'],
                        'uas'        => 'UAS',
                    ];
                    foreach ($labelSemua as $kunci => $label):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($label) ?></td>
                            <td><?= htmlspecialchars((string) ($bobot[$kunci] ?? 0)) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Total</th>
                        <td><?= htmlspecialchars((string) array_sum($bobot)) ?>%</td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <footer class="kaki">
            <p>Aplikasi PHP native tanpa framework dan tanpa server database.</p>
        </footer>
    </main>
</body>
</html>
