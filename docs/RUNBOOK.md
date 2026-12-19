# Operational & Deployment Runbook (`ubuntu-so-16364`)

Panduan operasional ringkas untuk verifikasi kesehatan layanan (*health-check*), backup/restore, penanganan gangguan (*troubleshooting*), dan daftar uji demo langsung.

---

## 1. Quick Health-Check (Verifikasi Seluruh Layanan)

Jalankan perintah ini di terminal SSH `arda@192.168.163.64` untuk memastikan semua daemon aktif:

```bash
for svc in ssh bind9 apache2 mariadb vsftpd postfix dovecot fail2ban; do
  printf "%-12s : %s\n" "$svc" "$(systemctl is-active $svc)"
done

sudo ufw status verbose
sudo fail2ban-client status sshd
sudo ss -tulpn | grep -E ':(21|22|25|53|80|110|143|3306)\b'
```

## 2. Verifikasi dari PC Host (Windows PowerShell)

```powershell
# 1. Uji jaringan Host-Only & resolusi DNS
ping -n 2 192.168.163.64
nslookup a11202516364.local 192.168.163.64
nslookup admin.a11202516364.local 192.168.163.64
nslookup -type=mx a11202516364.local 192.168.163.64

# 2. Uji hardening SSH (Password WAJIB DITOLAK, SSH Key WAJIB BERHASIL)
ssh -o PubkeyAuthentication=no arda@192.168.163.64
ssh arda@192.168.163.64 "hostname && whoami"
```

## 3. Prosedur Backup & Restore Database

* **Jadwal Otomatis:** `/etc/cron.d/backup-db` — berjalan setiap hari pukul **02:00** menjalankan `/usr/local/bin/backup-db.sh`.
* **Lokasi Penyimpanan:** `/var/backups/db/db_inventaris_YYYY-MM-DD_HH-MM-SS.sql.gz` (izin `700 root:root`, retensi otomatis 7 hari).

### Menjalankan Backup Manual
```bash
sudo /usr/local/bin/backup-db.sh
sudo ls -lh /var/backups/db/
```

### Prosedur Restore dari File Backup
```bash
# Ganti NAMA_FILE dengan arsip backup terbaru di /var/backups/db/
gunzip -c /var/backups/db/NAMA_FILE.sql.gz | sudo mysql db_inventaris
```

## 4. Troubleshooting Playbook

| Gejala | Penyebab Umum | Tindakan Perbaikan |
| :--- | :--- | :--- |
| **FileZilla gagal listing folder / hang** | Port passive `40000:40100` diblokir UFW atau `pasv_address` salah | Cek `sudo ufw status` dan pastikan `pasv_address=192.168.163.64` di `/etc/vsftpd.conf`, lalu `sudo systemctl restart vsftpd`. |
| **FileZilla muncul `530 Login incorrect`** | User bukan `ftp_web` atau `/usr/sbin/nologin` belum ada di `/etc/shells` | Cek `/etc/vsftpd.userlist` dan `grep nologin /etc/shells`. |
| **Roundcube gagal kirim/terima email** | Postfix/Dovecot berhenti atau `Maildir` belum ada | Cek `sudo tail -n 30 /var/log/mail.log` dan `sudo systemctl status postfix dovecot`. |
| **IP PC Host (`192.168.163.1`) ter-ban Fail2ban** | Salah percobaan login SSH ≥ 5 kali dalam 10 menit | Masuk via console VirtualBox (atau sesi SSH aktif), jalankan: `sudo fail2ban-client set sshd unbanip 192.168.163.1`. |
| **Domain `.local` tidak terbuka di browser** | Adapter `Ethernet 5` tidak mengarah ke DNS `192.168.163.64` atau `bind9` mati | Cek `Get-DnsClientServerAddress -InterfaceAlias "Ethernet 5"` di Windows dan `sudo systemctl status bind9` di VM. |

## 5. Checklist Siap Demo Tatap Muka (15–20 Menit)

1. **Sebelum masuk ruang demo:** VM sudah menyala, FileZilla *Site Manager* tersimpan, browser membuka tab `a11202516364.local`, `admin.a11202516364.local`, dan `webmail.a11202516364.local`.
2. **Tahap 8 (Subdomain & Panel Admin):** Buka `http://admin.a11202516364.local` → login → tampilkan data dari `db_inventaris`.
3. **Tahap 9 (FTP):** Konek FileZilla sebagai `ftp_web` → tunjukkan *chroot* di `/` → upload & download 1 file.
4. **Tahap 10 (Mail & Webmail):** Login Roundcube `budi@a11202516364.local` → kirim email ke `ani@a11202516364.local` → login `ani` → tunjukkan email diterima.
5. **Tahap 11 (Hardening):** Jalankan `sudo ufw status verbose`, `sudo fail2ban-client status sshd`, `sudo ls -lh /var/backups/db/`, dan buktikan dari PowerShell bahwa `ssh -o PubkeyAuthentication=no arda@192.168.163.64` **DITOLAK** sedangkan `ssh arda@192.168.163.64` **BERHASIL**.
6. **Tahap 12 (Portofolio Git):** Tunjukkan repository Git berisi seluruh file konfigurasi *redacted* dan dokumen arsitektur/runbook ini.
