# SAD — Software Architecture Document (Mini-Loja)

## 3.1 Visão Geral do Sistema

A **Mini-Loja** é uma aplicação web completa de comércio eletrônico desenvolvida para operar localmente em ambiente **XAMPP (Apache + PHP 8+ + MySQL)**. O sistema abrange desde a navegação pública do catálogo de produtos e montagem dinâmica de carrinho de compras até a autenticação segura de usuários e gestão administrativa completa (CRUD) de produtos persistidos em banco relacional.

- **Escopo:**
  - Vitrine responsiva com busca textual, visualização rápida em modal e controle visual de disponibilidade em estoque.
  - Carrinho de compras client-side persistido via `localStorage`, com cálculo automático de subtotais e total geral em tempo real.
  - Fluxo de cadastro e autenticação de usuários com proteção de rotas por sessão (`$_SESSION`) e criptografia forte de senhas (`password_hash`).
  - Painel administrativo restrito para criação, edição e exclusão de produtos.
- **Público-Alvo:**
  - **Clientes / Visitantes:** Pessoas interessadas em consultar especificações, preços e montar pedidos na vitrine online.
  - **Administradores / Lojistas:** Usuários autenticados responsáveis por cadastrar novos itens, atualizar valores, gerenciar quantidades em estoque e remover produtos do catálogo.
- **Proposição de Valor:**
  - Entregar uma arquitetura web limpa, segura contra ataques comuns (SQL Injection, XSS e CSRF) e de fácil implantação local, servindo como base sólida de engenharia full-stack com tecnologias padrão de mercado sem dependência de frameworks pesados no back-end.

---

## 3.2 Requisitos Funcionais e Não-Funcionais

### Requisitos Funcionais (RF)

| Código | Descrição Detalhada |
| :--- | :--- |
| **RF01** | **Exibição da Vitrine:** O sistema deve listar na página inicial (`index.php`) todos os produtos cadastrados no banco MySQL em formato de cards responsivos, exibindo imagem, nome, descrição resumida, preço formatado em BRL e status de estoque. |
| **RF02** | **Busca e Visualização Rápida:** O usuário deve poder filtrar produtos na vitrine por palavra-chave (nome ou descrição) via `GET` e abrir um modal de visualização rápida com a descrição completa e botão de compra. |
| **RF03** | **Gerenciamento do Carrinho de Compras:** O visitante deve poder adicionar produtos ao carrinho, incrementar/decrementar quantidades (respeitando o estoque disponível), remover itens e limpar o carrinho em `views/carrinho.php`, com persistência em `localStorage` e cálculo dinâmico de subtotais e total. |
| **RF04** | **Cadastro de Usuários:** O sistema deve permitir o registro de novos usuários em `views/cadastro.php`, validando unicidade de e-mail, comprimento mínimo da senha (6 caracteres) e confirmação de senha antes de persistir no MySQL (`actions/cadastro_action.php`). |
| **RF05** | **Autenticação e Sessão:** O sistema deve autenticar usuários registrados em `views/login.php` por meio de `actions/login_action.php`, verificando a senha via `password_verify()`, regenerando o ID da sessão (`session_regenerate_id(true)`) e exibindo alertas amigáveis em caso de erro. |
| **RF06** | **Controle de Acesso (Auth Guard):** Apenas usuários autenticados (`$_SESSION['usuario_id']`) devem acessar `views/admin_produtos.php` e executar operações de escrita em `actions/produto_crud.php`, sendo visitantes redirecionados para `views/login.php` por `includes/auth_guard.php`. |
| **RF07** | **CRUD Administrativo de Produtos:** O usuário autenticado deve poder cadastrar novos produtos, editar dados existentes (nome, preço, estoque, URL da imagem e descrição) e excluir produtos mediante modal de confirmação em `views/admin_produtos.php`. |
| **RF08** | **Navegação Dinâmica e Logout:** A barra de navegação (`includes/header.php`) deve adaptar os links exibidos conforme o estado da sessão ("Entrar / Cadastrar" para visitantes; "Gerenciar Produtos / Olá, [Nome] / Sair" para autenticados) e encerrar a sessão com segurança em `actions/logout.php`. |

### Requisitos Não-Funcionais (RNF)

| Código | Categoria | Descrição Detalhada |
| :--- | :--- | :--- |
| **RNF01** | **Segurança de Credenciais e Sessão** | Todas as senhas devem ser armazenadas exclusivamente em formato hash gerado por `password_hash($senha, PASSWORD_DEFAULT)` e validadas com `password_verify()`. O login deve regenerar o identificador da sessão e os formulários `POST` devem validar token CSRF (`$_SESSION['csrf_token']`). |
| **RNF02** | **Prevenção contra SQL Injection e XSS** | Todas as consultas ao MySQL devem utilizar PDO com *Prepared Statements* reais (`PDO::ATTR_EMULATE_PREPARES => false`), e qualquer dado proveniente do banco exibido em HTML deve passar por `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. |
| **RNF03** | **Responsividade e Acessibilidade** | A interface deve utilizar Bootstrap 5 (Grid System e Flexbox) aliado à folha personalizada `assets/css/style.css`, adaptando-se a dispositivos móveis, tablets e desktops com HTML5 semântico (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`). |
| **RNF04** | **Desempenho e Experiência de Uso** | As operações do carrinho e validações iniciais de formulários (campos vazios, formato de e-mail, conferência de senhas e máscara monetária) devem ocorrer instantaneamente no cliente via JavaScript ES6+ sem recarregamento de página. |
| **RNF05** | **Portabilidade de Caminhos e Ambiente** | Os caminhos relativos entre raiz (`index.php`), `views/`, `actions/`, `includes/` e `assets/` devem resolver dinamicamente sem dependência de URL fixa, funcionando em qualquer subdiretório do `htdocs` com PHP 8+ e MySQL (`utf8mb4`, porta configurável `3307`/`3306`). |

---

## 3.3 Arquitetura de Software

A aplicação segue uma arquitetura **Cliente-Servidor em Camadas** baseada no fluxo clássico **Navegador -> Apache -> PHP -> MySQL**, com separação clara entre apresentação (`index.php`, `views/`, `includes/`), controladores de ação (`actions/`), infraestrutura de dados (`config/`, `db/`) e ativos estáticos (`assets/`).

1. **Camada de Apresentação (Cliente):** O navegador renderiza HTML5 semântico estilizado com Bootstrap 5 e `assets/css/style.css`, enquanto `assets/js/script.js` realiza validações imediatas de formulário, aplica máscara monetária e gerencia o estado do carrinho em `localStorage`.
2. **Servidor Web (Apache):** Recebe requisições HTTP `GET` e `POST` locais no XAMPP e roteia scripts `.php` para o interpretador PHP 8+.
3. **Camada de Aplicação e Segurança (PHP 8+):**
   - Views (`index.php`, `views/*.php`) consultam dados via PDO e montam o HTML escapado com `htmlspecialchars()`.
   - Ações (`actions/*.php`) validam tokens CSRF, verificam sessão por meio de `includes/auth_guard.php`, executam regras de negócio e aplicam o padrão **PRG (Post-Redirect-Get)** com mensagens flash em `$_SESSION`.
4. **Camada de Persistência (MySQL):** Armazena usuários e produtos no banco `mini_loja` (`utf8mb4`), acessado exclusivamente por meio de `config/conexao.php` via PDO com *Prepared Statements*.

```mermaid
flowchart LR
    subgraph Cliente["Camada Cliente (Navegador)"]
        UI["HTML5 + Bootstrap 5 + style.css"]
        JS["Vanilla JS ES6+ (Validação / Carrinho)"]
        LS[("localStorage")]
        JS <--> LS
    end

    subgraph Servidor["Servidor XAMPP"]
        Apache["Apache HTTP Server"]
        subgraph PHP["Aplicação PHP 8+"]
            Views["Vitrine / Views (index.php, views/*.php)"]
            Guard["auth_guard.php ($_SESSION / CSRF)"]
            Actions["Controladores (actions/*.php)"]
            PDO["Conexão PDO (config/conexao.php)"]
        end
        MySQL[("MySQL (mini_loja :3307)")]
    end

    UI -->|GET / POST| Apache
    JS -->|Submissão / Fetch| Apache
    Apache --> Views
    Apache --> Actions
    Actions --> Guard
    Views --> PDO
    Actions --> PDO
    PDO -->|Prepared Statements| MySQL
```

---

## 3.4 Modelagem do Banco de Dados

O modelo relacional definido em [`db/schema.sql`](db/schema.sql) utiliza o banco de dados `mini_loja` com codificação `utf8mb4` e duas entidades independentes: `usuarios` (credenciais e identidade administrativa) e `produtos` (itens exibidos na vitrine e gerenciados no painel).

```mermaid
erDiagram
    USUARIOS {
        INT id PK "AUTO_INCREMENT"
        VARCHAR(100) nome "NOT NULL"
        VARCHAR(100) email UK "NOT NULL, UNIQUE"
        VARCHAR(255) senha "NOT NULL (password_hash)"
        ENUM perfil "NOT NULL, DEFAULT 'cliente' (admin | cliente)"
        TIMESTAMP criado_em "DEFAULT CURRENT_TIMESTAMP"
    }

    PRODUTOS {
        INT id PK "AUTO_INCREMENT"
        VARCHAR(120) nome "NOT NULL"
        TEXT descricao "NOT NULL"
        DECIMAL(10_2) preco "NOT NULL"
        INT estoque "NOT NULL, DEFAULT 0"
        VARCHAR(255) imagem_url "NOT NULL"
        TIMESTAMP criado_em "DEFAULT CURRENT_TIMESTAMP"
    }
```

### Detalhamento das Tabelas (`db/schema.sql`)

- **`usuarios`**:
  - `id` (`INT`, `PRIMARY KEY`, `AUTO_INCREMENT`)
  - `nome` (`VARCHAR(100)`, `NOT NULL`)
  - `email` (`VARCHAR(100)`, `NOT NULL`, `UNIQUE`)
  - `senha` (`VARCHAR(255)`, `NOT NULL` — hash seguro gerado por `PASSWORD_DEFAULT`)
  - `perfil` (`ENUM('admin', 'cliente')`, `NOT NULL`, `DEFAULT 'cliente'`)
  - `criado_em` (`TIMESTAMP`, `DEFAULT CURRENT_TIMESTAMP`)
- **`produtos`**:
  - `id` (`INT`, `PRIMARY KEY`, `AUTO_INCREMENT`)
  - `nome` (`VARCHAR(120)`, `NOT NULL`)
  - `descricao` (`TEXT`, `NOT NULL`)
  - `preco` (`DECIMAL(10,2)`, `NOT NULL`)
  - `estoque` (`INT`, `NOT NULL`, `DEFAULT 0`)
  - `imagem_url` (`VARCHAR(255)`, `NOT NULL`, `DEFAULT 'assets/img/placeholder.svg'`)
  - `criado_em` (`TIMESTAMP`, `DEFAULT CURRENT_TIMESTAMP`)

---

## 3.5 Especificação de APIs e Rotas

A tabela abaixo mapeia todas as páginas e rotas de ação PHP da aplicação, os métodos HTTP aceitos, parâmetros esperados e a regra de controle de acesso por sessão e perfil (`admin` vs `cliente` / visitante):

> **Regra de Controle de Acesso por Perfil:**
> - **Visitantes e `cliente`:** têm acesso apenas às páginas públicas da loja (`index.php`, `views/carrinho.php`, `views/login.php`, `views/cadastro.php`) e à finalização de compra (`actions/finalizar_compra.php`). O cadastro público em `actions/cadastro_action.php` força sempre `perfil = 'cliente'` no back-end.
> - **Administradores (`perfil = 'admin'`):** têm acesso exclusivo às rotas protegidas por `includes/auth_guard.php` (`views/admin_produtos.php`, `actions/produto_crud.php`, `views/admin_usuarios.php` e `actions/usuario_crud.php`). Qualquer visitante ou usuário `cliente` que tentar acessar essas rotas recebe mensagem flash de acesso negado e é redirecionado para `index.php`.

| Arquivo / Rota | Método HTTP | Parâmetros Esperados | Exige `$_SESSION` / Perfil? | Comportamento / Resposta |
| :--- | :--- | :--- | :--- | :--- |
| `index.php` | `GET` | `busca` (opcional, string) | Não (Público / `cliente` / `admin`) | Renderiza a vitrine de produtos filtrada ou completa em HTML5/Bootstrap. |
| `views/login.php` | `GET` | — | Não | Exibe o formulário de autenticação (redireciona `admin` para `views/admin_produtos.php` e `cliente` para `index.php` se já logado). |
| `views/cadastro.php` | `GET` | — | Não | Exibe o formulário de cadastro público de cliente (redireciona se já logado). |
| `views/carrinho.php` | `GET` | — | Não (Público / `cliente` / `admin`) | Renderiza a interface do carrinho manipulada via JavaScript (`localStorage`). |
| `views/admin_produtos.php` | `GET` | `editar` (opcional, int `id`) | **Sim** (`auth_guard.php` — apenas `admin`) | Exibe formulário de cadastro/edição e tabela administrativa de produtos. |
| `views/admin_usuarios.php` | `GET` | — | **Sim** (`auth_guard.php` — apenas `admin`) | Exibe formulário de cadastro de usuários (com escolha de perfil `cliente`/`admin`) e tabela semântica com ações de promoção/rebaixamento e exclusão. |
| `actions/cadastro_action.php` | `POST` | `csrf_token`, `nome`, `email`, `senha`, `confirmar_senha` | Não | Valida unicidade do e-mail, aplica `password_hash`, força `perfil = 'cliente'` no `INSERT` e redireciona para `views/login.php`. |
| `actions/login_action.php` | `POST` | `csrf_token`, `email`, `senha` | Não | Valida credenciais com `password_verify()`, grava `usuario_id`, `usuario_nome` e `usuario_perfil` na sessão e redireciona `admin` para `views/admin_produtos.php` e `cliente` para `index.php`. |
| `actions/logout.php` | `GET` | — | Opcional | Limpa `$_SESSION`, executa `session_destroy()` e redireciona para `index.php`. |
| `actions/finalizar_compra.php` | `POST` | JSON: `csrf_token`, `acao` (`finalizar_compra`), `itens` (`[{id, quantidade}]`) | Não (Público / `cliente` / `admin`) | Executa transação MySQL (`FOR UPDATE`) validando e decrementando o estoque dos produtos comprados. |
| `actions/produto_crud.php` | `GET` | `acao` (`listar` \| `buscar`), `id` (obrigatório se `buscar`) | **Sim** (`auth_guard.php` — apenas `admin`) | Retorna JSON com a lista de produtos ou o produto específico solicitado para o painel admin. |
| `actions/produto_crud.php` | `POST` | `csrf_token`, `acao` (`criar` \| `editar`), `id` (se `editar`), `nome`, `descricao`, `preco`, `estoque`, `imagem_url` | **Sim** (`auth_guard.php` — apenas `admin`) | Valida dados, insere ou atualiza produto via PDO e redireciona para `views/admin_produtos.php`. |
| `actions/produto_crud.php` | `POST` | `csrf_token`, `acao` (`excluir`), `id` | **Sim** (`auth_guard.php` — apenas `admin`) | Exclui o produto correspondente ao `id` via PDO e redireciona para `views/admin_produtos.php`. |
| `actions/usuario_crud.php` | `POST` | `csrf_token`, `acao` (`criar` \| `alterar_perfil` \| `excluir`), dados do usuário | **Sim** (`auth_guard.php` — apenas `admin`) | Cria usuários com perfil `cliente`/`admin`, alterna perfis (`Promover a Admin` / `Rebaixar a Cliente`) e exclui contas via PDO, bloqueando exclusão ou rebaixamento da própria conta logada (`$_SESSION['usuario_id']`). |

---

## 3.6 Estrutura de Diretórios do Projeto

```text
mini-loja/
├── assets/
│   ├── css/
│   │   └── style.css          # Paleta :root e customizações sobre o Bootstrap 5
│   ├── js/
│   │   └── script.js          # Validação de formulários, máscara BRL, modais e carrinho em localStorage
│   └── img/                   # Imagens SVG locais dos produtos e placeholder padrão
├── config/
│   └── conexao.php            # Conexão PDO segura com MySQL (porta configurável 3307/3306)
├── db/
│   └── schema.sql             # Criação do banco mini_loja, tabelas, admin padrão e 6 produtos iniciais
├── includes/
│   ├── helpers.php            # Sessão, tokens CSRF, escape XSS (e), formatação e redirecionamento flash
│   ├── header.php             # Cabeçalho HTML5, Bootstrap CDN, Navbar dinâmica por perfil e alertas flash
│   ├── footer.php             # Rodapé semântico, container de Toasts e importação de scripts JS
│   └── auth_guard.php         # Middleware que restringe rotas administrativas a usuários com perfil 'admin'
├── views/
│   ├── login.php              # Tela de autenticação de usuários
│   ├── cadastro.php           # Tela de registro público de novos clientes
│   ├── admin_produtos.php     # Painel CRUD administrativo de produtos com tabela e modal de confirmação
│   ├── admin_usuarios.php     # Painel CRUD administrativo de usuários, perfis e modal de confirmação
│   └── carrinho.php           # Página do carrinho dinâmico com cálculo em tempo real
├── actions/
│   ├── login_action.php       # Processamento de login com perfil, password_verify() e session_regenerate_id()
│   ├── cadastro_action.php    # Processamento de cadastro público forçando perfil = 'cliente'
│   ├── logout.php             # Encerramento seguro da sessão PHP
│   ├── finalizar_compra.php   # Endpoint JSON transacional para baixa de estoque no checkout do carrinho
│   ├── produto_crud.php       # Controlador administrativo GET (JSON) e POST (criar/editar/excluir) de produtos
│   └── usuario_crud.php       # Controlador administrativo POST (criar/alterar_perfil/excluir) de usuários
├── index.php                  # Vitrine pública com cards, busca e modal de detalhes
├── SAD.md                     # Documento de Arquitetura de Software (este arquivo)
└── README.md                  # Guia rápido de instalação e execução no XAMPP
```

---

## 3.7 Link do Repositório GitHub

- **Repositório Oficial do Grupo:** `[Inserir aqui a URL pública do repositório no GitHub, ex: https://github.com/usuario/mini-loja]`
