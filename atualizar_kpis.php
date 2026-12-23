<?php
// 1. Conexão obrigatória com o banco
include 'conexao.php';

// 2. Dicionários de tradução para os gráficos
$status_map = [
    1 => "Novo",
    2 => "Em Atendimento",
    3 => "Solucionado",
    4 => "Pendente"
];

$priority_map = [
    1 => "Muito Baixa",
    2 => "Baixa",
    3 => "Média",
    4 => "Alta",
    5 => "Muito Alta"
];

// 3. Gráfico de Prioridades
$sql_prioridades = "SELECT priority, COUNT(*) as total 
                    FROM glpi_tickets 
                    WHERE is_deleted = 0 AND status NOT IN (5, 6) 
                    GROUP BY priority";
$res_prioridades = mysqli_query($conn, $sql_prioridades);
$labels_prioridade = [];
$dados_prioridade = [];
while($row = mysqli_fetch_assoc($res_prioridades)) {
    $prio_id = $row['priority'];
    $labels_prioridade[] = isset($priority_map[$prio_id]) ? $priority_map[$prio_id] : "Não Definida";
    $dados_prioridade[] = $row['total'];
}

// 4. Gráfico de Status
$sql_status_chart = "SELECT status, COUNT(*) as total 
                     FROM glpi_tickets 
                     WHERE is_deleted = 0 AND status NOT IN (5, 6) 
                     GROUP BY status";
$res_status_chart = mysqli_query($conn, $sql_status_chart);
$labels_status = [];
$dados_status = [];
while($row_st = mysqli_fetch_assoc($res_status_chart)) {
    $st_id = $row_st['status'];
    $labels_status[] = isset($status_map[$st_id]) ? $status_map[$st_id] : "Outros";
    $dados_status[] = $row_st['total'];
}

// 5. Top Requerentes
$sql_requerentes = "SELECT u.name AS requerente, COUNT(*) AS total
                    FROM glpi_tickets t
                    INNER JOIN glpi_tickets_users tu ON t.id = tu.tickets_id AND tu.type = 1
                    INNER JOIN glpi_users u ON tu.users_id = u.id
                    WHERE t.is_deleted = 0 AND t.status NOT IN (5, 6)
                    GROUP BY u.id, u.name
                    ORDER BY total DESC
                    LIMIT 5";
$res_req = mysqli_query($conn, $sql_requerentes);
$labels_req = [];
$dados_req = [];
while($row = mysqli_fetch_assoc($res_req)) {
    $labels_req[] = $row['requerente'];
    $dados_req[] = $row['total'];
}

// 6. Gráfico Laranja Original (Volumes por Setor/Entidade) - INTACTO
$sql_entidades = "SELECT e.name AS entidade, COUNT(*) AS total
                  FROM glpi_tickets t
                  INNER JOIN glpi_entities e ON t.entities_id = e.id
                  WHERE t.is_deleted = 0 AND t.status NOT IN (5, 6)
                  GROUP BY e.id, e.name
                  ORDER BY total DESC
                  LIMIT 5";
$res_ent = mysqli_query($conn, $sql_entidades);
$labels_ent = [];
$dados_ent = [];
while($row = mysqli_fetch_assoc($res_ent)) {
    $labels_ent[] = $row['entidade'];
    $dados_ent[] = $row['total'];
}

// 7. NOVO: Chamados em Aberto por Departamento/Localização do Usuário
$sql_loc_usuario = "SELECT l.name AS departamento, COUNT(t.id) AS total
                    FROM glpi_tickets t 
                    INNER JOIN glpi_tickets_users tu ON t.id = tu.tickets_id AND tu.type = 1 
                    INNER JOIN glpi_users u ON tu.users_id = u.id 
                    INNER JOIN glpi_locations l ON u.locations_id = l.id
                    WHERE t.is_deleted = 0 AND t.status NOT IN (5, 6) 
                    GROUP BY l.id, l.name
                    ORDER BY total DESC";
$res_loc = mysqli_query($conn, $sql_loc_usuario);
$labels_loc = [];
$dados_loc = [];
while($row_loc = mysqli_fetch_assoc($res_loc)) {
    $labels_loc[] = $row_loc['departamento'];
    $dados_loc[] = $row_loc['total'];
}

// 8. Pacotão Geral em JSON com as chaves separadas
header('Content-Type: application/json');
echo json_encode([
    'status' => ['labels' => $labels_status, 'dados' => $dados_status],
    'prioridade' => ['labels' => $labels_prioridade, 'dados' => $dados_prioridade],
    'requerentes' => ['labels' => $labels_req, 'dados' => $dados_req],
    'setores' => ['labels' => $labels_ent, 'dados' => $dados_ent],              // Mantém o gráfico laranja original intacto
    'departamentos_loc' => ['labels' => $labels_loc, 'dados' => $dados_loc]     // Nova chave para o gráfico de baixo
]);

// RANKING: Top 5 Chamados Mais Antigos em Aberto
$sql_antigos = "SELECT 
                    t.id, 
                    t.name, 
                    t.date, 
                    u.name AS requerente
                FROM glpi_tickets t
                LEFT JOIN glpi_tickets_users tu ON t.id = tu.tickets_id AND tu.type = 1
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE t.is_deleted = 0 AND t.status NOT IN (5, 6) 
                ORDER BY t.date ASC 
                LIMIT 5";

$res_antigos = mysqli_query($conn, $sql_antigos);

$chamados_antigos = [];

if ($res_antigos) {
    while($row = mysqli_fetch_assoc($res_antigos)) {
        $chamados_antigos[] = $row;
    }
}
?> 