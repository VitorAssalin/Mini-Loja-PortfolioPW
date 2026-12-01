<?php
/**
 * Controlador de Cadastro Público de Clientes.
 * Recebe dados via POST, revalida todas as regras no servidor (independentemente
 * da validação JavaScript) e persiste o usuário com senha criptografada.
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/conexao.php';
iniciarSessao();

// Aceita apenas submissões via método HTTP POST e exige token CSRF válido
// para impedir cadastros automatizados forjados a partir de outros domínios.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../views/cadastro.php');
if (!csrfValido($_POST['csrf_token'] ?? '')) redirecionar('../views/cadastro.php', 'Token de segurança inválido. Tente novamente.', 'danger');

$nome      = trim($_POST['nome'] ?? '');
$email     = trim($_POST['email'] ?? '');
$senha     = $_POST['senha'] ?? '';
$confirmar = $_POST['confirmar_senha'] ?? '';

// Validações obrigatórias no back-end: nunca confiar apenas nas regras do navegador,
// pois requisições HTTP diretas (curl/Postman) ignoram atributos HTML5 e JS.
if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) redirecionar('../views/cadastro.php', 'O nome deve ter entre 2 e 100 caracteres.', 'danger');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) redirecionar('../views/cadastro.php', 'Informe um endereço de e-mail válido.', 'danger');
if (strlen($senha) < 6) redirecionar('../views/cadastro.php', 'A senha deve conter pelo menos 6 caracteres.', 'danger');
if ($senha !== $confirmar) redirecionar('../views/cadastro.php', 'As senhas informadas não conferem.', 'danger');

try {
    // Verifica unicidade do e-mail com Prepared Statement antes do INSERT para evitar erro de chave UNIQUE.
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) redirecionar('../views/cadastro.php', 'Este e-mail já está cadastrado.', 'warning');

    // Trava de segurança (Princípio do Menor Privilégio): o perfil 'cliente' é fixado diretamente
    // na query SQL no back-end, impedindo escalação de privilégio via manipulação de formulário.
    // A senha é protegida com password_hash(..., PASSWORD_DEFAULT), gerando um hash bcrypt
    // unidirecional (irreversível) com salt aleatório automático embutido.
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, 'cliente')");
    $stmt->execute([':nome' => $nome, ':email' => $email, ':senha' => password_hash($senha, PASSWORD_DEFAULT)]);

    redirecionar('../views/login.php', 'Conta criada com sucesso! Faça login para continuar.', 'success');
} catch (PDOException $e) {
    error_log('Erro no cadastro: ' . $e->getMessage());
    redirecionar('../views/cadastro.php', 'Não foi possível concluir o cadastro.', 'danger');
}
