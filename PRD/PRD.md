# Product Requirements Document (PRD)
## Aplikasi Sistem Inventory

---

## 1. Overview (Ringkasan Produk)

### Ringkasan Produk
Aplikasi Sistem Inventory adalah aplikasi web berbasis browser untuk mencatat, mengontrol, dan memantau persediaan barang secara terpusat. Aplikasi ini mencakup 16 modul yang menangani seluruh siklus inventori: autentikasi, dashboard, manajemen pengguna, data master (barang, kategori, satuan, supplier, lokasi/gudang), transaksi barang masuk dan keluar, manajemen stok, stock opname, laporan, notifikasi, pengaturan sistem, dan audit log. Aplikasi dibangun secara full-stack menggunakan framework **Laravel** dan database **PostgreSQL**.

### Latar Belakang dan Masalah
* Pencatatan stok manual (buku atau spreadsheet) rawan salah input, selisih, dan duplikasi data.
* Stok yang menipis sering baru diketahui setelah barang benar-benar habis, sehingga operasional terhambat.
* Sulit melacak asal, tujuan, dan lokasi penyimpanan barang, terutama bila terdapat beberapa gudang atau rak.
* Tidak ada jejak riwayat siapa mengubah data apa dan kapan, sehingga akuntabilitas lemah.
* Penyusunan laporan berkala memakan waktu lama dan datanya tidak selalu akurat.

### Tujuan Produk
* Menyediakan satu sumber data stok (*single source of truth*) yang akurat dan real-time.
* Mempercepat pencatatan barang masuk dan keluar serta pencarian lokasi barang.
* Memberikan peringatan proaktif sebelum stok barang habis.
* Menjamin akuntabilitas melalui hak akses berbasis peran dan pencatatan audit log.
* Mendukung pengambilan keputusan cepat lewat dashboard, grafik, dan laporan yang siap diekspor.

### Target Pengguna
* **Super Admin / Administrator:** Mengelola pengguna, hak akses, pengaturan sistem, dan backup/restore data.
* **Manajer / Kepala Gudang:** Menyetujui permintaan barang keluar dan hasil stock opname, memantau dashboard, serta meninjau laporan dan audit log.
* **Staf Gudang / Operator:** Menginput transaksi barang masuk dan keluar, melakukan pencatatan fisik stock opname, serta mengelola data master.
* **Auditor / Pimpinan (Read-Only):** Melihat dashboard, laporan, dan audit log tanpa memiliki akses untuk mengubah data.

### Nilai Unggulan (*Value Proposition*)
* **Peringatan Proaktif:** Notifikasi otomatis saat stok menyentuh batas minimum.
* **Efisiensi Waktu:** Pencarian barang cepat, struktur lokasi gudang hingga level rak/bin, serta satuan barang yang konsisten.
* **Rasa Aman dan Akuntabilitas:** Audit log yang tidak dapat diubah dan pengaturan hak akses yang rinci.
* **Evaluasi dan Keputusan:** Dashboard ringkas dengan visualisasi grafik serta laporan lengkap siap ekspor.
* **Data Historis Terjaga:** Kartu stok (*stock ledger*) dan riwayat transaksi permanen yang tidak dapat dihapus sembarangan.

### Ruang Lingkup (*Scope*)
* **Dalam Lingkup (In-Scope):** 16 modul aplikasi sesuai spesifikasi, antarmuka web responsif, ekspor laporan (PDF dan Excel), notifikasi dalam aplikasi (*in-app*) dan email, serta fitur backup/restore data.
* **Di Luar Lingkup / Rilis Awal (Out-of-Scope):** Aplikasi mobile native (Android/iOS), integrasi langsung dengan sistem akuntansi atau ERP eksternal, pemindaian barcode menggunakan perangkat keras khusus, serta manajemen harga jual dan kasir (POS).

### Indikator Keberhasilan (*Success Metrics*)
* Selisih antara stok sistem dan stok fisik saat *stock opname* berada di bawah 2% setelah tiga bulan penggunaan.
* Waktu pencatatan satu dokumen transaksi barang masuk atau keluar memakan waktu kurang dari 2 menit.
* Seluruh perubahan data penting dan aktivitas transaksi tercatat di tabel audit log.
* Barang dengan stok di bawah batas minimum menghasilkan notifikasi dalam waktu maksimal 5 menit.
* Laporan standar untuk rentang data satu tahun dapat dihasilkan dalam waktu kurang dari 10 detik.

### Asumsi
* Pengguna mengakses aplikasi melalui browser modern pada perangkat desktop, tablet, maupun ponsel.
* Organisasi memiliki satu atau lebih gudang dengan struktur pembagian rak atau lokasi penyimpanan.
* Aplikasi di-host pada server mandiri (VPS) atau cloud dengan dukungan runtime PHP, PostgreSQL, Cron Scheduler, dan Queue Worker.

---

## 2. Requirements (Kebutuhan Sistem)

### A. Kebutuhan Fungsional (16 Modul)
1. **Login dan Autentikasi:** Login menggunakan email atau username dan kata sandi, logout, lupa dan reset kata sandi melalui email bertoken, pengelolaan sesi (timeout otomatis, daftar sesi aktif, logout dari semua perangkat), serta pembatasan percobaan login (*rate limiting*).
2. **Dashboard:** Kartu ringkasan KPI (total barang, total stok, barang masuk dan keluar periode berjalan, jumlah barang di bawah stok minimum), grafik tren transaksi, grafik stok per kategori, daftar barang kritis, dan transaksi terbaru.
3. **Manajemen Pengguna:** Tambah, ubah, nonaktifkan, atau hapus pengguna; penetapan peran; serta pengaturan hak akses terperinci per modul dan aksi (lihat, tambah, ubah, hapus, setujui, ekspor).
4. **Master Data Barang:** CRUD barang (kode SKU, nama, kategori, satuan, stok minimum, deskripsi, foto, status aktif), pencarian dan filter cepat, serta impor dan ekspor data melalui Excel atau CSV.
5. **Kategori Barang:** CRUD kategori barang, dukungan hierarki induk-anak (*parent-child*), dan pengelompokan barang.
6. **Satuan Barang:** CRUD satuan standar (`pcs`, `box`, `unit`, `liter`, `kg`, dan lainnya) beserta singkatan.
7. **Data Supplier:** CRUD supplier (kode, nama, alamat, nama kontak, email, telepon, catatan) beserta riwayat pasokan barang per supplier.
8. **Data Lokasi/Gudang:** Pengelolaan gudang, rak/zona, dan lokasi penyimpanan bertingkat (`Gudang → Rak/Zona → Bin/Posisi`), kode lokasi unik, kapasitas, serta tampilan isi stok per lokasi.
9. **Transaksi Barang Masuk:** Input dokumen dengan nomor otomatis, tanggal, supplier, gudang tujuan, nomor referensi (surat jalan/PO), daftar barang beserta jumlah dan lokasi penyimpanan, status (`draft`, `final`, `reversed`), cetak bukti penerimaan, dan riwayat transaksi.
10. **Transaksi Barang Keluar:** Pengajuan permintaan barang, alur persetujuan Manajer, pengeluaran stok (mendukung pengeluaran sebagian / *partial*), pencatatan tujuan/penerima, validasi kecukupan stok dengan saran lokasi pengambilan, cetak bukti pengeluaran, dan riwayat transaksi.
11. **Manajemen Stok:** Pemantauan stok tersedia per barang, gudang, dan lokasi; pengaturan stok minimum per barang; mutasi atau transfer stok antar gudang/rak; serta kartu stok (*ledger*) kronologis per barang dengan saldo berjalan.
12. **Stock Opname:** Pembuatan sesi opname (per gudang, rak, atau kategori) dengan pembekuan *snapshot* stok sistem, input stok fisik (ramah layar ponsel untuk di lapangan), kalkulasi selisih otomatis, kolom alasan selisih, persetujuan Manajer, penyesuaian stok otomatis ke kartu stok, dan cetak berita acara opname.
13. **Laporan:** Laporan stok akhir, laporan barang masuk, laporan barang keluar, laporan mutasi stok, dan laporan barang di bawah stok minimum dengan filter periode, gudang, kategori, supplier, dan barang; mendukung cetak langsung serta ekspor ke PDF dan Excel.
14. **Notifikasi:** Peringatan stok minimum otomatis dan pemberitahuan alur transaksi (permintaan baru, persetujuan/penolakan, opname menunggu persetujuan) melalui ikon lonceng *in-app* dan email, lengkap dengan penanda sudah dibaca dan preferensi notifikasi per pengguna.
15. **Pengaturan Sistem:** Pengaturan profil organisasi (nama, logo, alamat), konfigurasi aplikasi (format nomor dokumen otomatis, zona waktu, ambang notifikasi, kebijakan stok negatif), serta fitur backup dan restore database.
16. **Audit Log:** Pencatatan otomatis aktivitas pengguna (login, logout, CRUD, persetujuan, ekspor) dan perubahan data penting yang menyimpan nilai lama (`old_values`), nilai baru (`new_values`), alamat IP, user agent, dan waktu; dapat difilter dan diekspor, namun bersifat *append-only* (tidak dapat diubah atau dihapus).

### B. Matriks Peran Bawaan dan Hak Akses
* **Super Admin:** Akses penuh ke seluruh 16 modul, termasuk manajemen pengguna, kustomisasi hak akses, pengaturan sistem, dan backup/restore.
* **Manajer:** Menyetujui transaksi barang keluar dan hasil stock opname, melihat seluruh dashboard, laporan, dan audit log, serta melihat data master dan transaksi.
* **Staf Gudang:** Mengelola data master (barang, kategori, satuan, supplier, lokasi), membuat dan memproses transaksi barang masuk, permintaan/pengeluaran barang keluar, mutasi stok, dan menginput hasil stock opname; tidak memiliki akses ke manajemen pengguna dan pengaturan sistem.
* **Auditor:** Akses hanya-baca (*read-only*) untuk melihat dashboard, seluruh jenis laporan, dan audit log.
* *Catatan Teknis:* Hak akses dapat dikustomisasi oleh Super Admin dan wajib divalidasi di sisi server (*middleware/policy*) pada setiap request, bukan sekadar menyembunyikan menu di tampilan antarmuka.

### C. Kebutuhan Non-Fungsional
* **Keamanan:** Hash kata sandi menggunakan `bcrypt` atau `argon2`, proteksi bawaan Laravel terhadap CSRF, XSS, dan SQL Injection, wajib HTTPS pada produksi, pembatasan percobaan login (*rate limiting*), validasi input ketat di server, serta kebijakan kekuatan kata sandi.
* **Integritas Data:** Setiap proses perubahan stok wajib memakai *database transaction* dan *row-level locking* (`FOR UPDATE`) untuk mencegah selisih atau stok negatif akibat transaksi bersamaan (*race condition*). Dokumen transaksi yang berstatus final tidak dapat dihapus, melainkan dibatalkan melalui transaksi pembalik (*reversal*).
* **Performa:** Halaman utama dan daftar data termuat di bawah 3 detik pada koneksi normal dengan menerapkan paginasi dan indeks database; proses berat seperti ekspor laporan periode besar dan pengiriman email dijalankan melalui antrean latar belakang (*queue*).
* **Responsivitas:** Antarmuka menyesuaikan layar desktop, tablet, dan ponsel; tabel dengan banyak kolom dapat digulir horizontal atau berubah menjadi tampilan kartu di layar kecil.
* **Kompatibilitas Browser:** Mendukung dua versi mayor terbaru dari Google Chrome, Microsoft Edge, Mozilla Firefox, dan Apple Safari.
* **Ketersediaan dan Pemulihan:** Mendukung pencadangan (*backup*) otomatis terjadwal harian dengan pengaturan masa retensi serta prosedur pemulihan (*restore*) yang terdokumentasi.
* **Skalabilitas:** Dirancang untuk menampung puluhan ribu SKU barang dan ratusan ribu baris mutasi kartu stok tanpa penurunan performa kueri yang signifikan.
* **Usability & Lokalisasi:** Navigasi sidebar yang konsisten, breadcrumb, pintasan pencarian global, pesan error jelas dalam Bahasa Indonesia, format tanggal `dd/mm/yyyy`, format mata uang Rupiah (Rp), dan zona waktu default `Asia/Jakarta`.
* **Aksesibilitas:** Kontras warna yang memadai, asosiasi label pada setiap elemen form, dan dukungan navigasi keyboard dasar.

### D. Aturan Bisnis Utama
1. Jumlah stok barang hanya dapat berubah melalui transaksi resmi (barang masuk, barang keluar, mutasi/transfer, dan penyesuaian stock opname), dan setiap perubahannya tercatat di kartu stok.
2. Transaksi barang keluar tidak boleh melebihi jumlah stok tersedia pada lokasi terkait, kecuali kebijakan stok negatif diaktifkan secara eksplisit oleh Super Admin di pengaturan sistem.
3. Kode barang (SKU), kode supplier, kode lokasi, dan nomor dokumen transaksi bersifat unik di seluruh sistem.
4. Data master (kategori, satuan, supplier, atau lokasi) yang sudah pernah terhubung dengan transaksi tidak dapat dihapus secara permanen, melainkan hanya dapat dinonaktifkan (*soft delete*).
5. Setiap penyesuaian selisih stok dari hasil *stock opname* wajib mendapatkan persetujuan Manajer sebelum saldo stok diperbarui.
6. Notifikasi stok minimum dikirim ketika total stok barang turun sama dengan atau di bawah batas minimum, dan sistem mencegah pengiriman peringatan berulang untuk kondisi yang sama dalam satu hari.

### E. Batasan dan Ketergantungan
* Seluruh aplikasi wajib menggunakan framework **Laravel** dan database **PostgreSQL**.
* Fitur pengiriman notifikasi email dan reset kata sandi bergantung pada konfigurasi server **SMTP** yang valid.
* Lingkungan server produksi wajib menjalankan **Scheduler (Cron)** dan **Queue Worker** secara aktif.

---

## 3. Core Features (Fitur Utama & Prioritas Rilis)

### Pilar A: Pencatatan Arus Barang
* **Transaksi Barang Masuk:** Pembuatan dokumen penerimaan dengan penomoran otomatis, pemilihan supplier dan gudang tujuan, pencatatan nomor surat jalan/PO, input daftar barang beserta lokasi rak penyimpanan, pengelolaan status `draft` ke `final`, cetak bukti penerimaan, serta mekanisme pembatalan lewat dokumen pembalik.
* **Transaksi Barang Keluar:** Alur pengajuan permintaan barang oleh pemohon, persetujuan atau penolakan oleh Manajer, hingga proses pengeluaran fisik oleh staf gudang dengan validasi stok per lokasi, saran lokasi pengambilan, dukungan pengeluaran sebagian (*partial*), serta cetak bukti pengeluaran.

### Pilar B: Kontrol dan Pelacakan Stok
* **Manajemen Stok (Mutasi & Kartu Stok):** Pemantauan rincian stok per barang, gudang, dan rak; konfigurasi batas stok minimum per item; pembuatan dokumen mutasi/transfer antar lokasi; serta tampilan kartu stok (*ledger*) kronologis lengkap dengan saldo berjalan dan fitur ekspor.
* **Stock Opname:** Pembuatan sesi perhitungan stok per gudang/rak/kategori dengan pembekuan *snapshot* stok sistem, antarmuka input stok fisik yang ramah perangkat mobile di gudang, kalkulasi selisih otomatis beserta catatan alasan, persetujuan Manajer, penyesuaian stok otomatis, serta cetak berita acara opname.
* **Data Lokasi/Gudang:** Pengelolaan struktur penyimpanan bertingkat (`Gudang → Rak/Zona → Bin/Posisi`) dengan kode unik untuk mempercepat penempatan dan pengambilan fisik barang serta pemantauan kapasitas lokasi.

### Pilar C: Pemantauan dan Pelaporan
* **Dashboard:** Penyajian kartu KPI utama, grafik garis tren barang masuk vs keluar, grafik batang distribusi stok per kategori/gudang, serta daftar 10 barang dengan kondisi stok paling kritis yang dapat difilter berdasarkan periode dan gudang.
* **Laporan:** Penyusunan laporan stok, barang masuk, barang keluar, mutasi, dan stok minimum dengan filter multi-parameter serta ekspor ke format PDF dan Excel (diproses di latar belakang untuk data besar).
* **Notifikasi:** Peringatan otomatis untuk stok minimum dan alur persetujuan transaksi melalui ikon lonceng dalam aplikasi (dengan penghitung belum dibaca) maupun email opsional sesuai preferensi masing-masing pengguna.

### Pilar D: Data Master
* **Pengelolaan Data Induk Terpusat:** Meliputi CRUD dan pencarian cepat untuk Master Data Barang (dilengkapi foto dan fitur impor/ekspor Excel), Kategori Barang (mendukung sub-kategori bertingkat), Satuan Barang standar, serta Data Supplier lengkap dengan riwayat pasokannya.

### Pilar E: Keamanan, Administrasi, dan Akuntabilitas
* **Kontrol Akses & Pencatatan Jejak:** Mencakup autentikasi aman dengan manajemen sesi aktif, manajemen pengguna beserta matriks hak akses granular per modul dan aksi, pengaturan profil organisasi dan backup/restore database, serta pencatatan **Audit Log** yang bersifat permanen (*append-only*) untuk merekam perubahan nilai sebelum dan sesudah pada setiap aksi penting.

### Prioritas Rilis (MVP vs Lanjutan)
* **Fase 1 (MVP):** Login & Autentikasi, Manajemen Pengguna & Hak Akses, Data Master (Barang, Kategori, Satuan, Supplier, Lokasi/Gudang), Transaksi Barang Masuk, Transaksi Barang Keluar, Manajemen Stok & Kartu Stok, serta Dashboard dasar.
* **Fase 2 (Operasional Lanjutan):** Stock Opname & Penyesuaian Stok, Notifikasi (In-App & Email), Laporan lengkap (Ekspor PDF & Excel), Audit Log, serta Pengaturan Sistem & Backup/Restore.

---

## 4. User Flow (Alur Pengguna)

### A. Alur Transaksi Barang Masuk
1. **Staf Gudang** membuka menu *Transaksi Barang Masuk* dan membuat dokumen baru (nomor dokumen otomatis ter-generate).
2. Memilih tanggal transaksi, supplier, gudang tujuan, dan mengisi nomor referensi surat jalan/PO.
3. Menambahkan baris barang, jumlah masuk, satuan, serta lokasi spesifik penyimpanan (rak/bin).
4. Menyimpan dokumen sebagai **Draft** (saldo stok belum berubah) atau langsung mengubah status ke **Final**.
5. Saat berstatus **Final**, sistem mengunci baris stok (*row locking*), menambah jumlah stok pada lokasi tujuan, dan otomatis mencatat mutasi masuk ke **Kartu Stok** serta **Audit Log**.

### B. Alur Transaksi Barang Keluar
1. **Pemohon / Staf Gudang** membuat dokumen *Permintaan Barang Keluar*, mengisi tujuan/penerima, serta memilih barang dan jumlah yang dibutuhkan.
2. Sistem memvalidasi ketersediaan stok dan menampilkan rekomendasi lokasi pengambilan (rak/bin).
3. Dokumen tersimpan dengan status **Menunggu Persetujuan** dan memicu notifikasi ke **Manajer**.
4. **Manajer** meninjau detail permintaan lalu memilih **Setujui** atau **Tolak**.
5. Jika disetujui, **Staf Gudang** memproses pengeluaran fisik barang (mendukung pengeluaran sebagian / *partial*), stok berkurang otomatis, dan tercatat di **Kartu Stok** serta **Audit Log**.

### C. Alur Stock Opname
1. **Manajer / Staf Gudang** membuat sesi *Stock Opname* berdasarkan gudang, rak, atau kategori tertentu; sistem membekukan *snapshot* jumlah stok sistem saat sesi dimulai.
2. **Staf Gudang** menghitung fisik barang di rak dan menginput jumlah aktual (mendukung tampilan mobile/tablet).
3. Sistem menghitung selisih otomatis (`Stok Fisik - Stok Sistem`) dan mewajibkan pengisian alasan apabila terdapat selisih.
4. Sesi opname diajukan ke **Manajer** untuk ditinjau dan disetujui.
5. Setelah disetujui Manajer, sistem otomatis membuat transaksi penyesuaian stok (`ADJUSTMENT`) dan mencatatnya di **Kartu Stok** serta **Audit Log**.

---

## 5. Tech Stack

* **Backend Framework:** Laravel 11.x (PHP 8.3+)
* **Frontend:** Laravel Blade + Tailwind CSS + Alpine.js (atau Livewire untuk komponen tabel interaktif dan pencarian cepat)
* **Database Utama:** PostgreSQL 16+ (memanfaatkan tipe data `JSONB` untuk penyimpanan nilai lama/baru pada Audit Log serta `FOR UPDATE` row locking untuk menjaga integritas stok)
* **Queue & Scheduler:** Laravel Queue (database/redis driver) untuk pemrosesan ekspor laporan besar dan pengiriman email; Laravel Scheduler (Cron) untuk pengecekan stok minimum dan backup terjadwal
* **Library & Paket Pendukung:**
  * Autentikasi & Keamanan: Laravel Breeze / Fortify + Rate Limiter
  * Hak Akses (RBAC): `spatie/laravel-permission` (dikustomisasi dengan matriks izin per modul & aksi)
  * Ekspor & Impor Data: `maatwebsite/excel` (Excel/CSV) dan `barryvdh/laravel-dompdf` (PDF)
  * Visualisasi Grafik: Chart.js atau ApexCharts

---

## 6. Database Schema (Ringkasan Tabel PostgreSQL)

1. **`users`**: `id`, `name`, `username` (unique), `email` (unique), `password`, `is_active`, `last_login_at`, `timestamps`, `softDeletes`
2. **`roles` & `permissions`**: Tabel manajemen peran bawaan (*Super Admin, Manajer, Staf Gudang, Auditor*) dan matriks hak akses per modul/aksi.
3. **`categories`**: `id`, `parent_id` (nullable, self-referencing), `code` (unique), `name`, `is_active`, `timestamps`, `softDeletes`
4. **`units`**: `id`, `name`, `abbreviation` (pcs, box, unit, liter, kg), `is_active`, `timestamps`, `softDeletes`
5. **`suppliers`**: `id`, `code` (unique), `name`, `contact_person`, `phone`, `email`, `address`, `notes`, `is_active`, `timestamps`, `softDeletes`
6. **`warehouses` & `locations`**:
   * `warehouses`: `id`, `code` (unique), `name`, `address`, `is_active`, `timestamps`, `softDeletes`
   * `locations`: `id`, `warehouse_id` (FK), `code` (unique), `rack_zone`, `bin_position`, `capacity`, `is_active`, `timestamps`, `softDeletes`
7. **`items` (Master Data Barang)**: `id`, `sku_code` (unique), `name`, `category_id` (FK), `unit_id` (FK), `min_stock`, `description`, `image_path`, `is_active`, `timestamps`, `softDeletes`
8. **`item_stocks` (Stok per Lokasi)**: `id`, `item_id` (FK), `warehouse_id` (FK), `location_id` (FK), `quantity`, `timestamps` *(Unique composite index pada `item_id` dan `location_id`)*
9. **`stock_ledgers` (Kartu Stok / Append-Only)**: `id`, `item_id` (FK), `warehouse_id` (FK), `location_id` (FK), `reference_type`, `reference_id`, `document_number`, `type` (`IN`, `OUT`, `TRANSFER`, `ADJUSTMENT`), `qty_in`, `qty_out`, `balance_after`, `created_by` (FK `users`), `created_at`
10. **`inbound_transactions` & `inbound_items`**: Header dokumen barang masuk (`document_number`, `date`, `supplier_id`, `warehouse_id`, `reference_no`, `status` [`draft`, `final`, `reversed`], `notes`, `created_by`) beserta tabel detail baris barang.
11. **`outbound_transactions` & `outbound_items`**: Header permintaan dan pengeluaran barang (`document_number`, `date`, `destination`, `warehouse_id`, `status` [`pending`, `approved`, `rejected`, `partial`, `completed`], `requested_by`, `approved_by`, `notes`) beserta tabel detail baris barang.
12. **`stock_opnames` & `stock_opname_items`**: Header sesi opname (`document_number`, `warehouse_id`, `category_id`, `status` [`draft`, `submitted`, `approved`], `created_by`, `approved_by`) beserta detail item (`system_qty`, `physical_qty`, `difference_qty`, `reason`).
13. **`notifications`**: `id`, `user_id` (FK), `type`, `title`, `message`, `data` (`JSONB`), `read_at`, `created_at`
14. **`audit_logs` (Append-Only)**: `id`, `user_id` (FK), `action` (`LOGIN`, `CREATE`, `UPDATE`, `DELETE`, `APPROVE`, `EXPORT`), `module`, `record_id`, `old_values` (`JSONB`), `new_values` (`JSONB`), `ip_address`, `user_agent`, `created_at`
15. **`app_settings`**: `id`, `key` (unique), `value`, `group`, `updated_at` (menyimpan profil organisasi, format nomor dokumen otomatis, zona waktu, serta kebijakan stok negatif).