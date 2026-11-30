<?php
/** Funções auxiliares compartilhadas do back-end PHP. */

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/** Retorna '../' quando o arquivo está em views/ ou actions/, ou '' na raiz. */
function basePath(): string
{
    return in_array(basename(dirname($_SERVER['SCRIPT_FILENAME'])), ['views', 'actions'], true) ? '../' : '';
}

/** Escapa texto para exibição segura no HTML (previne XSS). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Formata número no padrão monetário brasileiro (R$). */
function formatarMoeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

/** Valida o token CSRF enviado pelo formulário ou requisição JSON. */
function csrfValido(?string $token): bool
{
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Salva mensagem flash na sessão (opcional) e redireciona. */
function redirecionar(string $url, string $mensagem = '', string $tipo = 'info'): never
{
    if ($mensagem !== '') $_SESSION['flash'] = ['type' => $tipo, 'message' => $mensagem];
    header('Location: ' . $url);
    exit;
}
