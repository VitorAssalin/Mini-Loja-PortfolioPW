<?php
/** Rodapé compartilhado e scripts Bootstrap 5 + JavaScript. */
$base  = basePath();
$jsVer = @filemtime(__DIR__ . '/../assets/js/script.js') ?: '1';
?>
</main>

<!-- Container de notificações Toast (Bootstrap 5) -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container"></div>

<footer class="site-footer mt-auto py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <div class="text-center text-md-start">
            <div class="fw-semibold text-white"><i class="bi bi-bag-check-fill me-1 text-accent"></i>Mini-Loja</div>
            <p class="mb-0 small text-footer-muted">Sistema web em HTML5, CSS3, Bootstrap 5, JavaScript e PHP/MySQL.</p>
        </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e($base) ?>assets/js/script.js?v=<?= e($jsVer) ?>"></script>
</body>
</html>
