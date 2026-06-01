<?php


$host = 'localhost';
$dbname = 'pache094_igor_tcc';
$username = 'pache094_user';
$password = 'Verifique5@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>