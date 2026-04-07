# Native PHP API

Struktur ini memakai native PHP tanpa framework, dengan konsep:

- Route group utama: `/api`
- Setiap endpoint = 1 file handler
- URL tetap bersih tanpa `.php`
- Auth sudah tersambung ke MySQL lokal
- Mendukung URL dinamis seperti `/api/auth/profile/member/update/{member_code}`
- Mendukung fitur brand gym: detail, request join, approval, dan status `request` / `pending` / `joined`
- Mendukung QR access request yang aktif 1 menit, bisa dipoll statusnya, lalu otomatis menampilkan info "silakan masuk" setelah berhasil discan

Dokumentasi lengkap semua endpoint ada di `docs/API_DOCUMENTATION.md`.
Schema SQL utama ada di `database/schema.sql`, dan dump lokal `db.sql` juga sudah menyertakan tabel `member_gym_access_requests` untuk token QR yang expired otomatis.

## Struktur

```text
/
|-- .htaccess
|-- config/
|   `-- database.php
|-- database/
|   `-- schema.sql
|-- docs/
|   `-- API_DOCUMENTATION.md
|-- index.php
|-- support/
|   `-- database.php
 `-- routes/
     `-- api/
         |-- auth/
         |   |-- login.php
         |   |-- register.php
        |   `-- profile/
        |       `-- member/
        |           `-- update.php
         `-- gym/
             |-- brand/
             |   `-- detail.php
             `-- member/
                 |-- access-scan.php
                 |-- access-status.php
                 |-- approve.php
                 |-- join.php
                 `-- list/
                     |-- all.php
                     |-- joined.php
                    `-- not-joined.php
```


