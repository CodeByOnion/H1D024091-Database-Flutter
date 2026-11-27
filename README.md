# TokoKita REST API (Backend untuk Flutter)

Proyek ini adalah **backend REST API** untuk aplikasi mobile **TokoKita (Flutter)** yang dibangun menggunakan **CodeIgniter 4** dan **MySQL**. Backend ini menyediakan layanan autentikasi pengguna (registrasi & login dengan token) serta manajemen data produk (CRUD).

## Teknologi & Lingkungan

- **Framework:** CodeIgniter 4.7.6
- **Bahasa:** PHP 8.4.16
- **Database:** MySQL (`toko_api`, port `3306`)
- **Local Stack:** Laragon (Windows)
- **Client Target:** Aplikasi Mobile Flutter (Android Device / Emulator) & Postman

## Struktur File Utama

```text
app/
├── Config/
│   └── Routes.php                  # Definisi seluruh endpoint API
├── Controllers/
│   ├── RestfulController.php       # Base controller untuk format response JSON
│   ├── RegistrasiController.php    # Endpoint registrasi member
│   ├── LoginController.php         # Endpoint login & pembuatan token
│   └── ProdukController.php        # Endpoint CRUD produk
└── Models/
    ├── MRegistrasi.php             # Model tabel member (registrasi)
    ├── MMember.php                 # Model tabel member (pembacaan data)
    ├── MLogin.php                  # Model tabel member_token
    └── MProduk.php                 # Model tabel produk
```

## Database

Konfigurasi koneksi database diatur melalui file `.env` (database `toko_api` pada `127.0.0.1:3306`). Tabel yang digunakan:

- `member` (`id`, `nama`, `email`, `password`)
- `member_token` (`id`, `member_id`, `auth_key`)
- `produk` (`id`, `kode_produk`, `nama_produk`, `harga`)

Untuk mengecek koneksi database dari CLI:

```powershell
php spark db:table member
```

## Menjalankan Server Backend

Jalankan perintah berikut dari root folder proyek (`C:\laragon\www\toko-api`):

```powershell
php spark serve
```

Secara default server berjalan di `http://localhost:8080`.

### Menghubungkan ke Aplikasi Flutter

1. **Android Emulator:**
   Gunakan base URL `http://10.0.2.2:8080` pada konfigurasi HTTP client Flutter.

2. **HP Android Fisik (via USB & `adb reverse`):**
   - Jika port `8080` di PC dipakai aplikasi lain, jalankan server pada port kosong (misalnya `8082`):
     ```powershell
     php spark serve --host 127.0.0.1 --port 8082
     ```
   - Jalankan `adb reverse` agar `localhost:8080` di HP diteruskan ke server backend di PC:
     ```powershell
     adb reverse tcp:8080 tcp:8082
     ```
   - Gunakan base URL `http://localhost:8080` di aplikasi Flutter.

## Daftar Endpoint API

Semua request dengan body menggunakan header `Content-Type: application/json` (raw JSON).

| Fitur | Method | Endpoint | Keterangan |
| :--- | :--- | :--- | :--- |
| Registrasi | `POST` | `/registrasi` | Mendaftarkan member baru |
| Login | `POST` | `/login` | Verifikasi akun & menghasilkan token |
| List Produk | `GET` | `/produk` | Mengambil seluruh data produk |
| Detail Produk | `GET` | `/produk/{id}` | Mengambil detail produk berdasarkan ID |
| Tambah Produk | `POST` | `/produk` | Menambahkan produk baru |
| Ubah Produk | `PUT` | `/produk/{id}` | Memperbarui data produk |
| Hapus Produk | `DELETE` | `/produk/{id}` | Menghapus produk |

### Format Response Standar

Seluruh endpoint mengembalikan JSON dengan format seragam:

```json
{
  "code": 200,
  "status": true,
  "data": {}
}
```

### Contoh Request Body

- **Registrasi (`POST /registrasi`)**
  ```json
  {
    "nama": "Pengguna Uji",
    "email": "uji@example.com",
    "password": "rahasia123"
  }
  ```

- **Login (`POST /login`)**
  ```json
  {
    "email": "uji@example.com",
    "password": "rahasia123"
  }
  ```

- **Tambah / Ubah Produk (`POST /produk`, `PUT /produk/{id}`)**
  ```json
  {
    "kode_produk": "BRG001",
    "nama_produk": "Keyboard Mechanical",
    "harga": 350000
  }
  ```

## Catatan Keamanan

- Password pengguna disimpan menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Response API tidak pernah mengembalikan password atau hash password.
- Token login disimpan di tabel `member_token`, namun endpoint `/produk` saat ini belum dilindungi oleh filter/middleware autentikasi token.
