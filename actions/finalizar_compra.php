<?php
/** Finalização de compra (POST JSON) com baixa transacional de estoque. */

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderCheckoutJson(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);

$json = json_decode(file_get_contents('php://input') ?: '', true) ?? [];
if (($json['acao'] ?? '') !== 'finalizar_compra') responderCheckoutJson(['sucesso' => false, 'erro' => 'Ação inválida.'], 400);
if (!csrfValido($json['csrf_token'] ?? '')) responderCheckoutJson(['sucesso' => false, 'erro' => 'Token de segurança inválido. Atualize a página.'], 403);

$itens = $json['itens'] ?? [];
if (!is_array($itens) || !$itens) responderCheckoutJson(['sucesso' => false, 'erro' => 'O carrinho está vazio.'], 400);

// Agrupa quantidades por ID e ordena para evitar deadlocks
$pedido = [];
foreach ($itens as $item) {
    $id  = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
    $qtd = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id <= 0 || !$qtd || $qtd <= 0) responderCheckoutJson(['sucesso' => false, 'erro' => 'Item inválido no carrinho.'], 400);
    $pedido[$id] = ($pedido[$id] ?? 0) + $qtd;
}
ksort($pedido);

try {
    $pdo->beginTransaction();
    $stmtSelect = $pdo->prepare('SELECT nome, estoque FROM produtos WHERE id = ? FOR UPDATE');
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
