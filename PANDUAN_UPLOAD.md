# Panduan Upload Aplikasi KTM

Panduan ini memakai folder utama `php-hosting/`. File `KTM-PHP-MySQL-LP3I.zip` berisi isi folder tersebut dan siap dipakai untuk upload hosting.

## 1. Menjalankan di XAMPP

1. Copy folder `php-hosting/` ke folder `htdocs`.
2. Rename foldernya jika perlu, contoh: `management-ktm`.
3. Jalankan Apache dan MySQL dari XAMPP Control Panel.
4. Buka `http://localhost/phpmyadmin`.
5. Buat database baru bernama `management_ktm_mahasiswa`.
6. Import file `php-hosting/database.sql` ke database tersebut.
7. Edit `php-hosting/config.php` setelah dicopy ke `htdocs`.

Contoh konfigurasi XAMPP Linux:

```php
'base_url' => '/management-ktm',
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'socket' => '/opt/lampp/var/mysql/mysql.sock',
    'name' => 'management_ktm_mahasiswa',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
],
```

Untuk XAMPP Windows, biasanya `socket` dikosongkan:

```php
'socket' => '',
```

8. Buka aplikasi di browser, contoh: `http://localhost/management-ktm`.
9. Login admin:
   - Email: `admin@politeknik.ac.id`
   - Password: `admin123`

## 2. Upload ke Hosting DomaiNesia

1. Login ke cPanel DomaiNesia.
2. Buka `MySQL Databases`, lalu buat database dan user database.
3. Tambahkan user ke database dengan privilege penuh.
4. Buka `phpMyAdmin`, pilih database, lalu import `php-hosting/database.sql`.
5. Buka `File Manager`.
6. Masuk ke folder `public_html`.
7. Upload file `KTM-PHP-MySQL-LP3I.zip`.
8. Extract zip di dalam `public_html`.
9. Pastikan file aplikasi seperti `index.php`, `config.php`, `database.sql`, dan folder `assets/` berada langsung di `public_html`, bukan di subfolder tambahan.
10. Edit `config.php` sesuai data database hosting.

Contoh konfigurasi hosting:

```php
'base_url' => '',
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'socket' => '',
    'name' => 'nama_database_cpanel',
    'user' => 'user_database_cpanel',
    'pass' => 'password_database',
    'charset' => 'utf8mb4',
],
```

Jika aplikasi dipasang di subfolder, contoh `https://domain.com/ktm`, isi:

```php
'base_url' => '/ktm',
```

11. Pastikan folder `uploads/` writable. Jika upload foto gagal, ubah permission folder `uploads`, `uploads/mahasiswa`, dan `uploads/ktm` ke `755` atau `775`.
12. Buka domain dan login admin:
    - Email: `admin@politeknik.ac.id`
    - Password: `admin123`

## 3. Setelah Upload

- Ubah password admin default.
- Cek menu `Desain KTM` untuk memastikan teks, warna, dan background KTM sudah sesuai.
- Tambah data jurusan dan angkatan bila perlu.
- Upload foto mahasiswa sebelum mengaktifkan status `Aktif`.
- Coba halaman publik dengan format `https://domain.com/index.php?nim=NIM_MAHASISWA`.
