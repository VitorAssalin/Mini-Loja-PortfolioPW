/**
 * Mini-Loja — JavaScript Front-End (ES6+)
 * 1. Utilitários e Toast | 2. Máscara e Validação | 3. Carrinho (localStorage + Fetch) | 4. Modais e Admin
 */
(() => {
    'use strict';

    const CHAVE_CARRINHO = 'mini_loja_cart';
    const REGEX_EMAIL    = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    const $id            = (id) => document.getElementById(id);
    const basePath       = () => document.body.dataset.basePath || '';

    // 1. Utilitários e Notificação Toast (Bootstrap 5)
    const formatBRL  = (v) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(v) || 0);
    const parsePreco = (s) => parseFloat(String(s || '').replace(/[^\d,]/g, '').replace(',', '.')) || 0;
    const imgUrl     = (u) => {
        const limpa = (u || '').trim();
        return !limpa ? `${basePath()}assets/img/placeholder.svg` : (/^https?:\/\//i.test(limpa) ? limpa : `${basePath()}${limpa.replace(/^\/+/, '')}`);
    };
    const escapeHtml = (t) => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };

    function showToast(mensagem, tipo = 'success') {
        const container = $id('toast-container');
        if (!container || typeof bootstrap === 'undefined') return;
        const cor = tipo === 'warning' ? 'text-bg-warning' : tipo === 'danger' ? 'text-bg-danger' : 'text-bg-primary';
        const el  = document.createElement('div');
        el.className = `toast align-items-center ${cor} border-0`;
        el.innerHTML = `<div class="d-flex"><div class="toast-body">${escapeHtml(mensagem)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
        container.appendChild(el);
        el.addEventListener('hidden.bs.toast', () => el.remove());
        new bootstrap.Toast(el, { delay: 2500 }).show();
    }

    // 2. Máscara Monetária e Validação de Formulários
    function initMascaraEValidacao() {
        document.querySelectorAll('[data-mask="moeda"]').forEach((input) => {
            input.addEventListener('input', () => {
                const dig = input.value.replace(/\D/g, '');
                input.value = dig ? (parseInt(dig, 10) / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) : '';
            });
        });

        const marcar = (campo, ok) => {
            if (!campo) return ok;
            campo.classList.toggle('is-invalid', !ok);
            campo.classList.toggle('is-valid', ok);
            return ok;
        };

        const validar = (form) => {
            const tipo = form.dataset.validate;
            const q    = (sel) => form.querySelector(sel);

            if (tipo === 'login') {
                const emailEl = q('#login-email'), ok = REGEX_EMAIL.test(emailEl.value.trim());
                if (!ok && q('#login-email-feedback')) q('#login-email-feedback').textContent = 'Informe um endereço de e-mail válido.';
                return [marcar(emailEl, ok), marcar(q('#login-senha'), q('#login-senha').value.trim().length > 0)].every(Boolean);
            }
            if (tipo === 'cadastro' || tipo === 'usuario') {
                const p = tipo === 'cadastro' ? 'cadastro' : 'usuario';
                const senha = q(`#${p}-senha`).value;
                const checks = [
                    marcar(q(`#${p}-nome`), q(`#${p}-nome`).value.trim().length >= 2),
                    marcar(q(`#${p}-email`), REGEX_EMAIL.test(q(`#${p}-email`).value.trim())),
                    marcar(q(`#${p}-senha`), senha.length >= 6),
                    marcar(q(`#${p}-confirmar-senha`), senha.length >= 6 && q(`#${p}-confirmar-senha`).value === senha),
                ];
                if (tipo === 'usuario') checks.push(marcar(q('#usuario-perfil'), ['admin', 'cliente'].includes(q('#usuario-perfil').value)));
                return checks.every(Boolean);
            }
            if (tipo === 'produto') {
                const est = q('#produto-estoque');
                return [
                    marcar(q('#produto-nome'), q('#produto-nome').value.trim().length > 0),
                    marcar(q('#produto-preco'), parsePreco(q('#produto-preco').value) > 0),
                    marcar(est, est.value !== '' && Number.isInteger(Number(est.value)) && Number(est.value) >= 0),
                    marcar(q('#produto-descricao'), q('#produto-descricao').value.trim().length > 0),
                ].every(Boolean);
            }
            return true;
        };

        // Verifica no banco (via Fetch) se o e-mail do login está cadastrado
        async function verificarEmailNoBanco(emailInput) {
            const valor = emailInput.value.trim(), fb = $id('login-email-feedback');
            if (!REGEX_EMAIL.test(valor)) {
                if (fb) fb.textContent = 'Informe um endereço de e-mail válido.';
                return marcar(emailInput, false);
            }
            try {
                const dados = await (await fetch(`${basePath()}actions/login_action.php?verificar_email=${encodeURIComponent(valor)}`)).json();
                if (!dados.existe) {
                    if (fb) fb.textContent = 'E-mail não cadastrado.';
                    return marcar(emailInput, false);
                }
                return marcar(emailInput, true);
            } catch { return true; }
        }

        const loginEmail = $id('login-email');
        loginEmail?.addEventListener('blur', () => verificarEmailNoBanco(loginEmail));

        document.querySelectorAll('form[data-validate]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                if (!validar(form)) { e.preventDefault(); form.querySelector('.is-invalid')?.focus(); return; }
                if (form.dataset.validate === 'login' && loginEmail) {
                    e.preventDefault();
                    (await verificarEmailNoBanco(loginEmail)) ? form.submit() : loginEmail.focus();
                }
            });
            form.addEventListener('input', () => { if (form.querySelector('.is-invalid')) validar(form); });
        });
    }

    // 3. Carrinho de Compras (localStorage + Fetch API)
    const lerCarrinho = () => { try { const d = JSON.parse(localStorage.getItem(CHAVE_CARRINHO) || '[]'); return Array.isArray(d) ? d : []; } catch { return []; } };

    function salvarCarrinho(cart) {
        localStorage.setItem(CHAVE_CARRINHO, JSON.stringify(cart));
        if ($id('cart-badge')) $id('cart-badge').textContent = String(cart.reduce((s, i) => s + Number(i.quantidade || 0), 0));
    }

    function adicionarAoCarrinho(prod) {
        if (!prod.id || prod.estoque <= 0) return showToast('Produto indisponível em estoque.', 'warning');
        const cart = lerCarrinho(), item = cart.find((i) => Number(i.id) === prod.id);
        if (item) {
            if (item.quantidade >= prod.estoque) return showToast(`Limite de estoque atingido (${prod.estoque} un.).`, 'warning');
            item.quantidade += 1;
            Object.assign(item, { nome: prod.nome, preco: prod.preco, estoque: prod.estoque, imagem: prod.imagem });
        } else {
            cart.push({ ...prod, quantidade: 1 });
        }
        salvarCarrinho(cart);
        showToast(`"${prod.nome}" adicionado ao carrinho!`);
    }

    function renderizarCarrinho() {
        const vazio = $id('cart-empty-state'), conteudo = $id('cart-content'), tbody = $id('cart-items-body');
        if (!vazio || !conteudo || !tbody) return;

        const cart = lerCarrinho();
        vazio.classList.toggle('d-none', cart.length > 0);
        conteudo.classList.toggle('d-none', cart.length === 0);
        if (!cart.length) return (tbody.innerHTML = '');

        let totalQtd = 0, totalVal = 0;
        const fallback = escapeHtml(`${basePath()}assets/img/placeholder.svg`);

        tbody.innerHTML = cart.map((item) => {
            const qtd = Math.max(1, Math.min(Number(item.quantidade) || 1, Number(item.estoque) || 999));
            const sub = qtd * Number(item.preco);
            totalQtd += qtd;
            totalVal += sub;
            return `<tr>
                <td class="ps-4"><div class="d-flex align-items-center gap-3">
                    <img src="${escapeHtml(imgUrl(item.imagem))}" alt="${escapeHtml(item.nome)}" class="cart-thumb rounded-2" onerror="this.src='${fallback}'">
                    <div><div class="fw-semibold">${escapeHtml(item.nome)}</div><small class="text-muted">Disponível: ${Number(item.estoque)} un.</small></div>
                </div></td>
                <td class="text-nowrap">${formatBRL(item.preco)}</td>
                <td class="text-center"><div class="input-group input-group-sm mx-auto cart-qty-group">
                    <button type="button" class="btn btn-outline-secondary btn-qty-dec" data-id="${item.id}"><i class="bi bi-dash"></i></button>
                    <input type="number" class="form-control text-center input-qty-item" data-id="${item.id}" min="1" max="${item.estoque}" value="${qtd}">
                    <button type="button" class="btn btn-outline-secondary btn-qty-inc" data-id="${item.id}"><i class="bi bi-plus"></i></button>
                </div></td>
                <td class="text-end fw-bold text-nowrap">${formatBRL(sub)}</td>
                <td class="text-end pe-4"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-cart" data-id="${item.id}" title="Remover"><i class="bi bi-trash"></i></button></td>
            </tr>`;
        }).join('');

        $id('cart-total-qty').textContent        = String(totalQtd);
        $id('cart-subtotal').textContent         = formatBRL(totalVal);
        $id('cart-total').textContent            = formatBRL(totalVal);
        $id('cart-items-count-text').textContent = `${totalQtd} ${totalQtd === 1 ? 'item' : 'itens'}`;
    }

    function alterarQuantidade(id, novaQtd) {
        const cart = lerCarrinho(), item = cart.find((i) => Number(i.id) === id);
        if (!item) return;
        const max = Math.max(1, Number(item.estoque) || 1);
        if (novaQtd > max) showToast(`Quantidade ajustada ao estoque máximo (${max} un.).`, 'warning');
        item.quantidade = Math.max(1, Math.min(novaQtd || 1, max));
        salvarCarrinho(cart);
        renderizarCarrinho();
    }

    function initCarrinho() {
        salvarCarrinho(lerCarrinho());
        renderizarCarrinho();

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-add-cart, .btn-qty-dec, .btn-qty-inc, .btn-remove-cart');
            if (!btn) return;
            const id = Number(btn.dataset.id);

            if (btn.classList.contains('btn-add-cart')) {
                adicionarAoCarrinho({ id, nome: btn.dataset.nome || '', preco: Number(btn.dataset.preco), estoque: Number(btn.dataset.estoque), imagem: btn.dataset.imagem || 'assets/img/placeholder.svg' });
            } else if (btn.classList.contains('btn-remove-cart')) {
                salvarCarrinho(lerCarrinho().filter((i) => Number(i.id) !== id));
                renderizarCarrinho();
                showToast('Item removido do carrinho.', 'warning');
            } else {
                const item = lerCarrinho().find((i) => Number(i.id) === id);
                const prox = item ? item.quantidade + (btn.classList.contains('btn-qty-inc') ? 1 : -1) : 0;
                if (prox >= 1) alterarQuantidade(id, prox);
            }
        });

        $id('cart-items-body')?.addEventListener('change', (e) => {
            const input = e.target.closest('.input-qty-item');
            if (input) alterarQuantidade(Number(input.dataset.id), Number(input.value));
        });

        $id('btn-limpar-carrinho')?.addEventListener('click', () => {
            salvarCarrinho([]); renderizarCarrinho(); showToast('Carrinho esvaziado.', 'warning');
        });

        // Finalizar pedido via Fetch API (baixa o estoque no MySQL)
        const btnFinalizar = $id('btn-finalizar-pedido');
        btnFinalizar?.addEventListener('click', async () => {
            const cart = lerCarrinho(), erroBox = $id('cart-checkout-error');
            erroBox.classList.add('d-none');
            if (!cart.length) return showToast('Seu carrinho está vazio.', 'warning');

            const textoOriginal = btnFinalizar.innerHTML;
            btnFinalizar.disabled = true;
            btnFinalizar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processando...';

            try {
                const resp = await fetch(`${basePath()}actions/finalizar_compra.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ acao: 'finalizar_compra', csrf_token: document.body.dataset.csrfToken || '', itens: cart.map(({ id, quantidade }) => ({ id: Number(id), quantidade: Number(quantidade) })) }),
                });
                const dados = await resp.json();
                if (!resp.ok || !dados.sucesso) {
                    erroBox.textContent = dados.erro || 'Não foi possível finalizar o pedido.';
                    erroBox.classList.remove('d-none');
                    return showToast(erroBox.textContent, 'danger');
                }
                salvarCarrinho([]);
                renderizarCarrinho();
                bootstrap.Modal.getOrCreateInstance($id('modalPedidoFinalizado')).show();
            } catch {
                erroBox.textContent = 'Erro de comunicação com o servidor.';
                erroBox.classList.remove('d-none');
            } finally {
                btnFinalizar.disabled = false;
                btnFinalizar.innerHTML = textoOriginal;
            }
        });
    }

    // 4. Modais e Painel Administrativo
    function initModaisEAdmin() {
        $id('modalDetalhesProduto')?.addEventListener('show.bs.modal', ({ relatedTarget: btn }) => {
            if (!btn) return;
            const d = btn.dataset, estoque = Number(d.estoque || 0);
            $id('modal-produto-imagem').src            = imgUrl(d.imagem);
            $id('modal-produto-nome').textContent      = d.nome;
            $id('modal-produto-descricao').textContent = d.descricao;
            $id('modal-produto-preco').textContent     = formatBRL(d.preco);
            $id('modal-produto-estoque-badge').textContent = estoque > 0 ? `Em estoque: ${estoque} un.` : 'Produto esgotado';
            $id('modal-produto-estoque-badge').className   = `badge mb-2 ${estoque > 0 ? 'bg-success' : 'bg-secondary'}`;
            const addBtn = $id('modal-btn-add-cart');
            Object.assign(addBtn.dataset, { id: d.id, nome: d.nome, preco: d.preco, estoque: d.estoque, imagem: d.imagem });
            addBtn.disabled = estoque <= 0;
        });

        const form = $id('form-produto');
        if (form) {
            const cancelar = $id('btn-cancelar-edicao');
            const limparClasses = () => form.querySelectorAll('.is-invalid, .is-valid').forEach((el) => el.classList.remove('is-invalid', 'is-valid'));

            document.querySelectorAll('.btn-editar-produto').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const d = btn.dataset;
                    limparClasses();
                    $id('produto-acao').value = 'editar'; $id('produto-id').value = d.id;
                    $id('produto-nome').value = d.nome;   $id('produto-preco').value = d.preco;
                    $id('produto-estoque').value = d.estoque; $id('produto-imagem').value = d.imagem;
                    $id('produto-descricao').value = d.descricao;
                    $id('form-produto-titulo').textContent = `Editar Produto #${d.id}`;
                    $id('btn-salvar-texto').textContent    = 'Salvar Alterações';
                    cancelar.classList.remove('d-none');
                    form.scrollIntoView({ behavior: 'smooth' });
                });
            });

            cancelar?.addEventListener('click', () => {
                form.reset(); limparClasses();
                $id('produto-acao').value = 'criar'; $id('produto-id').value = '';
                $id('form-produto-titulo').textContent = 'Novo Produto';
                $id('btn-salvar-texto').textContent    = 'Cadastrar Produto';
                cancelar.classList.add('d-none');
            });
        }

        $id('modalConfirmarExclusao')?.addEventListener('show.bs.modal', ({ relatedTarget: btn }) => {
            if (!btn) return;
            $id('id-produto-exclusao').value = btn.dataset.id;
            $id('nome-produto-exclusao').textContent = btn.dataset.nome;
        });

        $id('modalConfirmarExclusaoUsuario')?.addEventListener('show.bs.modal', ({ relatedTarget: btn }) => {
            if (!btn) return;
            $id('id-usuario-exclusao').value = btn.dataset.id;
            $id('nome-usuario-exclusao').textContent = btn.dataset.nome;
            $id('email-usuario-exclusao').textContent = btn.dataset.email || '';
        });
    }

    document.addEventListener('DOMContentLoaded', () => { initMascaraEValidacao(); initCarrinho(); initModaisEAdmin(); });
})();
