# Manual Book - Penginputan Project Vendor

Panduan lengkap cara login dan melakukan penginputan data pada module **ProjectVendor**.

---

## 0. Login untuk Vendor

### 0.1 Buka Halaman Login
- Akses URL aplikasi Document Approval di browser Anda.
- Halaman login akan menampilkan form **Sign In**.

### 0.2 Masukkan Kredensial Vendor
- **Username**: Masukkan username vendor yang telah terdaftar.
- **Password**: Masukkan password akun vendor Anda.

### 0.3 Proses Login
- Klik tombol **Login** untuk melanjutkan.
- Jika berhasil, sistem akan menampilkan modal notifikasi dan langsung mengarahkan ke halaman **Vendor Dashboard**.
- Jika gagal, akan muncul modal **Wrong Credentials** - periksa kembali username dan password Anda.

### 0.4 Verifikasi OTP (Login Pertama)
Untuk vendor yang baru terdaftar, sistem mengharuskan verifikasi OTP (One-Time Password) terlebih dahulu:

1. Setelah berhasil login dengan username/password, sistem akan menampilkan modal **OTP Verification Required**.
2. Periksa **email vendor** yang terdaftar untuk mendapatkan kode **OTP 6 digit**.
3. Klik tombol **Continue to OTP Verification** pada modal.
4. Anda akan diarahkan ke halaman **OTP Verification**.
5. Masukkan kode OTP 6 digit ke kolom input yang tersedia.
6. Klik tombol **Verify** untuk memverifikasi akun.
7. Setelah berhasil, akun akan aktif dan Anda akan diarahkan ke **Dashboard Vendor**.

> **Catatan**:
> - Kode OTP memiliki masa berlaku terbatas (biasanya 10 menit).
> - Jika tidak menerima email OTP, periksa folder **Spam/Junk**.

### 0.5 Status Login
- Token login disimpan di browser dengan waktu expiry tertentu.
- Sistem memiliki **auto-logout** otomatis jika token sudah expired, sehingga Anda harus login kembali.

---

## 1. Langkah-Langkah Penginputan

### 1.1 Akses Menu Project Vendor
- Masuk ke aplikasi dan navigasikan ke menu **Project Vendor** dari sidebar.

### 1.2 Mulai Transaksi Baru
- Klik tombol **Add** (ikon tambah) di pojok kanan atas halaman untuk membuka modal form penginputan.

### 1.3 Pilih PO Number
- Pada bagian **PO Number**, pilih nomor PO yang tersedia dari daftar dropdown. 
- Sistem akan secara otomatis mengambil data proyek terkait seperti:
  - *Transaction Name* (Nama Proyek)
  - *Vendor Name* (Nama Vendor)
  - *Transaction Value* (Nilai Transaksi)
  - *Currency* (Mata Uang)

### 1.4 Pilih Tipe BA (Berita Acara)
- Pilih jenis Berita Acara pada dropdown **BA Type**:
  - **BAPP**: Berita Acara Pekerjaan Pemeriksaan (untuk progress pekerjaan)
  - **BAST**: Berita Acara Serah Terima (untuk serah terima final)
- Jika memilih **BAST**, pilih opsi *Progress Completion Type* yang sesuai:
  - *Work Completed*: Pekerjaan selesai
  - *Maintenance Completed*: Pemeliharaan selesai

---

## 2. Penginputan BOQ (Bill of Quantity) - Khusus untuk BAPP

Jika Anda memilih **BA Type = BAPP**, Anda perlu menginput data BoQ (Bill of Quantity):

### 2.1 Klik Tombol BoQ
- Setelah memilih **PO Number** dan **BA Type = BAPP**, tombol **BoQ** akan aktif.
- Klik tombol **BoQ** untuk membuka modal daftar item BoQ.

### 2.2 Pilih Item BoQ
- Di dalam modal **List BoQ**, akan muncul tabel dengan kolom:
  - **Checkbox**: Untuk memilih item
  - **#**: Nomor urut item (A, B, A.1, A.2, dst.)
  - **Komponen Biaya**: Nama komponen atau grup pekerjaan
  - **Unit**: Satuan item (mis. m², unit, ls)
  - **Unit Price**: Harga satuan per unit
- **Centang checkbox** pada item yang ingin dimasukkan ke dalam BAPP.
- Anda dapat memilih **Select All** (checkbox header) untuk memilih semua item sekaligus.

### 2.3 Tambahkan Item ke Worksheet
- Setelah memilih item, klik tombol **Add BoQ (jumlah item)** di bagian bawah modal.
- Item yang dipilih akan ditambahkan ke tabel **Worksheet Projects** di form utama.

### 2.4 Isi Realisasi untuk Setiap Item
- Pada tabel **Worksheet Projects**, isi kolom **Realisation** untuk setiap item yang telah dipilih:
  - **Realisation**: Jumlah kuantitas yang telah direalisasikan (mis. 10.5 jika target 20)
- Sistem akan otomatis menghitung:
  - **Invoice**: `Realisation × Unit Price`
  - **Progress Value**: Total dari semua Invoice
  - **Work Progress Percent**: Persentase progress terhadap nilai transaksi

### 2.5 Pilih PO Number untuk Setiap Item (Jika Ada Multiple PO)
- Jika proyek memiliki lebih dari 1 PO, pilih **PO Number** yang sesuai untuk setiap item di kolom **PO No**.
- Pastikan total invoice tidak melebihi **Remaining Value** dari PO yang dipilih.

---

## 3. Pemeriksaan Nilai Detail (Opsional)
- Klik tautan `* Click for detailed information on the value of each PO` untuk melihat rincian:
  - **PO Number**: Nomor PO
  - **Value**: Nilai total PO
  - **Remaining Value**: Sisa nilai PO yang belum digunakan

---

## 4. Informasi PIC (Person in Charge)
Isi data PIC secara lengkap dan benar pada kolom yang wajib diisi (bertanda bintang merah `*`):
- **PIC Name**: Nama lengkap PIC
- **PIC Position**: Jabatan PIC
- **PIC Address**: Alamat lengkap PIC

---

## 5. Upload Dokumen Pendukung
Unggah file-file wajib atau pendukung sesuai kebutuhan:
- **Dokumen Scan**: Scan dokumen BA (PDF)
- **Approval S-Curved**: File kurva S (PDF)
- **Dokumentasi Progress**: Foto/dokumentasi pekerjaan (PDF)
- **Rincian Progress**: Detail rincian progress (PDF)
- **Dokumen Lainnya**: File pendukung tambahan (PDF, DOCX, XLSX, ZIP)
- **Dokumen Guarantee** (jika ada jaminan): Dokumen jaminan pelaksanaan (PDF, DOCX, XLSX)

---

## 6. Penyimpanan Data
- **Draft**: Klik tombol **Draft** jika data ingin disimpan sementara tanpa dikirim untuk approval.
- **Submit**: Klik tombol **Submit** jika data sudah lengkap dan siap dikirim ke reviewer/approval.

---

## 7. Catatan Penting

- Pastikan semua kolom wajib (bertanda `*`) telah diisi sebelum submit.
- Untuk **BAPP**, pastikan sudah memilih item BoQ dan mengisi realisasi.
- Untuk **BAST**, sistem akan menggunakan data dari BAPP sebelumnya.
- Jika ada error validasi (mis. nilai PO terlampaui), sistem akan menampilkan peringatan dan tombol submit akan di-disable.
