/**
 * Mini-Loja — Demonstração Estática para GitHub Pages (localStorage)
 * Simula catálogo, busca, carrinho com baixa de estoque e CRUD administrativo.
 */
(() => {
    'use strict';

    const CHAVE_PRODUTOS = 'mini_loja_demo_produtos';
    const CHAVE_CARRINHO = 'mini_loja_demo_cart';
    const $id = (id) => document.getElementById(id);

    const PRODUTOS_INICIAIS = [
        {
            id: 6,
            nome: 'Suporte Articulado para Notebook',
            descricao: 'Base ergonômica em liga de alumínio dobrável com 6 níveis de ajuste de inclinação, almofadas antiderrapantes em silicone e bolsa protetora.',
            preco: 129.90,
            estoque: 40,
            imagem_url: 'assets/img/produto-6.svg',
        },
        {
            id: 5,
            nome: 'Hub USB-C Multifuncional 8 em 1',
            descricao: 'Adaptador em alumínio anodizado com saída HDMI 4K@60Hz, 3 portas USB 3.0, leitor de cartão SD/microSD, RJ45 Gigabit e Power Delivery 100W.',
            preco: 189.90,
            estoque: 30,
            imagem_url: 'assets/img/produto-5.svg',
        },
        {
            id: 4,
            nome: 'Monitor Ultrawide 29" Full HD',
            descricao: 'Tela IPS de 29 polegadas proporção 21:9, taxa de atualização de 100Hz, cobertura sRGB 99% e suporte ajustável em altura e inclinação.',
            preco: 1299.00,
            estoque: 7,
            imagem_url: 'assets/img/produto-4.svg',
        },
        {
            id: 3,
            nome: 'Headset Studio Surround 7.1',
            descricao: 'Fone circumaural com drivers de 50mm, almofadas em espuma de memória, microfone removível com cancelamento de ruído e cabo trançado.',
            preco: 429.00,
            estoque: 12,
            imagem_url: 'assets/img/produto-3.svg',
        },
        {
            id: 2,
            nome: 'Mouse Sem Fio Ergonômico Pro',
            descricao: 'Mouse sem fio de alta precisão com sensor óptico de 16.000 DPI, conexão dual-mode (2.4GHz + Bluetooth) e bateria recarregável USB-C.',
            preco: 219.50,
            estoque: 25,
            imagem_url: 'assets/img/produto-2.svg',
        },
        {
            id: 1,
            nome: 'Teclado Mecânico Compacto RGB',
            descricao: 'Teclado mecânico layout 75% com switches táteis silenciosos, keycaps em PBT double-shot e iluminação RGB configurável via software.',
            preco: 349.90,
            estoque: 18,
            imagem_url: 'assets/img/produto-1.svg',
        },
    ];

    const formatBRL = (v) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(v) || 0);
    const formatNumBR = (v) => (Number(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const parsePreco = (s) => parseFloat(String(s || '').replace(/[^\d,]/g, '').replace(',', '.')) || 0;
    const escapeHtml = (t) => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };
    const imgUrl = (u) => {
        const limpa = (u || '').trim();
        if (!limpa) return 'assets/img/placeholder.svg';
        if (/^https?:\/\//i.test(limpa)) return limpa;
        return limpa.replace(/^\/+/, '');
    };

    function showToast(mensagem, tipo = 'success') {
        const container = $id('toast-container');
        if (!container || typeof bootstrap === 'undefined') return;
        const cor = tipo === 'warning' ? 'text-bg-warning' : tipo === 'danger' ? 'text-bg-danger' : 'text-bg-primary';
        const el = document.createElement('div');
        el.className = `toast align-items-center ${cor} border-0`;
        el.innerHTML = `<div class="d-flex"><div class="toast-body">${escapeHtml(mensagem)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
        container.appendChild(el);
        el.addEventListener('hidden.bs.toast', () => el.remove());
        new bootstrap.Toast(el, { delay: 2500 }).show();
    }

    // Persistência local de produtos e carrinho
    function lerProdutos() {
        try {
            const raw = localStorage.getItem(CHAVE_PRODUTOS);
            if (!raw) {
                const copia = PRODUTOS_INICIAIS.map((p) => ({ ...p }));
                localStorage.setItem(CHAVE_PRODUTOS, JSON.stringify(copia));
                return copia;
            }
            const dados = JSON.parse(raw);
            return Array.isArray(dados) ? dados : PRODUTOS_INICIAIS.map((p) => ({ ...p }));
        } catch {
            return PRODUTOS_INICIAIS.map((p) => ({ ...p }));
        }
    }

    function salvarProdutos(lista) {
        localStorage.setItem(CHAVE_PRODUTOS, JSON.stringify(lista));
    }

    function lerCarrinho() {
        try {
            const d = JSON.parse(localStorage.getItem(CHAVE_CARRINHO) || '[]');
            return Array.isArray(d) ? d : [];
        } catch {
            return [];
        }
    }

    function salvarCarrinho(cart) {
        localStorage.setItem(CHAVE_CARRINHO, JSON.stringify(cart));
        const badge = $id('cart-badge');
        if (badge) badge.textContent = String(cart.reduce((s, i) => s + Number(i.quantidade || 0), 0));
    }

    function adicionarAoCarrinho(id) {
        const prod = lerProdutos().find((p) => Number(p.id) === Number(id));
        if (!prod || prod.estoque <= 0) return showToast('Produto indisponível em estoque.', 'warning');
        const cart = lerCarrinho();
        const item = cart.find((i) => Number(i.id) === Number(prod.id));
        if (item) {
            if (item.quantidade >= prod.estoque) return showToast(`Limite de estoque atingido (${prod.estoque} un.).`, 'warning');
            item.quantidade += 1;
        } else {
            cart.push({ id: prod.id, quantidade: 1 });
        }
        salvarCarrinho(cart);
        showToast(`"${prod.nome}" adicionado ao carrinho!`);
    }

    // Página 1: Vitrine
    function initVitrine() {
        const grid = $id('vitrine-grid');
        if (!grid) return;

        const campoBusca = $id('campo-busca');
        const btnLimpar = $id('btn-limpar-busca');
        const titulo = $id('catalogo-titulo');
        const contador = $id('catalogo-contador');
        const vazio = $id('vitrine-vazia');

        function render(termo = '') {
            const busca = termo.trim().toLowerCase();
            const todos = lerProdutos();
            const filtrados = busca
                ? todos.filter((p) => p.nome.toLowerCase().includes(busca) || p.descricao.toLowerCase().includes(busca))
                : todos;

            titulo.textContent = busca ? `Resultados para "${termo.trim()}"` : 'Catálogo de Produtos';
            contador.textContent = `${filtrados.length} ${filtrados.length === 1 ? 'produto disponível' : 'produtos encontrados'}`;
            btnLimpar.classList.toggle('d-none', !busca);
            vazio.classList.toggle('d-none', filtrados.length > 0);

            grid.innerHTML = filtrados.map((p) => {
                const resumo = p.descricao.length > 105 ? `${p.descricao.slice(0, 102)}...` : p.descricao;
                const est = Number(p.estoque);
                return `<div class="col">
                    <article class="card product-card h-100 border-0 shadow-sm">
                        <div class="product-img-wrapper position-relative overflow-hidden">
                            <img src="${escapeHtml(imgUrl(p.imagem_url))}" class="card-img-top product-img" alt="${escapeHtml(p.nome)}" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
                            <span class="badge position-absolute top-0 end-0 m-3 ${est > 0 ? 'bg-success' : 'bg-secondary'}">
                                ${est > 0 ? `Estoque: ${est}` : 'Esgotado'}
                            </span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h3 class="card-title h5 fw-bold mb-2">${escapeHtml(p.nome)}</h3>
                            <p class="card-text text-muted small flex-grow-1">${escapeHtml(resumo)}</p>
                            <div class="pt-3 border-top mt-2">
                                <div class="product-price fw-bold fs-5 mb-3">${formatBRL(p.preco)}</div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary flex-fill btn-detalhes-produto"
                                        data-bs-toggle="modal" data-bs-target="#modalDetalhesProduto" data-id="${p.id}">
                                        <i class="bi bi-eye me-1"></i>Detalhes
                                    </button>
                                    <button type="button" class="btn btn-primary flex-fill btn-add-cart" data-id="${p.id}" ${est > 0 ? '' : 'disabled'}>
                                        <i class="bi bi-cart-plus me-1"></i>${est > 0 ? 'Adicionar' : 'Indisponível'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>`;
            }).join('');
        }

        $id('form-busca-demo')?.addEventListener('submit', (e) => {
            e.preventDefault();
            render(campoBusca.value);
        });
        campoBusca?.addEventListener('input', () => render(campoBusca.value));
        const limpar = () => { campoBusca.value = ''; render(''); };
        btnLimpar?.addEventListener('click', limpar);
        $id('btn-ver-todos')?.addEventListener('click', limpar);

        $id('modalDetalhesProduto')?.addEventListener('show.bs.modal', ({ relatedTarget: btn }) => {
            if (!btn) return;
            const p = lerProdutos().find((x) => Number(x.id) === Number(btn.dataset.id));
            if (!p) return;
            const est = Number(p.estoque);
            $id('modal-produto-imagem').src = imgUrl(p.imagem_url);
            $id('modal-produto-nome').textContent = p.nome;
            $id('modal-produto-descricao').textContent = p.descricao;
            $id('modal-produto-preco').textContent = formatBRL(p.preco);
            $id('modal-produto-estoque-badge').textContent = est > 0 ? `Em estoque: ${est} un.` : 'Produto esgotado';
            $id('modal-produto-estoque-badge').className = `badge mb-2 ${est > 0 ? 'bg-success' : 'bg-secondary'}`;
            const addBtn = $id('modal-btn-add-cart');
            addBtn.dataset.id = String(p.id);
            addBtn.disabled = est <= 0;
        });

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-add-cart');
            if (btn) adicionarAoCarrinho(Number(btn.dataset.id));
        });

        render();
    }

    // Página 2: Carrinho
    function initCarrinho() {
        const tbody = $id('cart-items-body');
        if (!tbody) return;

        const vazio = $id('cart-empty-state');
        const conteudo = $id('cart-content');
        const erroBox = $id('cart-checkout-error');

        function render() {
            const produtos = lerProdutos();
            const cartBruto = lerCarrinho();
            const cart = cartBruto.filter((i) => produtos.some((p) => Number(p.id) === Number(i.id)));
            if (cart.length !== cartBruto.length) salvarCarrinho(cart);

            vazio.classList.toggle('d-none', cart.length > 0);
            conteudo.classList.toggle('d-none', cart.length === 0);
            if (!cart.length) return (tbody.innerHTML = '');

            let totalQtd = 0;
            let totalVal = 0;

            tbody.innerHTML = cart.map((item) => {
                const p = produtos.find((x) => Number(x.id) === Number(item.id));
                const max = Math.max(1, Number(p.estoque) || 1);
                const qtd = Math.max(1, Math.min(Number(item.quantidade) || 1, max));
                const sub = qtd * Number(p.preco);
                totalQtd += qtd;
                totalVal += sub;
                return `<tr>
                    <td class="ps-4"><div class="d-flex align-items-center gap-3">
                        <img src="${escapeHtml(imgUrl(p.imagem_url))}" alt="${escapeHtml(p.nome)}" class="cart-thumb rounded-2" onerror="this.src='assets/img/placeholder.svg'">
                        <div><div class="fw-semibold">${escapeHtml(p.nome)}</div><small class="text-muted">Disponível: ${Number(p.estoque)} un.</small></div>
                    </div></td>
                    <td class="text-nowrap">${formatBRL(p.preco)}</td>
                    <td class="text-center"><div class="input-group input-group-sm mx-auto cart-qty-group">
                        <button type="button" class="btn btn-outline-secondary btn-qty-dec" data-id="${p.id}"><i class="bi bi-dash"></i></button>
                        <input type="number" class="form-control text-center input-qty-item" data-id="${p.id}" min="1" max="${max}" value="${qtd}">
                        <button type="button" class="btn btn-outline-secondary btn-qty-inc" data-id="${p.id}"><i class="bi bi-plus"></i></button>
                    </div></td>
                    <td class="text-end fw-bold text-nowrap">${formatBRL(sub)}</td>
                    <td class="text-end pe-4"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-cart" data-id="${p.id}" title="Remover"><i class="bi bi-trash"></i></button></td>
                </tr>`;
            }).join('');

            $id('cart-total-qty').textContent = String(totalQtd);
            $id('cart-subtotal').textContent = formatBRL(totalVal);
            $id('cart-total').textContent = formatBRL(totalVal);
            $id('cart-items-count-text').textContent = `${totalQtd} ${totalQtd === 1 ? 'item' : 'itens'}`;
        }

        function alterarQtd(id, novaQtd) {
            const p = lerProdutos().find((x) => Number(x.id) === id);
            const cart = lerCarrinho();
            const item = cart.find((i) => Number(i.id) === id);
            if (!p || !item) return;
            const max = Math.max(1, Number(p.estoque) || 1);
            if (novaQtd > max) showToast(`Quantidade ajustada ao estoque máximo (${max} un.).`, 'warning');
            item.quantidade = Math.max(1, Math.min(novaQtd || 1, max));
            salvarCarrinho(cart);
            render();
        }

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-qty-dec, .btn-qty-inc, .btn-remove-cart');
            if (!btn) return;
            const id = Number(btn.dataset.id);
            if (btn.classList.contains('btn-remove-cart')) {
                salvarCarrinho(lerCarrinho().filter((i) => Number(i.id) !== id));
                render();
                showToast('Item removido do carrinho.', 'warning');
            } else {
                const item = lerCarrinho().find((i) => Number(i.id) === id);
                const prox = item ? item.quantidade + (btn.classList.contains('btn-qty-inc') ? 1 : -1) : 0;
                if (prox >= 1) alterarQtd(id, prox);
            }
        });

        tbody.addEventListener('change', (e) => {
            const input = e.target.closest('.input-qty-item');
            if (input) alterarQtd(Number(input.dataset.id), Number(input.value));
        });

        $id('btn-limpar-carrinho')?.addEventListener('click', () => {
            salvarCarrinho([]);
            render();
            showToast('Carrinho esvaziado.', 'warning');
        });

        $id('btn-finalizar-pedido')?.addEventListener('click', () => {
            erroBox.classList.add('d-none');
            const cart = lerCarrinho();
            if (!cart.length) return showToast('Seu carrinho está vazio.', 'warning');

            const produtos = lerProdutos();
            for (const item of cart) {
                const p = produtos.find((x) => Number(x.id) === Number(item.id));
                if (!p || Number(p.estoque) < Number(item.quantidade)) {
                    erroBox.textContent = `Estoque insuficiente para "${p ? p.nome : 'produto'}".`;
                    erroBox.classList.remove('d-none');
                    return showToast(erroBox.textContent, 'danger');
                }
            }
            for (const item of cart) {
                const p = produtos.find((x) => Number(x.id) === Number(item.id));
                p.estoque = Number(p.estoque) - Number(item.quantidade);
            }
            salvarProdutos(produtos);
            salvarCarrinho([]);
            render();
            bootstrap.Modal.getOrCreateInstance($id('modalPedidoFinalizado')).show();
        });

        render();
    }

    // Página 3: Admin Demo (CRUD de Produtos)
    function initAdmin() {
        const tbody = $id('admin-produtos-body');
        const form = $id('form-produto-demo');
        if (!tbody || !form) return;

        let idExclusao = null;
        const cancelar = $id('btn-cancelar-edicao');
        const limparClasses = () => form.querySelectorAll('.is-invalid, .is-valid').forEach((el) => el.classList.remove('is-invalid', 'is-valid'));

        // Máscara monetária BRL
        $id('produto-preco')?.addEventListener('input', (e) => {
            const dig = e.target.value.replace(/\D/g, '');
            e.target.value = dig ? (parseInt(dig, 10) / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) : '';
        });

        function resetForm() {
            form.reset();
            limparClasses();
            $id('produto-id').value = '';
            $id('form-produto-titulo').textContent = 'Novo Produto';
            $id('btn-salvar-texto').textContent = 'Cadastrar Produto';
            cancelar.classList.add('d-none');
        }

        function render() {
            const lista = lerProdutos();
            $id('admin-total-produtos').textContent = `${lista.length} total`;
            $id('admin-produtos-vazio').classList.toggle('d-none', lista.length > 0);
            $id('admin-tabela-wrapper').classList.toggle('d-none', lista.length === 0);

            tbody.innerHTML = lista.map((p) => `<tr>
                <td class="ps-3 fw-semibold text-muted">${p.id}</td>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <img src="${escapeHtml(imgUrl(p.imagem_url))}" alt="${escapeHtml(p.nome)}" class="admin-thumb rounded-2" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
                        <div>
                            <div class="fw-semibold">${escapeHtml(p.nome)}</div>
                            <div class="small text-muted text-truncate admin-desc-cell">${escapeHtml(p.descricao)}</div>
                        </div>
                    </div>
                </td>
                <td class="fw-semibold text-nowrap">${formatBRL(p.preco)}</td>
                <td class="text-center">
                    <span class="badge ${Number(p.estoque) > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis'}">${Number(p.estoque)} un.</span>
                </td>
                <td class="text-end pe-3 text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-editar-demo" data-id="${p.id}">
                        <i class="bi bi-pencil-square"></i><span class="d-none d-md-inline ms-1">Editar</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-excluir-demo" data-bs-toggle="modal" data-bs-target="#modalConfirmarExclusao" data-id="${p.id}">
                        <i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1">Excluir</span>
                    </button>
                </td>
            </tr>`).join('');
        }

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const nomeEl = $id('produto-nome');
            const precoEl = $id('produto-preco');
            const estEl = $id('produto-estoque');
            const descEl = $id('produto-descricao');
            const imgEl = $id('produto-imagem');

            const nome = nomeEl.value.trim();
            const preco = parsePreco(precoEl.value);
            const estoque = Number(estEl.value);
            const descricao = descEl.value.trim();

            const marcar = (el, ok) => { el.classList.toggle('is-invalid', !ok); el.classList.toggle('is-valid', ok); return ok; };
            const ok = [
                marcar(nomeEl, nome.length > 0 && nome.length <= 120),
                marcar(precoEl, preco > 0),
                marcar(estEl, estEl.value !== '' && Number.isInteger(estoque) && estoque >= 0),
                marcar(descEl, descricao.length > 0),
            ].every(Boolean);
            if (!ok) return form.querySelector('.is-invalid')?.focus();

            const lista = lerProdutos();
            const idEdit = Number($id('produto-id').value);
            const imagem_url = imgEl.value.trim() || 'assets/img/placeholder.svg';

            if (idEdit > 0) {
                const alvo = lista.find((p) => Number(p.id) === idEdit);
                if (alvo) Object.assign(alvo, { nome, preco, estoque, descricao, imagem_url });
                salvarProdutos(lista);
                showToast(`Produto "${nome}" atualizado!`);
            } else {
                const novoId = lista.reduce((m, p) => Math.max(m, Number(p.id)), 0) + 1;
                lista.unshift({ id: novoId, nome, preco, estoque, descricao, imagem_url });
                salvarProdutos(lista);
                showToast(`Produto "${nome}" cadastrado!`);
            }
            resetForm();
            render();
        });

        cancelar?.addEventListener('click', resetForm);

        tbody.addEventListener('click', (e) => {
            const btnEdit = e.target.closest('.btn-editar-demo');
            if (btnEdit) {
                const p = lerProdutos().find((x) => Number(x.id) === Number(btnEdit.dataset.id));
                if (!p) return;
                limparClasses();
                $id('produto-id').value = p.id;
                $id('produto-nome').value = p.nome;
                $id('produto-preco').value = formatNumBR(p.preco);
                $id('produto-estoque').value = p.estoque;
                $id('produto-imagem').value = p.imagem_url;
                $id('produto-descricao').value = p.descricao;
                $id('form-produto-titulo').textContent = `Editar Produto #${p.id}`;
                $id('btn-salvar-texto').textContent = 'Salvar Alterações';
                cancelar.classList.remove('d-none');
                form.scrollIntoView({ behavior: 'smooth' });
            }
        });

        $id('modalConfirmarExclusao')?.addEventListener('show.bs.modal', ({ relatedTarget: btn }) => {
            if (!btn) return;
            const p = lerProdutos().find((x) => Number(x.id) === Number(btn.dataset.id));
            idExclusao = p ? Number(p.id) : null;
            $id('nome-produto-exclusao').textContent = p ? p.nome : '';
        });

        $id('btn-confirmar-exclusao-demo')?.addEventListener('click', () => {
            if (idExclusao) {
                salvarProdutos(lerProdutos().filter((p) => Number(p.id) !== idExclusao));
                idExclusao = null;
                render();
                showToast('Produto excluído com sucesso.', 'warning');
            }
            bootstrap.Modal.getOrCreateInstance($id('modalConfirmarExclusao')).hide();
        });

        render();
    }

    document.addEventListener('DOMContentLoaded', () => {
        lerProdutos();
        salvarCarrinho(lerCarrinho());

        $id('btn-reset-demo')?.addEventListener('click', () => {
            localStorage.removeItem(CHAVE_PRODUTOS);
            localStorage.removeItem(CHAVE_CARRINHO);
            window.location.reload();
        });

        initVitrine();
        initCarrinho();
        initAdmin();
    });
})();
