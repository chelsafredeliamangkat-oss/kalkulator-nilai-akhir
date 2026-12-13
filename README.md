# Kalkulator Nilai Akhir dan Target UAS

Aplikasi web **PHP native** (tanpa framework) dan **tanpa server database**.
Semua data disimpan sebagai berkas PHP yang mengembalikan array, sehingga
aplikasi cukup dijalankan di atas PHP saja.

## Deskripsi masalah

**Siapa:** mahasiswa yang menempuh mata kuliah dengan komponen penilaian
Kehadiran, Tugas/Kuis, UTS, dan UAS.

**Apa:** menentukan nilai UAS minimal yang harus dicapai agar nilai akhir
mencapai target tertentu, sekaligus melihat nilai akhir yang akan diperoleh
dari nilai yang sudah dimiliki.

**Kenapa:** perhitungan manual rawan salah, terutama karena bobot tiap
komponen berbeda dan target pribadi tiap mahasiswa juga berbeda. Dengan
kalkulator ini, mahasiswa dapat mengetahui sedini mungkin apakah targetnya
masih realistis, sehingga bisa mengatur strategi belajar sebelum UAS.

## Fitur utama

1. Form input **Kehadiran, Tugas/Kuis, UTS, dan Target** (method `POST`).
2. Saat halaman pertama dibuka, form terisi data contoh dan hasil langsung tampil.
3. Menampilkan **kontribusi non-UAS**, **nilai UAS minimal**, dan **status**:
   - 🟢 hijau — `Tercapai` (UAS minimal 0)
   - 🟡 kuning — `Masih mungkin tercapai` (UAS minimal 1–100)
   - 🔴 merah — `Tidak mungkin tercapai` (UAS minimal > 100)
4. Tombol **Isi Data Contoh** untuk mengembalikan form ke nilai contoh.
5. Tabel **bobot penilaian** (10/20/30/40 = 100%) sebagai acuan.
6. Tabel **skala nilai A/B/C/D/E** sebagai acuan target, dengan penanda pada
   rentang yang memuat nilai target.
7. Validasi di sisi server: semua field wajib diisi, harus berupa angka, dan
   berada pada rentang 0–100. Pesan galat tampil **merah di bawah field** yang
   bermasalah, dan hasil tidak dihitung sampai semua isian valid.
8. Tampilan responsif: pada layar HP (≤ 560px) form menjadi satu kolom,
   tombol melebar penuh, dan tabel tetap muat di layar.
9. **Tidak perlu login** — aplikasi langsung bisa dipakai (lihat catatan di bawah).
10. **Konversi Nilai Huruf** — fitur kedua dengan form, tombol **Konversi**,
    dan kartu hasil sendiri: masukkan satu nilai akhir 0-100, aplikasi
    menampilkan nilai huruf (A-E), keterangannya, dan rentangnya sesuai
    `data/skala.php`. Validasi sama seperti fitur pertama (wajib diisi,
    harus angka, rentang 0-100) dan hanya memeriksa field form tersebut,
    sehingga kedua fitur bisa dipakai bergantian tanpa saling mengganggu.
11. **Simulasi Nilai UAS** — fitur ketiga dengan form, tombol **Simulasikan**,
    dan kartu hasil sendiri: masukkan Kehadiran, Tugas/Kuis, UTS, dan nilai UAS
    yang direncanakan, lalu aplikasi menampilkan **nilai akhir** beserta
    **nilai huruf** dan keterangannya. Berguna untuk mengukur kemungkinan nilai
    akhir sebelum UAS dikerjakan.

## Rumus

Bobot: Kehadiran 10%, Tugas/Kuis 20%, UTS 30%, UAS 40% (total 100%).

**1. Kontribusi non-UAS** (nilai yang sudah pasti masuk ke nilai akhir):

```
kontribusi = (kehadiran × 10/100) + (tugasKuis × 20/100) + (uts × 30/100)
```

Umumnya: `Σ (nilai_i × bobot_i / 100)`.

**2. Nilai UAS minimal** untuk mencapai target:

```
UAS minimal = (target − kontribusi non-UAS) / (bobot UAS / 100)
            = (target − kontribusi) / 0,4
```

Bila hasilnya negatif, nilai dijadikan **0** (target sudah tercapai tanpa UAS).

**3. Status ketercapaian:**

| UAS minimal | Status |
| --- | --- |
| `0` | Tercapai |
| `1 – 100` | Masih mungkin tercapai |
| `> 100` | Tidak mungkin tercapai |

**4. Konversi nilai akhir ke nilai huruf** (fitur kedua):

Nilai akhir dicocokkan ke rentang pada `data/skala.php`; baris pertama yang
memuat nilai tersebut menentukan huruf dan keterangannya.

```
85    -> A (85 - 100)   "Sangat baik"
82,50 -> B (75 - 84,99) "Baik"
20    -> E (0 - 54,99)  "Sangat kurang"
```

**Contoh** (data contoh: kehadiran 90, tugas/kuis 80, UTS 70, target 80):

```
kontribusi = (90 × 10/100) + (80 × 20/100) + (70 × 30/100) = 9 + 16 + 21 = 46
UAS minimal = (80 − 46) / 0,4 = 34 / 0,4 = 85
status = "Masih mungkin tercapai" (85 masih dalam skala 0–100)
```

Perhitungan dibulatkan ke 2 desimal dan ditampilkan dalam format Indonesia
(contoh: `46,00`, `85,00`).

**5. Nilai akhir dari simulasi UAS** (fitur ketiga):

```
nilai akhir = kontribusi non-UAS + (UAS × bobot UAS / 100)
```

Contoh (data contoh dengan rencana UAS 75):

```
nilai akhir = 46 + (75 × 40/100) = 46 + 30 = 76,00
huruf       = B (75 – 84,99) — "Baik"
```

Huruf ditentukan oleh `nilai_ke_huruf()` memakai skala di `data/skala.php`,
sedangkan bobot UAS dibaca dari `data/bobot.php`.

## Skala nilai (acuan target)

Data ada di `data/skala.php` dan dapat disesuaikan dengan aturan kampus.

| Huruf | Rentang nilai | Keterangan |
| --- | --- | --- |
| A | 85 – 100 | Sangat baik |
| B | 75 – 84,99 | Baik |
| C | 65 – 74,99 | Cukup |
| D | 55 – 64,99 | Kurang |
| E | 0 – 54,99 | Sangat kurang |

## Struktur berkas

```
.
├── index.php            # Halaman utama: form POST, hasil, skala & bobot
├── includes/
│   └── hitung.php       # Fungsi perhitungan kontribusi, UAS minimum, status
├── assets/
│   └── style.css        # Gaya tampilan (responsif)
├── data/
│   ├── bobot.php        # Bobot tiap komponen penilaian
│   ├── contoh.php       # Data contoh untuk mengisi form
│   └── skala.php        # Skala nilai huruf A-E
└── README.md            # Dokumentasi ini
```

## Cara menjalankan

**Prasyarat:** PHP **minimal 7.4** (disarankan PHP 8.x). Tidak perlu MySQL,
Composer, atau Node.js.

### Opsi 1 — server bawaan PHP

```bash
# Jalankan dari folder proyek
php -S localhost:8000
```

Lalu buka <http://localhost:8000> di browser.

### Opsi 2 — lewat Laragon

1. Pasang [Laragon](https://laragon.org/) (versi PHP 7.4 ke atas sudah termasuk).
2. Salin folder proyek ke `C:\laragon\www\kalkulator-nilai-akhir`.
3. Klik **Start All** pada Laragon.
4. Buka <http://localhost/kalkulator-nilai-akhir/> di browser.

Tidak ada langkah import database atau konfigurasi tambahan.

## Catatan: tidak perlu login

Aplikasi ini **tidak memiliki halaman login, registrasi, atau manajemen akun**.
Tidak ada data pengguna yang disimpan; semua perhitungan hanya memakai isian
form pada halaman tersebut. Cukup buka URL aplikasi dan langsung gunakan.

## Bukti Fitur Berjalan

### Tampilan awal dengan data contoh
![Tampilan awal](docs/screenshot-1-awal.png)

### Validasi input
![Validasi](docs/screenshot-2-validasi.png)

### Target yang tidak mungkin tercapai
![Tidak mungkin tercapai](docs/screenshot-3-tidak-mungkin.png)

## Catatan pengembangan

- `includes/hitung.php` berisi fungsi perhitungan:
  - `ambil_bobot()` — memuat bobot dari `data/bobot.php`.
  - `hitungKontribusiNonUAS($kehadiran, $tugasKuis, $uts)` — total kontribusi
    Kehadiran + Tugas/Kuis + UTS (contoh: 46).
  - `hitungUASMinimum($target, $kontribusiNonUAS)` — `(target - kontribusi) / bobot UAS`,
    minimal 0 (contoh: 85).
  - `tentukanStatus($uasMinimum)` — `Tercapai` (0), `Masih mungkin tercapai` (1-100),
    `Tidak mungkin tercapai` (> 100).
  - `ambil_skala()` — memuat skala nilai dari `data/skala.php` (di-cache).
  - `cari_skala($nilai)` — mencari satu baris skala (huruf, min, maks,
    keterangan) yang memuat nilai akhir; `null` bila tidak ada yang cocok.
    Contoh: 82,50 -> baris B.
  - `nilai_ke_huruf($nilai)` — konversi satu nilai 0-100 menjadi huruf A-E
    memakai `cari_skala()`; `null` bila tidak ada rentang yang cocok
    (contoh: 85 -> A, 84,99 -> B).
  - `hitungNilaiAkhir($kehadiran, $tugasKuis, $uts, $uas)` — nilai akhir =
    kontribusi non-UAS + (UAS × bobot UAS / 100), dibulatkan 2 desimal
    (contoh data contoh + UAS 75 -> 76).
  - `bobot_valid()` — masih placeholder untuk validasi total bobot.
- `index.php` memakai `method="post"` dan tombol `aksi`: `hitung` (menghitung
  target UAS), `konversi` (mengubah nilai akhir menjadi huruf), `simulasi`
  (menghitung nilai akhir dari rencana UAS), atau `contoh` (mengembalikan
  nilai contoh). Tombol yang dikirim dipetakan ke daftar field lewat
  `$fieldPerAksi`.
- Ketiga form berbagi satu daftar label `$labelField`, tetapi field-nya dibagi
  per form lewat `$fieldTargetUAS`, `$fieldKonversi`, dan `$fieldSimulasi`.
  Validasi hanya memeriksa field form yang dikirim, dan galatnya dipisah
  menjadi `$galatTargetUAS` / `$galatKonversi` / `$galatSimulasi` agar satu
  form tidak menyembunyikan hasil form lainnya.
- Field Kehadiran, Tugas/Kuis, dan UTS dipakai di form pertama dan form
  simulasi, jadi `id`/`for` pada form simulasi diberi awalan (`simulasi-`)
  agar tidak kembar dalam satu halaman.
- Validasi memakai aturan berurutan: wajib diisi → harus angka → rentang 0-100.
  Pesan disimpan per field (`$galat[$kunci]`) dan dirender di bawah input.
- Angka ditampilkan dalam format Indonesia (contoh: `46,00`).
- Istilah teknis dan komentar kode sengaja ditulis dalam bahasa Indonesia
  agar mudah dipelajari.

## Penggunaan AI
Aplikasi ini dibuat dengan bantuan Freebuff. Salinan sesi chat:
[docs/chat-session.json](docs/chat-session.json)
