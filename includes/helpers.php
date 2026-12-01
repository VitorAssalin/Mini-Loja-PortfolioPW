<?php
/** Funções auxiliares compartilhadas do back-end PHP (sessão, CSRF, sanitização XSS e PRG). */

/**
 * Inicializa a sessão PHP de forma segura e garante a existência de um token CSRF
 * criptograficamente aleatório por sessão para proteger formulários e requisições POST.
 */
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

/**
 * Sanitiza strings antes da renderização no HTML usando htmlspecialchars().
 * Converte caracteres especiais (<, >, ", ', &) em entidades HTML seguras,
 * prevenindo ataques XSS (Cross-Site Scripting) caso dados maliciosos venham do banco.
 */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Formata número no padrão monetário brasileiro (R$). */
function formatarMoeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

/**
 * Valida o token CSRF recebido via formulário ou JSON com hash_equals() (comparação
 * em tempo constante para evitar timing attacks), garantindo que a requisição partiu do sistema.
 */
function csrfValido(?string $token): bool
{
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Implementa o padrão PRG (Post-Redirect-Get) combinado com mensagens flash:
 * grava um feedback temporário em $_SESSION['flash'] (consumido uma única vez na
 * próxima página) e encerra a execução imediatamente após o header Location.
 */
function redirecionar(string $url, string $mensagem = '', string $tipo = 'info'): never
{
    if ($mensagem !== '') $_SESSION['flash'] = ['type' => $tipo, 'message' => $mensagem];
    header('Location: ' . $url);
    exit;
}
