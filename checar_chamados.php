<?php
include 'conexao.php';

// Pega o último ID que o JavaScript já tem na tela
$id_referencia = isset($_GET['ultimo_id']) ? intval($_GET['ultimo_id']) : 0;

// O SELECT com o filtro inteligente de status ativos:
$query = "SELECT 
            t.id, 
            t.name, 
            t.content AS descricao,
            t.date, 
            t.priority, 
            t.status,
            e.completename AS entidade,
            u.name AS requerente
          FROM glpi_tickets t
          LEFT JOIN glpi_entities e ON t.entities_id = e.id
          LEFT JOIN glpi_tickets_users tu ON t.id = tu.tickets_id AND tu.type = 1
          LEFT JOIN glpi_users u ON tu.users_id = u.id
          WHERE t.is_deleted = 0 
            AND t.status IN (1, 2, 4) 
            AND t.id > $id_referencia 
          ORDER BY t.id DESC LIMIT 1";

$res = mysqli_query($conn, $query);

if ($res && mysqli_num_rows($res) > 0) {
    $chamado = mysqli_fetch_assoc($res);
    echo json_encode($chamado);
} else {
    echo json_encode(['id' => 0]); // Nenhum chamado novo relevante
}
?>