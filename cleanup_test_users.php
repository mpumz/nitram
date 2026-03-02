<?php
$pdo = new PDO('mysql:host=localhost;dbname=nitram', 'root', '');
$pdo->exec("DELETE FROM users WHERE username IN ('testadmin', 'testsuperadmin')");
echo 'Test users cleaned up successfully' . PHP_EOL;
?>
