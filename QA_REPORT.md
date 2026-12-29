# Laporan QA — Awane CPNZ v8 (OCR lanjutan)
    
## Hasil bank aktif
    
- 1.854 soal unik menurut pemeriksaan teks, dengan rincian TWK 711, TIU 401, TKP 742. Versi v7 memiliki 1.382 soal. Ada 473 soal hasil OCR/visual yang ditambahkan, satu soal lama dikeluarkan karena ambigu, empat soal lama diperbaiki. Kenaikan bersih 472 soal. Sebanyak 1.788 berasal dari lampiran; 66 latihan tambahan dari versi sebelumnya.
- Dari 477 kandidat OCR/visual yang diperiksa pada tahap final, 2 ditahan karena kualitas/ambiguitas dan 2 duplikat terdeteksi di tahap akhir. Banyak blok lain tidak sampai menjadi kandidat karena label/premis/kunci/bobot tidak utuh. Ini bukan jumlah semua soal dari semua PDF.
- Seluruh 21 submateri sesuai KepmenPANRB 674/2026 (https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). 45 gambar figural, termasuk 14 gambar serial sumber tambahan dengan label angka 1–5 agar pilihan jawaban A–E dapat diacak. Soal latihan bukan soal resmi/bocoran BKN.
- TIU tambahan: pembuktian numerik/logika dan pembahasan ditulis ulang ketika diperlukan. TWK tambahan: kunci dicocokkan dengan penjelasan sumber; contoh koreksi v7 berdasarkan Pasal 37 UUD NRI 1945 (https://mpr.go.id/halaman/Buku-11-21-Risalah-Tematik-Perubahan-Undang-Undang-Dasar-Negara-Republik-Indonesia-Tahun-1945-Sekretariat-Jenderal-Majelis-Permusyawaratan-Rakyat-Republik-Indonesia-2026). TKP: hanya bobot utuh 1–5 dengan kesesuaian respons terbaik terhadap penjelasan sumber, bukan bobot resmi BKN. Tidak semua TWK dan TKP diverifikasi satu per satu terhadap rujukan primer; 224 soal lama masih memiliki pembahasan berupa kunci sumber saja, 394 TKP lama memiliki penjelasan ringkas berdasarkan bobot sumber. Jangan menganggap seluruh bank bebas kesalahan substantif.
- Dedup menggunakan badan soal ternormalisasi, deret angka, pilihan tidak bergantung urutan dan kemiripan fuzzy pada kandidat tambahan terhadap bank terdahulu. Teks identik tidak tersisa. Parafrasa semantik yang berbeda jauh mungkin masih belum terdeteksi. Perbedaan angka yang bermakna dipertahankan.
    
## Status OCR (checkpoint)
    
- Lima kumpulan bahan memuat 273 PDF, 223 unik (16.142 halaman). Indikasi ekstraksi teks rendah sebelumnya: 85 dokumen / 10.111 halaman. Angka ini bukan jumlah soal atau jumlah pasti halaman yang harus di-OCR.
- Snapshot v8: 1.944 keluaran OCR halaman unik dari 28 PDF; 393 pembacaan ulang mode layout kedua (tidak dihitung dua kali); 1.688 halaman memiliki sekurangnya 100 karakter hasil OCR. OCR tidak selesai seluruhnya. Engine Tesseract model eng; model Bahasa Indonesia belum tersedia. Sebagian PDF teks rusak tidak dapat diperbaiki dengan OCR; contoh Sang Tutor PDF ID 029, beberapa halaman terlihat garis/teks tumpang-tindih pada dua renderer. Dua PDF (ID 067/080) terkunci dan memerlukan password. Halaman dengan OCR buruk dan sumber tanpa kunci/bobot lengkap belum diimpor.
- Audit per dokumen: docs/AUDIT_DOKUMEN.csv (v7), docs/AUDIT_OCR_HALAMAN.csv dan docs/STATUS_OCR_V8.json. Rincian keputusan: docs/AUDIT_OCR_V8.json. Checkpoint ZIP terpisah berisi keluaran OCR per halaman dan pipeline untuk melanjutkan tanpa mengulang hasil yang sudah tersimpan. Tidak berisi PDF sumber (lima sumber lama diperlukan).
    
## Pengujian
    
- Python validator lulus: 1.854 soal; 9.270 opsi; semua 21 materi; 45 PNG; 222.480 permutasi model pilihan, termasuk bobot dan kunci.
- npm test: 7 tes lulus; npm run build berhasil.
- PHP, Composer/MySQL tidak tersedia, sehingga PHPUnit dan instalasi Laravel di Windows belum dijalankan. Jalankan pada backup/database uji terlebih dahulu.
- Seeder v8 menggunakan marker baru; sekali jalan akan mengarsipkan seluruh soal lama termasuk soal kustom (soft delete), memasukkan bank baru, menjaga akun dan riwayat. Pengacakan opsi tetap mengikuti snapshot sesi baru.
