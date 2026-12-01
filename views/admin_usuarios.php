<?php
/** Painel Administrativo — Gestão de Usuários e Perfis (apenas 'admin'). */

// Exige sessão autenticada com perfil 'admin' antes de consultar ou exibir contas do sistema.
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/conexao.php';

try {
    // Consulta SELECT explícita (sem trazer o hash 'senha') para alimentar a tabela de usuários.
    $usuarios = $pdo->query('SELECT id, nome, email, perfil, criado_em FROM usuarios ORDER BY id DESC')->fetchAll();
} catch (PDOException $e) {
    error_log('Erro ao listar usuários: ' . $e->getMessage());
    $usuarios = [];
}

// Identifica o administrador logado para sinalizar sua linha e desabilitar ações sobre a própria conta.
$adminAtualId = (int) $_SESSION['usuario_id'];
$pageTitle    = 'Gerenciar Usuários';
$activePage   = 'admin_usuarios';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="container py-2">
    <!-- Cabeçalho do painel + atalho para gestão de produtos -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-people me-2 text-primary"></i>Gerenciamento de Usuários</h1>
            <p class="text-muted small mb-0">Cadastre contas, promova administradores ou gerencie permissões.</p>
        </div>
        <a href="admin_produtos.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-seam me-1"></i>Gerenciar Produtos</a>
    </div>

    <div class="row g-4">
        <!-- Formulário de cadastro de novo usuário pelo administrador -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 fw-bold mb-0"><i class="bi bi-person-plus me-2 text-primary"></i>Novo Usuário</h2>
                </div>
                <div class="card-body p-4">
                    <form id="form-usuario" action="../actions/usuario_crud.php" method="POST" data-validate="usuario" novalidate>
                        <!-- Token CSRF e ação oculta -->
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="acao" value="criar">

                        <!-- Nome e E-mail -->
                        <div class="mb-3">
                            <label for="usuario-nome" class="form-label fw-semibold">Nome Completo</label>
                            <input type="text" class="form-control" id="usuario-nome" name="nome" maxlength="100" placeholder="Ex: João Silva" required>
                            <div class="invalid-feedback">Informe o nome completo (mínimo 2 caracteres).</div>
                        </div>
                        <div class="mb-3">
                            <label for="usuario-email" class="form-label fw-semibold">E-mail</label>
                            <input type="email" class="form-control" id="usuario-email" name="email" maxlength="100" placeholder="joao@email.com" required>
                            <div class="invalid-feedback">Informe um e-mail válido.</div>
                        </div>

                        <!-- Seleção de perfil (cliente ou admin) -->
                        <div class="mb-3">
                            <label for="usuario-perfil" class="form-label fw-semibold">Perfil de Acesso</label>
                            <select class="form-select" id="usuario-perfil" name="perfil" required>
                                <option value="cliente" selected>Cliente (Catálogo e Carrinho)</option>
                                <option value="admin">Administrador (Acesso Total)</option>
                            </select>
                            <div class="invalid-feedback">Selecione um perfil válido.</div>
                        </div>

                        <!-- Senha e Confirmação -->
                        <div class="mb-3">
                            <label for="usuario-senha" class="form-label fw-semibold">Senha</label>
                            <input type="password" class="form-control" id="usuario-senha" name="senha" minlength="6" placeholder="Mínimo 6 caracteres" required>
                            <div class="invalid-feedback">A senha deve ter pelo menos 6 caracteres.</div>
                        </div>
                        <div class="mb-4">
                            <label for="usuario-confirmar-senha" class="form-label fw-semibold">Confirmar Senha</label>
                            <input type="password" class="form-control" id="usuario-confirmar-senha" name="confirmar_senha" minlength="6" placeholder="Repita a senha" required>
                            <div class="invalid-feedback">As senhas não conferem.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Cadastrar Usuário</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabela de usuários cadastrados -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 fw-bold mb-0">Usuários Cadastrados</h2>
                    <span class="badge bg-primary rounded-pill"><?= count($usuarios) ?> total</span>
                </div>

                <?php if (empty($usuarios)): ?>
                    <div class="p-5 text-center text-muted"><i class="bi bi-people fs-1 d-block mb-2"></i>Nenhum usuário encontrado.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-3">#</th>
                                    <th scope="col">Nome</th>
                                    <th scope="col">E-mail</th>
                                    <th scope="col" class="text-center">Perfil</th>
                                    <th scope="col">Criado em</th>
                                    <th scope="col" class="text-end pe-3">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u):
                                    // Calcula flags de perfil/autoproteção; nome, e-mail e data são escapados com e() (htmlspecialchars) contra XSS.
                                    $uid       = (int) $u['id'];
                                    $ehProprio = $uid === $adminAtualId;
                                    $ehAdmin   = $u['perfil'] === 'admin';
                                    $criadoEm  = $u['criado_em'] ? date('d/m/Y H:i', strtotime($u['criado_em'])) : '—';
                                ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold text-muted"><?= $uid ?></td>
                                        <td class="fw-semibold">
                                            <?= e($u['nome']) ?>
                                            <?php if ($ehProprio): ?><span class="badge bg-info-subtle text-info-emphasis ms-1">Você</span><?php endif; ?>
                                        </td>
                                        <td class="text-muted small"><?= e($u['email']) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $ehAdmin ? 'bg-primary-subtle text-primary-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                                <i class="bi <?= $ehAdmin ? 'bi-shield-check' : 'bi-person' ?> me-1"></i><?= $ehAdmin ? 'Admin' : 'Cliente' ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted text-nowrap"><?= e($criadoEm) ?></td>
                                        <td class="text-end pe-3 text-nowrap">
                                            <!-- Formulário inline na própria célula para promover/rebaixar perfil (bloqueado para a própria conta logada) -->
                                            <form action="../actions/usuario_crud.php" method="POST" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="acao" value="alterar_perfil">
                                                <input type="hidden" name="id" value="<?= $uid ?>">
                                                <input type="hidden" name="novo_perfil" value="<?= $ehAdmin ? 'cliente' : 'admin' ?>">
                                                <button type="submit" class="btn btn-sm <?= $ehAdmin ? 'btn-outline-warning' : 'btn-outline-primary' ?> me-1"
                                                    <?= $ehProprio ? 'disabled title="Você não pode alterar sua própria conta"' : '' ?>>
                                                    <i class="bi <?= $ehAdmin ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle' ?>"></i>
                                                    <span class="d-none d-xl-inline ms-1"><?= $ehAdmin ? 'Rebaixar a Cliente' : 'Promover a Admin' ?></span>
                                                </button>
                                            </form>

                                            <!-- Botão que abre o modal de exclusão passando os dados via data-* (bloqueado para a própria conta) -->
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalConfirmarExclusaoUsuario"
                                                data-id="<?= $uid ?>" data-nome="<?= e($u['nome']) ?>" data-email="<?= e($u['email']) ?>"
                                                <?= $ehProprio ? 'disabled title="Você não pode excluir sua própria conta"' : '' ?>>
                                                <i class="bi bi-trash"></i><span class="d-none d-xl-inline ms-1">Excluir</span>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Modal de confirmação de exclusão de usuário (preenchido pelo script.js via data-*) -->
<div class="modal fade" id="modalConfirmarExclusaoUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="../actions/usuario_crud.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id" id="id-usuario-exclusao">
                <div class="modal-header bg-danger text-white">
                    <h2 class="modal-title h5 fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirmar Exclusão</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-1">Tem certeza que deseja excluir o usuário:</p>
                    <p class="fw-bold fs-5 mb-1" id="nome-usuario-exclusao"></p>
                    <p class="text-muted small mb-2" id="email-usuario-exclusao"></p>
                    <p class="text-muted small mb-0">Esta ação removerá o acesso da conta e não poderá ser desfeita.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Excluir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
