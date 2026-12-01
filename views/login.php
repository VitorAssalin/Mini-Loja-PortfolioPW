<?php
/** Tela de Login de Usuários. */

require_once __DIR__ . '/../includes/helpers.php';
iniciarSessao();

// Se já houver sessão ativa, encaminha diretamente para a área correspondente ao perfil armazenado.
if (!empty($_SESSION['usuario_id'])) {
    redirecionar(($_SESSION['usuario_perfil'] ?? '') === 'admin' ? 'admin_produtos.php' : '../index.php');
}

$pageTitle  = 'Entrar';
$activePage = 'login';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Card centralizado de autenticação -->
<section class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card auth-card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <!-- Cabeçalho visual do card -->
                    <div class="text-center mb-4">
                        <div class="auth-icon-circle mx-auto mb-3"><i class="bi bi-shield-lock-fill"></i></div>
                        <h1 class="h3 fw-bold mb-1">Acessar Conta</h1>
                        <p class="text-muted small mb-0">Entre com seu e-mail e senha para acessar sua conta.</p>
                    </div>

                    <!-- Formulário de login (novalidate desativa o balão padrão do navegador para o script.js validar via data-validate) -->
                    <form action="../actions/login_action.php" method="POST" data-validate="login" novalidate>
                        <!-- Token oculto contra ataques CSRF -->
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <!-- Campo E-mail -->
                        <div class="mb-3">
                            <label for="login-email" class="form-label fw-semibold">E-mail</label>
                            <input type="email" class="form-control" id="login-email" name="email" placeholder="seu@email.com" required>
                            <div class="invalid-feedback" id="login-email-feedback">Informe um endereço de e-mail válido.</div>
                        </div>

                        <!-- Campo Senha -->
                        <div class="mb-4">
                            <label for="login-senha" class="form-label fw-semibold">Senha</label>
                            <input type="password" class="form-control" id="login-senha" name="senha" placeholder="Digite sua senha" required>
                            <div class="invalid-feedback">Informe sua senha.</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-3"><i class="bi bi-box-arrow-in-right me-2"></i>Entrar</button>
                    </form>

                    <!-- Link para tela de cadastro -->
                    <div class="text-center pt-3 border-top small">
                        <span class="text-muted">Ainda não possui conta?</span>
                        <a href="cadastro.php" class="fw-semibold text-decoration-none ms-1">Cadastre-se aqui</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
