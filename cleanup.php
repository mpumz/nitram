<?php
$pdo = new PDO('mysql:host=localhost;dbname=nitram', 'root', '');
$pdo->exec("DELETE FROM users WHERE username IN ('testuser123', 'testuser456')");
echo 'Test users cleaned up' . PHP_EOL;
?>
