<?php
/**
 * Controlador de Encerramento de Sessão (Logout).
 */

require_once __DIR__ . '/../includes/helpers.php';
iniciarSessao();

// Esvazia todas as variáveis armazenadas na sessão em memória (usuario_id, usuario_perfil, etc.)
// e destrói o arquivo/registro da sessão no servidor para invalidar o acesso definitivamente.
$_SESSION = [];
session_destroy();

redirecionar('../index.php');
