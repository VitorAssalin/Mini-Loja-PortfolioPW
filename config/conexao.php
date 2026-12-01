<?php
/**
 * Conexão centralizada com o MySQL utilizando PDO (PHP Data Objects).
 * O uso de PDO abstrai o driver do banco e habilita Prepared Statements nativos,
 * formando a principal camada de defesa contra SQL Injection na aplicação.
 */

$host    = 'localhost';
$port    = '3307'; // Altere para '3306' se o seu XAMPP usar a porta padrão
$dbname  = 'mini_loja';
$usuario = 'root';
$senha   = '';

try {
    /**
     * DSN (Data Source Name) da conexão MySQL:
     * - host e port (3307): identificam o servidor e a porta do serviço MySQL no XAMPP;
     * - dbname: seleciona o schema 'mini_loja';
     * - charset=utf8mb4: garante suporte completo a acentuação e caracteres Unicode,
     *   além de evitar falhas de codificação exploráveis em consultas SQL.
     */
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $usuario,
        $senha,
        [
            // Converte falhas de banco em exceções (PDOException), permitindo capturá-las
            // no bloco catch sem expor mensagens internas ou credenciais na tela do usuário.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Define o retorno padrão das consultas como arrays associativos (chave => valor),
            // evitando duplicação de dados em memória (índices numéricos + associativos).
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Desativa a emulação de Prepared Statements no PHP: força o MySQL a compilar
            // o comando SQL separado dos parâmetros enviados, bloqueando SQL Injection.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Registra o detalhe técnico apenas no log interno do servidor e exibe aviso genérico.
    error_log('Erro de conexão MySQL: ' . $e->getMessage());
    http_response_code(500);
    die('Erro ao conectar ao banco de dados. Verifique se o MySQL está ativo e confira config/conexao.php.');
}
