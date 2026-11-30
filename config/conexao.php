<?php
/**
 * Conexão com o banco de dados MySQL utilizando PDO.
 */

$host    = 'localhost';
$port    = '3307'; // Altere para '3306' se o seu XAMPP usar a porta padrão
$dbname  = 'mini_loja';
$usuario = 'root';
$senha   = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Erro de conexão MySQL: ' . $e->getMessage());
    http_response_code(500);
    die('Erro ao conectar ao banco de dados. Verifique se o MySQL está ativo e confira config/conexao.php.');
}
