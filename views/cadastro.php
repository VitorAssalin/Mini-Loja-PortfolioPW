<?php
/** Tela de Cadastro de Novo Usuário. */

require_once __DIR__ . '/../includes/helpers.php';
iniciarSessao();

// Evita reexibir o formulário de cadastro para quem já está autenticado, redirecionando conforme o perfil.
if (!empty($_SESSION['usuario_id'])) {
    redirecionar(($_SESSION['usuario_perfil'] ?? '') === 'admin' ? 'admin_produtos.php' : '../index.php');
}

$pageTitle  = 'Cadastrar';
$activePage = 'cadastro';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Card centralizado de criação de conta -->
<section class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card auth-card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <!-- Cabeçalho visual do card -->
                    <div class="text-center mb-4">
                        <div class="auth-icon-circle mx-auto mb-3"><i class="bi bi-person-plus-fill"></i></div>
                        <h1 class="h3 fw-bold mb-1">Criar Nova Conta</h1>
                        <p class="text-muted small mb-0">Cadastre-se gratuitamente para comprar na Mini-Loja.</p>
                    </div>

                    <!-- Formulário de cadastro (validação customizada pelo script.js via data-validate="cadastro") -->
                    <form action="../actions/cadastro_action.php" method="POST" data-validate="cadastro" novalidate>
                        <!-- Token oculto contra ataques CSRF -->
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <!-- Campo Nome -->
                        <div class="mb-3">
                            <label for="cadastro-nome" class="form-label fw-semibold">Nome Completo</label>
                            <input type="text" class="form-control" id="cadastro-nome" name="nome" maxlength="100" placeholder="Ex: Maria Oliveira" required>
                            <div class="invalid-feedback">Informe seu nome completo (mínimo 2 caracteres).</div>
                        </div>

                        <!-- Campo E-mail -->
                        <div class="mb-3">
                            <label for="cadastro-email" class="form-label fw-semibold">E-mail</label>
                            <input type="email" class="form-control" id="cadastro-email" name="email" maxlength="100" placeholder="maria@email.com" required>
                            <div class="invalid-feedback">Informe um endereço de e-mail válido.</div>
                        </div>

                        <!-- Campos Senha e Confirmação lado a lado -->
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label for="cadastro-senha" class="form-label fw-semibold">Senha</label>
                                <input type="password" class="form-control" id="cadastro-senha" name="senha" minlength="6" placeholder="Mínimo 6 caracteres" required>
                                <div class="invalid-feedback">A senha deve ter pelo menos 6 caracteres.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="cadastro-confirmar-senha" class="form-label fw-semibold">Confirmar Senha</label>
                                <input type="password" class="form-control" id="cadastro-confirmar-senha" name="confirmar_senha" minlength="6" placeholder="Repita a senha" required>
                                <div class="invalid-feedback">As senhas não conferem.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-3"><i class="bi bi-check2-circle me-2"></i>Criar Conta</button>
                    </form>

                    <!-- Link para tela de login -->
                    <div class="text-center pt-3 border-top small">
                        <span class="text-muted">Já possui uma conta?</span>
                        <a href="login.php" class="fw-semibold text-decoration-none ms-1">Fazer login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
