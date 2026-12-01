<?php
/** Painel Administrativo — CRUD de Produtos (apenas 'admin'). */

// Barreira de acesso no servidor: impede que visitantes ou clientes carreguem o painel.
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/conexao.php';

// Modo edição via GET (?editar=id): busca segura com Prepared Statement para preencher o formulário.
$produtoEdicao = null;
$editarId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
if ($editarId && $editarId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = ? LIMIT 1');
    $stmt->execute([$editarId]);
    $produtoEdicao = $stmt->fetch() ?: null;
}

try {
    // Consulta SELECT que alimenta a tabela administrativa de produtos.
    $produtos = $pdo->query('SELECT * FROM produtos ORDER BY id DESC')->fetchAll();
} catch (PDOException $e) {
    error_log('Erro ao listar produtos: ' . $e->getMessage());
    $produtos = [];
}

$pageTitle  = 'Gerenciar Produtos';
$activePage = 'admin';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="container py-2">
    <!-- Cabeçalho do painel + atalho para a vitrine -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-box-seam me-2 text-primary"></i>Gerenciamento de Produtos</h1>
            <p class="text-muted small mb-0">Cadastre novos itens, atualize preços e controle o estoque da vitrine.</p>
        </div>
        <a href="../index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>Visualizar Vitrine</a>
    </div>

    <div class="row g-4">
        <!-- Formulário unificado de Cadastro e Edição (alterna o modo via inputs ocultos "acao" e "id") -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 fw-bold mb-0" id="form-produto-titulo"><?= $produtoEdicao ? 'Editar Produto #' . (int) $produtoEdicao['id'] : 'Novo Produto' ?></h2>
                </div>
                <div class="card-body p-4">
                    <form id="form-produto" action="../actions/produto_crud.php" method="POST" data-validate="produto" novalidate>
                        <!-- Campos ocultos de segurança (CSRF) e controle de ação (criar/editar) -->
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="acao" id="produto-acao" value="<?= $produtoEdicao ? 'editar' : 'criar' ?>">
                        <input type="hidden" name="id" id="produto-id" value="<?= $produtoEdicao ? (int) $produtoEdicao['id'] : '' ?>">

                        <!-- Nome -->
                        <div class="mb-3">
                            <label for="produto-nome" class="form-label fw-semibold">Nome do Produto</label>
                            <input type="text" class="form-control" id="produto-nome" name="nome" maxlength="120" placeholder="Ex: Teclado Mecânico RGB" value="<?= e($produtoEdicao['nome'] ?? '') ?>" required>
                            <div class="invalid-feedback">Informe o nome do produto (até 120 caracteres).</div>
                        </div>

                        <!-- Preço (data-mask="moeda" aplica formatação em R$ pelo JS) e Estoque -->
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label for="produto-preco" class="form-label fw-semibold">Preço (R$)</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="text" class="form-control" id="produto-preco" name="preco" data-mask="moeda" inputmode="numeric" placeholder="0,00"
                                        value="<?= $produtoEdicao ? number_format((float) $produtoEdicao['preco'], 2, ',', '.') : '' ?>" required>
                                    <div class="invalid-feedback">Informe um preço maior que zero.</div>
                                </div>
                            </div>
                            <div class="col-5">
                                <label for="produto-estoque" class="form-label fw-semibold">Estoque</label>
                                <input type="number" class="form-control" id="produto-estoque" name="estoque" min="0" step="1" placeholder="0" value="<?= $produtoEdicao ? (int) $produtoEdicao['estoque'] : '' ?>" required>
                                <div class="invalid-feedback">Estoque &ge; 0.</div>
                            </div>
                        </div>

                        <!-- Caminho/URL da Imagem -->
                        <div class="mb-3">
                            <label for="produto-imagem" class="form-label fw-semibold">URL ou Caminho da Imagem</label>
                            <input type="text" class="form-control" id="produto-imagem" name="imagem_url" maxlength="255" placeholder="assets/img/produto-1.svg" value="<?= e($produtoEdicao['imagem_url'] ?? '') ?>">
                            <div class="form-text">Deixe em branco para usar a imagem padrão.</div>
                        </div>

                        <!-- Descrição -->
                        <div class="mb-4">
                            <label for="produto-descricao" class="form-label fw-semibold">Descrição</label>
                            <textarea class="form-control" id="produto-descricao" name="descricao" rows="3" placeholder="Descreva o produto..." required><?= e($produtoEdicao['descricao'] ?? '') ?></textarea>
                            <div class="invalid-feedback">Informe uma descrição para o produto.</div>
                        </div>

                        <!-- Botões de salvar e cancelar edição -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><span id="btn-salvar-texto"><?= $produtoEdicao ? 'Salvar Alterações' : 'Cadastrar Produto' ?></span></button>
                            <button type="button" class="btn btn-outline-secondary <?= $produtoEdicao ? '' : 'd-none' ?>" id="btn-cancelar-edicao">Cancelar Edição</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabela de listagem dos produtos cadastrados -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 fw-bold mb-0">Produtos Cadastrados</h2>
                    <span class="badge bg-primary rounded-pill"><?= count($produtos) ?> total</span>
                </div>

                <?php if (empty($produtos)): ?>
                    <div class="p-5 text-center text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Nenhum produto cadastrado.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Produto</th>
                                    <th>Preço</th>
                                    <th class="text-center">Estoque</th>
                                    <th class="text-end pe-3">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtos as $p):
                                    // Formata imagem e preço; dados textuais exibidos na tabela são sanitizados com e() (htmlspecialchars) contra XSS.
                                    $imgRaw  = trim($p['imagem_url'] ?: 'assets/img/placeholder.svg');
                                    $imgSrc  = preg_match('#^https?://#i', $imgRaw) ? $imgRaw : '../' . ltrim($imgRaw, '/');
                                    $precoBR = number_format((float) $p['preco'], 2, ',', '.');
                                ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold text-muted"><?= (int) $p['id'] ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <!-- Miniatura com fallback (onerror) caso a imagem não carregue -->
                                                <img src="<?= e($imgSrc) ?>" alt="<?= e($p['nome']) ?>" class="admin-thumb rounded-2" onerror="this.onerror=null;this.src='../assets/img/placeholder.svg';">
                                                <div>
                                                    <div class="fw-semibold"><?= e($p['nome']) ?></div>
                                                    <div class="small text-muted text-truncate admin-desc-cell"><?= e($p['descricao']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fw-semibold text-nowrap">R$ <?= $precoBR ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $p['estoque'] > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= (int) $p['estoque'] ?> un.</span>
                                        </td>
                                        <!-- Botões de Editar (carrega dados no formulário via JS) e Excluir (abre modal de confirmação) -->
                                        <td class="text-end pe-3 text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-editar-produto"
                                                data-id="<?= (int) $p['id'] ?>" data-nome="<?= e($p['nome']) ?>" data-descricao="<?= e($p['descricao']) ?>"
                                                data-preco="<?= $precoBR ?>" data-estoque="<?= (int) $p['estoque'] ?>" data-imagem="<?= e($imgRaw) ?>">
                                                <i class="bi bi-pencil-square"></i><span class="d-none d-md-inline ms-1">Editar</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalConfirmarExclusao"
                                                data-id="<?= (int) $p['id'] ?>" data-nome="<?= e($p['nome']) ?>">
                                                <i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1">Excluir</span>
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

<!-- Modal de confirmação de exclusão (o script.js preenche o ID oculto e o nome do produto antes de abrir) -->
<div class="modal fade" id="modalConfirmarExclusao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="../actions/produto_crud.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id" id="id-produto-exclusao">
                <div class="modal-header bg-danger text-white">
                    <h2 class="modal-title h5 fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirmar Exclusão</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-1">Tem certeza que deseja excluir o produto:</p>
                    <p class="fw-bold fs-5 mb-2" id="nome-produto-exclusao"></p>
                    <p class="text-muted small mb-0">Esta ação não poderá ser desfeita.</p>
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
