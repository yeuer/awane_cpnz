# Laporan QA — v7 perluasan bank soal SKD 2026

## Inventaris lampiran
273 PDF dalam lima kumpulan bahan, 223 PDF unik berdasarkan hash (50 salinan identik diabaikan), 16.142 halaman pada PDF unik. 85 berkas dengan ekstraksi teks rendah/rusak (mencakup 10.111 halaman), perlu OCR/peninjauan lanjutan. 10.965 rangkaian label A–E terdeteksi pada 124 PDF unik. Ini **bukan** total soal pasti: satu rangkaian dapat berasal dari pembahasan, materi lain, atau soal berulang; soal yang berupa scan/gambar, opsi tidak standar, dan teks rusak bisa tidak terhitung. Audit per dokumen: docs/AUDIT_DOKUMEN.csv.

## Hasil versi 7
- 1.382 soal aktif: 634 TWK, 264 TIU, 484 TKP, 6.910 opsi. 1.316 dari lampiran, 66 tambahan. Semua 21 submateri, 31 gambar.
- Soal sumber tambahan dipilih melalui pencocokan pola kunci/bobot, klasifikasi materi dengan aturan kata/frasa, kontrol artefak ekstraksi, serta pemeriksaan numerik terpilih. 42 kunci TIU tambahan yang salah diperbaiki ketika opsi yang benar tersedia. Tidak semua soal sumber TWK dan TKP diperiksa manual; bobot dan kunci mengikuti dokumen latihan, bukan kunci resmi BKN. Sebagian soal ambigu, scan, tanpa bobot TKP, kunci yang meragukan atau format rusak belum dimasukkan. Karena itu versi ini belum merupakan impor seluruh soal yang sesuai dari seluruh halaman.
- Dedup dari manifest edisi sebelumnya dan hasil ekstraksi: teks ternormalisasi, referensi, set opsi tanpa urutan, fuzzy similarity badan soal/opsi. 431 kandidat dikeluarkan terkait duplikasi (391 identik/rujukan + 30 fuzzy + 10 tahap akhir); angka ini adalah catatan kandidat, bukan seluruh duplikasi sumber. Bisa masih ada parafrasa dengan kemiripan rendah yang lolos, atau soal serupa yang keliru dianggap duplikat. 
- `python scripts/validate_import_2026.py`: lulus, seluruh 21 materi, 31 PNG, 165.840 permutasi model, lima pilihan berbeda, bobot 1–5 dan satu kunci. 
- `npm test`: 7 tes JavaScript lulus. `npm run build`: berhasil.
- PHPUnit / PHP dan MySQL tidak tersedia pada lingkungan pengerjaan, instalasi Windows belum diuji; jalankan pada backup database terlebih dahulu. Folder docs/preview adalah screenshot historis.
- Seeder v7 memakai marker baru; update mengarsipkan semua bank lama (termasuk soal kustom), memasukkan bank v7 sekali, mempertahankan snapshot dan akun. Pengacakan pilihan dibuat pada sesi baru.
- Kisi-kisi: KepmenPANRB 674/2026, https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf. Ini materi latihan yang mengacu tema pemerintah, bukan soal resmi BKN.

