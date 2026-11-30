<?php
/** Processa autenticação (POST) e verificação assíncrona de e-mail (GET). */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/conexao.php';
iniciarSessao();

// Consulta via Fetch (JS) para checar se o e-mail existe no banco
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['verificar_email'])) {
    header('Content-Type: application/json; charset=utf-8');
    $email = trim($_GET['verificar_email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['existe' => false]); exit; }
    try {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        echo json_encode(['existe' => (bool) $stmt->fetch()]);
    } catch (PDOException $e) {
        error_log('Erro ao verificar e-mail: ' . $e->getMessage());
        echo json_encode(['existe' => false]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../views/login.php');
if (!csrfValido($_POST['csrf_token'] ?? '')) redirecionar('../views/login.php', 'Token de segurança inválido. Tente novamente.', 'danger');

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
    redirecionar('../views/login.php', 'Preencha um e-mail válido e sua senha.', 'danger');
}

try {
    $stmt = $pdo->prepare('SELECT id, nome, senha, perfil FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario) redirecionar('../views/login.php', 'E-mail não cadastrado.', 'danger');
    if (!password_verify($senha, $usuario['senha'])) redirecionar('../views/login.php', 'Senha incorreta.', 'danger');

    session_regenerate_id(true);
    $_SESSION['usuario_id']     = (int) $usuario['id'];
    $_SESSION['usuario_nome']   = $usuario['nome'];
    $_SESSION['usuario_perfil'] = $usuario['perfil'];
    $_SESSION['csrf_token']     = bin2hex(random_bytes(32));

    $destino = $usuario['perfil'] === 'admin' ? '../views/admin_produtos.php' : '../index.php';
    redirecionar($destino, 'Bem-vindo(a), ' . $usuario['nome'] . '!', 'success');
} catch (PDOException $e) {
    error_log('Erro no login: ' . $e->getMessage());
    redirecionar('../views/login.php', 'Erro interno ao autenticar.', 'danger');
}
