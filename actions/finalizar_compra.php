<?php
/**
 * Endpoint de Finalização de Compra (POST JSON).
 * Valida o carrinho no servidor e executa a baixa de estoque dentro de uma
 * transação SQL atômica, impedindo compras acima do saldo real disponível.
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/conexao.php';
iniciarSessao();

function responderCheckoutJson(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados);
    exit;
}

// Exige método HTTP POST, ação explícita e token CSRF válido no corpo JSON.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderCheckoutJson(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);

$json = json_decode(file_get_contents('php://input') ?: '', true) ?? [];
if (($json['acao'] ?? '') !== 'finalizar_compra') responderCheckoutJson(['sucesso' => false, 'erro' => 'Ação inválida.'], 400);
if (!csrfValido($json['csrf_token'] ?? '')) responderCheckoutJson(['sucesso' => false, 'erro' => 'Token de segurança inválido. Atualize a página.'], 403);

$itens = $json['itens'] ?? [];
if (!is_array($itens) || !$itens) responderCheckoutJson(['sucesso' => false, 'erro' => 'O carrinho está vazio.'], 400);

// Sanitiza IDs e quantidades vindos do localStorage, consolida itens repetidos
// e ordena os IDs (ksort) para evitar deadlocks em compras simultâneas no MySQL.
$pedido = [];
foreach ($itens as $item) {
    $id  = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
    $qtd = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id <= 0 || !$qtd || $qtd <= 0) responderCheckoutJson(['sucesso' => false, 'erro' => 'Item inválido no carrinho.'], 400);
    $pedido[$id] = ($pedido[$id] ?? 0) + $qtd;
}
ksort($pedido);

try {
    // Inicia transação ACID: garante que ou todos os itens tenham estoque descontado,
    // ou nenhuma alteração parcial seja gravada caso falte estoque em algum produto.
    $pdo->beginTransaction();
    // FOR UPDATE bloqueia as linhas consultadas até o commit/rollback, evitando condição de corrida (race condition).
    $stmtSelect = $pdo->prepare('SELECT nome, estoque FROM produtos WHERE id = ? FOR UPDATE');
    // A cláusula "AND estoque >= ?" atua como dupla trava atômica contra estoque negativo.
    $stmtUpdate = $pdo->prepare('UPDATE produtos SET estoque = estoque - ? WHERE id = ? AND estoque >= ?');

    foreach ($pedido as $id => $qtd) {
        $stmtSelect->execute([$id]);
        $prod = $stmtSelect->fetch();

        if (!$prod) {
            $pdo->rollBack();
            responderCheckoutJson(['sucesso' => false, 'erro' => "Produto #{$id} não encontrado."], 404);
        }
        if ((int) $prod['estoque'] < $qtd) {
            $pdo->rollBack();
            responderCheckoutJson(['sucesso' => false, 'erro' => "Estoque insuficiente para \"{$prod['nome']}\" (disponível: {$prod['estoque']} un.)."], 409);
        }
        $stmtUpdate->execute([$qtd, $id, $qtd]);
    }

    $pdo->commit();
    responderCheckoutJson(['sucesso' => true, 'mensagem' => 'Compra finalizada e estoque atualizado!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Erro checkout: ' . $e->getMessage());
    responderCheckoutJson(['sucesso' => false, 'erro' => 'Erro interno ao atualizar o estoque.'], 500);
}
