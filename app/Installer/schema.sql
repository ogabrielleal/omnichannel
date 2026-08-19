CREATE TABLE IF NOT EXISTS migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version VARCHAR(40) NOT NULL UNIQUE,
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  razao_social VARCHAR(150) NOT NULL,
  nome_fantasia VARCHAR(150) NOT NULL,
  slug VARCHAR(120) NULL UNIQUE,
  cnpj VARCHAR(14) NOT NULL UNIQUE,
  inscricao_estadual VARCHAR(30) NULL,
  regime_tributario VARCHAR(30) NOT NULL DEFAULT 'SIMPLES_NACIONAL',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS filiais (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  codigo VARCHAR(30) NOT NULL,
  endereco VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_filial_codigo (empresa_id,codigo),
  UNIQUE KEY uk_filial_id_empresa (id,empresa_id),
  CONSTRAINT fk_filiais_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  filial_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  cargo VARCHAR(100) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_user_email (email),
  UNIQUE KEY uk_user_id_empresa (id,empresa_id),
  KEY idx_user_empresa (empresa_id,active),
  CONSTRAINT fk_users_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_users_filial_tenant FOREIGN KEY (filial_id,empresa_id) REFERENCES filiais(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NULL,
  name VARCHAR(80) NOT NULL,
  code VARCHAR(80) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uk_role_company_code (empresa_id,code),
  UNIQUE KEY uk_role_id_empresa (id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  module VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
  empresa_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (empresa_id,user_id,role_id),
  KEY idx_ur_user (user_id),
  CONSTRAINT fk_ur_user_tenant FOREIGN KEY (user_id,empresa_id) REFERENCES users(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_ur_role_tenant FOREIGN KEY (role_id,empresa_id) REFERENCES roles(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  empresa_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (empresa_id,role_id,permission_id),
  KEY idx_rp_role (role_id),
  CONSTRAINT fk_rp_role_tenant FOREIGN KEY (role_id,empresa_id) REFERENCES roles(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  nome VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uk_categoria_slug (empresa_id,slug),
  UNIQUE KEY uk_categoria_id_empresa (id,empresa_id),
  KEY idx_categoria_parent (empresa_id,parent_id),
  CONSTRAINT fk_categoria_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_categoria_parent FOREIGN KEY (parent_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marcas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(100) NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uk_marca_nome (empresa_id,nome),
  UNIQUE KEY uk_marca_id_empresa (id,empresa_id),
  CONSTRAINT fk_marcas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produtos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  categoria_id BIGINT UNSIGNED NULL,
  marca_id BIGINT UNSIGNED NULL,
  codigo_interno VARCHAR(30) NOT NULL,
  codigo_barras VARCHAR(14) NULL,
  nome VARCHAR(150) NOT NULL,
  descricao TEXT NULL,
  unidade_medida_padrao VARCHAR(10) NOT NULL DEFAULT 'UN',
  preco_custo DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
  preco_venda DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  preco_atacado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  atacado_qtd_minima DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  preco_delivery DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  preco_promocional DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  margem_lucro DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  estoque_atual DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  estoque_minimo DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  estoque_maximo DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  permite_fracionado TINYINT(1) NOT NULL DEFAULT 0,
  exige_lote TINYINT(1) NOT NULL DEFAULT 0,
  localizacao VARCHAR(80) NULL,
  imagem_url VARCHAR(255) NULL,
  ncm VARCHAR(8) NULL,
  cest VARCHAR(7) NULL,
  origem VARCHAR(2) NOT NULL DEFAULT '0',
  cfop_padrao VARCHAR(4) NOT NULL DEFAULT '5102',
  icms_cst_csosn VARCHAR(4) NOT NULL DEFAULT '102',
  pis_cst VARCHAR(3) NULL,
  cofins_cst VARCHAR(3) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_empresa_codigo (empresa_id,codigo_interno),
  UNIQUE KEY uk_produto_id_empresa (id,empresa_id),
  KEY idx_busca_ean (empresa_id,codigo_barras,ativo),
  KEY idx_produto_nome (empresa_id,nome,ativo),
  KEY idx_produto_categoria (empresa_id,categoria_id,ativo),
  CONSTRAINT fk_prod_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_prod_categoria_tenant FOREIGN KEY (categoria_id,empresa_id) REFERENCES categorias(id,empresa_id),
  CONSTRAINT fk_prod_marca_tenant FOREIGN KEY (marca_id,empresa_id) REFERENCES marcas(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produto_codigos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  codigo VARCHAR(50) NOT NULL,
  fornecedor_id BIGINT UNSIGNED NULL,
  UNIQUE KEY uk_prod_codigo (empresa_id,produto_id,codigo),
  KEY idx_codigo_global (empresa_id,codigo),
  CONSTRAINT fk_prod_codigo_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produto_embalagens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  codigo_barras_embalagem VARCHAR(50) NULL,
  descricao_embalagem VARCHAR(80) NOT NULL,
  fator_conversao DECIMAL(12,4) NOT NULL,
  preco_venda_embalagem DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  UNIQUE KEY uk_embalagem_codigo (empresa_id,codigo_barras_embalagem),
  CONSTRAINT fk_embalagem_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produto_lotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  lote VARCHAR(80) NOT NULL,
  validade DATE NULL,
  quantidade DECIMAL(12,3) NOT NULL DEFAULT 0,
  custo_unitario DECIMAL(12,4) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_produto_lote (produto_id,lote),
  KEY idx_lotes_validade (empresa_id,validade,quantidade),
  CONSTRAINT fk_lote_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_lote_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_movimentacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  tipo VARCHAR(40) NOT NULL,
  quantidade DECIMAL(12,3) NOT NULL,
  quantidade_anterior DECIMAL(12,3) NOT NULL,
  quantidade_posterior DECIMAL(12,3) NOT NULL,
  origem_id BIGINT UNSIGNED NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  observacao VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mov_prod_data (produto_id,created_at),
  KEY idx_mov_empresa_data (empresa_id,created_at),
  CONSTRAINT fk_mov_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id),
  CONSTRAINT fk_mov_user_tenant FOREIGN KEY (usuario_id,empresa_id) REFERENCES users(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_reservas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  pedido_delivery_id BIGINT UNSIGNED NULL,
  quantidade DECIMAL(12,3) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
  expires_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_reserva_prod (empresa_id,produto_id,status,expires_at),
  KEY idx_reserva_pedido (pedido_delivery_id,status),
  CONSTRAINT fk_res_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'ABERTO',
  iniciado_por BIGINT UNSIGNED NOT NULL,
  aprovado_por BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  closed_at TIMESTAMP NULL,
  KEY idx_inv_status (empresa_id,status,created_at),
  UNIQUE KEY uk_inventario_id_empresa (id,empresa_id),
  CONSTRAINT fk_inv_started_tenant FOREIGN KEY (iniciado_por,empresa_id) REFERENCES users(id,empresa_id),
  CONSTRAINT fk_inv_approved_tenant FOREIGN KEY (aprovado_por,empresa_id) REFERENCES users(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventario_itens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  inventario_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  estoque_sistema DECIMAL(12,3) NOT NULL,
  estoque_contado DECIMAL(12,3) NULL,
  contado_por BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_inv_prod (inventario_id,produto_id),
  KEY idx_invi_tenant (empresa_id,inventario_id),
  CONSTRAINT fk_invi_inv_tenant FOREIGN KEY (inventario_id,empresa_id) REFERENCES inventarios(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_invi_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(150) NOT NULL,
  cpf_cnpj VARCHAR(14) NULL,
  telefone VARCHAR(20) NULL,
  email VARCHAR(190) NULL,
  endereco VARCHAR(255) NULL,
  limite_credito DECIMAL(12,2) NOT NULL DEFAULT 0,
  saldo_cashback DECIMAL(12,2) NOT NULL DEFAULT 0,
  pontos INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cliente_doc (empresa_id,cpf_cnpj),
  KEY idx_cliente_phone (empresa_id,telefone),
  UNIQUE KEY uk_cliente_id_empresa (id,empresa_id),
  CONSTRAINT fk_cliente_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixa_sessoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  filial_id BIGINT UNSIGNED NULL,
  numero_caixa VARCHAR(20) NOT NULL DEFAULT '01',
  operador_id BIGINT UNSIGNED NOT NULL,
  valor_abertura DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  valor_fechamento_informado DECIMAL(12,2) NULL,
  valor_fechamento_calculado DECIMAL(12,2) NULL,
  diferenca_quebra DECIMAL(12,2) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'ABERTO',
  data_abertura TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  data_fechamento TIMESTAMP NULL,
  KEY idx_caixa_operador (operador_id,status),
  KEY idx_caixa_empresa (empresa_id,status,data_abertura),
  UNIQUE KEY uk_caixa_id_empresa (id,empresa_id),
  CONSTRAINT fk_caixa_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_caixa_filial_tenant FOREIGN KEY (filial_id,empresa_id) REFERENCES filiais(id,empresa_id),
  CONSTRAINT fk_caixa_operador_tenant FOREIGN KEY (operador_id,empresa_id) REFERENCES users(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixa_movimentacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  caixa_sessao_id BIGINT UNSIGNED NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  motivo VARCHAR(255) NULL,
  autorizado_por BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cm_sessao (caixa_sessao_id,created_at),
  KEY idx_cm_tenant (empresa_id,caixa_sessao_id),
  CONSTRAINT fk_cm_caixa_tenant FOREIGN KEY (caixa_sessao_id,empresa_id) REFERENCES caixa_sessoes(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_auth_tenant FOREIGN KEY (autorizado_por,empresa_id) REFERENCES users(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid_local VARCHAR(36) NOT NULL UNIQUE,
  empresa_id BIGINT UNSIGNED NOT NULL,
  caixa_sessao_id BIGINT UNSIGNED NOT NULL,
  cliente_id BIGINT UNSIGNED NULL,
  valor_subtotal DECIMAL(12,2) NOT NULL,
  valor_desconto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  valor_total DECIMAL(12,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'CONCLUIDA',
  chave_nfce VARCHAR(44) NULL,
  xml_nfce_url VARCHAR(255) NULL,
  fiscal_status VARCHAR(30) NOT NULL DEFAULT 'NAO_EMITIDA',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_vendas_data (empresa_id,created_at),
  KEY idx_vendas_caixa (caixa_sessao_id,created_at),
  UNIQUE KEY uk_venda_id_empresa (id,empresa_id),
  CONSTRAINT fk_venda_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_venda_caixa_tenant FOREIGN KEY (caixa_sessao_id,empresa_id) REFERENCES caixa_sessoes(id,empresa_id),
  CONSTRAINT fk_venda_cliente_tenant FOREIGN KEY (cliente_id,empresa_id) REFERENCES clientes(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_itens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  venda_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  quantidade DECIMAL(12,3) NOT NULL,
  preco_unitario DECIMAL(12,2) NOT NULL,
  desconto DECIMAL(12,2) NOT NULL DEFAULT 0,
  valor_total DECIMAL(12,2) NOT NULL,
  KEY idx_vi_tenant (empresa_id,venda_id),
  CONSTRAINT fk_vi_venda_tenant FOREIGN KEY (venda_id,empresa_id) REFERENCES vendas(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_vi_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_pagamentos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  venda_id BIGINT UNSIGNED NOT NULL,
  forma VARCHAR(30) NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  referencia VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_vp_venda (venda_id),
  KEY idx_vp_tenant (empresa_id,venda_id),
  CONSTRAINT fk_vp_venda_tenant FOREIGN KEY (venda_id,empresa_id) REFERENCES vendas(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos_delivery (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid VARCHAR(36) NOT NULL UNIQUE,
  empresa_id BIGINT UNSIGNED NOT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  entregador_id BIGINT UNSIGNED NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'RECEBIDO',
  valor_subtotal DECIMAL(12,2) NOT NULL,
  taxa_entrega DECIMAL(12,2) NOT NULL DEFAULT 0,
  valor_total DECIMAL(12,2) NOT NULL,
  forma_pagamento VARCHAR(30) NOT NULL,
  pagamento_status VARCHAR(30) NOT NULL DEFAULT 'PENDENTE',
  troco_para DECIMAL(12,2) NULL,
  pin_confirmacao VARCHAR(4) NOT NULL,
  endereco_entrega VARCHAR(255) NOT NULL,
  comprovante_url VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_delivery_status (empresa_id,status,created_at),
  KEY idx_delivery_rider (entregador_id,status),
  UNIQUE KEY uk_pedido_id_empresa (id,empresa_id),
  CONSTRAINT fk_pd_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_pd_cliente_tenant FOREIGN KEY (cliente_id,empresa_id) REFERENCES clientes(id,empresa_id),
  CONSTRAINT fk_pd_entregador_tenant FOREIGN KEY (entregador_id,empresa_id) REFERENCES users(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedido_itens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  pedido_id BIGINT UNSIGNED NOT NULL,
  produto_id BIGINT UNSIGNED NOT NULL,
  quantidade DECIMAL(12,3) NOT NULL,
  preco_unitario DECIMAL(12,2) NOT NULL,
  valor_total DECIMAL(12,2) NOT NULL,
  KEY idx_pi_tenant (empresa_id,pedido_id),
  CONSTRAINT fk_pi_pedido_tenant FOREIGN KEY (pedido_id,empresa_id) REFERENCES pedidos_delivery(id,empresa_id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_prod_tenant FOREIGN KEY (produto_id,empresa_id) REFERENCES produtos(id,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  pedido_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(40) NOT NULL,
  message VARCHAR(180) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_de_pedido (pedido_id,id),
  KEY idx_de_tenant (empresa_id,pedido_id),
  CONSTRAINT fk_de_pedido_tenant FOREIGN KEY (pedido_id,empresa_id) REFERENCES pedidos_delivery(id,empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS centros_custo (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(100) NOT NULL,
  codigo VARCHAR(30) NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uk_cc_codigo (empresa_id,codigo),
  CONSTRAINT fk_cc_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_financeiras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  centro_custo_id BIGINT UNSIGNED NULL,
  tipo VARCHAR(20) NOT NULL,
  pessoa_id BIGINT UNSIGNED NULL,
  pessoa_nome VARCHAR(150) NULL,
  descricao VARCHAR(150) NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  valor_pago DECIMAL(12,2) NOT NULL DEFAULT 0,
  juros DECIMAL(12,2) NOT NULL DEFAULT 0,
  desconto DECIMAL(12,2) NOT NULL DEFAULT 0,
  retencoes DECIMAL(12,2) NOT NULL DEFAULT 0,
  data_competencia DATE NULL,
  data_vencimento DATE NOT NULL,
  data_pagamento DATE NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'PENDENTE',
  categoria_dre VARCHAR(80) NOT NULL DEFAULT 'OUTROS',
  anexo_url VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_fin_vencimento (empresa_id,tipo,data_vencimento,status),
  CONSTRAINT fk_fin_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_fin_cc FOREIGN KEY (centro_custo_id) REFERENCES centros_custo(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regras_tributarias (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  ncm VARCHAR(8) NOT NULL,
  cest VARCHAR(7) NULL,
  regime_tributario VARCHAR(30) NOT NULL,
  icms_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  icms_st_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  fcp_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  pis_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  cofins_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  ipi_aliquota DECIMAL(7,4) NOT NULL DEFAULT 0,
  cst_csosn VARCHAR(4) NULL,
  cfop VARCHAR(4) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_rt_ncm (empresa_id,ncm,regime_tributario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fiscal_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  venda_id BIGINT UNSIGNED NULL,
  modelo VARCHAR(10) NOT NULL,
  chave VARCHAR(44) NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'PENDENTE_INTEGRACAO',
  contingencia TINYINT(1) NOT NULL DEFAULT 0,
  protocolo VARCHAR(50) NULL,
  xml_url VARCHAR(255) NULL,
  erro TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_fd_status (empresa_id,status,created_at),
  CONSTRAINT fk_fd_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_fd_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  tipo VARCHAR(40) NOT NULL,
  config_json LONGTEXT NOT NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_promo_active (empresa_id,ativo,starts_at,ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  setting_key VARCHAR(120) NOT NULL,
  setting_value LONGTEXT NULL,
  is_secret TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_setting (empresa_id,setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS integration_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  queue_name VARCHAR(80) NOT NULL,
  payload LONGTEXT NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  attempts INT NOT NULL DEFAULT 0,
  available_at DATETIME NOT NULL,
  last_error TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_jobs_queue (queue_name,status,available_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(80) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_rate_bucket_key (bucket,key_hash),
  KEY idx_rate_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id VARCHAR(80) NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  before_json LONGTEXT NULL,
  after_json LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_company_date (empresa_id,created_at),
  KEY idx_audit_user_date (user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NULL,
  ip_address VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_throttle (ip_address,success,attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- SaaS commercial layer (v0.2.0)
-- =========================================================
CREATE TABLE IF NOT EXISTS saas_admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  monthly_price DECIMAL(12,2) NOT NULL,
  max_users INT UNSIGNED NOT NULL DEFAULT 3,
  max_branches INT UNSIGNED NOT NULL DEFAULT 1,
  max_products INT UNSIGNED NOT NULL DEFAULT 2000,
  max_orders_month INT UNSIGNED NOT NULL DEFAULT 3000,
  features_json JSON NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL UNIQUE,
  plan_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'TRIAL',
  trial_starts_at DATETIME NOT NULL,
  trial_ends_at DATETIME NOT NULL,
  current_period_start DATETIME NULL,
  current_period_end DATETIME NULL,
  grace_ends_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  blocked_reason VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_saas_subscription_status (status,trial_ends_at,current_period_end),
  CONSTRAINT fk_saas_subscription_company FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
  CONSTRAINT fk_saas_subscription_plan FOREIGN KEY (plan_id) REFERENCES saas_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  subscription_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  reference_code VARCHAR(40) NOT NULL UNIQUE,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'OPEN',
  pix_txid VARCHAR(35) NOT NULL,
  pix_payload TEXT NULL,
  due_at DATETIME NOT NULL,
  reported_at DATETIME NULL,
  paid_at DATETIME NULL,
  paid_by_admin_id BIGINT UNSIGNED NULL,
  notes VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_saas_invoice_company (empresa_id,status,due_at),
  KEY idx_saas_invoice_status (status,due_at),
  CONSTRAINT fk_saas_invoice_company FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
  CONSTRAINT fk_saas_invoice_subscription FOREIGN KEY (subscription_id) REFERENCES saas_subscriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_saas_invoice_plan FOREIGN KEY (plan_id) REFERENCES saas_plans(id),
  CONSTRAINT fk_saas_invoice_admin FOREIGN KEY (paid_by_admin_id) REFERENCES saas_admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_usage_daily (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NOT NULL,
  usage_date DATE NOT NULL,
  users_count INT UNSIGNED NOT NULL DEFAULT 0,
  branches_count INT UNSIGNED NOT NULL DEFAULT 0,
  products_count INT UNSIGNED NOT NULL DEFAULT 0,
  sales_count INT UNSIGNED NOT NULL DEFAULT 0,
  delivery_orders_count INT UNSIGNED NOT NULL DEFAULT 0,
  storage_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_saas_usage_company_day (empresa_id,usage_date),
  CONSTRAINT fk_saas_usage_company FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL,
  is_secret TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  empresa_id BIGINT UNSIGNED NULL,
  entity_type VARCHAR(80) NULL,
  entity_id VARCHAR(80) NULL,
  meta_json JSON NULL,
  ip_address VARCHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_saas_audit_date (created_at),
  KEY idx_saas_audit_company (empresa_id,created_at),
  CONSTRAINT fk_saas_audit_admin FOREIGN KEY (admin_id) REFERENCES saas_admins(id) ON DELETE SET NULL,
  CONSTRAINT fk_saas_audit_company FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NULL,
  ip_address VARCHAR(64) NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_saas_login_throttle (ip_address,success,attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- DevSecOps v0.3.0: feature flags por plano/cliente
CREATE TABLE IF NOT EXISTS saas_features (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  default_enabled TINYINT(1) NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_plan_features (
  plan_id BIGINT UNSIGNED NOT NULL,
  feature_id BIGINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(plan_id,feature_id),
  CONSTRAINT fk_spf_plan FOREIGN KEY(plan_id) REFERENCES saas_plans(id) ON DELETE CASCADE,
  CONSTRAINT fk_spf_feature FOREIGN KEY(feature_id) REFERENCES saas_features(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_company_features (
  empresa_id BIGINT UNSIGNED NOT NULL,
  feature_id BIGINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL,
  reason VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(empresa_id,feature_id),
  CONSTRAINT fk_scf_empresa FOREIGN KEY(empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
  CONSTRAINT fk_scf_feature FOREIGN KEY(feature_id) REFERENCES saas_features(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- DevSecOps v0.3.0: fila estruturada de observabilidade. Não armazena corpo da requisição nem screenshot.
CREATE TABLE IF NOT EXISTS observability_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  empresa_id BIGINT UNSIGNED NULL,
  request_id VARCHAR(80) NOT NULL,
  event_type VARCHAR(80) NOT NULL,
  severity VARCHAR(20) NOT NULL DEFAULT 'ERROR',
  payload_json LONGTEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'STORED',
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_observability_queue (status,available_at,id),
  KEY idx_observability_tenant (empresa_id,created_at),
  CONSTRAINT fk_observability_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- A reserva é declarada antes de pedidos_delivery; esta FK tardia fecha a integridade tenant-aware do vínculo opcional.
ALTER TABLE estoque_reservas
  ADD CONSTRAINT fk_res_order_tenant FOREIGN KEY (pedido_delivery_id,empresa_id)
  REFERENCES pedidos_delivery(id,empresa_id) ON DELETE CASCADE;
