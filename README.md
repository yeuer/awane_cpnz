# Awane CPNZ

Aplikasi web latihan soal dan simulasi CAT CPNS berbahasa Indonesia. Desain asli Awane, bukan aplikasi resmi atau salinan antarmuka BKN.

## 1. Instalasi di Windows 10/11 + Laragon

1. Mulai Laragon (Apache/Nginx dan MySQL/MariaDB). Gunakan PHP 8.5, Composer 2, Node.js 20+ dan npm. Ekstensi PHP yang diperiksa oleh installer: ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, PDO, pdo_mysql, session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip.
2. Ekstrak ZIP ke `C:\laragon\www\`. Pastikan hasilnya `C:\laragon\www\awane_cpnz\artisan` dan `C:\laragon\www\awane_cpnz\INSTALL.bat`, tidak dengan folder bersarang ganda.
3. Database **awane_cpnz** harus sudah tersedia. Buat backup database terlebih dahulu apabila sudah berisi data. Installer tidak membuat ulang atau menghapus database.
4. Jalankan `INSTALL.bat`. Jika konfigurasi MySQL tidak sesuai default Laragon, salin `.env.example` menjadi `.env` sebelum menjalankan installer, atau edit `.env` yang telah dibuat otomatis saat instalasi gagal di tahap koneksi. Contoh nilai awal:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=awane_cpnz
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Sesuaikan username/password dengan instalasi Anda. Tidak ada credential produksi di ZIP.
5. Installer memasang dependency yang dikunci di composer.lock dan package-lock.json, memeriksa DB, membuat APP_KEY hanya jika kosong, menjalankan migration biasa, seed data awal tanpa duplikasi, build frontend, dan meminta nama, email, serta password admin pertama (minimal 12 karakter). Jika admin aktif telah tersedia, langkah admin dilewati.
6. Klik **Reload** pada Laragon untuk memperbarui virtual host. Buka **http://awane_cpnz.test**. Arahkan DocumentRoot virtual host ke `C:\laragon\www\awane_cpnz\public` (wajib untuk deployment; root proyek memiliki .htaccess pelindung untuk Apache, tetapi public tetap konfigurasi yang disarankan). Jika auto virtual host tidak tersedia, jalankan dari Laragon Terminal:
   ```bat
   cd C:\laragon\www\awane_cpnz
   php artisan serve
   ```
   Buka http://127.0.0.1:8000. Sesuaikan APP_URL pada .env jika menggunakan URL lain, kemudian jalankan `php artisan config:clear`.
7. Login menggunakan email/password admin yang Anda buat. Peserta mendaftar melalui halaman daftar. Tidak ada akun atau password admin bawaan.

Jika installer tidak menemukan perintah PHP, Composer atau Node.js, jalankan melalui Laragon Terminal (Menu > Terminal) agar PATH Laragon aktif. Installer juga mencoba menemukan PHP 8.5, Composer, dan Node bawaan Laragon.

## 2. Perlindungan yang berlaku saat instalasi dan instalasi ulang

- Installer tidak menggunakan migration reset, DROP DATABASE, atau penghapusan seluruh tabel. Tidak menimpa .env; tidak mengganti APP_KEY yang sudah terisi.
- Nama database yang aktual dicek melalui koneksi server. Jika tidak sesuai **awane_cpnz**, installer berhenti.
- Jika tabel bernama sama sudah ada **tanpa** catatan migration Awane yang sesuai, migration awal berhenti sebelum membuat tabel aplikasi. Ini mencegah menimpa tabel milik aplikasi lain. Jangan menghapus tabel yang bentrok; lakukan migrasi data/rekonsiliasi skema secara terencana terlebih dahulu.
- Migration awal tidak memiliki rollback yang menghapus tabel. Jika DDL terputus di tengah proses, periksa hasil migration dan backup; jangan menjalankan perintah reset.
- Seeder menggunakan marker seed_bank_import_2026_v8. Pada pemasangan pertama versi ini, semua soal lama (termasuk soal buatan admin) di-soft-delete, topik lama disembunyikan dan bank kurasi diimpor. Akun, hasil dan snapshot lama tetap tersimpan. Seed ulang tidak menimpa perubahan admin setelah marker terpasang.
- Jika .env kehilangan APP_KEY padahal database sudah berisi pengguna, installer berhenti dan meminta key lama; jangan menggantinya sembarangan.

## 3. Scheduler waktu ujian

Installer membuka jendela terpisah `php artisan schedule:work` setelah sukses. Biarkan berjalan selama aplikasi digunakan. Setelah Windows/Laragon direstart atau jendela ditutup, buka kembali **START_SCHEDULER.bat** (sekali saja). Untuk server publik, jadwalkan `php artisan schedule:run` setiap menit dengan Task Scheduler/cron. Command `cpnz:expire` menyelesaikan sesi kedaluwarsa, termasuk bila peserta tidak sedang online.

Setiap request jawaban, status, hasil, dan submit juga mengecek waktu server; meskipun scheduler mati, jawaban setelah batas waktu ditolak dan ujian otomatis diselesaikan pada akses berikutnya. Browser tidak menentukan hasil ataupun tenggat.

## 4. Akun Google (opsional)

Buat OAuth client jenis Web application di Google Cloud Console dan daftarkan authorized redirect URI yang sama dengan alamat di bawah. Isi .env:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://awane_cpnz.test/auth/google/callback
```

Ubah redirect URI sesuai URL aktual; gunakan HTTPS untuk publik. `php artisan config:clear` setelah perubahan. Tombol Google hanya tampil bila ketiga nilai sudah diisi. Socialite memakai state session dan email Google yang terverifikasi. Akun password dengan email yang sama tidak ditautkan otomatis; akun Google baru menjadi peserta. Admin harus masuk dengan password. Akun Google-only belum memiliki fitur penautan password; tetap dapat menggunakan Google.

## 5. Isi dan penggunaan aplikasi

### Admin

- Dashboard pengguna, peserta aktif 30 hari, bank soal aktif, statistik CAT peserta, aktivitas.
- Administrator dapat memilih **Uji coba CAT**, **Latihan soal**, dan **Riwayat saya** langsung dari dashboard/sidebar tanpa logout. Pilih paket, baca petunjuk yang terbuka, klik Saya siap, mulai ujian. Uji coba menggunakan prosedur penilaian yang sama dengan peserta dan menyimpan hasil pribadi. Statistik CAT peserta mengecualikan akun yang saat ini ber-role admin.
- Bank soal: tambah/edit/arsipkan, aktif/nonaktif, pencarian/filter, gambar privat, pembahasan, opsi A–E, satu kunci terbaik, sumber dan blueprint.
- Topik: kategori TWK/TIU/TKP, topik utama dan subtopik satu tingkat, status aktif.
- Impor: template XLSX di `resources/templates/template_import_soal.xlsx`. Maksimal 500 soal per file. Spreadsheet harus memakai urutan header persis, sheet pertama Soal, bukan formula. Topik/subtopik harus terlebih dahulu tersedia. CSV UTF-8 dipisahkan koma juga didukung. Gambar ditambahkan melalui form soal setelah impor.
- Paket: jumlah soal setiap kategori, durasi, passing grade tiap kategori, nilai benar/salah TWK-TIU, maksimum TKP. Nonaktifkan paket jika tidak digunakan.
- Pengguna: ubah nama, role dan status. Registrasi selalu peserta. Admin tidak dapat menonaktifkan atau mengubah role akun sendiri.
- Riwayat seluruh peserta: akses pembahasan hanya pada sesi yang selesai.
- Pengaturan: pengumuman dan catatan blueprint.

### Peserta

- Dashboard, grafik 12 simulasi terakhir, metrik riwayat keseluruhan, analisis kategori dan rekomendasi topik.
- Latihan kategori/topik/kesulitan/jumlah; soal acak. Mode belajar langsung mengunci jawaban setelah pertama kali menyimpan dan membuka pembahasan; mode ujian menunggu submit.
- CAT: petunjuk, identitas, countdown, peringatan 5 menit, navigasi status, jawaban/ragu-ragu tersimpan otomatis, lanjut setelah refresh. Hanya satu sesi aktif (CAT atau latihan) per peserta. Refresh/koneksi putus memulihkan jawaban yang dikonfirmasi server; jawaban yang tertunda disimpan di sessionStorage dan dicoba ulang saat koneksi pulih. Jika tab/browser ditutup total atau sesi habis, jawaban belum diterima server mungkin tidak tersimpan.
- Hasil: skor kategori/total, durasi, persentase dan passing grade. Pembahasan menggunakan layout CAT dengan navigasi nomor: hijau = benar/terbaik, merah = salah/kurang optimal, cokelat = kosong. Klik nomor atau Sebelumnya/Berikutnya untuk melihat soal tunggal, gambar, jawaban, kunci, poin, dan pembahasan di bawah opsi. Nomor yang dipilih tersimpan dalam URL, sehingga refresh atau menyimpan favorit tidak mengembalikan ke nomor pertama. Berlaku juga untuk riwayat ujian selesai sebelum pemasangan update. Admin dapat meninjau soal bergambar peserta hanya pada audit sesi selesai.
- Favorit dan latihan soal yang pernah salah. Pada TKP, pilihan selain bobot terbaik dimasukkan ke kumpulan kurang optimal.

## 6. Aturan penilaian dan data awal

**Versi 8 — bank soal kurasi 2026: 1.854 soal.** Bank ini berisi 1.788 soal dari lampiran yang dipilih dan 66 soal tambahan yang dibuat untuk melengkapi cakupan materi. Rujukan: [KepmenPANRB 674/2026, bagian F dan Lampiran II](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). Soal merupakan materi latihan, bukan soal resmi atau bocoran BKN. Perluasan v8 memuat soal hasil OCR terverifikasi terpilih. OCR sebagian materi masih belum selesai; lihat QA_REPORT.md, AUDIT_OCR_V8.json dan AUDIT_OCR_HALAMAN.csv.

| Kategori | Soal aktif awal | Jumlah per CAT | Ambang umum |
|---|---:|---:|---:|
| TWK | 711 | 30 | 65 |
| TIU | 401 | 35 | 80 |
| TKP | 742 | 45 | 166 |
| Total | 1.854 | 110 | - |

Semua 21 submateri resmi tersedia, termasuk 15 penalaran induktif, 15 penalaran matriks, 22 serial figural dan 8 analogi figural; total 45 PNG figural. Pada gambar, pilihan bernomor 1–5 tidak berubah; label A–E pada daftar pilihan berubah sehingga rujukan gambar tetap benar. Jumlah per topik latihan bukan kuota resmi pemerintah. TKP memakai bobot dari dokumen sumber, bukan penilaian resmi. Dokumen hasil scan, formula yang rusak, soal tanpa lima opsi/kunci/bobot lengkap, materi usang, kunci yang jelas salah dan sebagian soal ambigu tidak diimpor. Pemindaian OCR dilakukan bertahap pada sebagian PDF unik; berkas scan, teks rusak, soal tanpa kunci atau bobot lengkap dan soal yang gagal diekstrak belum terliput sepenuhnya. Duplikat dicek dari teks ternormalisasi, pilihan tak berurutan, rujukan, dan kemiripan teks. Soal tambahan TWK/TKP memakai klasifikasi dan kunci sumber, belum diverifikasi satu per satu. Rujukan tercantum pada setiap soal. Lihat docs/AUDIT_DOKUMEN.csv dan QA_REPORT.md. Paket SKD kebutuhan umum 100 menit, skor maksimum 550; paket mini tetap tersedia. Sesi berbeda dapat memuat soal sama.

### Update dari versi 6, 5.1 dan versi sebelumnya

1. Backup database MySQL **awane_cpnz** serta folder aplikasi (termasuk .env dan storage). Pastikan semua user selesai mengerjakan ujian dan lakukan saat pemeliharaan.
2. Ekstrak ZIP ke C:\laragon\www\ lalu gabungkan folder awane_cpnz dan replace source lama. Jangan mengganti .env, APP_KEY, storage atau vendor.
3. Jalankan **UPDATE_BANK_SOAL.bat** (konfirmasi setelah backup). Jangan gunakan UPDATE_TAMPILAN.bat untuk update bank. Instalasi pertama gunakan INSTALL.bat.
4. Buka Bank soal. Pada instalasi standar terlihat 1.854 soal aktif. Semua bank lama dihapus secara logis (soft delete) dan tidak muncul di Bank soal, favorit aktif atau sesi baru; data relasional lama tetap tersedia untuk riwayat. Perubahan ini hanya sekali. Restore backup untuk membatalkan penggantian.
5. Mulai CAT atau latihan baru. Opsi diacak di server pada saat snapshot dibuat. Refresh, submit, pembahasan, mode belajar dan audit memakai urutan snapshot yang sama; correct flag dan bobot ikut isi opsi. Custom soal yang menyebut label opsi secara eksplisit dapat mempertahankan urutan agar maknanya tidak rusak.

TWK/TIU: jawaban tepat mendapat poin benar paket; jawaban keliru mendapat poin salah (default nol). TKP menyimpan bobot 0–100 per opsi, tepat satu pilihan tertinggi, lalu menormalkan bobot opsi ke poin maksimum per soal paket dengan pembulatan ke bilangan bulat. Tidak dijawab selalu nol. Status lulus CAT hanya jika ketiga skor memenuhi ambang masing-masing. Jumlah benar mengacu pilihan terbaik, termasuk TKP. Analisis kategori berdasarkan persentase pilihan terbaik dari jawaban yang terisi.

Saat memulai sesi, server mengacak opsi sebagai record utuh, memberi label A–E baru, lalu menyalin pertanyaan, gambar (referensi berkas privat yang tidak ditimpa), opsi, kunci, bobot, pembahasan, topik, dan aturan ke snapshot. Edit bank soal atau aturan paket tidak mengubah sesi berjalan atau riwayat. Halaman CAT hanya mendapatkan label dan isi opsi, tidak kunci/bobot/pembahasan. Finalisasi memakai transaksi dan row lock untuk menghindari penghitungan ganda. Ini platform latihan, bukan sistem ujian berisiko tinggi dengan proctoring/anti-kecurangan penuh; materi soal dapat diingat dari latihan sebelumnya.

## 7. Struktur dan pengembangan

- Backend: Laravel 13, Socialite, Eloquent, FormRequest, policies, middleware, service, migration, seeder.
- Frontend: Blade, JavaScript vanilla dan CSS responsif; build dengan Node tanpa library frontend berat.
- Database: users, sessions, cache, categories, topics, questions, question_options, exam_configs, exam_attempts, exam_questions, exam_answers, practice_sessions, question_favorites, learning_progress, activity_logs, app_settings; FK, indeks, constraint unik, soft delete soal. Kolom agregat skor membantu query dashboard.
- Template Excel: XLSX asli dengan sheet petunjuk; parser ZIP/XML yang menolak formula, ukuran berlebihan, DTD/entity, dan header keliru.
- Tests: `tests/Feature`, `tests-js`, `phpunit.xml`.
- Source dan dependency lock termasuk. Folder vendor/node_modules tidak disertakan; installer mengunduh paket. Build frontend juga disertakan untuk kemudahan, tetapi installer selalu membangun ulang.

## 8. Tes, cache, dan pengoperasian

```bat
cd C:\laragon\www\awane_cpnz
php artisan config:clear
php vendor/bin/phpunit --testdox
npm run test
npm run build
php artisan view:cache
php artisan route:list
```

Atau jalankan TEST.bat (perlu ekstensi pdo_sqlite). Automated test hanya memakai database SQLite :memory:, tidak pernah database awane_cpnz. Lihat QA_REPORT.md untuk hasil yang benar-benar dijalankan.

Perintah admin tambahan: `php artisan cpnz:admin` (interaktif). Jangan simpan password admin di file .env atau source.

## 9. Sebelum akses publik

Laragon adalah lingkungan pengembangan. Gunakan web server dengan document root /public, HTTPS, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, database user khusus berhak minimum, backup dan pengawasan log. Jalankan scheduler secara permanen. Atur email verification/reset password bila dibutuhkan organisasi, kebijakan data pribadi, serta lakukan audit keamanan, UAT dan uji beban sesuai target pengguna. Uji koneksi OAuth memakai credential nyata dan UAT di Windows/PHP 8.5. Aplikasi tidak menyertakan proctoring atau jaminan kepatuhan BKN.

Dokumentasi framework: https://laravel.com/docs/13.x dan https://laravel.com/docs/13.x/socialite
