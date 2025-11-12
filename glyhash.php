<?php
// 直接加密密码并输出
$plain_password = "";
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
echo "哈希密码: " . $hashed_password . "\n";
?>