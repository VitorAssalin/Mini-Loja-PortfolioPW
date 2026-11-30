<?php
/**
 * Encerra a sessão do usuário e volta para a vitrine.
 */

require_once __DIR__ . '/../includes/helpers.php';
iniciarSessao();

$_SESSION = [];
session_destroy();

redirecionar('../index.php');
