# Sistem Pakar Identifikasi Masalah Kulit

Aplikasi web **PHP (prosedural) + PostgreSQL** untuk mengidentifikasi masalah kulit yang umum menggunakan metode **Forward Chaining** dengan **Certainty Factor (CF)**. Pengguna memilih gejala yang dialami, sistem mengevaluasi seluruh aturan `IF gejala THEN penyakit` pada basis pengetahuan, menghitung nilai keyakinan, lalu menampilkan kandidat penyakit berperingkat dari yang paling mungkin.

> Proyek ini dikembangkan dengan mengacu pada struktur sistem pakar diagnosis penyakit tanaman cabai, dengan basis pengetahuan yang diganti ke bidang kulit.

## Fitur

- **Form pilihan gejala** dikelompokkan per kategori: tampilan kulit, yang dirasakan, lokasi munculnya gejala, dan umum.
- **Forward chaining dengan jejak inferensi (trace)**: fakta awal, evaluasi setiap aturan (kondisi mana saja yang cocok), dan daftar aturan yang "menembak".
- **Kombinasi Certainty Factor** bila lebih dari satu aturan mengarah ke penyakit yang sama, dengan rumus `CF = CF1 + CF2 x (1 - CF1)`.
- **Kandidat berperingkat**: hasil diurutkan dari CF tertinggi disertai label keyakinan.
- **Riwayat konsultasi tersimpan**: snapshot jejak inferensi disimpan sebagai JSONB (`consultations.trace`) ditambah gejala terpilih dan hasil.
- **Admin panel CRUD** untuk penyakit, gejala, dan aturan. Perubahan data langsung memengaruhi hasil karena mesin inferensi membaca tabel basis pengetahuan secara langsung.

## Struktur Folder

```text
SPK_Penyakit-Kulit/
├── config.php             # Koneksi PDO PostgreSQL (dbname=spk_kulit)
├── database.sql           # Skema tabel + data awal basis pengetahuan
├── index.php              # Beranda aplikasi
├── diagnosis.php          # Form pilihan gejala per kategori
├── hasil.php              # Menjalankan inferensi, menyimpan riwayat, menampilkan hasil
├── riwayat.php            # Daftar riwayat konsultasi
├── riwayat_detail.php     # Detail jejak inferensi satu konsultasi
├── includes/
│   ├── header.php         # Navbar + pembuka layout
│   ├── footer.php         # Penutup layout + disclaimer
│   └── inference.php      # Mesin inferensi: jalankan_inferensi() (forward chaining + CF)
├── admin/
│   ├── index.php          # Kelola penyakit (CRUD)
│   ├── gejala.php         # Kelola gejala (CRUD)
│   ├── aturan.php         # Daftar aturan + hapus
│   ├── aturan_tambah.php  # Tambah aturan beserta kondisi gejala
│   └── aturan_edit.php    # Edit aturan beserta kondisi gejala
└── README.md              # Dokumentasi (berkas ini)
```

## Cara Install di XAMPP (Windows)

1. Letakkan folder proyek di `htdocs` XAMPP, lalu jalankan **Apache** dan **PostgreSQL** (port 5432).
2. Buat database:
   ```
   psql -U postgres -c "CREATE DATABASE spk_kulit;"
   ```
3. Impor skema beserta data awal (jalankan dari folder proyek):
   ```
   psql -U postgres -d spk_kulit -f database.sql
   ```
   Atau lewat **pgAdmin**: pilih database `spk_kulit`, buka **Query Tool**, tempel seluruh isi `database.sql`, lalu jalankan.
4. Sesuaikan kredensial database (`$db_user`, `$db_pass`) di `config.php` bila perlu.
5. Buka aplikasi di browser: `http://localhost/SPK_Penyakit-Kulit/`
6. Admin panel: `http://localhost/SPK_Penyakit-Kulit/admin/index.php`

> **Catatan PostgreSQL < 13:** fungsi `gen_random_uuid()` membutuhkan ekstensi pgcrypto. `database.sql` sudah berisi `CREATE EXTENSION IF NOT EXISTS pgcrypto;` pada baris pertama.

## Basis Pengetahuan (Data Awal)

### Penyakit

| Kode | Penyakit |
| --- | --- |
| P01 | Jerawat |
| P02 | Eksim (Dermatitis) |
| P03 | Kurap |
| P04 | Panu |
| P05 | Kudis (Skabies) |

### Gejala

| Kode | Gejala | Kategori |
| --- | --- | --- |
| G01 | Benjolan merah kecil pada kulit | tampilan |
| G02 | Benjolan bernanah | tampilan |
| G03 | Komedo (titik hitam atau putih) | tampilan |
| G04 | Kulit kering dan bersisik | tampilan |
| G05 | Ruam merah dan meradang | tampilan |
| G06 | Bercak merah berbentuk cincin dengan tepi tegas | tampilan |
| G07 | Bercak putih atau cokelat halus bersisik | tampilan |
| G08 | Gatal ringan | sensasi |
| G09 | Gatal hebat, terutama malam hari | sensasi |
| G10 | Nyeri saat disentuh | sensasi |
| G11 | Muncul di wajah, dada, atau punggung | lokasi |
| G12 | Muncul di sela jari, pergelangan tangan, atau selangkangan | lokasi |
| G13 | Muncul di lipatan siku, lutut, atau leher | lokasi |
| G14 | Memburuk saat berkeringat atau cuaca panas | umum |
| G15 | Anggota keluarga atau orang serumah mengalami gejala serupa | umum |

### Aturan

| Aturan | Penyakit | Gejala (kondisi IF) | CF |
| --- | --- | --- | --- |
| R1 | Jerawat | G01, G03, G11 | 0,80 |
| R2 | Jerawat | G02, G11 | 0,70 |
| R3 | Eksim | G04, G05, G13 | 0,80 |
| R4 | Kurap | G06, G08 | 0,80 |
| R5 | Panu | G07, G14 | 0,80 |
| R6 | Kudis | G09, G12, G15 | 0,90 |

Gejala G10 (nyeri saat disentuh) belum dipakai oleh aturan mana pun dan disediakan untuk pengembangan aturan berikutnya lewat admin panel.

## Cara Kerja (Forward Chaining + Certainty Factor)

1. **Fakta awal**: gejala yang dicentang pengguna diambil dari tabel `symptoms` dan menjadi fakta (`fact_key`).
2. **Evaluasi aturan**: semua aturan pada tabel `rules` dievaluasi dengan logika AND. Sebuah aturan hanya "menembak" bila seluruh `fact_key` pada `rule_conditions`-nya terpenuhi oleh fakta.
3. **Kandidat**: setiap aturan yang menembak menghasilkan kandidat penyakit dengan nilai CF aturan tersebut.
4. **Kombinasi CF**: bila lebih dari satu aturan menembak untuk penyakit yang sama, CF digabung dengan rumus `CF_baru = CF1 + CF2 x (1 - CF1)`.
5. **Peringkat**: kandidat diurutkan dari CF tertinggi sebagai kesimpulan utama.

Label keyakinan:

| CF | Label |
| --- | --- |
| >= 0,80 | Sangat Yakin |
| >= 0,60 | Yakin |
| >= 0,40 | Cukup Yakin |
| < 0,40 | Perlu Pemeriksaan Lanjutan |

## Contoh Uji

| No | Gejala Dipilih | Hasil yang Diharapkan |
| --- | --- | --- |
| a | G01 + G03 + G11 | Jerawat, CF 80% (Sangat Yakin) |
| b | G01 + G02 + G03 + G11 | Jerawat, R1 dan R2 digabung: 0,80 + 0,70 x 0,20 = CF 94% (Sangat Yakin) |
| c | G06 + G08 | Kurap, CF 80% (Sangat Yakin) |
| d | G07 + G14 | Panu, CF 80% (Sangat Yakin) |
| e | G09 + G12 + G15 | Kudis, CF 90% (Sangat Yakin) |
| f | G09 + G12 | Tidak ada diagnosis, R6 tidak menembak karena butuh G15 |

## Disclaimer

Nilai CF pada basis pengetahuan bersifat **ilustratif untuk pembelajaran**. Hasil sistem merupakan **kandidat** berdasarkan aturan, **bukan diagnosis medis**. Untuk kepastian diagnosis dan pengobatan, tetap perlu pemeriksaan oleh dokter atau dokter spesialis kulit.
