# Panduan Penggunaan Aplikasi Meeting Room

Panduan ini menjelaskan cara menggunakan aplikasi peminjaman ruang rapat berdasarkan peran **User**, **Admin**, dan **Super Admin**. Menu dan tindakan yang tersedia mengikuti hak akses akun yang sedang digunakan.

## Daftar isi

- [Mulai menggunakan aplikasi](#mulai-menggunakan-aplikasi)
- [Panduan User](#panduan-user)
- [Panduan Admin](#panduan-admin)
- [Panduan Super Admin](#panduan-super-admin)
- [Status peminjaman](#status-peminjaman)
- [Ketentuan waktu dan unggahan](#ketentuan-waktu-dan-unggahan)
- [Bantuan penggunaan](#bantuan-penggunaan)

## Mulai menggunakan aplikasi

1. Buka alamat aplikasi yang diberikan organisasi.
2. Masuk melalui halaman `/login` menggunakan **username** dan password. Akun dibuat atau diberikan oleh pengelola; tidak ada pendaftaran mandiri.
3. Jika akun baru atau password baru saja direset, ikuti instruksi untuk mengganti password sebelum melanjutkan.
4. Untuk mengganti nama, username, atau password kapan saja, buka **Pengaturan Profil** dari menu akun.
5. Setelah selesai, keluar melalui menu akun.

Password baru minimal 8 karakter dan tidak boleh mengandung spasi.

## Panduan User

### Melihat ketersediaan ruangan

1. Buka menu **Ruangan** (`/availability`).
2. Pilih satu atau beberapa ruangan untuk ditampilkan di kalender.
3. Gunakan tampilan kalender bulan, minggu, atau hari dan pindah tanggal untuk memeriksa jadwal.
4. Buka detail ruangan untuk melihat lokasi, kapasitas, dan fasilitas.

Jadwal yang berstatus **Menunggu** maupun **Disetujui** dianggap memesan waktu tersebut saat aplikasi memeriksa benturan.

### Mengajukan peminjaman

1. Pilih **Peminjaman** dari halaman ketersediaan atau menu aplikasi.
2. Pilih ruangan yang tersedia, tanggal, waktu mulai dan selesai.
3. Isi judul kegiatan dan jumlah peserta. Tambahkan permintaan khusus bila diperlukan.
4. Jika ruangan mendukung display, Anda dapat menambahkan banner rapat.
5. Periksa kembali data, lalu kirim pengajuan. Pengajuan User dimulai dengan status **Menunggu**.

Pilih waktu dalam kelipatan 15 menit. Waktu selesai harus setelah waktu mulai, tanggal pengajuan harus hari ini atau sesudahnya, dan waktu mulai harus belum lewat.

### Memantau dan mengelola pengajuan

1. Buka menu **Riwayat** (`/riwayat`).
2. Gunakan filter status untuk menemukan peminjaman tertentu.
3. Selama statusnya **Menunggu** atau **Disetujui**, Anda dapat mengubah detail atau membatalkan peminjaman sendiri.
4. Jika peminjaman sudah **Disetujui**, Anda dapat memilih **Akhiri** untuk menandainya selesai lebih awal.
5. Setelah status **Selesai**, buka hasil rapat untuk menambahkan dokumentasi dan notulen.

## Panduan Admin

Admin masuk ke `/admin` dan menggunakan menu **Dashboard**, **Peminjaman**, **Ruangan**, **Fasilitas**, dan **Pengguna**.

### Meninjau peminjaman

1. Buka **Peminjaman**. Gunakan pencarian atau filter status dan ruangan untuk menemukan pengajuan.
2. Buka detail untuk memeriksa peminjam, jadwal, jumlah peserta, permintaan khusus, dan banner (jika ada).
3. Untuk status **Menunggu Persetujuan**, pilih **Setujui** atau **Tolak**. Alasan penolakan wajib diisi.
4. Untuk status **Disetujui**, Anda dapat mengubah jadwal/detail, membatalkan, atau mengakhiri peminjaman.
5. Buka detail peminjaman yang **Selesai** untuk melihat atau mengelola hasil rapat.

### Membuat peminjaman atas nama seseorang

1. Dari halaman **Peminjaman**, pilih **Tambah Peminjaman**.
2. Pilih peminjam, status awal, ruangan, tanggal, waktu, judul kegiatan, dan jumlah peserta.
3. Tambahkan permintaan khusus atau banner bila diperlukan, kemudian simpan.

Admin dapat membuat peminjaman atas nama akun User, Admin, atau Super Admin. Formulir Admin juga dapat digunakan untuk tanggal lampau.

### Mengelola ruangan dan fasilitas

- Di **Ruangan**, tambahkan atau ubah nama, lokasi, kapasitas, dan fasilitas. Gunakan sakelar status untuk mengaktifkan atau menonaktifkan ruangan dari pemesanan.
- Di **Fasilitas**, tambahkan, ubah, lihat penggunaan, atau hapus fasilitas.
- Perubahan data ruangan dan fasilitas dapat memengaruhi pilihan yang terlihat oleh peminjam.

### Melihat akun dan mereset password

Admin dapat mencari, memfilter, dan melihat detail akun di **Pengguna**. Admin juga dapat mereset password akun selain Super Admin. Pembuatan, perubahan data/peran, dan penghapusan akun hanya tersedia bagi Super Admin.

Reset menggunakan password sementara yang dikonfigurasi untuk aplikasi. Setelah reset, sampaikan password tersebut secara aman kepada pemilik akun; pemilik wajib menggantinya saat masuk berikutnya.

### Mengekspor data

1. Pilih **Ekspor Data** pada halaman **Peminjaman**.
2. Atur pencarian atau filter dan pilih opsi ekspor yang tersedia.
3. Tinjau pilihan/pratinjau pada dialog, lalu mulai unduhan.

## Panduan Super Admin

Super Admin memiliki seluruh kemampuan Admin, ditambah akses khusus berikut:

### Mengelola akun dan peran

1. Buka **Pengguna** untuk menambah akun, mengubah nama/username/peran, atau menghapus akun.
2. Saat membuat akun, sistem menampilkan password awal yang dibuat otomatis. Simpan dan sampaikan password tersebut secara aman.
3. Super Admin juga dapat mereset password akun Super Admin.

Sistem mencegah Super Admin terakhir dihapus atau diturunkan perannya. Pastikan selalu ada akun Super Admin aktif.

### Menghapus peminjaman

Di menu **Peminjaman**, Super Admin memiliki tindakan **Hapus**. Penghapusan berbeda dengan pembatalan; periksa detail peminjaman dengan saksama sebelum mengonfirmasi.

### Audit dan pengaturan sistem

- **Audit** menampilkan riwayat aktivitas yang tercatat. Gunakan pencarian/filter peran dan buka detail untuk melihat informasi sebelum dan sesudah perubahan bila tersedia.
- **Pengaturan** digunakan untuk mengganti nama aplikasi dan batas waktu sesi. Simpan perubahan setelah mengedit nilai.
- Super Admin juga memiliki pintasan **Kalender Ruangan** dan **Display** untuk melihat jadwal atau membuka tampilan display ruangan.

## Status peminjaman

| Status | Arti | Tindakan/kelanjutan |
| --- | --- | --- |
| **Menunggu Persetujuan** (`PENDING`) | Pengajuan menanti keputusan | Admin dapat menyetujui atau menolak; peminjam dapat mengubah atau membatalkan pengajuannya |
| **Disetujui** (`APPROVED`) | Peminjaman sudah disetujui | Peminjam atau Admin dapat mengubah atau membatalkan; peminjaman dapat diakhiri |
| **Ditolak** (`REJECTED`) | Pengajuan ditolak | Status akhir |
| **Dibatalkan** (`CANCELLED`) | Peminjaman dibatalkan | Status akhir |
| **Selesai** (`FINISHED`) | Peminjaman berakhir | Dokumentasi dan notulen dapat dikelola |

Peminjaman yang disetujui dan sudah melewati waktu selesai dapat ditandai **Selesai** secara otomatis oleh sistem.

## Ketentuan waktu dan unggahan

| Data | Ketentuan |
| --- | --- |
| Waktu peminjaman | Kelipatan 15 menit; waktu selesai harus setelah waktu mulai |
| Banner | JPG, JPEG, atau PNG; maksimal 5 MB; tersedia bila ruangan memiliki display |
| Foto dokumentasi | JPG, JPEG, atau PNG; maksimal 5 MB per file dan 3 foto, atau tautan bila tersedia |
| Notulen | File PDF, DOC, atau DOCX maksimal 5 MB, atau tautan bila tersedia |

Hasil rapat hanya dapat dikelola setelah status peminjaman **Selesai**. File notulen yang baru menggantikan file notulen sebelumnya. Dokumentasi dan notulen juga dapat berupa tautan bila fitur tautan tersedia pada formulir.

## Bantuan penggunaan

- **Waktu tidak bisa dipilih:** pastikan ruangan dan tanggal sudah dipilih, lalu pilih waktu yang tidak berbenturan dengan peminjaman aktif.
- **Pengajuan ditolak:** periksa alasan penolakan pada detail peminjaman dan ajukan jadwal lain jika diperlukan.
- **Password tidak bisa digunakan:** hubungi Admin untuk meminta reset. Setelah reset, segera ganti password sementara.
- **File gagal diunggah:** periksa format dan ukuran file sesuai ketentuan di atas. Jika tetap gagal, hubungi pengelola aplikasi.

