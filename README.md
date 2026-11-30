# Mini-Loja — Sistema Web em PHP 8+, PDO, MySQL e Bootstrap 5

Aplicação web completa de **Mini-Loja** desenvolvida para execução local em ambiente **XAMPP (Apache + PHP + MySQL)**, com vitrine responsiva, carrinho dinâmico em `localStorage`, autenticação segura com `password_hash()`/`password_verify()` e painel administrativo CRUD protegido por sessão.

---

## Pré-requisitos

- [XAMPP](https://www.apachefriends.org/) com **PHP 8.0+**, **Apache** e **MySQL / MariaDB**
- Navegador web moderno (Chrome, Edge, Firefox, etc.)

---

## Como Instalar e Rodar no XAMPP

### 1. Clonar o projeto no `htdocs`
Abra o terminal dentro da pasta `htdocs` do XAMPP (geralmente `C:\xampp\htdocs\`) e clone o repositório:

```bash
cd C:\xampp\htdocs
git clone <URL_DO_REPOSITORIO> mini-loja
```

*(Caso já esteja utilizando a pasta `PortifolioPW`, basta acessar pelo nome correspondente na URL do navegador.)*

### 2. Iniciar os serviços no XAMPP
1. Abra o **XAMPP Control Panel**.
2. Inicie o módulo **Apache**.
3. Inicie o módulo **MySQL**.

### 3. Importar o banco de dados no phpMyAdmin
1. Acesse o phpMyAdmin no navegador (ex.: `http://localhost/phpmyadmin`).
2. Clique na aba **Importar** (Import).
3. Selecione o arquivo `db/schema.sql` do projeto e clique em **Importar** / **Executar**.
   - O script criará automaticamente o banco `mini_loja` (`utf8mb4`), as tabelas `usuarios` e `produtos`, além de inserir **6 produtos iniciais** para a vitrine.

### 4. Conferir a porta do MySQL
Por padrão, o arquivo `config/conexao.php` está configurado para a porta `3307`:

```php
$port = '3307'; // Altere para '3306' caso utilize a porta padrão do MySQL no XAMPP
```

Caso o seu MySQL no XAMPP utilize a porta padrão `3306`, edite a variável `$port` em `config/conexao.php` para `'3306'`.

### 5. Acessar a aplicação
Abra o navegador e acesse:

- **Vitrine:** `http://localhost/mini-loja/` (ou `http://localhost/PortifolioPW/`, conforme o nome da pasta em `htdocs`)
- **Cadastro de Administrador:** Clique em **Cadastrar** na barra de navegação para criar sua conta e acessar a área **Gerenciar Produtos**.

---

## Documentação Técnica

Para detalhes completos sobre requisitos, arquitetura cliente-servidor, modelagem ER, rotas HTTP e estrutura de diretórios, consulte o arquivo [`SAD.md`](SAD.md).
