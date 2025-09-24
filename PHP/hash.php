<?php
$plainPassword = 'admin123';
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

echo "Hashed Password: " . $hashedPassword;
?>
