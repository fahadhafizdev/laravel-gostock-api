# Inventory API

REST API Laravel untuk aplikasi mobile manajemen inventaris sesuai PRD. Aplikasi ini hanya menyediakan backend; tidak ada frontend atau web view.

## Menjalankan proyek

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API tersedia di `http://127.0.0.1:8000/api/v1`.

Akun seed untuk pengembangan:

```text
email: headadmin@example.com
password: password123
```

Ganti kata sandi tersebut sebelum deployment. Endpoint login mengembalikan Sanctum Bearer token; kirimkan token tersebut pada request berikutnya:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

## Format respons

Setiap endpoint mengembalikan format berikut, termasuk error dan validasi:

```json
{
  "success": true,
  "code": 200,
  "message": "",
  "data": {}
}
```

Setiap endpoint daftar memakai pagination:

```json
{
  "success": true,
  "code": 200,
  "message": "",
  "data": {
    "items": [],
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 0,
      "last_page": 1,
      "has_more_pages": false
    }
  }
}
```

## Endpoint

| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| POST | `/auth/login` | Publik | Login dan membuat Bearer token. |
| POST | `/auth/logout` | User+ | Menghapus token yang sedang dipakai. |
| GET | `/auth/me` | User+ | Profil pengguna saat ini. |
| GET | `/dashboard` | User+ | Ringkasan stok dan aktivitas terbaru ber-pagination. |
| GET | `/products` | User+ | Daftar produk. Parameter: `search`, `category`, `stock_status`, `per_page`. |
| GET | `/products/{id}` | User+ | Detail produk. |
| GET | `/products/{id}/stock-movements` | User+ | Riwayat stok produk. Parameter: `type`, `per_page`. |
| POST | `/products/{id}/stock-movements` | User+ | Menambah, mengurangi, atau koreksi stok. |
| POST | `/products` | Admin+ | Membuat produk. |
| PATCH | `/products/{id}` | Admin+ | Mengubah detail produk tanpa mengubah stok. |
| DELETE | `/products/{id}` | Admin+ | Mengarsipkan produk (soft delete). |
| GET | `/users` | HeadAdmin | Daftar akun, ber-pagination. |
| POST | `/users` | HeadAdmin | Membuat akun. |
| PATCH | `/users/{id}` | HeadAdmin | Ubah role/status akun. |
| GET | `/audit-logs` | HeadAdmin | Audit log, ber-pagination. |

## Contoh request penting

### Login

```json
POST /api/v1/auth/login
{
  "email": "headadmin@example.com",
  "password": "password123",
  "device_name": "android-fahad"
}
```

### Tambah produk (Admin)

```json
POST /api/v1/products
{
  "sku": "SNK-001",
  "barcode": "899000000001",
  "name": "Popcorn Caramel",
  "category": "Snack",
  "unit": "pcs",
  "stock_initial": 20,
  "minimum_stock": 5,
  "description": "Popcorn ukuran reguler"
}
```

### Update stok (User+)

`version` wajib dikirim dari data produk terakhir untuk mencegah dua pengguna menimpa stok pada saat bersamaan.

```json
POST /api/v1/products/1/stock-movements
{
  "type": "stock_out",
  "quantity": 2,
  "reason": "Pemakaian operasional",
  "reference_number": "REF-001",
  "version": 1
}
```

Tipe yang tersedia: `stock_in`, `stock_out`, dan `correction`. Untuk `correction`, kirim `stock_after` sebagai nilai stok fisik terbaru, bukan `quantity`.

## Hak akses

- **User:** melihat produk, mencari produk, melihat riwayat stok, dan memperbarui stok.
- **Admin:** seluruh akses User ditambah kelola produk.
- **HeadAdmin:** seluruh akses Admin ditambah kelola akun dan melihat audit log.

## Verifikasi

```bash
php artisan test
vendor/bin/pint --test
```
