-- ============================================================================
-- Schema do Banco de Dados: Mini-Loja
-- Charset: utf8mb4 / Collation: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS mini_loja
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mini_loja;

-- ----------------------------------------------------------------------------
-- Tabela de Usuários (Autenticação e Administração)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('admin', 'cliente') NOT NULL DEFAULT 'cliente',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Carga Inicial: Administrador Padrão (senha: admin123)
-- ----------------------------------------------------------------------------
INSERT INTO usuarios (nome, email, senha, perfil) VALUES
(
    'Administrador',
    'admin@miniloja.com',
    '$2y$10$1DbOUiJBVgGVBQnGMIweIe1ffP7RGJL8VQQYbVsynrcn511caBrYW',
    'admin'
);

-- ----------------------------------------------------------------------------
-- Tabela de Produtos (Catálogo da Vitrine)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    descricao TEXT NOT NULL,
    preco DECIMAL(10, 2) NOT NULL,
    estoque INT NOT NULL DEFAULT 0,
    imagem_url VARCHAR(255) NOT NULL DEFAULT 'assets/img/placeholder.svg',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Carga Inicial: 6 Produtos de Exemplo para a Vitrine
-- ----------------------------------------------------------------------------
INSERT INTO produtos (nome, descricao, preco, estoque, imagem_url) VALUES
(
    'Teclado Mecânico Compacto RGB',
    'Teclado mecânico layout 75% com switches táteis silenciosos, keycaps em PBT double-shot e iluminação RGB configurável via software.',
    349.90,
    18,
    'assets/img/produto-1.svg'
),
(
    'Mouse Sem Fio Ergonômico Pro',
    'Mouse sem fio de alta precisão com sensor óptico de 16.000 DPI, conexão dual-mode (2.4GHz + Bluetooth) e bateria recarregável USB-C.',
    219.50,
    25,
    'assets/img/produto-2.svg'
),
(
    'Headset Studio Surround 7.1',
    'Fone circumaural com drivers de 50mm, almofadas em espuma de memória, microfone removível com cancelamento de ruído e cabo trançado.',
    429.00,
    12,
    'assets/img/produto-3.svg'
),
(
    'Monitor Ultrawide 29" Full HD',
    'Tela IPS de 29 polegadas proporção 21:9, taxa de atualização de 100Hz, cobertura sRGB 99% e suporte ajustável em altura e inclinação.',
    1299.00,
    7,
    'assets/img/produto-4.svg'
),
(
    'Hub USB-C Multifuncional 8 em 1',
    'Adaptador em alumínio anodizado com saída HDMI 4K@60Hz, 3 portas USB 3.0, leitor de cartão SD/microSD, RJ45 Gigabit e Power Delivery 100W.',
    189.90,
    30,
    'assets/img/produto-5.svg'
),
(
    'Suporte Articulado para Notebook',
    'Base ergonômica em liga de alumínio dobrável com 6 níveis de ajuste de inclinação, almofadas antiderrapantes em silicone e bolsa protetora.',
    129.90,
    40,
    'assets/img/produto-6.svg'
);
