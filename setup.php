<?php
// Local CLI-only setup. Never commit config.local.php.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$path = __DIR__ . '/config/config.local.php';
if (is_file($path)) { exit("Configuration already exists. Edit config/config.local.php if necessary.\n"); }
$config = require __DIR__ . '/config/config.example.php';
echo "Choose an organizer password (at least 12 characters): ";
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) { exit("Password must contain 12–72 bytes. Run setup again.\n"); }
$config['organizer_password_hash'] = password_hash($password, PASSWORD_DEFAULT);
if (file_put_contents($path, "<?php\nreturn " . var_export($config, true) . ";\n", LOCK_EX) === false) { exit("Could not write configuration.\n"); }
echo "Local configuration created. Import database/schema.sql using phpMyAdmin, then open public/.\n";
