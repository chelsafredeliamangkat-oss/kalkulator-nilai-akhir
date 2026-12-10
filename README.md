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

**Contoh** (data contoh: kehadiran 90, tugas/kuis 80, UTS 70, target 80):

```
kontribusi = (90 × 10/100) + (80 × 20/100) + (70 × 30/100) = 9 + 16 + 21 = 46
UAS minimal = (80 − 46) / 0,4 = 34 / 0,4 = 85
status = "Masih mungkin tercapai" (85 masih dalam skala 0–100)
```

Perhitungan dibulatkan ke 2 desimal dan ditampilkan dalam format Indonesia
(contoh: `46,00`, `85,00`).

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

## Screenshot

<!-- Letakkan berkas gambar di folder docs/ lalu aktifkan tag gambar di bawah. -->

| Tampilan Desktop | Tampilan HP |
| --- | --- |
| _belum ada gambar_ — simpan sebagai `docs/tampilan-desktop.png` | _belum ada gambar_ — simpan sebagai `docs/tampilan-hp.png` |

<!--
Setelah gambar tersedia, ganti tabel di atas dengan:

![Tampilan desktop](docs/tampilan-desktop.png)
![Tampilan HP](docs/tampilan-hp.png)
-->

## Catatan pengembangan

- `includes/hitung.php` berisi fungsi perhitungan:
  - `ambil_bobot()` — memuat bobot dari `data/bobot.php`.
  - `hitungKontribusiNonUAS($kehadiran, $tugasKuis, $uts)` — total kontribusi
    Kehadiran + Tugas/Kuis + UTS (contoh: 46).
  - `hitungUASMinimum($target, $kontribusiNonUAS)` — `(target - kontribusi) / bobot UAS`,
    minimal 0 (contoh: 85).
  - `tentukanStatus($uasMinimum)` — `Tercapai` (0), `Masih mungkin tercapai` (1-100),
    `Tidak mungkin tercapai` (> 100).
  - `bobot_valid()` — masih placeholder untuk validasi total bobot.
- `index.php` memakai `method="post"` dan tombol `aksi`: `hitung` (menghitung)
  atau `contoh` (mengembalikan nilai contoh).
- Validasi memakai aturan berurutan: wajib diisi → harus angka → rentang 0-100.
  Pesan disimpan per field (`$galat[$kunci]`) dan dirender di bawah input.
- Angka ditampilkan dalam format Indonesia (contoh: `46,00`).
- Istilah teknis dan komentar kode sengaja ditulis dalam bahasa Indonesia
  agar mudah dipelajari.
