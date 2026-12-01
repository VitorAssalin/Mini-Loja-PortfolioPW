<?php
/**
 * Carrinho de Compras Dinâmico (gerenciado em JavaScript com localStorage).
 * No PHP, apenas define os metadados da página e carrega o cabeçalho compartilhado
 * (que inicializa a sessão e injeta o token CSRF usado pelo Fetch na finalização).
 */

$pageTitle  = 'Carrinho de Compras';
$activePage = 'carrinho';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="container py-2">
    <!-- Cabeçalho da página + botão para voltar à vitrine -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-cart3 me-2 text-primary"></i>Seu Carrinho de Compras</h1>
            <p class="text-muted small mb-0">Ajuste as quantidades ou remova itens antes de finalizar.</p>
        </div>
        <a href="../index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Continuar Comprando</a>
    </div>

    <!-- Estado vazio: começa oculto (d-none) e é exibido pelo script.js se o localStorage estiver vazio -->
    <div id="cart-empty-state" class="card border-0 shadow-sm p-5 text-center d-none">
        <i class="bi bi-cart-x text-muted fs-1 mb-3"></i>
        <h2 class="h5 fw-bold mb-2">Seu carrinho está vazio</h2>
        <p class="text-muted mb-4">Explore nossa vitrine e adicione produtos ao seu carrinho.</p>
        <div><a href="../index.php" class="btn btn-primary"><i class="bi bi-grid-fill me-2"></i>Ir para a Vitrine</a></div>
    </div>

    <!-- Conteúdo do carrinho: também começa oculto (d-none) e é exibido pelo script.js quando há itens -->
    <div id="cart-content" class="row g-4 d-none">
        <!-- Tabela de itens do carrinho -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Produto</th>
                                <th>Preço Unit.</th>
                                <th class="text-center">Quantidade</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end pe-4">Ação</th>
                            </tr>
                        </thead>
                        <!-- O tbody fica vazio no HTML pois o script.js gera cada linha dinamicamente -->
                        <tbody id="cart-items-body"></tbody>
                    </table>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 px-4">
                    <button type="button" id="btn-limpar-carrinho" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Esvaziar Carrinho</button>
                    <span class="small text-muted" id="cart-items-count-text">0 itens</span>
                </div>
            </div>
        </div>

        <!-- Card lateral com resumo financeiro e botão de checkout -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm cart-summary-card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Resumo do Pedido</h2>
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Quantidade de itens</span><span class="fw-semibold" id="cart-total-qty">0</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Subtotal</span><span class="fw-semibold" id="cart-subtotal">R$ 0,00</span></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Frete estimado</span><span class="text-success fw-semibold">Grátis</span></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fs-5 fw-bold">Total</span>
                        <span class="fs-4 fw-bold product-price" id="cart-total">R$ 0,00</span>
                    </div>
                    <!-- Alerta de erro no checkout (ex.: falta de estoque), controlado pelo script.js -->
                    <div id="cart-checkout-error" class="alert alert-danger small d-none mb-3" role="alert"></div>
                    <button type="button" id="btn-finalizar-pedido" class="btn btn-accent btn-lg w-100"><i class="bi bi-bag-check-fill me-2"></i>Finalizar Pedido</button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal de confirmação exibido pelo script.js após o back-end aprovar o pedido -->
<div class="modal fade" id="modalPedidoFinalizado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h2 class="modal-title h5 fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Pedido Confirmado</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-2">Obrigado por comprar na <strong>Mini-Loja</strong>!</p>
                <p class="text-muted small mb-0">Seu pedido foi confirmado, o estoque foi atualizado e o carrinho foi limpo.</p>
            </div>
            <div class="modal-footer justify-content-center"><a href="../index.php" class="btn btn-primary">Voltar à Vitrine</a></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
