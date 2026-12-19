# Ubuntu Server Infrastructure & Hardening Portfolio (`A11.2025.16364`)

Dokumentasi infrastruktur server Linux *end-to-end* yang dibangun dari nol di atas **Ubuntu Server 24.04.5 LTS** (VirtualBox Host-Only Network) untuk **Capstone Project Sistem Operasi (UTS + UAS)** — Universitas Dian Nuswantoro (Teknik Informatika S1).

> **Security & Redaction Policy:** Seluruh kredensial, password database, `des_key`, dan *private key* SSH telah disamarkan (`<REDACTED_...>`) dan dicegah masuk ke Git melalui `.gitignore`.

## Ringkasan Layanan Terpasang

| Layanan | Software | Alamat / Port | Keterangan |
| :--- | :--- | :--- | :--- |
| **OS & Virtualisasi** | Ubuntu Server 24.04.5 LTS (VirtualBox) | `192.168.163.64/24` | Host-Only (`enp0s8`), Host `192.168.163.1` |
| **Remote Access** | OpenSSH Server | `22/tcp` | `PermitRootLogin no`, **SSH Key Ed25519 Only** |
| **DNS Server** | BIND9 (`named`) | `53/tcp,udp` | Zona otoritatif internal `a11202516364.local` (`A`, `NS`, `MX`) |
| **Database Server** | MariaDB | `127.0.0.1:3306` | Bind lokal saja; user non-root `app_inventaris` & `roundcube_user` |
| **Web Utama (UTS)** | Apache 2.4 + PHP 8.3 | `http://a11202516364.local` (`80/tcp`) | Aplikasi **SIPINJAM** (`/var/www/inventaris/public`) |
| **Panel Admin (UAS)** | Apache 2.4 + PHP 8.3 | `http://admin.a11202516364.local` (`80/tcp`) | Virtual Host terpisah + halaman login (`/var/www/admin-panel/public`) |
| **FTP Server** | `vsftpd` 3.0.5 | `21/tcp` + `40000:40100/tcp` | User khusus `ftp_web` (`nologin`), *chroot* ke folder web, whitelist |
| **Mail Server** | Postfix (SMTP) + Dovecot (IMAP/POP3) | `25`, `110`, `143/tcp` | Format `Maildir/`, akun internal `budi` & `ani` (`nologin`) |
| **Webmail Client** | Roundcube 1.6 | `http://webmail.a11202516364.local` (`80/tcp`) | Alias `mail.a11202516364.local`, DB terpisah `db_roundcube` |
| **Hardening & Backup** | UFW + Fail2ban + Cron (`mysqldump`) | Firewall + Jail `sshd` + Harian `02:00` | Default `deny incoming`, rotasi backup 7 hari |

## Struktur Repository

```text
.
├── README.md                              # Ringkasan proyek & peta portofolio
├── docs/
│   ├── ARCHITECTURE.md                    # Dokumen arsitektur akhir, topologi & matriks port
│   └── RUNBOOK.md                         # Panduan operasional, verifikasi, backup/restore & demo
├── configs/
│   ├── apache/                            # Virtual Host utama, admin panel, dan webmail
│   ├── app/                               # Template konfigurasi DB aplikasi (redacted)
│   ├── bind9/                             # Zona DNS internal & record A/MX
│   ├── ftp/                               # Konfigurasi vsftpd & whitelist userlist
│   ├── mail/                              # Konfigurasi Postfix, Dovecot & Roundcube (redacted)
│   ├── mariadb/                           # Konfigurasi MariaDB (50-server.cnf)
│   └── security/                          # SSH hardening, Fail2ban jail, aturan UFW & jadwal cron
└── scripts/
    └── backup-db.sh                       # Skrip backup otomatis MariaDB (gzip + retensi 7 hari)
```

## Dokumentasi Lengkap
* **[Dokumen Arsitektur Akhir (`docs/ARCHITECTURE.md`)](docs/ARCHITECTURE.md)** — Topologi jaringan, alur layanan, manajemen user/privilege, dan matriks firewall.
* **[Operational & Deployment Runbook (`docs/RUNBOOK.md`)](docs/RUNBOOK.md)** — Perintah verifikasi *health-check*, prosedur backup/restore, *troubleshooting*, dan skenario uji demo tatap muka.
