<?php

defined('PLUGINPATH') or exit('No direct script access allowed');

/*
Plugin Name: Controle Bombeiros Mirins
Description: Gestão de alunos, mensalidades e análise de dados.
Version: 1.0.0
Requires at least: 2.8
*/

// Registra o menu na sidebar (hook correto do Rise CRM)
app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
  // Tenta carregar a tradução
  $lang_name = "Bombeiros";
  if (function_exists('lang')) {
    $translated = lang('bombeiros');
    if ($translated && $translated !== 'bombeiros') {
      $lang_name = $translated;
    }
  }

  $sidebar_menu["bombeiros"] = array(
    "name" => $lang_name,
    "url" => "bombeiros",
    "class" => "fa-fire",
    "position" => 3
  );

  return $sidebar_menu;
});

// Instalação automática de todas as tabelas ao carregar o plugin
if (function_exists('db_connect')) {
  try {
    $db = db_connect();
    if ($db) {
      $dbprefix = $db->getPrefix();

      // 1. Tabela siamesa_unidades
      $table_name = $dbprefix . 'siamesa_unidades';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
          `id` int(11) NOT NULL,
  `nome_unidade` varchar(100) NOT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `endereco` text DEFAULT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $db->query($sql);
      }

      // 2. Tabela siamesa_responsaveis
      $table_name = $dbprefix . 'siamesa_responsaveis';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
          `id` int(11) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `nascimento` date DEFAULT NULL,
  `rg` varchar(20) DEFAULT NULL,
  `cpf` varchar(14) NOT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `numero` varchar(10) DEFAULT NULL,
  `complemento` varchar(100) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cep` varchar(10) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `whats` varchar(20) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `recado` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` varchar(200) NOT NULL,
  `deleted` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";
        $db->query($sql);
      }

      // 3. Tabela siamesa_alunos
      $table_name = $dbprefix . 'siamesa_alunos';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
          `id` int(11) NOT NULL,
  `unidade_id` int(11) NOT NULL,
  `responsavel_id` int(11) NOT NULL,
  `nome_aluno` varchar(150) NOT NULL,
  `nascimento_aluno` date DEFAULT NULL,
  `rg_aluno` varchar(20) DEFAULT NULL,
  `cpf_aluno` varchar(14) DEFAULT NULL,
  `turma` enum('08:30-11:00','11:30-14:00','14:30-17:00') NOT NULL,
  `curso` varchar(100) DEFAULT NULL,
  `tamanho_camisa` varchar(10) DEFAULT NULL,
  `valor_mensalidade` decimal(10,2) NOT NULL,
  `data_matricula` date DEFAULT NULL,
  `data_inicio` date DEFAULT NULL,
  `status` enum('Ativo','Cancelado') DEFAULT 'Ativo',
  `deleted` tinyint(1) DEFAULT 0,
  `horario` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";
        $db->query($sql);
      }

      // 4. Tabela siamesa_cobrancas
      $table_name = $dbprefix . 'siamesa_cobrancas';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
           `id` int(11) NOT NULL,
  `aluno_id` int(11) NOT NULL,
  `vencimento` date NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `competencia` varchar(20) NOT NULL,
  `status` enum('Pago','Pendente','Atrasado') DEFAULT 'Pendente',
  `tipo` enum('Mensalidade','Inscrição','Material') DEFAULT 'Mensalidade',
  `data_pagamento` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";
        $db->query($sql);
      }

      // 5. Tabela siamesa_presenca
      $table_name = $dbprefix . 'siamesa_presenca';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `aluno_id` int(11) NOT NULL COMMENT 'ID do aluno (FK)',
          `data_aula` date NOT NULL,
          `status` tinyint(1) DEFAULT 0 COMMENT '0=Falta, 1=Presente',
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_aluno` (`aluno_id`),
          KEY `idx_data` (`data_aula`),
          UNIQUE KEY `unique_aluno_data` (`aluno_id`, `data_aula`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $db->query($sql);
      }

      // 6. Tabela siamesa_comprovantes
      $table_name = $dbprefix . 'siamesa_comprovantes';
      if (!$db->tableExists($table_name)) {
        $sql = "CREATE TABLE IF NOT EXISTS `" . $table_name . "` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `numero_comprovante` varchar(50) DEFAULT NULL COMMENT 'Nº do comprovante',
          `data_emissao` date DEFAULT NULL COMMENT 'Data de emissão do comprovante',
          `responsavel_id` int(11) NOT NULL COMMENT 'ID do responsável (FK)',
          `responsavel_nome` varchar(255) DEFAULT NULL COMMENT 'Nome do responsável',
          `responsavel_cpf` varchar(20) DEFAULT NULL COMMENT 'CPF do responsável formatado',
          `aluno_id` int(11) NOT NULL COMMENT 'ID do aluno (FK)',
          `aluno_nome` varchar(255) DEFAULT NULL COMMENT 'Nome do aluno',
          `aluno_nome_adicional` varchar(255) DEFAULT NULL COMMENT 'Nome do segundo aluno (se houver)',
          `mensalidade_numero` tinyint(4) DEFAULT NULL COMMENT '1=1º Mensalidade, 2=2º, etc. (1-6)',
          `valor` decimal(10,2) NOT NULL COMMENT 'Valor em R$',
          `forma_pagamento` enum('BOLETO','CRÉDITO','DÉBITO','PIX') DEFAULT NULL COMMENT 'Forma de pagamento',
          `conferido_por` varchar(255) DEFAULT NULL COMMENT 'Nome de quem conferiu',
          `data_conferencia` date DEFAULT NULL COMMENT 'Data da conferência',
          `cobranca_id` int(11) DEFAULT NULL COMMENT 'ID da cobrança relacionada (FK)',
          `arquivo_path` varchar(500) DEFAULT NULL COMMENT 'Caminho do arquivo PDF gerado',
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `deleted` tinyint(1) DEFAULT 0,
          PRIMARY KEY (`id`),
          KEY `idx_responsavel` (`responsavel_id`),
          KEY `idx_aluno` (`aluno_id`),
          KEY `idx_cobranca` (`cobranca_id`),
          KEY `idx_numero` (`numero_comprovante`),
          KEY `idx_data_emissao` (`data_emissao`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $db->query($sql);
      }
    }
  } catch (\Exception $e) {
    // Se falhar, apenas registra no log - as tabelas podem ser criadas manualmente
    log_message('error', 'Erro ao criar tabelas do plugin Bombeiros: ' . $e->getMessage());
  }
}