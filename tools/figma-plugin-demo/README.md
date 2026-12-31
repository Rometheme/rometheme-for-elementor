# RTMKit Figma UI Kit & Bridge — Demo Plugin

Demo plugin Figma **tanpa build step** (langsung import dari `manifest.json`) untuk mencoba mekanisme **RTMKit Figma UI Kit → Elementor JSON 1:1** secara langsung di Figma Desktop.

## Cara Menjalankan di Figma Desktop (30 Detik)
1. Buka aplikasi **Figma Desktop** dan buka file desain baru/kosong.
2. Di menu atas pilih **Plugins → Development → Import plugin from manifest...**
3. Pilih file: `tools/figma-plugin-demo/manifest.json`
4. Jalankan plugin: **Plugins → Development → RTMKit Figma UI Kit & Bridge (Demo)**

## Yang Bisa Dicoba di Demo Ini
1. **Tab 1 — UI Kit Demo:**
   - Klik **Generate Full RTMKit Demo Page** untuk membuat 1 halaman Figma lengkap (Header Navbar, `rkit_advanced_heading` dual-color, 3× `rkit-counter`, 2× `rkit_image_box`, `rkit-accordion` 3 item, dan `rkit-cta`).
   - Atau insert widget satu per satu, lalu **coba ubah teks, warna, atau font-nya langsung di canvas Figma!**
   - Kamu juga bisa memilih frame buatanmu sendiri dan klik **Tag Frame** untuk menandainya sebagai widget RTMKit.
2. **Tab 2 — Translate 1:1:**
   - Pilih frame halaman demo di canvas Figma, lalu klik **Scan & Translate Selection**.
   - Lihat hasil deteksi Header/Footer otomatis, daftar badge widget RTMKit yang dikenali 100%, **Global Kit JSON**, dan **Elementor Section Tree JSON** yang langsung cocok dengan schema RTMKit (termasuk `wrap_headingtext_background_color` + `headline_background_color` untuk `rkit_advanced_heading`).
3. **Tab 3 — Push to WP:**
   - Opsional: masukkan URL situs WordPress + Personal Access Token dari **WP Admin → RTMKit → MCP** untuk langsung mendorong Global Kit + Header + Page ke WordPress.
