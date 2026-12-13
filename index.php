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
 * - Fitur kedua (Konversi Nilai Huruf) punya form, tombol "Konversi",
 *   dan kartu hasil sendiri. Satu nilai akhir 0-100 diubah menjadi
 *   huruf A-E memakai skala dari data/skala.php.
 * - Fitur ketiga (Simulasi Nilai UAS) juga punya form, tombol
 *   "Simulasikan", dan kartu hasil sendiri: Kehadiran, Tugas/Kuis, UTS,
 *   dan nilai UAS yang direncanakan menghasilkan nilai akhir + hurufnya.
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
    'kehadiran'   => 'Kehadiran',
    'tugas_kuis'  => 'Tugas / Kuis',
    'uts'         => 'UTS',
    'target'      => 'Target Nilai Akhir',
    'nilai_akhir' => 'Nilai Akhir',
    'uas_rencana' => 'Nilai UAS (Rencana)',
];

// Pembagian field per form. Fitur 1 (target UAS) memakai empat field
// pertama, fitur 2 (konversi nilai huruf) memakai field nilai akhir,
// fitur 3 (simulasi nilai UAS) memakai tiga nilai komponen + UAS rencana.
// Pemisahan ini membuat tiap form hanya memvalidasi field miliknya,
// sehingga galat pada satu form tidak mengganggu form lainnya.
$fieldTargetUAS = ['kehadiran', 'tugas_kuis', 'uts', 'target'];
$fieldKonversi  = ['nilai_akhir'];
$fieldSimulasi  = ['kehadiran', 'tugas_kuis', 'uts', 'uas_rencana'];

// Isian awal form = data contoh. Disimpan sebagai teks agar saat
// validasi gagal, ketikan pengguna tetap tampil di form.
$isian = [];
foreach ($labelField as $kunci => $label) {
    $isian[$kunci] = (string) $contoh[$kunci];
}

$galat     = [];    // Pesan galat per field: ['target' => 'Target ...'].
$nilai     = [];    // Nilai numerik yang sudah lolos validasi.
$pakaiForm = false; // True bila halaman hasil kiriman form (POST).

// Aksi tombol yang dikirim: 'hitung' (fitur 1), 'konversi' (fitur 2),
// atau 'contoh' (mengembalikan form ke data contoh).
$aksi = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (string) ($_POST['aksi'] ?? '')
    : '';

// Kunjungan pertama atau tombol "Isi Data Contoh": seluruh field memakai
// angka dari data contoh. Nilai ini juga menjadi nilai awal saat validasi.
foreach ($labelField as $kunci => $label) {
    $nilai[$kunci] = (float) $contoh[$kunci];
}

// Daftar field per tombol, sekaligus penanda aksi mana yang valid.
$fieldPerAksi = [
    'hitung'   => $fieldTargetUAS,
    'konversi' => $fieldKonversi,
    'simulasi' => $fieldSimulasi,
];

if (isset($fieldPerAksi[$aksi])) {
    $pakaiForm = true;

    // Hanya field milik form yang dikirim yang diperiksa.
    foreach ($fieldPerAksi[$aksi] as $kunci) {
        $label  = $labelField[$kunci];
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
}

// Galat dipisah per fitur supaya galat pada satu form tidak
// menyembunyikan hasil form yang lain.
$galatTargetUAS = array_intersect_key($galat, array_flip($fieldTargetUAS));
$galatKonversi  = array_intersect_key($galat, array_flip($fieldKonversi));
$galatSimulasi  = array_intersect_key($galat, array_flip($fieldSimulasi));

// Hitung hasil hanya bila field milik fitur tersebut valid.
// Hasil tetap tampil pada kunjungan pertama karena nilai awal = data contoh.
$kontribusi = null;
$uasMinimum = null;
$status     = null;

if ($galatTargetUAS === []) {
    $kontribusi = hitungKontribusiNonUAS($nilai['kehadiran'], $nilai['tugas_kuis'], $nilai['uts']);
    $uasMinimum = hitungUASMinimum($nilai['target'], $kontribusi);
    $status     = tentukanStatus($uasMinimum);
}

// ------ Fitur 2: konversi nilai akhir menjadi nilai huruf ------
$hurufKonversi = null; // Huruf mutu hasil konversi (A-E).
$barisHuruf    = null; // Baris skala yang cocok (untuk keterangan & rentang).

if ($galatKonversi === []) {
    $hurufKonversi = nilai_ke_huruf($nilai['nilai_akhir']);
    $barisHuruf    = cari_skala($nilai['nilai_akhir']);
}

// ------ Fitur 3: simulasi nilai akhir dari nilai UAS yang direncanakan ------
$nilaiAkhirSimulasi = null; // Nilai akhir hasil simulasi.
$hurufSimulasi      = null; // Huruf mutu dari nilai akhir hasil simulasi.
$barisHurufSimulasi = null; // Baris skala yang cocok (untuk keterangan & rentang).

if ($galatSimulasi === []) {
    $nilaiAkhirSimulasi = hitungNilaiAkhir(
        $nilai['kehadiran'],
        $nilai['tugas_kuis'],
        $nilai['uts'],
        $nilai['uas_rencana']
    );
    $hurufSimulasi      = nilai_ke_huruf($nilaiAkhirSimulasi);
    $barisHurufSimulasi = cari_skala($nilaiAkhirSimulasi);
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
$targetAktif = $galatTargetUAS === [] ? $nilai['target'] : null;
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
                <?php foreach ($fieldTargetUAS as $kunci): ?>
                    <?php $label = $labelField[$kunci]; ?>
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

            <?php if ($galatTargetUAS !== []): ?>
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

        <!-- =========================================================
             FITUR 2: Konversi Nilai Huruf
             Form terpisah dengan tombol sendiri. Satu nilai akhir
             0-100 diubah menjadi huruf A-E memakai skala nilai
             dari data/skala.php (lewat nilai_ke_huruf()).
             ========================================================= -->
        <section class="kartu">
            <h2>Konversi Nilai Huruf</h2>
            <p class="catatan">
                Masukkan satu nilai akhir (0-100) untuk melihat nilai huruf
                dan keterangannya menurut skala nilai.
            </p>

            <form action="index.php" method="post" class="form-nilai" novalidate>
                <?php foreach ($fieldKonversi as $kunci): ?>
                    <?php $label = $labelField[$kunci]; ?>
                    <?php $adaGalat = isset($galat[$kunci]); ?>
                    <div class="field<?= $adaGalat ? ' field-galat' : '' ?>">
                        <label for="<?= htmlspecialchars($kunci) ?>">
                            <?= htmlspecialchars($label) ?>
                            <span class="bobot">(skala 0-100)</span>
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
                    <button type="submit" name="aksi" value="konversi" class="tombol-utama">Konversi</button>
                </div>
            </form>
        </section>

        <!-- Hasil konversi nilai huruf (kartu sendiri) -->
        <section class="kartu hasil">
            <h2>Hasil Konversi</h2>

            <?php if ($galatKonversi !== []): ?>
                <p class="catatan">
                    Hasil konversi belum dapat ditampilkan karena isian belum valid.
                    Perbaiki isian yang ditandai merah pada form konversi.
                </p>
            <?php elseif ($hurufKonversi === null || $barisHuruf === null): ?>
                <p class="catatan">
                    Nilai tersebut tidak masuk rentang huruf mana pun pada skala nilai.
                    Periksa kembali data/skala.php.
                </p>
            <?php else: ?>
                <div class="hasil-baris">
                    <span class="hasil-label">Nilai Akhir</span>
                    <span class="hasil-nilai"><?= htmlspecialchars(format_angka($nilai['nilai_akhir'])) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Nilai Huruf</span>
                    <span class="lencana lencana-huruf"><?= htmlspecialchars($hurufKonversi) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Keterangan</span>
                    <span class="hasil-nilai"><?= htmlspecialchars($barisHuruf['keterangan']) ?></span>
                </div>

                <p class="catatan">
                    Nilai <?= htmlspecialchars(format_angka($nilai['nilai_akhir'])) ?>
                    berada pada rentang
                    <?= htmlspecialchars(angka_rapi((float) $barisHuruf['min'])) ?>
                    &ndash;
                    <?= htmlspecialchars(angka_rapi((float) $barisHuruf['maks'])) ?>.
                </p>
            <?php endif; ?>
        </section>

        <!-- =========================================================
             FITUR 3: Simulasi Nilai UAS
             Form terpisah dengan tombol sendiri. Tiga nilai komponen
             ditambah nilai UAS yang direncanakan menghasilkan nilai
             akhir beserta nilai hurufnya (hitungNilaiAkhir() dan
             nilai_ke_huruf() di includes/hitung.php).
             ========================================================= -->
        <section class="kartu">
            <h2>Simulasi Nilai UAS</h2>
            <p class="catatan">
                Masukkan nilai komponen yang sudah dimiliki dan rencana
                nilai UAS untuk melihat perkiraan nilai akhir.
            </p>

            <form action="index.php" method="post" class="form-nilai" novalidate>
                <?php foreach ($fieldSimulasi as $kunci): ?>
                    <?php $label = $labelField[$kunci]; ?>
                    <?php $adaGalat = isset($galat[$kunci]); ?>
                    <?php
                    // Kehadiran, Tugas/Kuis, dan UTS sudah dipakai form pertama,
                    // jadi id di form ini diberi awalan agar tidak kembar.
                    $idField = 'simulasi-' . $kunci;
                    ?>
                    <div class="field<?= $adaGalat ? ' field-galat' : '' ?>">
                        <label for="<?= htmlspecialchars($idField) ?>">
                            <?= htmlspecialchars($label) ?>
                            <span class="bobot">(skala 0-100)</span>
                        </label>

                        <div class="field-kontrol">
                            <input
                                type="number"
                                id="<?= htmlspecialchars($idField) ?>"
                                name="<?= htmlspecialchars($kunci) ?>"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                value="<?= htmlspecialchars($isian[$kunci]) ?>"
                                <?= $adaGalat ? 'aria-invalid="true"' : '' ?>
                                <?php if ($adaGalat): ?>
                                    aria-describedby="galat-<?= htmlspecialchars($idField) ?>"
                                <?php endif; ?>
                            >

                            <?php if ($adaGalat): ?>
                                <!-- Pesan galat merah di bawah field -->
                                <p class="galat-field" id="galat-<?= htmlspecialchars($idField) ?>">
                                    <?= htmlspecialchars($galat[$kunci]) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="aksi">
                    <button type="submit" name="aksi" value="simulasi" class="tombol-utama">Simulasikan</button>
                </div>
            </form>
        </section>

        <!-- Hasil simulasi nilai akhir -->
        <section class="kartu hasil">
            <h2>Hasil Simulasi</h2>

            <?php if ($galatSimulasi !== []): ?>
                <p class="catatan">
                    Hasil simulasi belum dapat dihitung karena masih ada isian yang
                    belum valid. Perbaiki isian yang ditandai merah pada form simulasi.
                </p>
            <?php elseif ($hurufSimulasi === null || $barisHurufSimulasi === null): ?>
                <p class="catatan">
                    Nilai akhir tersebut tidak masuk rentang huruf mana pun pada
                    skala nilai. Periksa kembali data/skala.php.
                </p>
            <?php else: ?>
                <div class="hasil-baris">
                    <span class="hasil-label">Nilai Akhir</span>
                    <span class="hasil-nilai"><?= htmlspecialchars(format_angka($nilaiAkhirSimulasi)) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Nilai Huruf</span>
                    <span class="lencana lencana-huruf"><?= htmlspecialchars($hurufSimulasi) ?></span>
                </div>

                <div class="hasil-baris">
                    <span class="hasil-label">Keterangan</span>
                    <span class="hasil-nilai"><?= htmlspecialchars($barisHurufSimulasi['keterangan']) ?></span>
                </div>

                <p class="catatan">
                    Nilai akhir
                    <?= htmlspecialchars(format_angka($nilaiAkhirSimulasi)) ?>
                    berada pada rentang
                    <?= htmlspecialchars(angka_rapi((float) $barisHurufSimulasi['min'])) ?>
                    &ndash;
                    <?= htmlspecialchars(angka_rapi((float) $barisHurufSimulasi['maks'])) ?>.
                </p>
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
