# Memancing — CLAUDE.md

## Ringkasan sistem
Web app (PWA) memancing untuk telefon. HTML/CSS/JS biasa, tiada backend, tiada build.
Repo: CW-Fyp/memancing → GitHub Pages: https://cw-fyp.github.io/memancing/

3 tab:
1. **Cari** — pilih bilangan orang (stepper + cepat 5/6/8/10), jenis (Kelong, Rumah Rakit, Bot, Pulau),
   negeri (Kedah, Pulau Pinang, Perlis, Perak) + kawasan (tak wajib). App jana kata carian dan
   butang ke Google, Google Maps, TikTok, YouTube. Kata carian boleh diubah sendiri.
   - Google: `<jenis> <kawasan> <negeri> <N> orang harga`
   - Maps/TikTok/YouTube: `<jenis> <kawasan> <negeri>` (pendek, hasil lebih banyak)
   - **Direktori tempat** (bawah butang carian): senarai tempat sebenar ikut jenis + negeri dari `data/tempat.js`,
     dengan butang Call, WhatsApp (nombor mudah alih sahaja) dan pautan Sumber. Label amaran jika sumber < 2020.
2. **Kira Kos** — sewa, umpan & ais, minyak & tol, makan, lain-lain ÷ bilangan orang.
   Butang "Simpan sebagai rekod trip" isi borang rekod secara automatik.
3. **Rekod** — tambah/ubah/padam trip (tarikh, orang, jenis, negeri, tempat, kos, ikan, catatan).
   Statistik: jumlah trip, jumlah belanja, purata seorang.

## Struktur fail
- `index.html` — semua tab & borang
- `style.css` — gaya (mobile-first, tema laut)
- `app.js` — semua logik (IIFE, tiada library)
- `manifest.json`, `sw.js` — PWA (boleh install ke skrin utama, buka offline)
- `data/tempat.js` — direktori 41 tempat (window.TEMPAT, window.DISEMAK). Edit fail ini untuk tambah/buang tempat.
- `icons/` — icon.svg, icon-192.png, icon-512.png

## Keputusan penting
- Carian = pautan ke Google/Maps/TikTok/YouTube (pilihan pengguna), bukan senarai tempat statik atau AI.
- Data disimpan dalam `localStorage` telefon (kunci `memancing.rekod.v1`, pilihan terakhir `memancing.pilihan.v1`).
  Tiada server → data tak sync antara peranti.
- Service worker: rangkaian dahulu, cache bila offline. **Naikkan `VERSI` dalam sw.js setiap kali ubah fail.**
- Semua path relatif supaya jalan di subfolder GitHub Pages `/memancing/` atau subdomain cPanel.
- Hosting: pengguna nak upload ke cPanel (HTML statik, tiada PHP perlu). ZIP disusun dengan fail di root.
- Direktori: nombor hanya dimasukkan jika tertera di sumber. Tiada nombor = papar "Tiada nombor dalam sumber".
  qlista.com tak boleh dibaca terus (robots), data diambil dari petikan carian.

## Status
- 2026-12-08: Versi 1 siap & diuji (Playwright, Chrome mudah alih 412px): cari, kira kos, rekod tambah/ubah/padam,
  simpan selepas reload, escape HTML (XSS), service worker berdaftar. Tiada error console.

- 2026-12-08 (v2): Tambah direktori tempat (41 entri, 4 jenis × 4 negeri) dengan Call/WhatsApp/Sumber. Diuji.
  Liputan: Kedah 12, P. Pinang 9, Perlis 3 (tiada kelong/rakit ditemui), Perak 17.

## Isu tertunggak / cadangan
- Nombor tidak disahkan dengan menelefon; sebahagian sumber lama (2012–2017).
- Perlis: tiada kelong / rumah rakit ditemui.
- Tiada backup/eksport data (kalau clear browser, rekod hilang).
- Tiada sync antara telefon kawan-kawan.
- Negeri lain belum ada (hanya Kedah, P. Pinang, Perlis, Perak).
