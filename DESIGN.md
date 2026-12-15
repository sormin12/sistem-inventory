# Design Direction: Sistem Inventory

> Source of visual direction for **Aplikasi Sistem Inventory** (Laravel + PostgreSQL + Blade + Tailwind CSS + Alpine.js).

Dial: ENERGY 1 / RHYTHM 2 / MOTION 1

## Identity & Character

- **Product:** Aplikasi Sistem Inventory (pencatatan, kontrol stok, transaksi masuk/keluar, stock opname, pelaporan, dan audit).
- **Personality:** Operasional gudang yang tenang, presisi, akuntabel, dan mudah dibaca cepat di layar desktop maupun ponsel.
- **Language:** Bahasa Indonesia untuk seluruh label, navigasi, pesan status, dan validasi.
- **Logo & Mark:** Wordmark teks `Sistem Inventory` dipasangkan dengan monogram geometris `INV` (`R-23`). Tidak menggunakan ikon generik AI atau emoji dekoratif (`R-04`).

## Palette (High-Contrast Light Mode, R-25 & R-29)

- **Neutral Base & Surfaces:**
  - Page Ground: `#F8FAFC` (`slate-50`)
  - Primary Surface: `#FFFFFF` (`white`)
  - Muted Surface: `#F1F5F9` (`slate-100`)
  - Structural Border: `#E2E8F0` (`slate-200`) / Input Border: `#CBD5E1` (`slate-300`)
  - Ink Primary: `#0F172A` (`slate-900`)
  - Ink Secondary: `#334155` (`slate-700`)
  - Ink Muted: `#475569` (`slate-600`)
- **Core Brand Colors (2 core):**
  - Deep Slate: `#0F172A` (`slate-900`)
  - Steel Slate: `#334155` (`slate-700`)
- **Single Deliberate Accent (1 accent):**
  - Cobalt Blue: `#1D4ED8` (`blue-700`), hover `#1E40AF` (`blue-800`), soft active tint `#EFF6FF` (`blue-50`).
  - Digunakan hanya untuk aksi utama (primary CTA), tautan navigasi aktif, dan indikator fokus (`focus-visible`).
- **Semantic State Colors (functional only):**
  - Active / Success: `#047857` (`emerald-700`) on `#ECFDF5` (`emerald-50`)
  - Warning / Pending: `#B45309` (`amber-700`) on `#FFFBEB` (`amber-50`)
  - Error / Danger: `#B91C1C` (`red-700`) on `#FEF2F2` (`red-50`)

## Typography (R-06)

- **Primary Sans:** `IBM Plex Sans`: dipilih karena keterbacaan angka dan tabel operasional yang tajam pada kepadatan data inventori, bukan font default generik.
- **Monospace:** `IBM Plex Mono`: digunakan khusus untuk kode SKU, nomor dokumen, kode lokasi, dan username dengan `tabular-nums`.

## Radii, Elevation & Motion (R-10, R-11, R-12, R-13, R-19)

- **Border Radius:** `6px` (`rounded-md`) untuk tombol, input, badge status tabel, dan item navigasi; `8px` (`rounded-lg`) untuk kartu, panel tabel, dan dialog modal. Tidak menggunakan pill-shape seragam pada seluruh komponen.
- **Elevation:** Permukaan kartu dan panel datar dengan garis batas `1px` (`border-slate-200`); shadow dibatasi hanya untuk elemen overlay (dropdown, sticky bar, drawer mobile, modal). Tanpa glassmorphism dan tanpa efek glow.
- **Motion (`MOTION 1`):** Hanya transisi status hover/focus yang singkat (`150ms`), menghormati `prefers-reduced-motion: reduce`, dan tanpa animasi loop.

## Identity Motif & Layout Rhythm (`RHYTHM 2`)

- **Motif:** Garis tepi struktural slate `1px` yang konsisten dengan penanda aktif biru kobalt di sisi kiri item navigasi aktif, serta penekanan tipografi angka tabular.
- **Rhythm:** Halaman autentikasi menggunakan tata letak split asimetris (identitas operasional di kiri, form fokus di kanan); halaman aplikasi menggunakan shell sidebar-kiri responsif, topbar ringkas, dan area kerja utama berbasis keputusan peran.
