# Memancing — CLAUDE.md

## Ringkasan sistem
Web app (PWA) memancing untuk telefon. HTML/CSS/JS biasa, tiada backend, tiada build.
Repo: CW-Fyp/memancing → **Live: https://memancing.unisoc.cc** (cPanel unisoc.cc, user unisoccc)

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
- Hosting cPanel (Jimat Hosting, home /home2/unisoccc, shell noshell):
  - Subdomain memancing.unisoc.cc → docroot `public_html/memancing.unisoc.cc` (SSL AutoSSL aktif).
  - Git Version Control: klon `~/repositories/memancing` dari GitHub (repo awam). `.cpanel.yml` salin fail app ke docroot.
  - Auto deploy: cron `*/10 * * * * /bin/bash $HOME/memancing-autodeploy.sh` → git fetch, jika ada commit baru:
    reset ke origin/main + salin fail + log ke `~/memancing-autodeploy.log`. Skrip hanya di pelayan (corak sama kota-liar).
  - Aliran kerja: ubah → push ke GitHub main → live dalam ≤10 minit. Ingat naikkan VERSI dalam sw.js.
  - Database MySQL `unisoccc_memancing`, user `unisoccc_memancing` (ALL PRIVILEGES). Kata laluan dalam
    `~/memancing-db.txt` di pelayan sahaja — JANGAN masuk GitHub. App belum guna database.
  - Fail baru dalam app perlu ditambah dalam senarai cp di `.cpanel.yml` DAN `~/memancing-autodeploy.sh`.
- Direktori: nombor hanya dimasukkan jika tertera di sumber. Tiada nombor = papar "Tiada nombor dalam sumber".
  qlista.com tak boleh dibaca terus (robots), data diambil dari petikan carian.

## Status
- 2026-12-08: Versi 1 siap & diuji (Playwright, Chrome mudah alih 412px): cari, kira kos, rekod tambah/ubah/padam,
  simpan selepas reload, escape HTML (XSS), service worker berdaftar. Tiada error console.

- 2026-12-08 (v2): Tambah direktori tempat (41 entri, 4 jenis × 4 negeri) dengan Call/WhatsApp/Sumber. Diuji.
  Liputan: Kedah 12, P. Pinang 9, Perlis 3 (tiada kelong/rakit ditemui), Perak 17.

- 2026-12-08 (v2.1): Live di memancing.unisoc.cc, GitHub → cPanel auto deploy (cron 10 minit), database dicipta.

## Isu tertunggak / cadangan
- Database belum digunakan (cadangan: sync rekod trip antara kawan).
- Nombor tidak disahkan dengan menelefon; sebahagian sumber lama (2012–2017).
- Perlis: tiada kelong / rumah rakit ditemui.
- Tiada backup/eksport data (kalau clear browser, rekod hilang).
- Tiada sync antara telefon kawan-kawan.
- Negeri lain belum ada (hanya Kedah, P. Pinang, Perlis, Perak).
