<?php
/**
 * Cabeçalho HTML5 compartilhado e Navbar responsiva com Bootstrap 5.
 * Responsável por ler o estado da sessão, controlar os links visíveis conforme
 * o perfil do usuário e consumir a mensagem flash única gravada em $_SESSION.
 */

require_once __DIR__ . '/helpers.php';
iniciarSessao();

$base        = basePath();
$cssVer      = @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1';
$iconVer     = @filemtime(__DIR__ . '/../assets/img/icon.png') ?: '1';
$pageTitle   = $pageTitle ?? 'Mini-Loja';
$activePage  = $activePage ?? '';
// Verifica autenticação e perfil na sessão do servidor para montar a navbar dinâmica.
$estaLogado  = !empty($_SESSION['usuario_id']);
$ehAdmin     = $estaLogado && (($_SESSION['usuario_perfil'] ?? '') === 'admin');
$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Usuário';
// Lê e remove imediatamente a mensagem flash da sessão para exibi-la apenas uma vez.
$flash       = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <!-- Metadados básicos e título dinâmico da página -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Mini-Loja</title>

    <!-- Favicon (o parâmetro ?v= força o navegador a atualizar o cache quando o arquivo muda) -->
    <link rel="icon" type="image/png" href="<?= e($base) ?>assets/img/icon.png?v=<?= e($iconVer) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= e($base) ?>assets/img/icon.png?v=<?= e($iconVer) ?>">

    <!-- Bootstrap 5 + Ícones (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS customizado do projeto (com controle de cache ?v=) -->
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css?v=<?= e($cssVer) ?>">
</head>

<!-- data-base-path e data-csrf-token expõem a URL base e o token de segurança para o script.js usar em requisições -->
<body class="d-flex flex-column min-vh-100" data-base-path="<?= e($base) ?>" data-csrf-token="<?= e($_SESSION['csrf_token']) ?>">

<!-- Barra de navegação fixa no topo (sticky-top) -->
<header class="sticky-top">
    <nav class="navbar navbar-expand-lg navbar-dark custom-navbar">
        <div class="container">
            <!-- Logo / link para a vitrine -->
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e($base) ?>index.php">
                <span class="brand-icon d-inline-flex align-items-center justify-content-center"><i class="bi bi-bag-check-fill"></i></span>
                Mini-Loja
            </a>

            <!-- Botão hambúrguer para menu mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPrincipal" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Links de navegação -->
            <div class="collapse navbar-collapse" id="navbarPrincipal">
                <!-- Menu principal à esquerda (Vitrine e Carrinho; #cart-badge é atualizado pelo JS) -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'vitrine' ? 'active' : '' ?>" href="<?= e($base) ?>index.php"><i class="bi bi-grid-fill me-1"></i>Vitrine</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'carrinho' ? 'active' : '' ?>" href="<?= e($base) ?>views/carrinho.php"><i class="bi bi-cart3 me-1"></i>Carrinho <span id="cart-badge" class="badge rounded-pill bg-accent ms-1">0</span></a></li>
                </ul>

                <!-- Menu de conta à direita (muda conforme login e perfil admin) -->
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <?php // Renderização condicional do menu conforme autenticação e $_SESSION['usuario_perfil']; saídas escapadas com e() (htmlspecialchars) contra XSS. ?>
                    <?php if ($estaLogado): ?>
                        <?php if ($ehAdmin): // Links administrativos exibidos exclusivamente para o perfil 'admin' ?>
                            <li class="nav-item"><a class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>" href="<?= e($base) ?>views/admin_produtos.php"><i class="bi bi-box-seam me-1"></i>Gerenciar Produtos</a></li>
                            <li class="nav-item"><a class="nav-link <?= $activePage === 'admin_usuarios' ? 'active' : '' ?>" href="<?= e($base) ?>views/admin_usuarios.php"><i class="bi bi-people me-1"></i>Gerenciar Usuários</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><span class="navbar-text text-light px-lg-2 d-block"><i class="bi bi-person-circle me-1"></i>Olá, <strong><?= e($nomeUsuario) ?></strong></span></li>
                        <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= e($base) ?>actions/logout.php"><i class="bi bi-box-arrow-right me-1"></i>Sair</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="<?= e($base) ?>views/login.php"><i class="bi bi-box-arrow-in-right me-1"></i>Entrar</a></li>
                        <li class="nav-item"><a class="btn btn-accent btn-sm <?= $activePage === 'cadastro' ? 'active' : '' ?>" href="<?= e($base) ?>views/cadastro.php"><i class="bi bi-person-plus-fill me-1"></i>Cadastrar</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<!-- Abertura do conteúdo principal (fechado no footer.php) -->
<main class="flex-grow-1 py-4">
    <!-- Alerta temporário (flash message) vindo da sessão PHP -->
    <?php if ($flash):
        // Restringe a classe Bootstrap a uma whitelist segura e escapa a mensagem com htmlspecialchars() via e().
        $tipo = in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
    ?>
        <div class="container mb-3">
            <div class="alert alert-<?= e($tipo) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flash['message'] ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        </div>
    <?php endif; ?>
