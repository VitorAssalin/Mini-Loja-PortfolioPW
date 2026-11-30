<?php
/** Processa o cadastro de um novo usuário cliente (POST). */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/conexao.php';
iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../views/cadastro.php');
if (!csrfValido($_POST['csrf_token'] ?? '')) redirecionar('../views/cadastro.php', 'Token de segurança inválido. Tente novamente.', 'danger');

$nome      = trim($_POST['nome'] ?? '');
$email     = trim($_POST['email'] ?? '');
$senha     = $_POST['senha'] ?? '';
$confirmar = $_POST['confirmar_senha'] ?? '';

if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) redirecionar('../views/cadastro.php', 'O nome deve ter entre 2 e 100 caracteres.', 'danger');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) redirecionar('../views/cadastro.php', 'Informe um endereço de e-mail válido.', 'danger');
if (strlen($senha) < 6) redirecionar('../views/cadastro.php', 'A senha deve conter pelo menos 6 caracteres.', 'danger');
if ($senha !== $confirmar) redirecionar('../views/cadastro.php', 'As senhas informadas não conferem.', 'danger');

try {
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) redirecionar('../views/cadastro.php', 'Este e-mail já está cadastrado.', 'warning');

    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, 'cliente')");
    $stmt->execute([':nome' => $nome, ':email' => $email, ':senha' => password_hash($senha, PASSWORD_DEFAULT)]);

    redirecionar('../views/login.php', 'Conta criada com sucesso! Faça login para continuar.', 'success');
} catch (PDOException $e) {
    error_log('Erro no cadastro: ' . $e->getMessage());
    redirecionar('../views/cadastro.php', 'Não foi possível concluir o cadastro.', 'danger');
}
