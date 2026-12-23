<?php
include 'conexao.php';

// 1. Pega os totais gerais para os cards de cima
$sql_cards = "SELECT 
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as total_novos,
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as total_atendimento,
                SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END) as total_pendentes,
                COUNT(*) as total_geral
              FROM glpi_tickets 
              WHERE is_deleted = 0 AND status NOT IN (5, 6)";

$res_cards = mysqli_query($conn, $sql_cards);
$dados_cards = $res_cards ? mysqli_fetch_assoc($res_cards) : [
    'total_novos' => 0,
    'total_atendimento' => 0,
    'total_pendentes' => 0,
    'total_geral' => 0
];

// 2. Pega o detalhamento por setor (sub-cards)
$setores_dados = [];
$sql_setores_detalhado = "SELECT e.completename AS entidade, 
                            SUM(CASE WHEN t.status = 1 THEN 1 ELSE 0 END) as novos,
                            SUM(CASE WHEN t.status = 2 THEN 1 ELSE 0 END) as atendimento,
                            SUM(CASE WHEN t.status = 4 THEN 1 ELSE 0 END) as pendente,
                            COUNT(*) as total_setor
                          FROM glpi_tickets t 
                          LEFT JOIN glpi_entities e ON t.entities_id = e.id 
                          WHERE t.is_deleted = 0 AND t.status NOT IN (5, 6) 
                          GROUP BY e.completename";

$res_setores = mysqli_query($conn, $sql_setores_detalhado);

if ($res_setores) {
    while($row = mysqli_fetch_assoc($res_setores)) {
        $setores_dados[] = $row;
    }
}

// 3. Une tudo em um JSON mestre
$resposta_completa = [
    'geral' => $dados_cards,
    'setores' => $setores_dados
];

header('Content-Type: application/json');
echo json_encode($resposta_completa);
?> 