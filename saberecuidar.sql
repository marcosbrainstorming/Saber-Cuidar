-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 15/07/2026 às 22:31
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `saberecuidar`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamentos`
--

CREATE TABLE `agendamentos` (
  `id` int(11) NOT NULL,
  `data_agendamento` date NOT NULL,
  `dia_semana` varchar(15) NOT NULL,
  `cliente_nome` varchar(100) NOT NULL,
  `cliente_fone` varchar(20) DEFAULT NULL,
  `servico_id` int(11) NOT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `horario_inicial` time NOT NULL,
  `previsao_termino` time NOT NULL,
  `status` enum('pendente','aprovado','concluido','cancelado') NOT NULL DEFAULT 'pendente',
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `agendamentos`
--

INSERT INTO `agendamentos` (`id`, `data_agendamento`, `dia_semana`, `cliente_nome`, `cliente_fone`, `servico_id`, `aluno_id`, `horario_inicial`, `previsao_termino`, `status`, `criado_em`) VALUES
(1, '2026-07-16', '', '', NULL, 5, 2, '20:00:00', '00:00:00', 'pendente', '2026-07-15 20:10:46'),
(2, '2026-07-22', '', '', NULL, 5, 2, '19:00:00', '00:00:00', 'pendente', '2026-07-15 20:12:47'),
(3, '2026-07-23', '', 'João', NULL, 5, 2, '17:00:00', '00:00:00', 'aprovado', '2026-07-15 20:19:04');

-- --------------------------------------------------------

--
-- Estrutura para tabela `servicos`
--

CREATE TABLE `servicos` (
  `id` int(11) NOT NULL,
  `nome_servico` varchar(100) NOT NULL,
  `tempo_estimado` time NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `servicos`
--

INSERT INTO `servicos` (`id`, `nome_servico`, `tempo_estimado`, `criado_em`) VALUES
(1, 'Corte de Cabelo Feminino', '01:00:00', '2026-07-15 17:19:13'),
(2, 'Escova e Hidratação', '01:30:00', '2026-07-15 17:19:13'),
(3, 'Design de Sobrancelhas', '00:45:00', '2026-07-15 17:19:13'),
(4, 'Manicure e Pedicure', '02:00:00', '2026-07-15 17:19:13'),
(5, 'Limpeza de Pele', '01:00:00', '2026-07-15 20:01:54');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `senha` varchar(255) NOT NULL,
  `nivel` enum('admin','aluno','cliente') DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `telefone`, `senha`, `nivel`, `criado_em`) VALUES
(1, 'Milena ', 'milena@saberecuidar.com', NULL, '123', 'admin', '2026-07-15 17:19:13'),
(2, 'Aluno Teste', 'teste@saberecuidar.com', NULL, '123', 'aluno', '2026-07-15 17:19:13'),
(4, 'João', 'joaocliente@gmail.com', '(33) 99999-9999', '123456', 'cliente', '2026-07-15 17:40:16');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_agendamento_servico` (`servico_id`),
  ADD KEY `fk_agendamento_usuario` (`aluno_id`);

--
-- Índices de tabela `servicos`
--
ALTER TABLE `servicos`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `servicos`
--
ALTER TABLE `servicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD CONSTRAINT `fk_agendamento_servico` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`),
  ADD CONSTRAINT `fk_agendamento_usuario` FOREIGN KEY (`aluno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
