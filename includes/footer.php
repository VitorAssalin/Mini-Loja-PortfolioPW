
<?php
/** Rodapé compartilhado e scripts Bootstrap 5 + JavaScript. */

$base  = basePath();
$jsVer = @filemtime(__DIR__ . '/../assets/js/script.js') ?: '1';
?>
</main>

<!-- ================================================== -->
<!-- BOOTSTRAP 5: CONTAINER DE NOTIFICAÇÕES TOAST        -->
<!-- ================================================== -->

<!--
    Local onde aparecem as notificações Toast.
    position-fixed: mantém o container fixo na tela.
    bottom-0: posiciona na parte inferior.
    end-0: posiciona no lado direito.
    p-3: adiciona espaçamento interno.
-->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container"></div>


<!-- ================================================== -->
<!-- RODAPÉ DO SITE (FOOTER)                             -->
<!-- ================================================== -->

<footer class="site-footer mt-auto py-4">

    <!--
        container: centraliza o conteúdo.
        d-flex: utiliza Flexbox para organizar os elementos.
        flex-column: organiza verticalmente em telas pequenas.
        flex-md-row: organiza horizontalmente em telas médias ou maiores.
        justify-content-between: distribui os elementos.
        align-items-center: alinha os elementos ao centro.
        gap-3: adiciona espaçamento entre eles.
    -->
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

        <!-- Nome e descrição do sistema -->
        <div class="text-center text-md-start">

            <div class="fw-semibold text-white">
                <i class="bi bi-bag-check-fill me-1 text-accent"></i>
                Mini-Loja
            </div>

            <p class="mb-0 small text-footer-muted">
                Sistema web em HTML5, CSS3, Bootstrap 5, JavaScript e PHP/MySQL.
            </p>
        </div>

        <!-- Links de navegação do rodapé -->
        <div class="text-center text-md-end small">
            <nav class="d-inline-flex gap-3">

                <a href="<?= e($base) ?>index.php" class="footer-link">
                    Vitrine
                </a>

                <a href="<?= e($base) ?>views/carrinho.php" class="footer-link">
                    Carrinho
                </a>

                <!-- Exibe o link de administração somente para usuários admin -->
                <?php if (($_SESSION['usuario_perfil'] ?? '') === 'admin'): ?>
                    <a href="<?= e($base) ?>views/admin_produtos.php" class="footer-link">
                        Administração
                    </a>
                <?php endif; ?>

            </nav>

            <!-- Exibe o ano atual automaticamente -->
            <div class="text-footer-muted mt-1">
                &copy; <?= date('Y') ?> Mini-Loja
            </div>
        </div>

    </div>
</footer>


<!-- ================================================== -->
<!-- JAVASCRIPT DO BOOTSTRAP 5                           -->
<!-- ================================================== -->

<!--
    Importa o JavaScript do Bootstrap pelo CDN.
    Permite o funcionamento de componentes interativos,
    como Navbar responsiva, Modals, Toasts e Alerts.
-->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- ================================================== -->
<!-- JAVASCRIPT PRÓPRIO DO PROJETO                       -->
<!-- ================================================== -->

<!--
    Carrega o arquivo script.js da Mini-Loja.
    Nele ficam as funcionalidades JavaScript próprias do projeto.
-->
<script src="<?= e($base) ?>assets/js/script.js?v=<?= e($jsVer) ?>"></script>

</body>
</html>
