# Memo Archive System

Aplikasi web mandiri berbasis **Laravel 13** untuk mengotomatisasi pengarsipan dokumen memo internal perusahaan dalam format PDF digital — mulai dari unggah file, ekstraksi teks, identifikasi metadata otomatis, pemeriksaan (*human-in-the-loop*), deteksi duplikasi, pencarian & filter, hingga ekspor ke **Excel (`.xlsx`)** dan **CSV (`.csv`)**.

---

## Fitur Utama

- **Dashboard:** KPI ringkasan status arsip (*Approved, Uploaded, Needs Review, Total/Failed*), grafik pengarsipan bulanan per tahun, dan daftar aktivitas terbaru.
- **Upload PDF Aman:** Validasi server-side (ekstensi, MIME type, ukuran maks. 10 MB, dan *magic header* `%PDF-`), pratinjau langsung sebelum unggah, dan penyimpanan privat non-publik berbasis UUID + hash SHA-256.
- **Ekstraksi Teks PDF Digital:** Menggunakan `smalot/pdfparser` dengan normalisasi teks serta penanganan error untuk PDF scan tanpa teks, PDF terproteksi kata sandi, dan PDF rusak (tanpa OCR pada versi awal).
- **Parser Metadata Modular:** Engine berbasis template & Regex (`StandardLabelMemoTemplate`, `CorporateHeaderMemoTemplate`) untuk mengekstrak *Nomor Memo, Perihal, Pengirim, Penerima, Tanggal Memo,* dan *Keterangan*. Field yang tidak ditemukan dibiarkan kosong.
- **Review & Approval Split-Screen:** Form koreksi metadata berdampingan dengan tab **Pratinjau PDF** (berbasis Blob URL agar bebas pencegatan ekstensi download manager seperti IDM) dan **Teks Hasil Ekstraksi**. Mendukung *Simpan Draft* maupun pengisian manual untuk dokumen scan.
- **Duplicate Detection Berlapis:** Pengecekan *real-time* nomor memo, peringatan file PDF identik (`file_hash`), serta proteksi akhir `UNIQUE (memo_number)` dalam transaksi database.
- **Search & Multi-Filter:** Pencarian umum serta filter spesifik berdasarkan nomor memo, perihal, pengirim, penerima, tanggal spesifik, rentang tanggal, dan status arsip dengan *pagination*.
- **Export Excel & CSV Kustom:** Menggunakan `openspout/openspout` secara *chunked* dengan proteksi *CSV Formula Injection*. Urutan, pilihan, dan nama header kolom dapat disesuaikan di menu **Settings**.
- **Audit Trail:** Seluruh aktivitas penting tercatat pada halaman **Activity Logs** dengan filter aksi & pencarian.

---

## Stack Teknologi

- **Backend:** PHP 8.3+, Laravel 13, Eloquent ORM
- **Frontend:** Blade, Tailwind CSS v4, Vite, Vanilla JavaScript, Lucide Icons
- **Database:** TiDB Cloud (driver `mysql` dengan koneksi TLS/SSL)
- **PDF Processing:** `smalot/pdfparser`
- **Export:** `openspout/openspout` (`^4.28`)

---

## Persyaratan Sistem

- PHP >= 8.3 (ekstensi: `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `xml`, `zip`)
- Composer 2.x
- Node.js >= 20 & npm
- Cluster **TiDB Cloud** (Starter/Serverless atau Dedicated)

---

## Panduan Instalasi & Konfigurasi

1. **Install dependency:**
   ```bash
   composer install
   npm install