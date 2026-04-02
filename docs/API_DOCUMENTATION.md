# Dokumentasi API Lengkap

Dokumen ini menjelaskan semua route API yang aktif di project `api_gymmaster_id`, terutama endpoint gym brand detail dan workflow request join member.

## Base URL

- Virtual host Laragon: `http://api_gymmaster_id.test`
- Base API group: `/api`

Contoh full URL:

- `http://api_gymmaster_id.test/api/auth/login`

## Format Response Umum

Semua endpoint mengembalikan JSON.

Contoh format sukses:

```json
{
  "success": true,
  "message": "Pesan sukses",
  "data": {}
}
```

Contoh format gagal:

```json
{
  "success": false,
  "message": "Pesan error"
}
```

## Response Error Umum Router

### 400 Bad Request

Terjadi saat body JSON tidak valid atau parameter route tidak valid.

```json
{
  "success": false,
  "message": "Request body harus berupa JSON object yang valid."
}
```

atau

```json
{
  "success": false,
  "message": "Format route tidak valid."
}
```

### 404 Not Found

Terjadi saat prefix route salah atau endpoint tidak ada.

```json
{
  "success": false,
  "message": "Route tidak ditemukan. Gunakan prefix /api."
}
```

atau

```json
{
  "success": false,
  "message": "Endpoint tidak ditemukan.",
  "endpoint": "/api/route/yang/salah"
}
```

### 405 Method Not Allowed

Terjadi saat method request tidak sesuai.

```json
{
  "success": false,
  "message": "Method tidak diizinkan.",
  "allowed_methods": ["POST"]
}
```

## Daftar Route Aktif

- `POST /api/auth/login`
- `POST /api/auth/register`
- `POST /api/auth/profile/member/update/{member_code}`
- `GET /api/gym/brand/detail/{gym_code}`
- `POST /api/gym/member/join/{member_code}/{gym_code}`
- `POST /api/gym/member/approve/{member_code}/{gym_code}`
- `GET /api/gym/member/access/{member_code}/{gym_code}`
- `GET /api/gym/member/history/{member_code}/{gym_code}`
- `GET /api/gym/member/list/joined/{member_code}`
- `GET /api/gym/member/list/not-joined/{member_code}`
- `GET /api/gym/member/list/all`

---

## 1. Login

- Method: `POST`
- URL: `/api/auth/login`
- Content-Type: `application/json`

### Request Body

```json
{
  "email": "aizen@dummy.com",
  "password": "password"
}
```

### Success Response `200`

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "generated_token",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "Aizen",
      "email": "aizen@dummy.com",
      "phone": "0884748384",
      "province_id": 12,
      "city_id": 167,
      "district_id": 2551,
      "sub_district_id": 29361,
      "post_code": "46462",
      "address": "Bandung"
    }
  }
}
```

### Failed Response `422`

```json
{
  "success": false,
  "message": "Email dan password wajib diisi.",
  "errors": {
    "email": ["Email wajib diisi."],
    "password": []
  }
}
```

### Failed Response `401`

```json
{
  "success": false,
  "message": "Email atau password salah."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/auth/login' \
  --header 'Content-Type: application/json' \
  --data-raw '{
    "email": "aizen@dummy.com",
    "password": "password"
  }'
```

---

## 2. Register

- Method: `POST`
- URL: `/api/auth/register`
- Content-Type: `application/json` atau `form-data`

### Request Body

```json
{
  "name": "Member Hidayat",
  "email": "memberhidayat@gmail.com",
  "password": "password",
  "phone": "0884748384",
  "province_id": 12,
  "city_id": 167,
  "district_id": 2551,
  "sub_district_id": 29361,
  "post_code": "46462",
  "address": "Bandung"
}
```

### Success Response `201`

```json
{
  "success": true,
  "message": "Register berhasil.",
  "data": {
    "token": "generated_token",
    "token_type": "Bearer",
    "user": {
      "id": 2,
      "member_code": "AB12-CD34-EF56-GH78",
      "name": "Member Hidayat",
      "email": "memberhidayat@gmail.com",
      "phone": "0884748384",
      "province_id": 12,
      "city_id": 167,
      "district_id": 2551,
      "sub_district_id": 29361,
      "post_code": "46462",
      "address": "Bandung"
    }
  }
}
```

### Failed Response `422`

```json
{
  "success": false,
  "message": "Validasi register gagal.",
  "errors": {
    "email": ["Email sudah terdaftar."],
    "password": ["Password minimal 6 karakter."]
  }
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/auth/register' \
  --header 'Content-Type: application/json' \
  --data-raw '{
    "name": "Member Hidayat",
    "email": "memberhidayat@gmail.com",
    "password": "password",
    "phone": "0884748384",
    "province_id": 12,
    "city_id": 167,
    "district_id": 2551,
    "sub_district_id": 29361,
    "post_code": "46462",
    "address": "Bandung"
  }'
```

---

## 3. Update Profile Member

- Method: `POST`
- URL: `/api/auth/profile/member/update/{member_code}`
- Content-Type: `form-data` atau `application/json`
- Contoh `member_code`: `ED2S-QKGX-GK07-M162`

### Form Data

- `name`
- `phone`
- `address`
- `province_id`
- `city_id`
- `district_id`
- `sub_district_id`
- `post_code`

### Success Response `200`

```json
{
  "success": true,
  "message": "Profile berhasil diupdate.",
  "data": {
    "user": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com",
      "phone": "0812208122",
      "province_id": 7,
      "city_id": 119,
      "district_id": 1515,
      "sub_district_id": 21012,
      "post_code": "808",
      "address": "jl member010"
    }
  }
}
```

### Failed Response `422`

```json
{
  "success": false,
  "message": "Validasi update profile gagal.",
  "errors": {
    "name": ["Nama wajib diisi."],
    "phone": ["Nomor telepon wajib diisi."]
  }
}
```

### Failed Response `404`

```json
{
  "success": false,
  "message": "Member tidak ditemukan."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/auth/profile/member/update/ED2S-QKGX-GK07-M162' \
  --form 'name="MEMBER 010"' \
  --form 'phone="0812208122"' \
  --form 'address="jl member010"' \
  --form 'province_id="7"' \
  --form 'city_id="119"' \
  --form 'district_id="1515"' \
  --form 'sub_district_id="21012"' \
  --form 'post_code="808"'
```

---

## 4. Detail Brand Gym

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/brand/detail.php`.

- Method: `GET`
- URL: `/api/gym/brand/detail/{gym_code}`
- Contoh `gym_code`: `GM-SBY-01`

### Success Response `200`

```json
{
  "success": true,
  "message": "Detail brand gym berhasil diambil.",
  "data": {
    "gym": {
      "id": 3,
      "gym_code": "GM-SBY-01",
      "name": "GymMaster Tunjungan",
      "city": "Surabaya",
      "address": "Jl. Tunjungan No. 15, Surabaya",
      "description": "Cabang GymMaster untuk area Surabaya."
    }
  }
}
```

### Failed Response `400`

```json
{
  "success": false,
  "message": "Gym code wajib ada di URL."
}
```

### Failed Response `404`

```json
{
  "success": false,
  "message": "Brand gym tidak ditemukan."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/brand/detail/GM-SBY-01'
```

---

## 5. Request Join Brand Gym

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/join.php`.

- Method: `POST`
- URL: `/api/gym/member/join/{member_code}/{gym_code}`
- Tidak butuh body request
- Contoh `member_code`: `ED2S-QKGX-GK07-M162`
- Contoh `gym_code`: `GM-SBY-01`

### Success Response `201`

```json
{
  "success": true,
  "message": "Request join brand gym berhasil dikirim.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 3,
      "gym_code": "GM-SBY-01",
      "name": "GymMaster Tunjungan",
      "city": "Surabaya",
      "address": "Jl. Tunjungan No. 15, Surabaya",
      "description": "Cabang GymMaster untuk area Surabaya.",
      "is_joined": false,
      "can_request_join": false,
      "status": "pending",
      "requested_at": "2026-04-01 14:20:00",
      "approved_at": null,
      "joined_at": null
    }
  }
}
```

### Success Response Jika Masih Pending `200`

```json
{
  "success": true,
  "message": "Request join brand gym sedang menunggu persetujuan.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 3,
      "gym_code": "GM-SBY-01",
      "name": "GymMaster Tunjungan",
      "city": "Surabaya",
      "address": "Jl. Tunjungan No. 15, Surabaya",
      "description": "Cabang GymMaster untuk area Surabaya.",
      "is_joined": false,
      "can_request_join": false,
      "status": "pending",
      "requested_at": "2026-04-01 14:20:00",
      "approved_at": null,
      "joined_at": null
    }
  }
}
```

### Success Response Jika Sudah Join `200`

```json
{
  "success": true,
  "message": "Member sudah join ke brand gym ini.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 3,
      "gym_code": "GM-SBY-01",
      "name": "GymMaster Tunjungan",
      "city": "Surabaya",
      "address": "Jl. Tunjungan No. 15, Surabaya",
      "description": "Cabang GymMaster untuk area Surabaya.",
      "is_joined": true,
      "can_request_join": false,
      "status": "joined",
      "requested_at": "2026-04-01 14:20:00",
      "approved_at": "2026-04-01 14:25:00",
      "joined_at": "2026-04-01 14:25:00"
    }
  }
}
```

### Failed Response `400`

```json
{
  "success": false,
  "message": "Member code dan gym code wajib ada di URL."
}
```

### Failed Response `404` Member

```json
{
  "success": false,
  "message": "Member tidak ditemukan."
}
```

### Failed Response `404` Brand Gym

```json
{
  "success": false,
  "message": "Brand gym tidak ditemukan."
}
```

### cURL

```bash
curl --location --request POST 'http://api_gymmaster_id.test/api/gym/member/join/ED2S-QKGX-GK07-M162/GM-SBY-01'
```

---

## 6. Approve Request Join Brand Gym

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/approve.php`.

- Method: `POST`
- URL: `/api/gym/member/approve/{member_code}/{gym_code}`
- Tidak butuh body request

### Success Response `200`

```json
{
  "success": true,
  "message": "Request join brand gym berhasil disetujui.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 3,
      "gym_code": "GM-SBY-01",
      "name": "GymMaster Tunjungan",
      "city": "Surabaya",
      "address": "Jl. Tunjungan No. 15, Surabaya",
      "description": "Cabang GymMaster untuk area Surabaya.",
      "is_joined": true,
      "can_request_join": false,
      "status": "joined",
      "requested_at": "2026-04-01 14:20:00",
      "approved_at": "2026-04-01 14:25:00",
      "joined_at": "2026-04-01 14:25:00"
    }
  }
}
```

### Failed Response `404` Jika Belum Pernah Request

```json
{
  "success": false,
  "message": "Request join brand gym belum dibuat."
}
```

### cURL

```bash
curl --location --request POST 'http://api_gymmaster_id.test/api/gym/member/approve/ED2S-QKGX-GK07-M162/GM-SBY-01'
```

---

## 6A. Scan QR Member Untuk Catat Akses

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/access.php`.

- Method: `GET`
- URL: `/api/gym/member/access/{member_code}/{gym_code}`
- Endpoint ini cocok dijadikan isi QR pada halaman detail brand di aplikasi member.

### Success Response `201`

```json
{
  "success": true,
  "message": "Akses member berhasil dicatat.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 1,
      "gym_code": "GM-BDG-01",
      "name": "GymMaster Braga",
      "city": "Bandung",
      "address": "Jl. Braga No. 10, Bandung",
      "description": "Cabang pusat GymMaster area Bandung.",
      "is_joined": true,
      "can_request_join": false,
      "status": "joined",
      "requested_at": "2026-04-01 09:00:00",
      "approved_at": "2026-04-01 09:05:00",
      "joined_at": "2026-04-01 09:05:00"
    },
    "access_log": {
      "id": 101,
      "access_method": "qr",
      "accessed_at": "2026-04-02 00:20:00"
    }
  }
}
```

### Failed Response `403`

```json
{
  "success": false,
  "message": "Akses ditolak. Membership member di brand gym ini belum aktif."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/member/access/ED2S-QKGX-GK07-M162/GM-BDG-01'
```

---

## 6B. History Akses Member Per Brand

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/history.php`.

- Method: `GET`
- URL: `/api/gym/member/history/{member_code}/{gym_code}`
- Query opsional: `?limit=20`

### Success Response `200`

```json
{
  "success": true,
  "message": "History akses member berhasil diambil.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "gym": {
      "id": 1,
      "gym_code": "GM-BDG-01",
      "name": "GymMaster Braga",
      "city": "Bandung",
      "address": "Jl. Braga No. 10, Bandung",
      "description": "Cabang pusat GymMaster area Bandung.",
      "is_joined": true,
      "can_request_join": false,
      "status": "joined",
      "requested_at": "2026-04-01 09:00:00",
      "approved_at": "2026-04-01 09:05:00",
      "joined_at": "2026-04-01 09:05:00"
    },
    "summary": {
      "total": 2,
      "limit": 20
    },
    "history": [
      {
        "id": 101,
        "access_method": "qr",
        "accessed_at": "2026-04-02 00:20:00"
      },
      {
        "id": 100,
        "access_method": "qr",
        "accessed_at": "2026-04-01 18:15:00"
      }
    ]
  }
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/member/history/ED2S-QKGX-GK07-M162/GM-BDG-01?limit=20'
```

---
## 7. List Gym Yang Sudah Join

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/list/joined.php`.

- Method: `GET`
- URL: `/api/gym/member/list/joined/{member_code}`

### Success Response `200`

```json
{
  "success": true,
  "message": "List gym yang sudah join berhasil diambil.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "total": 2,
    "gyms": [
      {
        "id": 1,
        "gym_code": "GM-BDG-01",
        "name": "GymMaster Braga",
        "city": "Bandung",
        "address": "Jl. Braga No. 10, Bandung",
        "description": "Cabang pusat GymMaster area Bandung.",
        "is_joined": true,
        "can_request_join": false,
        "status": "joined",
        "requested_at": "2026-04-01 09:00:00",
        "approved_at": "2026-04-01 09:05:00",
        "joined_at": "2026-04-01 09:05:00"
      }
    ]
  }
}
```

### Failed Response `400`

```json
{
  "success": false,
  "message": "Member code wajib ada di URL."
}
```

### Failed Response `404`

```json
{
  "success": false,
  "message": "Member tidak ditemukan."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/member/list/joined/ED2S-QKGX-GK07-M162'
```

---

## 8. List Brand Gym Available

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/list/not-joined.php`.

- Method: `GET`
- URL: `/api/gym/member/list/not-joined/{member_code}`
- Endpoint ini mengembalikan brand dengan status `request` atau `pending`

### Success Response `200`

```json
{
  "success": true,
  "message": "List brand gym available berhasil diambil.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "total": 2,
    "gyms": [
      {
        "id": 4,
        "gym_code": "GM-BKS-01",
        "name": "GymMaster Summarecon",
        "city": "Bekasi",
        "address": "Jl. Bulevar Summarecon No. 21, Bekasi",
        "description": "Cabang ramai untuk area Bekasi.",
        "is_joined": false,
        "can_request_join": true,
        "status": "request",
        "requested_at": null,
        "approved_at": null,
        "joined_at": null
      },
      {
        "id": 3,
        "gym_code": "GM-SBY-01",
        "name": "GymMaster Tunjungan",
        "city": "Surabaya",
        "address": "Jl. Tunjungan No. 15, Surabaya",
        "description": "Cabang GymMaster untuk area Surabaya.",
        "is_joined": false,
        "can_request_join": false,
        "status": "pending",
        "requested_at": "2026-04-01 14:20:00",
        "approved_at": null,
        "joined_at": null
      }
    ]
  }
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/member/list/not-joined/ED2S-QKGX-GK07-M162'
```

---

## 9. List Semua Gym

Dokumentasi endpoint ini mengacu ke implementasi `routes/api/gym/member/list/all.php`.

- Method: `GET`
- URL: `/api/gym/member/list/all`
- Query opsional: `?member_code=ED2S-QKGX-GK07-M162`

### Success Response `200` Dengan `member_code`

```json
{
  "success": true,
  "message": "List semua gym berhasil diambil.",
  "data": {
    "member": {
      "id": 1,
      "member_code": "ED2S-QKGX-GK07-M162",
      "name": "MEMBER 010",
      "email": "aizen@dummy.com"
    },
    "summary": {
      "total": 5,
      "request": 2,
      "pending": 1,
      "joined": 2
    },
    "gyms": [
      {
        "id": 1,
        "gym_code": "GM-BDG-01",
        "name": "GymMaster Braga",
        "city": "Bandung",
        "address": "Jl. Braga No. 10, Bandung",
        "description": "Cabang pusat GymMaster area Bandung.",
        "is_joined": true,
        "can_request_join": false,
        "status": "joined",
        "requested_at": "2026-04-01 09:00:00",
        "approved_at": "2026-04-01 09:05:00",
        "joined_at": "2026-04-01 09:05:00"
      },
      {
        "id": 3,
        "gym_code": "GM-SBY-01",
        "name": "GymMaster Tunjungan",
        "city": "Surabaya",
        "address": "Jl. Tunjungan No. 15, Surabaya",
        "description": "Cabang GymMaster untuk area Surabaya.",
        "is_joined": false,
        "can_request_join": false,
        "status": "pending",
        "requested_at": "2026-04-01 14:20:00",
        "approved_at": null,
        "joined_at": null
      },
      {
        "id": 4,
        "gym_code": "GM-BKS-01",
        "name": "GymMaster Summarecon",
        "city": "Bekasi",
        "address": "Jl. Bulevar Summarecon No. 21, Bekasi",
        "description": "Cabang ramai untuk area Bekasi.",
        "is_joined": false,
        "can_request_join": true,
        "status": "request",
        "requested_at": null,
        "approved_at": null,
        "joined_at": null
      }
    ]
  }
}
```

### Success Response `200` Tanpa `member_code`

```json
{
  "success": true,
  "message": "List semua gym berhasil diambil tanpa filter member.",
  "data": {
    "member": null,
    "summary": {
      "total": 5,
      "request": 5,
      "pending": 0,
      "joined": 0
    },
    "gyms": [
      {
        "id": 1,
        "gym_code": "GM-BDG-01",
        "name": "GymMaster Braga",
        "city": "Bandung",
        "address": "Jl. Braga No. 10, Bandung",
        "description": "Cabang pusat GymMaster area Bandung.",
        "is_joined": false,
        "can_request_join": true,
        "status": "request",
        "requested_at": null,
        "approved_at": null,
        "joined_at": null
      }
    ]
  }
}
```

### Failed Response `404` Jika `member_code` Tidak Valid

```json
{
  "success": false,
  "message": "Member tidak ditemukan."
}
```

### cURL

```bash
curl --location 'http://api_gymmaster_id.test/api/gym/member/list/all'

curl --location 'http://api_gymmaster_id.test/api/gym/member/list/all?member_code=ED2S-QKGX-GK07-M162'
```

---
## Seed Data Yang Sudah Tersedia

### Member Default

- `email`: `aizen@dummy.com`
- `password`: `password`
- `member_code`: `ED2S-QKGX-GK07-M162`

### Brand Gym Default

- `GM-BDG-01` - GymMaster Braga
- `GM-JKT-01` - GymMaster Sudirman
- `GM-SBY-01` - GymMaster Tunjungan
- `GM-BKS-01` - GymMaster Summarecon
- `GM-YK-01` - GymMaster Malioboro

### Default Status Member Sample

Saat ini member sample default sudah punya kombinasi status `joined`, `pending`, dan `request` tergantung data terbaru di database.

Untuk melihat status terbaru, langsung panggil:

- `GET /api/gym/member/list/all`
- Query opsional: `member_code=ED2S-QKGX-GK07-M162`
