<?php
/** Controlador CRUD Administrativo de Usuários (POST criar | alterar_perfil | excluir). */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('../views/admin_usuarios.php');
if (!csrfValido($_POST['csrf_token'] ?? '')) redirecionar('../views/admin_usuarios.php', 'Token de segurança inválido. Tente novamente.', 'danger');

$acao    = $_POST['acao'] ?? '';
$adminId = (int) $_SESSION['usuario_id'];

try {
    if ($acao === 'criar') {
        $nome      = trim($_POST['nome'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $senha     = $_POST['senha'] ?? '';
        $confirmar = $_POST['confirmar_senha'] ?? '';
        $perfil    = $_POST['perfil'] ?? '';

        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) redirecionar('../views/admin_usuarios.php', 'O nome deve ter entre 2 e 100 caracteres.', 'danger');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) redirecionar('../views/admin_usuarios.php', 'Informe um endereço de e-mail válido.', 'danger');
        if (strlen($senha) < 6) redirecionar('../views/admin_usuarios.php', 'A senha deve conter pelo menos 6 caracteres.', 'danger');
        if ($senha !== $confirmar) redirecionar('../views/admin_usuarios.php', 'As senhas informadas não conferem.', 'danger');
        if (!in_array($perfil, ['admin', 'cliente'], true)) redirecionar('../views/admin_usuarios.php', 'Perfil selecionado é inválido.', 'danger');

        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) redirecionar('../views/admin_usuarios.php', 'Este e-mail já está cadastrado no sistema.', 'warning');

        $pdo->prepare('INSERT INTO usuarios (nome, email, senha, perfil) VALUES (?, ?, ?, ?)')
            ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);

        $rotulo = $perfil === 'admin' ? 'administrador' : 'cliente';
        redirecionar('../views/admin_usuarios.php', "Usuário \"{$nome}\" cadastrado como {$rotulo} com sucesso!", 'success');
    }

    if ($acao === 'alterar_perfil') {
        $id         = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $novoPerfil = $_POST['novo_perfil'] ?? '';

        if (!$id || $id <= 0 || !in_array($novoPerfil, ['admin', 'cliente'], true)) redirecionar('../views/admin_usuarios.php', 'Dados inválidos para alteração de perfil.', 'danger');
        if ($id === $adminId) redirecionar('../views/admin_usuarios.php', 'Você não pode alterar ou rebaixar o perfil da sua própria conta.', 'warning');

        $stmt = $pdo->prepare('SELECT id, nome FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $alvo = $stmt->fetch();
        if (!$alvo) redirecionar('../views/admin_usuarios.php', 'Usuário não encontrado.', 'warning');

        $pdo->prepare('UPDATE usuarios SET perfil = ? WHERE id = ?')->execute([$novoPerfil, $id]);
        $acaoTexto = $novoPerfil === 'admin' ? 'promovido a Administrador' : 'rebaixado a Cliente';
        redirecionar('../views/admin_usuarios.php', "Usuário \"{$alvo['nome']}\" {$acaoTexto} com sucesso.", 'success');
    }

    if ($acao === 'excluir') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) redirecionar('../views/admin_usuarios.php', 'ID inválido para exclusão.', 'danger');
        if ($id === $adminId) redirecionar('../views/admin_usuarios.php', 'Você não pode excluir a sua própria conta.', 'warning');

        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;
        redirecionar('../views/admin_usuarios.php', $ok ? 'Usuário excluído com sucesso.' : 'Usuário não encontrado.', $ok ? 'success' : 'warning');
    }

    redirecionar('../views/admin_usuarios.php', 'Ação desconhecida.', 'warning');
} catch (PDOException $e) {
    error_log('Erro CRUD usuários: ' . $e->getMessage());
    redirecionar('../views/admin_usuarios.php', 'Erro ao processar operação no banco de dados.', 'danger');
}
