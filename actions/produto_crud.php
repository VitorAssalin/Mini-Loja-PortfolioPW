<?php
/**
 * Controlador CRUD Administrativo de Produtos.
 * Separa consultas de leitura via GET (resposta JSON) das operações de escrita
 * via POST (criar, editar e excluir) usando o padrão PRG (Post-Redirect-Get).
 */

// Barreira de segurança no topo: bloqueia qualquer acesso GET ou POST de visitantes e clientes.
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/conexao.php';

function parsePreco(string $valor): ?float
{
    $limpo = preg_replace('/[^\d.,]/', '', trim($valor)) ?? '';
    if ($limpo === '') return null;
    if (str_contains($limpo, ',')) $limpo = str_replace(['.', ','], ['', '.'], $limpo);
    return is_numeric($limpo) ? round((float) $limpo, 2) : null;
}

/**
 * Restringe imagens a caminhos locais dentro de assets/ (sem path traversal '..')
 * ou URLs http(s) válidas, prevenindo injeção de esquemas perigosos (ex: javascript:).
 */
function validarImagem(string $url): string
{
    $url = trim($url);
    $okLocal = str_starts_with($url, 'assets/') && !str_contains($url, '..');
    $okHttp  = filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url);
    return (($okLocal || $okHttp) && strlen($url) <= 255) ? $url : 'assets/img/placeholder.svg';
}

function responderJson(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];

// 1. Operação READ via GET: retorna listagem completa ou busca individual em JSON.
if ($metodo === 'GET') {
    try {
        if (($_GET['acao'] ?? '') === 'buscar') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) responderJson(['erro' => 'ID inválido.'], 400);
            // Prepared Statement (prepare + execute): garante que o ID seja tratado apenas como dado.
            $stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $prod = $stmt->fetch();
            $prod ? responderJson(['produto' => $prod]) : responderJson(['erro' => 'Produto não encontrado.'], 404);
        }
        responderJson(['produtos' => $pdo->query('SELECT * FROM produtos ORDER BY id DESC')->fetchAll()]);
    } catch (PDOException $e) {
        error_log('Erro GET produtos: ' . $e->getMessage());
        responderJson(['erro' => 'Erro ao consultar produtos.'], 500);
    }
}

// 2. Operações CRUD de escrita via POST (Create, Update e Delete):
// exigem token CSRF válido e seguem o padrão PRG (Post-Redirect-Get) via redirecionar()
// — que envia header('Location: ...') e encerra com exit — evitando reenvio ao atualizar (F5).
if ($metodo === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) redirecionar('../views/admin_produtos.php', 'Token de segurança inválido. Tente novamente.', 'danger');
    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'criar' || $acao === 'editar') {
            $id        = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $nome      = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '');
            $preco     = parsePreco($_POST['preco'] ?? '');
            $estoque   = filter_var($_POST['estoque'] ?? '', FILTER_VALIDATE_INT);
            $imagemUrl = validarImagem($_POST['imagem_url'] ?? '');

            if ($nome === '' || mb_strlen($nome) > 120 || $descricao === '' || !$preco || $preco <= 0 || $estoque === false || $estoque < 0) {
                redirecionar('../views/admin_produtos.php', 'Verifique os campos: nome, descrição, preço (> 0) e estoque (>= 0).', 'danger');
            }
            // CREATE: insere novo produto com Prepared Statement (prepare + execute).
            if ($acao === 'criar') {
                $pdo->prepare('INSERT INTO produtos (nome, descricao, preco, estoque, imagem_url) VALUES (?, ?, ?, ?, ?)')->execute([$nome, $descricao, $preco, $estoque, $imagemUrl]);
                redirecionar('../views/admin_produtos.php', "Produto \"{$nome}\" cadastrado com sucesso!", 'success');
            }
            if (!$id || $id <= 0) redirecionar('../views/admin_produtos.php', 'ID inválido para edição.', 'danger');

            // UPDATE: atualiza apenas o registro correspondente ao ID parametrizado.
            $pdo->prepare('UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, imagem_url = ? WHERE id = ?')->execute([$nome, $descricao, $preco, $estoque, $imagemUrl, $id]);
            redirecionar('../views/admin_produtos.php', "Produto \"{$nome}\" atualizado com sucesso!", 'success');
        }

        // DELETE: remove o produto de forma segura via Prepared Statement.
        if ($acao === 'excluir') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) redirecionar('../views/admin_produtos.php', 'ID inválido para exclusão.', 'danger');
            $stmt = $pdo->prepare('DELETE FROM produtos WHERE id = ?');
            $stmt->execute([$id]);
            $ok = $stmt->rowCount() > 0;
            redirecionar('../views/admin_produtos.php', $ok ? 'Produto excluído com sucesso.' : 'Produto não encontrado.', $ok ? 'success' : 'warning');
        }

        redirecionar('../views/admin_produtos.php', 'Ação desconhecida.', 'warning');
    } catch (PDOException $e) {
        error_log('Erro CRUD produtos: ' . $e->getMessage());
        redirecionar('../views/admin_produtos.php', 'Erro ao processar operação no banco.', 'danger');
    }
}

redirecionar('../views/admin_produtos.php');
