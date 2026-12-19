<?php
// /etc/roundcube/config.inc.php (REDACTED FOR PORTFOLIO)
$config = [];
$config['db_dsnw'] = 'mysql://roundcube_user:<REDACTED_ROUNDCUBE_DB_PASSWORD>@localhost/db_roundcube';
$config['imap_host'] = 'localhost:143';
$config['smtp_host'] = 'localhost:25';
$config['smtp_user'] = '';
$config['smtp_pass'] = '';
$config['mail_domain'] = 'a11202516364.local';
$config['support_url'] = '';
$config['product_name'] = 'Webmail A11.2025.16364';
$config['des_key'] = '<REDACTED_24CHAR_DES_KEY>';
$config['plugins'] = ['archive', 'zipdownload'];
$config['create_default_folders'] = true;
$config['skin'] = 'elastic';
