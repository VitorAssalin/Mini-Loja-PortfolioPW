<?php
/**
 * Guardião de Rotas (Middleware de Controle de Acesso no Servidor).
 *
 * Deve ser incluído no topo de todas as páginas e controladores administrativos.
 * Como a ocultação de links no front-end (navbar) é apenas visual, esta barreira
 * no back-end garante que nenhum visitante ou usuário 'cliente' acesse rotas
 * restritas digitando a URL diretamente ou enviando requisições HTTP forjadas.
 */

require_once __DIR__ . '/helpers.php';
iniciarSessao();

// Dupla validação na $_SESSION:
// 1) Verifica se há sessão autenticada ('usuario_id');
// 2) Exige que o perfil armazenado no servidor seja estritamente 'admin'.
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
    redirecionar(basePath() . 'index.php', 'Acesso negado. Área restrita a administradores.', 'danger');
}
