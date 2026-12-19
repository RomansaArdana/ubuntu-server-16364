# Dokumen Arsitektur Akhir — Server Infrastruktur Internal (`A11.2025.16364`)

## 1. Topologi Jaringan & Alur Layanan

Seluruh komunikasi antara PC Host dan Server VM berjalan melalui jaringan terisolasi **VirtualBox Host-Only** (`192.168.163.0/24`) dengan skema IP yang diturunkan dari NIM **`A11.2025.16364`**.

```mermaid
flowchart LR
    subgraph HOST["PC Host (Windows 11) — 192.168.163.1"]
        BR["Browser (HTTP)"]
        FZ["FileZilla (FTP Client)"]
        TERM["Windows Terminal (SSH Key Ed25519)"]
    end

    subgraph VM["Ubuntu Server 24.04.5 LTS (ubuntu-so-16364) — 192.168.163.64"]
        UFW["UFW Firewall (Default Deny In) + Fail2ban"]

        DNS["BIND9 DNS (53)\na11202516364.local"]
        SSH["OpenSSH (22)\nKey-Only / No Root"]
        FTP["vsftpd (21, 40000-40100)\nChroot /var/www/inventaris/public"]

        subgraph WEB["Apache 2.4 Virtual Hosts (80)"]
            V1["a11202516364.local\nSIPINJAM App"]
            V2["admin.a11202516364.local\nAdmin Panel"]
            V3["webmail.a11202516364.local\nRoundcube 1.6"]
        end

        subgraph MAIL["Mail Stack"]
            PF["Postfix SMTP (25)"]
            DC["Dovecot IMAP/POP3 (143/110)"]
            MD["~/Maildir (budi, ani)"]
        end

        DB["MariaDB (127.0.0.1:3306)\ndb_inventaris & db_roundcube"]
        CRON["Cron 02:00 -> backup-db.sh\n/var/backups/db/*.sql.gz"]
    end

    TERM -->|"TCP 22 (Ed25519)"| UFW --> SSH
    BR -->|"UDP/TCP 53"| UFW --> DNS
    BR -->|"TCP 80"| UFW --> WEB
    FZ -->|"TCP 21 + 40000-40100"| UFW --> FTP

    V1 & V2 -->|"Unix/127.0.0.1"| DB
    V3 -->|"TCP 127.0.0.1:143"| DC --> MD
    V3 -->|"TCP 127.0.0.1:25"| PF --> MD
    V3 --> DB
    CRON -->|"mysqldump (unix_socket)"| DB
```

## 2. Perencanaan Jaringan & DNS

| Parameter | Nilai | Keterangan |
| :--- | :--- | :--- |
| **NIM Mahasiswa** | `A11.2025.16364` | Sumber penentuan oktet IP Host-Only |
| **Subnet Host-Only** | `192.168.163.0/24` | Jaringan lokal PC Host ↔ VM |
| **IP PC Host** | `192.168.163.1` | Adapter `VirtualBox Host-Only Ethernet Adapter` (`Ethernet 5`) |
| **IP VM Server** | `192.168.163.64` | Interface `enp0s8` (statis), DNS server PC Host diarahkan ke IP ini |
| **Adapter NAT (Opsional)** | `10.0.2.15` (`enp0s3`) | Hanya digunakan saat instalasi paket `apt`; dapat dilepas saat operasional offline |

### Record DNS Zona `a11202516364.local`
| Record | Tipe | Nilai / Tujuan | Fungsi |
| :--- | :---: | :--- | :--- |
| `@` | `NS` | `ns1.a11202516364.local.` | Name server otoritatif internal |
| `ns1` | `A` | `192.168.163.64` | Alamat IP DNS server |
| `@` | `A` | `192.168.163.64` | Domain utama aplikasi web (SIPINJAM) |
| `admin` | `A` | `192.168.163.64` | Subdomain Panel Admin |
| `@` | `MX (10)` | `mail.a11202516364.local.` | Mail exchanger domain internal |
| `mail` | `A` | `192.168.163.64` | Hostname server SMTP/IMAP & alias webmail |
| `webmail` | `A` | `192.168.163.64` | Subdomain utama Roundcube Webmail |

## 3. Matriks Port & Kebijakan Firewall (UFW)

* **Default Incoming Policy:** `DENY`
* **Default Outgoing Policy:** `ALLOW`

| Port / Protokol | Layanan | Status UFW | Paparan Jaringan |
| :--- | :--- | :---: | :--- |
| `22/tcp` | OpenSSH | `ALLOW IN` | Host-Only (hanya SSH Key, dilindungi Fail2ban) |
| `53/tcp,udp` | BIND9 DNS | `ALLOW IN` | Host-Only |
| `80/tcp` | Apache HTTP (3 Virtual Host) | `ALLOW IN` | Host-Only |
| `21/tcp` | `vsftpd` Control Channel | `ALLOW IN` | Host-Only |
| `40000:40100/tcp` | `vsftpd` Passive Data Channel | `ALLOW IN` | Host-Only (`pasv_address=192.168.163.64`) |
| `25/tcp` | Postfix SMTP | `ALLOW IN` | Host-Only & `localhost` |
| `110/tcp` | Dovecot POP3 | `ALLOW IN` | Host-Only & `localhost` |
| `143/tcp` | Dovecot IMAP | `ALLOW IN` | Host-Only & `localhost` |
| `3306/tcp` | MariaDB Database | **BLOCKED (Default Deny)** | Hanya `127.0.0.1` (`localhost`) |

## 4. Pemisahan Hak Akses (*Principle of Least Privilege*)

| Akun | Jenis | Shell | Akses SSH | Akses FTP | Akses Database / Ruang Lingkup |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `root` | Superuser | `/bin/bash` | **Ditolak** (`PermitRootLogin no`) | **Ditolak** | Akses penuh hanya via `sudo` lokal |
| `arda` | Admin Server | `/bin/bash` | **SSH Key Only** | **Ditolak** (bukan di `vsftpd.userlist`) | `sudo` untuk administrasi server |
| `ftp_web` | Operator Web | `/usr/sbin/nologin` | **Ditolak** | **Diizinkan** (Chroot) | Terkunci di `/var/www/inventaris/public` (grup `www-data`, SGID `g+s`) |
| `budi`, `ani` | Pengguna Email | `/usr/sbin/nologin` | **Ditolak** | **Ditolak** | Hanya kotak surat `~/Maildir` (izin `700`) via Dovecot/Roundcube |
| `app_inventaris` | User MariaDB | — | — | — | Hanya `db_inventaris` dari `localhost` (config di luar webroot `/etc/inventaris/db.php`) |
| `roundcube_user` | User MariaDB | — | — | — | Hanya `db_roundcube` dari `localhost` (`/etc/roundcube/config.inc.php` izin `640 root:www-data`) |
