# Mini-Loja — Sistema Web em PHP 8+, PDO, MySQL e Bootstrap 5

Aplicação web completa de **Mini-Loja** desenvolvida para execução local em ambiente **XAMPP (Apache + PHP + MySQL)**, com vitrine responsiva, carrinho dinâmico em `localStorage`, baixa transacional de estoque, autenticação segura com `password_hash()`/`password_verify()`, controle de perfis (`admin` e `cliente`) e painéis administrativos CRUD protegidos por sessão.

---

## Demonstração Online (GitHub Pages)

- **Acesse a versão demonstrativa:** [https://vitorassalin.github.io/Mini-Loja-PortfolioPW/](https://vitorassalin.github.io/Mini-Loja-PortfolioPW/)

### Como funciona sem PHP e MySQL?

O **GitHub Pages** hospeda exclusivamente arquivos estáticos (**HTML, CSS e JavaScript**), não oferecendo suporte nativo à execução de scripts **PHP** ou bancos de dados **MySQL**.

Para permitir a visualização e interação imediata com o layout e os principais fluxos da loja diretamente pelo navegador, o repositório disponibiliza a pasta [`docs/`](docs/), que contém uma **versão demonstrativa estática** controlada por JavaScript puro ([`docs/assets/js/demo.js`](docs/assets/js/demo.js)):

- **Persistência simulada no navegador (`localStorage`):** os 6 produtos iniciais do catálogo, as alterações de estoque, o carrinho e as operações de CRUD de produtos ficam salvos localmente no `localStorage` do próprio navegador — sem precisar de servidor Apache ou MySQL.
- **Restauração rápida:** a qualquer momento, basta clicar no botão **Restaurar Dados Demo** para limpar o `localStorage` e voltar ao catálogo inicial.
- **O que funciona na Demo Online vs. Versão Completa (XAMPP):**

| Funcionalidade | GitHub Pages (Demo Estática — `docs/`) | XAMPP Local (Completa — PHP + MySQL) |
| :--- | :--- | :--- |
| Vitrine responsiva, busca e modal de detalhes | Sim (dados no `localStorage`) | Sim (consultas PDO no MySQL) |
| Carrinho de compras e baixa de estoque no checkout | Sim (atualiza estoque no `localStorage`) | Sim (transação SQL `FOR UPDATE`) |
| CRUD de Produtos (Criar, Editar, Excluir) | Sim (simulado em `docs/admin.html`) | Sim (persistido no MySQL com CSRF) |
| Cadastro, Login (`password_hash`) e Sessão PHP | Não disponível (requer back-end PHP) | Sim (`actions/login_action.php` e `cadastro_action.php`) |
| Controle de Perfis (`admin`/`cliente`) e Gestão de Usuários | Não disponível (requer sessão e banco) | Sim (`auth_guard.php` e `views/admin_usuarios.php`) |

> Para testar a aplicação completa com banco de dados relacional, autenticação, controle de acesso por perfil e proteção CSRF/XSS/SQL Injection, siga o passo a passo de instalação no XAMPP abaixo.

---

## Pré-requisitos (Versão Completa Local)

- [XAMPP](https://www.apachefriends.org/) com **PHP 8.1+**, **Apache** e **MySQL / MariaDB**
- Navegador web moderno (Chrome, Edge, Firefox, etc.)

---

## Como Instalar e Rodar no XAMPP

### 1. Clonar o projeto no `htdocs`
Abra o terminal dentro da pasta `htdocs` do XAMPP (geralmente `C:\xampp\htdocs\`) e clone o repositório:

```bash
cd C:\xampp\htdocs
git clone https://github.com/VitorAssalin/Mini-Loja-PortfolioPW.git PortifolioPW
```

*(Você pode usar outro nome de pasta, como `mini-loja`, acessando depois pela URL correspondente no navegador.)*

### 2. Iniciar os serviços no XAMPP
1. Abra o **XAMPP Control Panel**.
2. Inicie o módulo **Apache**.
3. Inicie o módulo **MySQL**.

### 3. Importar o banco de dados no phpMyAdmin
1. Acesse o phpMyAdmin no navegador (ex.: `http://localhost/phpmyadmin`).
2. Clique na aba **Importar** (Import).
3. Selecione o arquivo `db/schema.sql` do projeto e clique em **Importar** / **Executar**.
   - O script criará automaticamente o banco `mini_loja` (`utf8mb4`), as tabelas `usuarios` e `produtos`, o **administrador padrão** (`admin@miniloja.com` / senha `admin123`) e **6 produtos iniciais** para a vitrine.

### 4. Conferir a porta do MySQL
Por padrão, o arquivo `config/conexao.php` está configurado para a porta `3307`:

```php
$port = '3307'; // Altere para '3306' caso utilize a porta padrão do MySQL no XAMPP
```

Caso o seu MySQL no XAMPP utilize a porta padrão `3306`, edite a variável `$port` em `config/conexao.php` para `'3306'`.

### 5. Acessar a aplicação
Abra o navegador e acesse:

- **Vitrine:** `http://localhost/PortifolioPW/` (ou conforme o nome da pasta em `htdocs`)
- **Cadastro de Cliente:** clique em **Cadastrar** na barra de navegação (novas contas públicas recebem automaticamente o perfil `cliente`).
- **Acesso Administrativo:** clique em **Entrar** e faça login com o administrador padrão (`admin@miniloja.com` / `admin123`) para acessar **Gerenciar Produtos** e **Gerenciar Usuários** (onde é possível criar novos administradores ou promover contas).

---

## Documentação Técnica

Para detalhes completos sobre requisitos, arquitetura cliente-servidor, modelagem ER, rotas HTTP e estrutura de diretórios, consulte o arquivo [`SAD.md`](SAD.md).
