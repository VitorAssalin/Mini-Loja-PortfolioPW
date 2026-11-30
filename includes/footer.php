<?php
/** Rodapé compartilhado e scripts Bootstrap 5 + JavaScript. */
$base  = basePath();
$jsVer = @filemtime(__DIR__ . '/../assets/js/script.js') ?: '1';
?>
<!-- Fechamento do conteúdo principal aberto no header.php -->
</main>

<!-- Container vazio onde o script.js injeta notificações Toast flutuantes no canto inferior direito -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container"></div>

<!-- Rodapé do site -->
<footer class="site-footer mt-auto py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <!-- Identificação da loja -->
        <div class="text-center text-md-start">
            <div class="fw-semibold text-white"><i class="bi bi-bag-check-fill me-1 text-accent"></i>Mini-Loja</div>
            <p class="mb-0 small text-footer-muted">Sistema web em HTML5, CSS3, Bootstrap 5, JavaScript e PHP/MySQL.</p>
        </div>

        <!-- Links rápidos e copyright -->
        <div class="text-center text-md-end small">
            <nav class="d-inline-flex gap-3">
                <a href="<?= e($base) ?>index.php" class="footer-link">Vitrine</a>
                <a href="<?= e($base) ?>views/carrinho.php" class="footer-link">Carrinho</a>
                <?php if (($_SESSION['usuario_perfil'] ?? '') === 'admin'): ?>
                    <a href="<?= e($base) ?>views/admin_produtos.php" class="footer-link">Administração</a>
                <?php endif; ?>
            </nav>
            <div class="text-footer-muted mt-1">&copy; <?= date('Y') ?> Mini-Loja</div>
        </div>
    </div>
</footer>

<!-- Scripts: Bootstrap Bundle (modais, dropdowns, toasts) e lógica customizada da loja -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e($base) ?>assets/js/script.js?v=<?= e($jsVer) ?>"></script>
</body>
</html>
