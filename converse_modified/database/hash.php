<<?php
$hash = password_hash('motdepasse123', PASSWORD_DEFAULT);
echo $hash . PHP_EOL;
echo password_verify('motdepasse123', $hash) ? 'OK' : 'KO';