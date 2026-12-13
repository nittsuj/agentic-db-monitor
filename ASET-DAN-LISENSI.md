# Aset dan lisensi

Daftar ini memisahkan dua hal: karya tim sendiri, yang bisa diklaim dalam pendaftaran HKI, dan karya pihak ketiga, yang dipakai sesuai lisensinya tetapi tidak boleh diklaim.

## Karya tim sendiri

| Aset | Lokasi | Keterangan |
|---|---|---|
| Desain antarmuka (warna mint dan pine, sidebar, kartu metrik, bubble chat) | [resources/css/app.css](resources/css/app.css), view Blade di [resources/views](resources/views) | Ditulis untuk proyek ini. Tidak memakai template atau UI kit. |
| Set ikon antarmuka, termasuk ikon database di logo | [resources/views/components/icons.blade.php](resources/views/components/icons.blade.php) | Path SVG sederhana buatan sendiri, bukan salinan Lucide, Heroicons, atau set ikon lain. |
| Grafik metrik dan garis detak di halaman login | [resources/views/components/dashboard/metric-chart.blade.php](resources/views/components/dashboard/metric-chart.blade.php), [resources/views/components/layouts/guest.blade.php](resources/views/components/layouts/guest.blade.php) | Digambar oleh kode aplikasi. Tidak ada gambar stok. |

Aplikasi tidak memakai foto, ilustrasi stok, atau gambar hasil generator AI.

## Pihak ketiga

| Komponen | Versi | Lisensi | Dipakai untuk |
|---|---|---|---|
| IBM Plex Sans (font, via `@fontsource/ibm-plex-sans`) | 5.3.1 | SIL Open Font License 1.1, © 2019 IBM Corp. | Teks antarmuka |
| IBM Plex Mono (font, via `@fontsource/ibm-plex-mono`) | 5.3.2 | SIL Open Font License 1.1, © 2017 IBM Corp. | Kode dan SQL |
| Space Grotesk (font, via `@fontsource/space-grotesk`) | 5.3.1 | SIL Open Font License 1.1, © 2020 The Space Grotesk Project Authors | Judul dan angka metrik |
| Laravel Framework | 13 | MIT | Kerangka aplikasi |
| Livewire | 3 | MIT | Komponen interaktif |
| Flux (`livewire/flux`, edisi gratis) | 2.20 | Proprietary, lihat [fluxui.dev](https://fluxui.dev) | Hanya modal dan pengaturan tema |
| NativePHP Desktop | 2.6 | MIT | Aplikasi desktop |
| Electron | 45 | MIT | Runtime aplikasi desktop |
| Tailwind CSS | 4 | MIT | Utilitas CSS |
| highlight.js | 11.12 | BSD-3-Clause | Pewarnaan kode di chat |
| Prism PHP | 0.102 | MIT | Koneksi ke penyedia AI |

## Catatan untuk pendaftaran HKI

- **Font (IBM Plex, Space Grotesk):** OFL 1.1 mengizinkan font dipakai dan disertakan dalam perangkat lunak, termasuk yang dijual. Syaratnya, file font tidak dijual terpisah dan teks lisensinya ikut disertakan. Teks lisensinya ada di file `LICENSE` setiap paket di `node_modules/@fontsource/`. Vite hanya menyalin file font saat build, jadi untuk rilis publik salin juga teks lisensi itu ke aplikasi.
- **Lisensi MIT dan BSD:** keduanya hanya mewajibkan pemberitahuan hak cipta ikut disertakan. Di kode sumber, pemberitahuan itu ada di folder `vendor/` dan `node_modules/` setiap paket. Installer desktop memuat folder `vendor/` PHP. Tetapi JavaScript ikut dibundel oleh Vite, jadi sebelum rilis publik sertakan juga daftar ini di aplikasi, misalnya di halaman Tentang.
- **Flux:** Flux bukan open source. Edisi gratisnya boleh dipakai, tetapi bukan karya tim, jadi jangan ikut diklaim. Flux hanya dipakai untuk dialog modal (7 pemakaian) dan pengaturan tema, sehingga bisa diganti dengan Alpine.js yang sudah ada di proyek kalau ingin aplikasi bebas dari komponen proprietary.
- **Kode yang didaftarkan:** kode di `vendor/` dan `node_modules/` adalah milik pihak lain dan tidak termasuk dalam karya yang didaftarkan.
