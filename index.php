
<?php
/** Página Principal — Vitrine de Produtos da Mini-Loja. */

// Importa funções auxiliares e conexão com o banco de dados.
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/config/conexao.php';

// Recebe o termo digitado na busca.
$busca = trim($_GET['busca'] ?? '');

try {
    // Se houver uma busca, procura produtos pelo nome ou descrição.
    if ($busca !== '') {
        $stmt = $pdo->prepare('SELECT * FROM produtos WHERE nome LIKE ? OR descricao LIKE ? ORDER BY id DESC');
        $termo = '%' . $busca . '%';
        $stmt->execute([$termo, $termo]);
        $produtos = $stmt->fetchAll();
    } else {
        // Caso contrário, carrega todos os produtos.
        $produtos = $pdo->query('SELECT * FROM produtos ORDER BY id DESC')->fetchAll();
    }
} catch (PDOException $e) {
    // Registra o erro e evita interromper a exibição da página.
    error_log('Erro ao carregar vitrine: ' . $e->getMessage());
    $produtos = [];
}

// Define o título e a página ativa da navegação.
$pageTitle  = 'Vitrine de Produtos';
$activePage = 'vitrine';

// Inclui o cabeçalho compartilhado, que contém o Bootstrap e a Navbar.
require_once __DIR__ . '/includes/header.php';
?>

<!-- ================================================== -->
<!-- BANNER PRINCIPAL E CAMPO DE BUSCA                   -->
<!-- ================================================== -->

<section class="hero-banner py-5 mb-5">
    <div class="container">

        <!--
            row: cria uma linha para organizar as colunas.
            align-items-center: alinha o conteúdo verticalmente.
            gy-4: adiciona espaçamento vertical entre as linhas.
        -->
        <div class="row align-items-center gy-4">

            <!--
                col-lg-7: ocupa 7 das 12 partes em telas grandes.
                Em telas menores, ocupa a largura disponível.
            -->
            <div class="col-lg-7">
                <span class="badge hero-badge mb-3">
                    <i class="bi bi-lightning-charge-fill me-1"></i>
                    Tecnologia &amp; Setup
                </span>

                <h1 class="display-5 fw-bold mb-3">
                    Equipamentos essenciais para o seu
                    <span class="text-accent">workspace</span>
                </h1>

                <p class="lead hero-subtitle mb-4">
                    Explore nossa seleção de periféricos com estoque atualizado em tempo real e carrinho interativo.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a href="#catalogo" class="btn btn-accent btn-lg px-4">
                        <i class="bi bi-arrow-down-circle me-2"></i>Ver Produtos
                    </a>
                    <a href="views/carrinho.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-cart3 me-2"></i>Ir para o Carrinho
                    </a>
                </div>
            </div>

            <!--
                col-lg-5: ocupa 5 das 12 partes em telas grandes.
                Junto com a coluna anterior, completa as 12 partes.
            -->
            <div class="col-lg-5">
                <form action="index.php" method="GET" class="search-box p-4 rounded-4 shadow-lg" role="search">
                    <label for="campo-busca" class="form-label fw-semibold text-white mb-2">
                        <i class="bi bi-search me-1"></i>Encontre o que você procura
                    </label>

                    <div class="input-group">
                        <input type="search" id="campo-busca" name="busca" class="form-control form-control-lg"
                            placeholder="Ex: teclado, monitor, mouse..." value="<?= e($busca) ?>">
                        <button class="btn btn-accent px-3" type="submit">Buscar</button>
                    </div>

                    <?php if ($busca !== ''): ?>
                        <a href="index.php" class="d-inline-block mt-2 small text-light text-decoration-underline">
                            Limpar filtro de busca
                        </a>
                    <?php endif; ?>
                </form>
            </div>

        </div>
    </div>
</section>


<!-- ================================================== -->
<!-- CATÁLOGO DE PRODUTOS                                -->
<!-- ================================================== -->

<section id="catalogo" class="container pb-4">
    <div class="mb-4">
        <h2 class="h3 fw-bold mb-1">
            <?= $busca !== '' ? 'Resultados para "' . e($busca) . '"' : 'Catálogo de Produtos' ?>
        </h2>

        <p class="text-muted small mb-0">
            <?= count($produtos) ?> <?= count($produtos) === 1 ? 'produto disponível' : 'produtos encontrados' ?>
        </p>
    </div>

    <?php if (empty($produtos)): ?>

        <!-- Card exibido quando nenhum produto é encontrado -->
        <div class="card border-0 shadow-sm p-5 text-center">
            <i class="bi bi-inbox text-muted fs-1 mb-3"></i>
            <h3 class="h5 fw-semibold">Nenhum produto encontrado</h3>
            <p class="text-muted mb-3">
                <?= $busca !== '' ? 'Tente outro termo ou limpe o filtro.' : 'Ainda não há produtos cadastrados.' ?>
            </p>
            <?php if ($busca !== ''): ?>
                <div>
                    <a href="index.php" class="btn btn-primary">Ver todos os produtos</a>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>

        <!--
            GRID RESPONSIVO DO BOOTSTRAP 5

            row: cria a linha do catálogo.
            row-cols-1: 1 coluna em telas pequenas.
            row-cols-md-2: 2 colunas em telas médias.
            row-cols-lg-3: 3 colunas em telas grandes.
            g-4: adiciona espaçamento entre os produtos.
        -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">

            <?php foreach ($produtos as $p):
                // Prepara as informações de cada produto.
                $estoque = (int) $p['estoque'];
                $imagem  = trim($p['imagem_url'] ?: 'assets/img/placeholder.svg');
                $resumo  = mb_strlen($p['descricao']) > 105 ? mb_substr($p['descricao'], 0, 102) . '...' : $p['descricao'];
            ?>

                <!-- Cada produto ocupa uma coluna do Grid -->
                <div class="col">

                    <!--
                        CARD DO PRODUTO

                        card: cria um componente visual do Bootstrap.
                        h-100: mantém os Cards com a mesma altura.
                        shadow-sm: adiciona uma sombra leve.
                    -->
                    <article class="card product-card h-100 border-0 shadow-sm">

                        <!-- Imagem do produto e etiqueta de estoque -->
                        <div class="product-img-wrapper position-relative overflow-hidden">

                            <img src="<?= e($imagem) ?>" class="card-img-top product-img"
                                alt="<?= e($p['nome']) ?>"
                                onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">

                            <!--
                                BADGE DE ESTOQUE

                                badge: cria uma pequena etiqueta.
                                position-absolute: posiciona sobre a imagem.
                                top-0 end-0: coloca no canto superior direito.
                                bg-success: verde quando há estoque.
                                bg-secondary: cinza quando está esgotado.
                            -->
                            <span class="badge position-absolute top-0 end-0 m-3 <?= $estoque > 0 ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $estoque > 0 ? "Estoque: {$estoque}" : 'Esgotado' ?>
                            </span>

                        </div>

                        <!-- Conteúdo e informações do Card -->
                        <div class="card-body d-flex flex-column">

                            <h3 class="card-title h5 fw-bold mb-2">
                                <?= e($p['nome']) ?>
                            </h3>

                            <p class="card-text text-muted small flex-grow-1">
                                <?= e($resumo) ?>
                            </p>

                            <div class="pt-3 border-top mt-2">

                                <div class="product-price fw-bold fs-5 mb-3">
                                    <?= formatarMoeda((float) $p['preco']) ?>
                                </div>

                                <div class="d-flex gap-2">

                                    <!--
                                        BOTÃO DE DETALHES

                                        data-bs-toggle="modal": indica que abre um Modal.
                                        data-bs-target: identifica qual Modal será aberto.
                                        Os atributos data-* enviam os dados do produto
                                        para preencher a janela de detalhes.
                                    -->
                                    <button type="button" class="btn btn-outline-primary flex-fill btn-detalhes-produto"
                                        data-bs-toggle="modal" data-bs-target="#modalDetalhesProduto"
                                        data-id="<?= (int) $p['id'] ?>"
                                        data-nome="<?= e($p['nome']) ?>"
                                        data-descricao="<?= e($p['descricao']) ?>"
                                        data-preco="<?= (float) $p['preco'] ?>"
                                        data-estoque="<?= $estoque ?>"
                                        data-imagem="<?= e($imagem) ?>">
                                        <i class="bi bi-eye me-1"></i>Detalhes
                                    </button>

                                    <!-- Botão para adicionar o produto ao carrinho -->
                                    <button type="button" class="btn btn-primary flex-fill btn-add-cart"
                                        data-id="<?= (int) $p['id'] ?>"
                                        data-nome="<?= e($p['nome']) ?>"
                                        data-preco="<?= (float) $p['preco'] ?>"
                                        data-estoque="<?= $estoque ?>"
                                        data-imagem="<?= e($imagem) ?>"
                                        <?= $estoque > 0 ? '' : 'disabled' ?>>
                                        <i class="bi bi-cart-plus me-1"></i>
                                        <?= $estoque > 0 ? 'Adicionar' : 'Indisponível' ?>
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


<!-- ================================================== -->
<!-- MODAL DE DETALHES DO PRODUTO                        -->
<!-- ================================================== -->

<!--
    MODAL: janela que aparece sobre a página.

    modal: identifica o componente Modal.
    fade: adiciona efeito de transição.
    id: identifica a janela que será aberta pelo botão Detalhes.
-->
<div class="modal fade" id="modalDetalhesProduto" tabindex="-1" aria-hidden="true">

    <!-- modal-dialog: estrutura da janela.
         modal-lg: define tamanho grande.
         modal-dialog-centered: centraliza verticalmente. -->
    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg">

            <!-- Cabeçalho do Modal -->
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold">Detalhes do Produto</h2>

                <!-- data-bs-dismiss fecha o Modal -->
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <!-- Corpo do Modal: mostra os dados do produto -->
            <div class="modal-body">

                <!--
                    row: organiza o conteúdo em colunas.
                    col-md-5: imagem ocupa 5 partes em telas médias ou maiores.
                    col-md-7: informações ocupam 7 partes.
                -->
                <div class="row g-4 align-items-center">

                    <div class="col-md-5">
                        <img id="modal-produto-imagem" src="assets/img/placeholder.svg"
                            alt="" class="img-fluid rounded-3 w-100 modal-product-img">
                    </div>

                    <div class="col-md-7">

                        <!-- Badge que informa a situação do estoque -->
                        <span id="modal-produto-estoque-badge" class="badge bg-success mb-2"></span>

                        <!-- Campos preenchidos com os dados do produto -->
                        <h3 id="modal-produto-nome" class="h4 fw-bold mb-2"></h3>

                        <p id="modal-produto-descricao" class="text-muted mb-3"></p>

                        <div class="fs-3 fw-bold product-price" id="modal-produto-preco"></div>

                    </div>
                </div>
            </div>

            <!-- Rodapé do Modal com os botões -->
            <div class="modal-footer">

                <!-- Botão para fechar a janela -->
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    Fechar
                </button>

                <!-- Botão para adicionar o produto ao carrinho -->
                <button type="button" class="btn btn-primary btn-add-cart" id="modal-btn-add-cart">
                    <i class="bi bi-cart-plus me-1"></i>Adicionar ao Carrinho
                </button>

            </div>
        </div>
    </div>
</div>


<!-- Inclui o rodapé e os scripts do projeto e do Bootstrap -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>
