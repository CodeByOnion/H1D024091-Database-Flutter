# AGENT.md — Implementasi REST API TokoKita (CodeIgniter 4)

## 1. Tujuan

Gunakan instruksi ini untuk mengerjakan bagian backend REST API pada praktikum TokoKita menggunakan CodeIgniter 4. Jangan membuat ulang proyek. Kerjakan pada proyek yang sudah ada.

Backend yang harus tersedia:
1. Registrasi pengguna.
2. Login dan pembuatan token.
3. CRUD produk (Create, Read, Update, Delete).
4. Pengujian endpoint menggunakan Postman.

Ikuti struktur, nama tabel, nama field, dan format response pada modul praktikum. Lakukan penyesuaian teknis yang diperlukan agar kompatibel dengan CodeIgniter 4.7.6 dan PHP 8.4.16.

## 2. Lingkungan proyek

- OS: Windows
- Project path: `C:\laragon\www\toko-api`
- Framework: CodeIgniter 4.7.6
- PHP: 8.4.16
- Local stack: Laragon 6
- Web server Laragon: Nginx (tidak perlu mengganti ke Apache)
- Database server: MySQL, port `3306`
- Database: `toko_api`
- DB client: HeidiSQL
- API client: Postman
- Development server: `php spark serve`

Base URL development:
`http://localhost:8080`

Jalankan server dari root project:
```powershell
cd C:\laragon\www\toko-api
php spark serve
```

## 3. Kondisi awal yang sudah selesai

Jangan mengulang atau menghapus pekerjaan berikut:
- Folder CodeIgniter sudah diekstrak dan dinamai `toko-api`.
- Proyek berjalan menggunakan `php spark serve`.
- Database `toko_api` sudah dibuat di MySQL Laragon.
- Tabel `member`, `member_token`, dan `produk` sudah dibuat.
- Tabel `member` telah berisi satu akun Administrator.
- Tabel `member_token` telah memiliki satu record token.
- Tabel `produk` masih kosong.
- Koneksi database sudah berhasil diuji dengan `php spark db:table member`.
- Database settings telah diatur melalui `.env`.

**PENTING:** Jangan mengosongkan database, jangan menjalankan `DROP TABLE`, jangan menghapus data Administrator/token yang sudah ada, dan jangan membuat ulang tabel. Jangan mengubah kredensial database tanpa alasan dan tanpa meminta persetujuan.

## 4. Aturan kerja untuk AI Agent

Sebelum mengubah file:
1. Periksa struktur proyek dan versi CodeIgniter.
2. Periksa file yang sudah ada agar tidak membuat duplikat.
3. Baca `app/Config/Routes.php`, `app/Config/Database.php`, `.env`, dan controller/model terkait.
4. Pertahankan konfigurasi database yang sudah berhasil.
5. Jangan menimpa file yang sudah berisi konfigurasi penting.
6. Buat hanya file yang diperlukan dalam instruksi ini.

Saat mengerjakan:
- Gunakan namespace `App\Controllers` untuk controller dan `App\Models` untuk model.
- Gunakan nama file dan nama class yang sama persis (perhatikan huruf besar-kecil).
- Gunakan JSON sebagai format request dan response API.
- Untuk menerima raw JSON dari Postman pada CodeIgniter 4.7.6, gunakan `$this->request->getJSON(true)` agar body JSON terbaca sebagai associative array.
- Gunakan `password_hash()` saat menyimpan password dan `password_verify()` saat login.
- Jangan mengembalikan password atau hash password pada response API.
- Gunakan parameter binding/query builder melalui Model, jangan merangkai SQL dari input pengguna.
- Tangani input kosong dan record yang tidak ditemukan dengan response yang sesuai.
- Jangan menambahkan framework/library baru jika tidak dibutuhkan.
- Jangan membuat frontend Flutter pada tugas backend ini.
- Jangan mengubah struktur tabel yang sudah dibuat tanpa persetujuan.

Setelah mengerjakan:
1. Periksa syntax setiap file PHP.
2. Jalankan `php spark routes`.
3. Jalankan pengujian koneksi bila diperlukan: `php spark db:table member`.
4. Laporkan file yang dibuat/diubah dan hasil pemeriksaan.
5. Jangan menyatakan endpoint berhasil sebelum benar-benar diuji.

## 5. Struktur file target

Buat/isi file berikut:

```text
app/
├── Controllers/
│   ├── RestfulController.php
│   ├── RegistrasiController.php
│   ├── LoginController.php
│   └── ProdukController.php
├── Models/
│   ├── MRegistrasi.php
│   ├── MMember.php
│   ├── MLogin.php
│   └── MProduk.php
└── Config/
    └── Routes.php
```

Jangan membuat `BaseController.php` baru jika file tersebut sudah tersedia.

---

# BAGIAN A — Controller dasar response JSON

## 6. Buat `app/Controllers/RestfulController.php`

Isi file:

```php
<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class RestfulController extends ResourceController
{
    protected $format = 'json';

    protected function responseHasil($code, $status, $data)
    {
        return $this->respond([
            'code'   => $code,
            'status' => $status,
            'data'   => $data,
        ], $code);
    }
}
```

Fungsi:
- Menjadi parent controller untuk controller API.
- Menyeragamkan format response JSON menjadi `code`, `status`, dan `data`.
- `$this->respond()` mengirim response HTTP.

Contoh response:
```json
{
  "code": 200,
  "status": true,
  "data": "Registrasi Berhasil"
}
```

# BAGIAN B — Registrasi

## 7. Buat `app/Models/MRegistrasi.php`

Isi file:

```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class MRegistrasi extends Model
{
    protected $table = 'member';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nama', 'email', 'password'];
    protected $returnType = 'array';
}
```

Fungsi:
- Terhubung ke tabel `member`.
- Mengizinkan field `nama`, `email`, dan `password` untuk operasi insert/update.
- Mengembalikan record sebagai array.

## 8. Buat `app/Controllers/RegistrasiController.php`

Isi file:

```php
<?php

namespace App\Controllers;

use App\Models\MRegistrasi;

class RegistrasiController extends RestfulController
{
    public function registrasi()
    {
        $input = $this->request->getJSON(true) ?? [];

        $nama = trim($input['nama'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if ($nama === '' || $email === '' || $password === '') {
            return $this->responseHasil(400, false, 'Nama, email, dan password wajib diisi');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseHasil(400, false, 'Format email tidak valid');
        }

        if (strlen($password) < 6) {
            return $this->responseHasil(400, false, 'Password minimal 6 karakter');
        }

        $model = new MRegistrasi();

        if ($model->where('email', $email)->first()) {
            return $this->responseHasil(409, false, 'Email sudah terdaftar');
        }

        $model->insert([
            'nama'     => $nama,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return $this->responseHasil(201, true, 'Registrasi Berhasil');
    }
}
```

Catatan:
- Modul menggunakan `getVar()` pada contoh controller. Implementasi di atas menggunakan `getJSON(true)` karena request Postman pada modul dikirim sebagai raw JSON.
- Password harus disimpan dalam bentuk hash.
- Email diperiksa agar tidak duplikat.
- Jangan mengirim password/hash ke client.

# BAGIAN C — Login dan token

## 9. Buat `app/Models/MMember.php`

Isi file:

```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class MMember extends Model
{
    protected $table = 'member';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
}
```

## 10. Buat `app/Models/MLogin.php`

Isi file:

```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class MLogin extends Model
{
    protected $table = 'member_token';
    protected $primaryKey = 'id';
    protected $allowedFields = ['member_id', 'auth_key'];
    protected $returnType = 'array';
}
```

## 11. Buat `app/Controllers/LoginController.php`

Isi file:

```php
<?php

namespace App\Controllers;

use App\Models\MLogin;
use App\Models\MMember;

class LoginController extends RestfulController
{
    public function login()
    {
        $input = $this->request->getJSON(true) ?? [];

        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if ($email === '' || $password === '') {
            return $this->responseHasil(400, false, 'Email dan password wajib diisi');
        }

        $memberModel = new MMember();
        $member = $memberModel->where('email', $email)->first();

        if (!$member) {
            return $this->responseHasil(401, false, 'Email tidak ditemukan');
        }

        if (!password_verify($password, $member['password'])) {
            return $this->responseHasil(401, false, 'Password tidak valid');
        }

        // Buat token acak yang aman.
        $authKey = bin2hex(random_bytes(50));

        $loginModel = new MLogin();
        $loginModel->insert([
            'member_id' => $member['id'],
            'auth_key'  => $authKey,
        ]);

        $data = [
            'token' => $authKey,
            'user'  => [
                'id'    => $member['id'],
                'email' => $member['email'],
            ],
        ];

        return $this->responseHasil(200, true, $data);
    }
}
```

Fungsi:
- Mencari pengguna berdasarkan email.
- Memverifikasi password dengan `password_verify()`.
- Membuat token acak dan menyimpannya di `member_token`.
- Mengembalikan token beserta ID dan email pengguna.

Catatan keamanan:
- Modul praktikum memperkenalkan token login. Pada tahap ini token dibuat dan disimpan, tetapi jangan mengklaim endpoint produk sudah terlindungi autentikasi kecuali filter autentikasi benar-benar diimplementasikan dan diuji.
- Jangan menampilkan password atau hash password.

# BAGIAN D — CRUD Produk

## 12. Buat `app/Models/MProduk.php`

Isi file:

```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class MProduk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'kode_produk',
        'nama_produk',
        'harga',
    ];
    protected $returnType = 'array';
}
```

## 13. Buat `app/Controllers/ProdukController.php`

Isi file:

```php
<?php

namespace App\Controllers;

use App\Models\MProduk;

class ProdukController extends RestfulController
{
    public function create()
    {
        $input = $this->request->getJSON(true) ?? [];

        $data = [
            'kode_produk' => trim($input['kode_produk'] ?? ''),
            'nama_produk' => trim($input['nama_produk'] ?? ''),
            'harga'       => $input['harga'] ?? null,
        ];

        if (
            $data['kode_produk'] === '' ||
            $data['nama_produk'] === '' ||
            !is_numeric($data['harga']) ||
            (int) $data['harga'] < 0
        ) {
            return $this->responseHasil(400, false, 'Kode, nama, dan harga produk harus diisi dengan benar');
        }

        $data['harga'] = (int) $data['harga'];

        $model = new MProduk();
        $model->insert($data);

        $produk = $model->find($model->getInsertID());

        return $this->responseHasil(201, true, $produk);
    }

    public function list()
    {
        $model = new MProduk();
        $produk = $model->findAll();

        return $this->responseHasil(200, true, $produk);
    }

    public function detail($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        return $this->responseHasil(200, true, $produk);
    }

    public function ubah($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        $input = $this->request->getJSON(true) ?? [];

        $data = [
            'kode_produk' => trim($input['kode_produk'] ?? ''),
            'nama_produk' => trim($input['nama_produk'] ?? ''),
            'harga'       => $input['harga'] ?? null,
        ];

        if (
            $data['kode_produk'] === '' ||
            $data['nama_produk'] === '' ||
            !is_numeric($data['harga']) ||
            (int) $data['harga'] < 0
        ) {
            return $this->responseHasil(400, false, 'Kode, nama, dan harga produk harus diisi dengan benar');
        }

        $data['harga'] = (int) $data['harga'];
        $model->update($id, $data);

        return $this->responseHasil(200, true, $model->find($id));
    }

    public function hapus($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        $model->delete($id);

        return $this->responseHasil(200, true, true);
    }
}
```

Fungsi:
- `create()` menambahkan produk.
- `list()` menampilkan semua produk.
- `detail($id)` menampilkan satu produk.
- `ubah($id)` mengubah produk.
- `hapus($id)` menghapus produk.

# BAGIAN E — Routes

## 14. Ubah `app/Config/Routes.php`

Jangan mengganti seluruh isi file Routes.php. Pertahankan route bawaan yang sudah ada dan tambahkan route berikut di bagian definisi route.

Pastikan route tidak didaftarkan dua kali.

```php
$routes->post('registrasi', 'RegistrasiController::registrasi');
$routes->post('login', 'LoginController::login');

$routes->group('produk', static function ($routes) {
    $routes->post('/', 'ProdukController::create');
    $routes->get('/', 'ProdukController::list');
    $routes->get('(:segment)', 'ProdukController::detail/$1');
    $routes->put('(:segment)', 'ProdukController::ubah/$1');
    $routes->delete('(:segment)', 'ProdukController::hapus/$1');
});
```

Periksa route dengan:
```powershell
php spark routes
```

Catatan perbedaan dokumentasi modul:
- API spec halaman 11–12 menuliskan update sebagai `POST /produk/{id}/update`.
- Contoh implementasi Routes.php halaman 25 menggunakan `PUT /produk/{id}`.
- Untuk konsistensi dengan contoh implementasi controller/routes dan REST convention, gunakan `PUT /produk/{id}` pada proyek ini. Dokumentasikan perbedaan ini jika membuat laporan praktikum.

Jika route `produk` dengan trailing slash tidak cocok di konfigurasi tertentu, periksa hasil `php spark routes` dan uji URL tanpa trailing slash terlebih dahulu. Jangan menambahkan duplikasi route tanpa memeriksa daftar route.

# BAGIAN F — Pengujian Postman

## 15. Jalankan server

```powershell
cd C:\laragon\www\toko-api
php spark serve
```

Base URL:
`http://localhost:8080`

Di Postman, pilih tab **Body → raw → JSON** untuk request yang memiliki body. Gunakan header:
`Content-Type: application/json`

### A. Registrasi

- Method: `POST`
- URL: `http://localhost:8080/registrasi`
- Body:

```json
{
  "nama": "Pengguna Uji",
  "email": "uji@example.com",
  "password": "rahasia123"
}
```

Ekspektasi:
- HTTP status `201`.
- JSON `code` bernilai `201`.
- `status` bernilai `true`.
- `data` berisi pesan registrasi berhasil.
- Record baru muncul di tabel `member`.
- Kolom password berisi hash, bukan password asli.

Gunakan email baru setiap kali menguji registrasi karena email harus unik.

### B. Login

- Method: `POST`
- URL: `http://localhost:8080/login`
- Body:

```json
{
  "email": "uji@example.com",
  "password": "rahasia123"
}
```

Ekspektasi:
- HTTP status `200`.
- `status` bernilai `true`.
- `data.token` berisi token.
- `data.user.id` dan `data.user.email` berisi identitas pengguna.
- Record token baru muncul pada tabel `member_token`.

### C. List produk

- Method: `GET`
- URL: `http://localhost:8080/produk`

Ekspektasi: response sukses dan `data` berupa array produk. Awalnya array boleh kosong.

### D. Create produk

- Method: `POST`
- URL: `http://localhost:8080/produk`
- Body:

```json
{
  "kode_produk": "BRG001",
  "nama_produk": "Keyboard Mechanical",
  "harga": 350000
}
```

Ekspektasi: response sukses dan `data` berisi record produk baru, termasuk ID.

### E. Detail produk

- Method: `GET`
- URL: `http://localhost:8080/produk/1`

Ganti `1` dengan ID yang benar-benar dikembalikan dari request create.

### F. Update produk

- Method: `PUT`
- URL: `http://localhost:8080/produk/1`
- Body:

```json
{
  "kode_produk": "BRG001",
  "nama_produk": "Keyboard Mechanical RGB",
  "harga": 425000
}
```

Ekspektasi: response sukses dan data produk menampilkan perubahan.

### G. Delete produk

- Method: `DELETE`
- URL: `http://localhost:8080/produk/1`

Ganti `1` dengan ID produk yang akan dihapus. Pastikan produk sudah tidak ada saat melakukan GET detail/list.

## 16. Checklist akhir backend

- [ ] `RestfulController.php` dibuat.
- [ ] `MRegistrasi.php` dibuat.
- [ ] `RegistrasiController.php` dibuat.
- [ ] `MMember.php` dibuat.
- [ ] `MLogin.php` dibuat.
- [ ] `LoginController.php` dibuat.
- [ ] `MProduk.php` dibuat.
- [ ] `ProdukController.php` dibuat.
- [ ] Route registrasi, login, dan produk ditambahkan tanpa duplikasi.
- [ ] `php spark routes` menampilkan route yang diharapkan.
- [ ] Registrasi berhasil diuji di Postman.
- [ ] Login berhasil diuji di Postman.
- [ ] List produk berhasil diuji.
- [ ] Create produk berhasil diuji.
- [ ] Detail produk berhasil diuji.
- [ ] Update produk berhasil diuji.
- [ ] Delete produk berhasil diuji.

## 17. Batasan dan hal yang jangan dilakukan

- Jangan mengubah database `.env` yang sudah berhasil.
- Jangan menghapus database/tabel/data yang telah ada.
- Jangan mengubah nama tabel atau kolom.
- Jangan membuat migration yang membuat ulang tabel yang sudah dibuat manual.
- Jangan mengganti Nginx dengan Apache.
- Jangan mengubah folder proyek.
- Jangan membuat aplikasi Flutter pada tahap backend ini.
- Jangan mengklaim autentikasi token sudah melindungi route produk; implementasi filter autentikasi belum termasuk tahap ini.
- Jika menemukan error, baca pesan error dan perbaiki penyebabnya. Jangan menghapus file atau konfigurasi secara membabi buta.
- Jika perlu perubahan database atau perubahan scope, jelaskan dahulu dan minta persetujuan.

## 18. Laporan yang harus diberikan setelah tugas selesai

Berikan ringkasan:
1. File yang dibuat.
2. File yang diubah.
3. Route yang terdaftar.
4. Perintah pemeriksaan yang dijalankan.
5. Endpoint yang sudah diuji dan hasilnya.
6. Error yang masih tersisa (jika ada).
7. Langkah berikutnya.

Jangan menyatakan semua pengujian berhasil jika belum benar-benar dijalankan.
