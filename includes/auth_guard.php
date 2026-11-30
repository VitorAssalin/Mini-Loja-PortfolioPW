<?php
/**
 * Proteção de rota: exige usuário autenticado com perfil 'admin'.
 */

require_once __DIR__ . '/helpers.php';
iniciarSessao();

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
    redirecionar(basePath() . 'index.php', 'Acesso negado. Área restrita a administradores.', 'danger');
}
