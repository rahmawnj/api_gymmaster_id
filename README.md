# Native PHP API

Struktur ini memakai native PHP tanpa framework, dengan konsep:

- Route group utama: `/api`
- Setiap endpoint = 1 file handler
- URL tetap bersih tanpa `.php`
- Auth sudah tersambung ke MySQL lokal
- Mendukung URL dinamis seperti `/api/auth/profile/member/update/{member_code}`
- Mendukung fitur brand gym: join, list joined, list not-joined, dan list all

Dokumentasi lengkap semua endpoint ada di `docs/API_DOCUMENTATION.md`.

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
            `-- member/
                |-- join.php
                `-- list/
                    |-- all.php
                    |-- joined.php
                    `-- not-joined.php
```
