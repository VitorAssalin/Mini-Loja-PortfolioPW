<?php
/** Página Principal — Vitrine de Produtos da Mini-Loja. */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/config/conexao.php';

$busca = trim($_GET['busca'] ?? '');

try {
    if ($busca !== '') {
        // Consulta filtrada por palavra-chave via Prepared Statement, evitando SQL Injection no parâmetro GET.
        $stmt = $pdo->prepare('SELECT * FROM produtos WHERE nome LIKE ? OR descricao LIKE ? ORDER BY id DESC');
        $termo = '%' . $busca . '%';
        $stmt->execute([$termo, $termo]);
        $produtos = $stmt->fetchAll();
    } else {
        // Consulta SELECT pública que alimenta os cards da vitrine ordenados do mais recente ao mais antigo.
        $produtos = $pdo->query('SELECT * FROM produtos ORDER BY id DESC')->fetchAll();
    }
} catch (PDOException $e) {
    error_log('Erro ao carregar vitrine: ' . $e->getMessage());
    $produtos = [];
}

$pageTitle  = 'Vitrine de Produtos';
$activePage = 'vitrine';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Banner Principal (Hero) + Caixa de Busca -->
<section class="hero-banner py-5 mb-5">
    <div class="container">
        <div class="row align-items-center gy-4">
            <!-- Chamada principal e botões de atalho -->
            <div class="col-lg-7">
                <span class="badge hero-badge mb-3"><i class="bi bi-lightning-charge-fill me-1"></i>Tecnologia &amp; Setup</span>
                <h1 class="display-5 fw-bold mb-3">Equipamentos essenciais para o seu <span class="text-accent">workspace</span></h1>
                <p class="lead hero-subtitle mb-4">Explore nossa seleção de periféricos com estoque atualizado em tempo real e carrinho interativo.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#catalogo" class="btn btn-accent btn-lg px-4"><i class="bi bi-arrow-down-circle me-2"></i>Ver Produtos</a>
                    <a href="views/carrinho.php" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-cart3 me-2"></i>Ir para o Carrinho</a>
                </div>
            </div>

            <!-- Formulário de busca por texto (envia via GET para a própria index.php) -->
            <div class="col-lg-5">
                <form action="index.php" method="GET" class="search-box p-4 rounded-4 shadow-lg" role="search">
                    <label for="campo-busca" class="form-label fw-semibold text-white mb-2"><i class="bi bi-search me-1"></i>Encontre o que você procura</label>
                    <div class="input-group">
                        <input type="search" id="campo-busca" name="busca" class="form-control form-control-lg" placeholder="Ex: teclado, monitor, mouse..." value="<?= e($busca) ?>">
                        <button class="btn btn-accent px-3" type="submit">Buscar</button>
                    </div>
                    <?php if ($busca !== ''): ?>
                        <a href="index.php" class="d-inline-block mt-2 small text-light text-decoration-underline">Limpar filtro de busca</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Seção do Catálogo de Produtos -->
<section id="catalogo" class="container pb-4">
    <!-- Título da seção e contador de resultados -->
    <div class="mb-4">
        <h2 class="h3 fw-bold mb-1"><?= $busca !== '' ? 'Resultados para "' . e($busca) . '"' : 'Catálogo de Produtos' ?></h2>
        <p class="text-muted small mb-0"><?= count($produtos) ?> <?= count($produtos) === 1 ? 'produto disponível' : 'produtos encontrados' ?></p>
    </div>

    <?php if (empty($produtos)): ?>
        <!-- Estado vazio (quando não há produtos ou a busca não retorna nada) -->
        <div class="card border-0 shadow-sm p-5 text-center">
            <i class="bi bi-inbox text-muted fs-1 mb-3"></i>
            <h3 class="h5 fw-semibold">Nenhum produto encontrado</h3>
            <p class="text-muted mb-3"><?= $busca !== '' ? 'Tente outro termo ou limpe o filtro.' : 'Ainda não há produtos cadastrados.' ?></p>
            <?php if ($busca !== ''): ?><div><a href="index.php" class="btn btn-primary">Ver todos os produtos</a></div><?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Grade responsiva de cards de produtos -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($produtos as $p):
                // Prepara dados de exibição; textos vindos do banco passam por e() (htmlspecialchars) contra XSS.
                $estoque = (int) $p['estoque'];
                $imagem  = trim($p['imagem_url'] ?: 'assets/img/placeholder.svg');
                $resumo  = mb_strlen($p['descricao']) > 105 ? mb_substr($p['descricao'], 0, 102) . '...' : $p['descricao'];
            ?>
                <div class="col">
                    <!-- Card individual do produto -->
                    <article class="card product-card h-100 border-0 shadow-sm">
                        <!-- Imagem com fallback automático (onerror troca para placeholder se a URL quebrar) e selo de estoque -->
                        <div class="product-img-wrapper position-relative overflow-hidden">
                            <img src="<?= e($imagem) ?>" class="card-img-top product-img" alt="<?= e($p['nome']) ?>" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
                            <span class="badge position-absolute top-0 end-0 m-3 <?= $estoque > 0 ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $estoque > 0 ? "Estoque: {$estoque}" : 'Esgotado' ?>
                            </span>
                        </div>

                        <!-- Nome, resumo, preço e botões de ação -->
                        <div class="card-body d-flex flex-column">
                            <h3 class="card-title h5 fw-bold mb-2"><?= e($p['nome']) ?></h3>
                            <p class="card-text text-muted small flex-grow-1"><?= e($resumo) ?></p>
                            <div class="pt-3 border-top mt-2">
                                <div class="product-price fw-bold fs-5 mb-3"><?= formatarMoeda((float) $p['preco']) ?></div>
                                <!-- Atributos data-* passam os dados do produto para o script.js abrir o modal ou adicionar ao carrinho -->
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary flex-fill btn-detalhes-produto"
                                        data-bs-toggle="modal" data-bs-target="#modalDetalhesProduto"
                                        data-id="<?= (int) $p['id'] ?>" data-nome="<?= e($p['nome']) ?>" data-descricao="<?= e($p['descricao']) ?>"
                                        data-preco="<?= (float) $p['preco'] ?>" data-estoque="<?= $estoque ?>" data-imagem="<?= e($imagem) ?>">
                                        <i class="bi bi-eye me-1"></i>Detalhes
                                    </button>
                                    <button type="button" class="btn btn-primary flex-fill btn-add-cart"
                                        data-id="<?= (int) $p['id'] ?>" data-nome="<?= e($p['nome']) ?>" data-preco="<?= (float) $p['preco'] ?>"
                                        data-estoque="<?= $estoque ?>" data-imagem="<?= e($imagem) ?>" <?= $estoque > 0 ? '' : 'disabled' ?>>
                                        <i class="bi bi-cart-plus me-1"></i><?= $estoque > 0 ? 'Adicionar' : 'Indisponível' ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Modal de Detalhes do Produto (os campos com id="modal-produto-*" são preenchidos dinamicamente pelo script.js) -->
<div class="modal fade" id="modalDetalhesProduto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold">Detalhes do Produto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5"><img id="modal-produto-imagem" src="assets/img/placeholder.svg" alt="" class="img-fluid rounded-3 w-100 modal-product-img"></div>
                    <div class="col-md-7">
                        <span id="modal-produto-estoque-badge" class="badge bg-success mb-2"></span>
                        <h3 id="modal-produto-nome" class="h4 fw-bold mb-2"></h3>
                        <p id="modal-produto-descricao" class="text-muted mb-3"></p>
                        <div class="fs-3 fw-bold product-price" id="modal-produto-preco"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                <button type="button" class="btn btn-primary btn-add-cart" id="modal-btn-add-cart"><i class="bi bi-cart-plus me-1"></i>Adicionar ao Carrinho</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
