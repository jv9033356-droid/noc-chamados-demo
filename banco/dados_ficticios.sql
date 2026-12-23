-- Dados 100% fictícios. As datas são relativas ao dia em que o arquivo é carregado.
SET NAMES utf8mb4;
USE noc_demo;

INSERT INTO glpi_entities VALUES
(1, 'T.I', 'Empresa Exemplo > T.I'),
(2, 'Manutenção', 'Empresa Exemplo > Manutenção'),
(3, 'Contas a Pagar', 'Empresa Exemplo > Contas a Pagar');

INSERT INTO glpi_locations VALUES
(1, 'Logística'),
(2, 'Financeiro'),
(3, 'Recepção'),
(4, 'Vendas'),
(5, 'Estoque');

INSERT INTO glpi_users VALUES
(1, 'usuario.01', 1),
(2, 'usuario.02', 2),
(3, 'usuario.03', 3),
(4, 'usuario.04', 4),
(5, 'usuario.05', 5),
(6, 'usuario.06', 1),
(7, 'usuario.07', 2),
(8, 'usuario.08', 3);

INSERT INTO glpi_tickets (id, entities_id, name, content, date, status, priority, is_deleted) VALUES
(1, 1, 'Troca de monitor', '<p>O monitor apresenta falhas na imagem.</p>', NOW() - INTERVAL 976 HOUR, 5, 3, 0),
(2, 1, 'Troca de monitor', '<p>O monitor apresenta falhas na imagem.</p>', NOW() - INTERVAL 919 HOUR, 2, 2, 0),
(3, 1, 'Erro ao abrir planilha', '<p>O arquivo não abre no computador.</p>', NOW() - INTERVAL 868 HOUR, 4, 5, 0),
(4, 2, 'Lâmpada queimada', '<p>Trocar lâmpada do corredor.</p>', NOW() - INTERVAL 813 HOUR, 4, 2, 0),
(5, 1, 'Impressora sem rede', '<p>A impressora do setor não responde.</p>', NOW() - INTERVAL 765 HOUR, 4, 3, 0),
(6, 1, 'Erro ao abrir planilha', '<p>O arquivo não abre no computador.</p>', NOW() - INTERVAL 713 HOUR, 2, 3, 0),
(7, 1, 'Troca de monitor', '<p>O monitor apresenta falhas na imagem.</p>', NOW() - INTERVAL 666 HOUR, 6, 4, 0),
(8, 1, 'Acesso à pasta compartilhada', '<p>Preciso de acesso à pasta do setor.</p>', NOW() - INTERVAL 619 HOUR, 1, 3, 0),
(9, 1, 'Impressora sem rede', '<p>A impressora do setor não responde.</p>', NOW() - INTERVAL 574 HOUR, 5, 3, 0),
(10, 1, 'Internet instável', '<p>A conexão cai várias vezes ao dia.</p>', NOW() - INTERVAL 533 HOUR, 6, 3, 0),
(11, 1, 'Erro ao abrir planilha', '<p>O arquivo não abre no computador.</p>', NOW() - INTERVAL 488 HOUR, 2, 3, 0),
(12, 1, 'Impressora sem rede', '<p>A impressora do setor não responde.</p>', NOW() - INTERVAL 447 HOUR, 1, 2, 0),
(13, 1, 'Erro ao abrir planilha', '<p>O arquivo não abre no computador.</p>', NOW() - INTERVAL 411 HOUR, 2, 3, 0),
(14, 2, 'Ar-condicionado sem refrigerar', '<p>O aparelho liga, mas não resfria.</p>', NOW() - INTERVAL 370 HOUR, 4, 3, 0),
(15, 1, 'Troca de monitor', '<p>O monitor apresenta falhas na imagem.</p>', NOW() - INTERVAL 334 HOUR, 2, 3, 0),
(16, 3, 'Segunda via de boleto', '<p>Solicito a segunda via do boleto.</p>', NOW() - INTERVAL 300 HOUR, 1, 3, 0),
(17, 2, 'Ar-condicionado sem refrigerar', '<p>O aparelho liga, mas não resfria.</p>', NOW() - INTERVAL 269 HOUR, 4, 2, 0),
(18, 2, 'Lâmpada queimada', '<p>Trocar lâmpada do corredor.</p>', NOW() - INTERVAL 236 HOUR, 1, 3, 0),
(19, 3, 'Conferência de nota', '<p>Validar os dados da nota fiscal.</p>', NOW() - INTERVAL 205 HOUR, 4, 4, 0),
(20, 1, 'Computador lento', '<p>O computador demora para iniciar.</p>', NOW() - INTERVAL 177 HOUR, 4, 4, 0),
(21, 2, 'Porta com defeito', '<p>A porta não fecha corretamente.</p>', NOW() - INTERVAL 153 HOUR, 1, 4, 0),
(22, 1, 'Impressora sem rede', '<p>A impressora do setor não responde.</p>', NOW() - INTERVAL 127 HOUR, 1, 3, 0),
(23, 1, 'Troca de monitor', '<p>O monitor apresenta falhas na imagem.</p>', NOW() - INTERVAL 103 HOUR, 2, 5, 0),
(24, 1, 'Internet instável', '<p>A conexão cai várias vezes ao dia.</p>', NOW() - INTERVAL 81 HOUR, 2, 3, 0),
(25, 1, 'Impressora sem rede', '<p>A impressora do setor não responde.</p>', NOW() - INTERVAL 66 HOUR, 1, 3, 0),
(26, 1, 'Acesso à pasta compartilhada', '<p>Preciso de acesso à pasta do setor.</p>', NOW() - INTERVAL 47 HOUR, 2, 2, 0),
(27, 1, 'Acesso à pasta compartilhada', '<p>Preciso de acesso à pasta do setor.</p>', NOW() - INTERVAL 32 HOUR, 4, 3, 0),
(28, 1, 'Acesso à pasta compartilhada', '<p>Preciso de acesso à pasta do setor.</p>', NOW() - INTERVAL 19 HOUR, 4, 2, 0),
(29, 1, 'Erro ao abrir planilha', '<p>O arquivo não abre no computador.</p>', NOW() - INTERVAL 10 HOUR, 2, 5, 0),
(30, 2, 'Porta com defeito', '<p>A porta não fecha corretamente.</p>', NOW() - INTERVAL 4 HOUR, 1, 4, 0);

INSERT INTO glpi_tickets_users (tickets_id, users_id, type) VALUES
(1, 6, 1),
(2, 2, 1),
(3, 4, 1),
(4, 1, 1),
(5, 6, 1),
(6, 2, 1),
(7, 2, 1),
(8, 6, 1),
(9, 7, 1),
(10, 3, 1),
(11, 1, 1),
(12, 3, 1),
(13, 8, 1),
(14, 8, 1),
(15, 2, 1),
(16, 2, 1),
(17, 1, 1),
(18, 2, 1),
(19, 1, 1),
(20, 1, 1),
(21, 3, 1),
(22, 4, 1),
(23, 8, 1),
(24, 7, 1),
(25, 1, 1),
(26, 1, 1),
(27, 7, 1),
(28, 4, 1),
(29, 1, 1),
(30, 6, 1);
