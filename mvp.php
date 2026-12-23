<?php
// O include PRECISA estar aqui em cima
include 'conexao.php'; 

    // 1. Chamados NOVOS (status = 1)
    $sql_novos = "SELECT 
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
                WHERE t.is_deleted = 0 AND t.status = 1 
                ORDER BY t.date DESC";
    $res_novos = mysqli_query($conn, $sql_novos);

    // 2. Chamados EM ATENDIMENTO (status = 2)
    $sql_atendimento = "SELECT 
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
                        WHERE t.is_deleted = 0 AND t.status = 2 
                        ORDER BY t.date DESC";
    $res_atendimento = mysqli_query($conn, $sql_atendimento);

    // 3. Chamados PENDENTES (status = 4)
    $sql_pendentes = "SELECT 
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
                    WHERE t.is_deleted = 0 AND t.status = 4 
                    ORDER BY t.date DESC";
                    
    $res_pendentes = mysqli_query($conn, $sql_pendentes);

// Dicionário de Status (o GLPI usa esses IDs)
$status_map = [
    1 => "Novo",
    2 => "Em Atendimento",
    3 => "Solucionado",
    4 => "Pendente"
];

// Dicionário de Prioridade
$priority_map = [
    1 => "Muito Baixa",
    2 => "Baixa",
    3 => "Média",
    4 => "Alta",
    5 => "Muito Alta"
];

$sql_max = "SELECT MAX(id) as id_inicial FROM glpi_tickets";
$res_max = mysqli_query($conn, $sql_max);
$row_max = mysqli_fetch_assoc($res_max);
$id_inicial = $row_max['id_inicial'];

// Consulta para contar os totais por status na mesma regra de ativos (is_deleted = 0 AND status NOT IN (5, 6))
$sql_cards = "SELECT 
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as total_novos,
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as total_atendimento,
                SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END) as total_pendentes,
                COUNT(*) as total_geral
              FROM glpi_tickets 
              WHERE is_deleted = 0 AND status NOT IN (5, 6)";

$res_cards = mysqli_query($conn, $sql_cards);
$dados_cards = mysqli_fetch_assoc($res_cards);

$total_novos = $dados_cards['total_novos'] ?? 0;
$total_atendimento = $dados_cards['total_atendimento'] ?? 0;
$total_pendentes = $dados_cards['total_pendentes'] ?? 0;
$total_geral = $dados_cards['total_geral'] ?? 0;

// Consulta para pegar a quantidade de chamados por prioridade (para o gráfico de barras)
$sql_prioridades = "SELECT priority, COUNT(*) as total 
                    FROM glpi_tickets 
                    WHERE is_deleted = 0 AND status NOT IN (5, 6) 
                    GROUP BY priority";
$res_prioridades = mysqli_query($conn, $sql_prioridades);

$labels_prioridade = [];
$dados_prioridade = [];

while($row = mysqli_fetch_assoc($res_prioridades)) {
    // Garante que se vier vazio/nulo, não quebra a aplicação
    $prio_id = $row['priority'];
    $nome_prioridade = isset($priority_map[$prio_id]) ? $priority_map[$prio_id] : "Não Definida";
    
    $labels_prioridade[] = $nome_prioridade;
    $dados_prioridade[] = $row['total'];
}

// Consulta para pegar a quantidade de chamados por status (para o gráfico da esquerda)
$sql_status_chart = "SELECT status, COUNT(*) as total 
                     FROM glpi_tickets 
                     WHERE is_deleted = 0 AND status NOT IN (5, 6) 
                     GROUP BY status";
$res_status_chart = mysqli_query($conn, $sql_status_chart);

$labels_status = [];
$dados_status = [];

while($row_st = mysqli_fetch_assoc($res_status_chart)) {
    $st_id = $row_st['status'];
    $nome_status = isset($status_map[$st_id]) ? $status_map[$st_id] : "Outros";
    
    $labels_status[] = $nome_status;
    $dados_status[] = $row_st['total'];
}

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
    $labels_req[] = $row['requerente']; // Nomes (Ex: USUARIO.EXEMPLO)
    $dados_req[] = $row['total'];       // Quantidade (Ex: 5)
}

// Consulta para pegar o Top 5 Entidades/Setores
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
    $labels_ent[] = $row['entidade']; // Nomes (Ex: EMPRESA EXEMPLO > T.I)
    $dados_ent[] = $row['total'];     // Quantidade
}

// Garante que a variável começa vazia para evitar o aviso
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

// NOVO: Chamados em Aberto por Localização/Departamento do Usuário (GRÁFICO AZUL)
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
                LIMIT 10";

$res_antigos = mysqli_query($conn, $sql_antigos);

$chamados_antigos = [];
if ($res_antigos) {
    while($row = mysqli_fetch_assoc($res_antigos)) {
        $chamados_antigos[] = $row;
    }
}

?>

<!DOCTYPE html>
<html>
<head>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>


    <title>NOC | Chamados GLPI</title>

<style>
   
    :root {
        /* =========================
        CORES GERAIS
        ========================= */
        --bg-body: #0d0d0d;
        --bg-table: #1a1a1a;
        --verde-matrix: #00ff41;
        --verde-header: #004d40;
        --texto-geral: #d1d1d1;


        /* =========================
        STATUS DOS CHAMADOS
        Usadas exclusivamente
        para status
        ========================= */
        --status-novo: #ff3e3e;
        --status-atendimento: #00b4d8;
        --status-pendente: #f39c12;


        /* =========================
        GRÁFICO POR SETOR
        ========================= */
       --setor-ti: #1d4ed8; /* Azul escuro forte */
       --setor-manutencao: #22c55e;    /* Verde */
       --setor-contas-pagar: #e76f51; /* Terracota / coral queimado */


        /* =========================
        TOP 5 REQUERENTES
        ========================= */
        --requerente-1: #3b82f6; /* Azul */
        --requerente-2: #10b981; /* Verde */
        --requerente-3: #94a3b8; /* Prata / cinza azulado */
        --requerente-4: #f59e0b; /* Laranja */
        --requerente-5: #991b1b; /* Vermelho vinho */
        font-family: 'Segoe UI', Tahoma, sans-serif; /* Fonte legível e moderna */
        background-color: var(--bg-body); 
        color: var(--texto-geral); 
        padding: 30px; 

        /* =========================
        PRIORIDADES
        ========================= */
        --prioridade-media: #facc15; /* Amarelo */
        --prioridade-alta: #ff2020;  /* Vermelho forte */
    }

    h2 { 
        color: var(--verde-matrix); 
        text-transform: uppercase; 
        font-family: 'Courier New', monospace;
        letter-spacing: 2px;
        margin-bottom: 14px;
        font-size: 1.55rem;
    }

    table { 
        width: 100%; 
        border-collapse: separate; 
        border-spacing: 0;
        background: var(--bg-table); 
        border-radius: 8px; /* Cantos arredondados suavizam o visual */
        overflow: hidden;
        border: 1px solid #333;
    }
    
    th { 
        background-color: var(--verde-header); 
        color: var(--verde-matrix); 
        text-align: left; 
        padding: 15px; 
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.9rem;
    }
    
    td { 
        padding: 12px 15px; 
        border-bottom: 1px solid #333;
        font-size: 0.95rem;
    }

    /* Efeito de hover suave */
    tr:hover { background-color: #262626; transition: 0.2s; }

    /* Estilo para as seções de tabelas divididas */
    .tabelas-container {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-top: 10px;
        align-items: start;
    }

    .tabela-bloco {
        background: var(--bg-table);
        border: 1px solid #333;
        border-radius: 8px;
        padding: 15px;
        overflow-x: auto;
    }

   /* ==========================================
   TABELAS COLAPSÁVEIS
   PENDENTES / ATENDIMENTO / NOVOS
    ========================================== */

    .bloco-pendentes-colapsavel,
    .bloco-atendimento-colapsavel,
    .bloco-novos-colapsavel {
        background: var(--bg-table);
        border: 1px solid #333;
        border-radius: 8px;
        margin-bottom: 0;
        align-self: start;
        width: 100%;
        overflow: hidden;
        min-height: 44px;
    }

    /* ==========================================
    CABEÇALHOS
    ========================================== */

    .titulo-pendentes,
    .titulo-atendimento,
    .titulo-novos {
        cursor: pointer;
        font-family: 'Courier New', monospace;
        font-size: 0.90rem;
        padding: 9px 12px;
        outline: none;
        user-select: none;
        font-weight: bold;
        display: flex;
        align-items: center;
        min-height: 44px;
    }

    /* Cor específica de cada título */

    .titulo-pendentes {
        color: var(--status-pendente);
    }

    .titulo-atendimento {
        color: var(--status-atendimento);
    }

    .titulo-novos {
        color: var(--status-novo);
    }


    /* ==========================================
    CONTEÚDO DAS TABELAS
    ========================================== */

    .conteudo-pendentes,
    .conteudo-atendimento,
    .conteudo-novos {
        padding: 15px;
        border-top: 1px solid #333;
    }


    /* Tabelas internas */

    .conteudo-pendentes table,
    .conteudo-atendimento table,
    .conteudo-novos table {
        width: 100%;
        font-size: 0.88rem;
    }

    .conteudo-pendentes th,
    .conteudo-pendentes td,
    .conteudo-atendimento th,
    .conteudo-atendimento td,
    .conteudo-novos th,
    .conteudo-novos td {
        padding: 9px 10px;
    }

    /* Cabeçalho clicável */
    .titulo-pendentes {
        cursor: pointer;
        color: var(--verde-matrix);
        font-family: 'Courier New', monospace;
        font-size: 1.1rem;
        padding: 15px;
        outline: none;
        user-select: none;
    }

    /* Conteúdo que só aparece quando abrir */
    .conteudo-pendentes {
        padding: 15px;
        border-top: 1px solid #333;
    }

    /* Mantém a tabela compacta como era antes */
    .conteudo-pendentes table {
        width: 100%;
        font-size: 0.85rem;
    }

    .conteudo-pendentes th,
    .conteudo-pendentes td {
        padding: 8px 10px;
    }

    .tabela-bloco h3 {
        font-size: 1rem;
        margin-bottom: 15px;
        text-transform: uppercase;
        font-family: 'Courier New', monospace;
    }

    .bloco-novo h3 {
        color: var(--status-novo);
    }

    .bloco-atendimento h3 {
        color: var(--status-atendimento);
    }

    .bloco-pendente h3 {
        color: var(--status-pendente);
    }

    /* Tabelas internas menores para caber nas colunas */
    .tabela-bloco table {
        width: 100%;
        font-size: 0.85rem;
    }
    
    .tabela-bloco th, .tabela-bloco td {
        padding: 8px 10px;
    }

    /* Cores de status */
    .status-novo {
    color: var(--status-novo);
    font-weight: bold;
    }

    .status-atendimento {
        color: var(--status-atendimento);
    }

    .status-pendente {
        color: var(--status-pendente);
    }

    /* ==========================================
    CARDS DO TOPO - TODOS NA MESMA LINHA
    ========================================== */

        .cards-container {
        display: flex;
        gap: 14px;
        margin-bottom: 18px;

        max-width: 3000px;

        margin-left: auto;
        margin-right: auto;
    }

    .card {
        flex: 0.85 1 0;
        min-width: 0;

        background: var(--bg-table);
        border: 1px solid #333;
        border-radius: 6px;

        padding: 15px 18px;
        min-height: 92px;

        text-align: center;

        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .card h3 {
        font-size: 1.10rem;
        color: var(--texto-geral);
        text-transform: uppercase;
        margin-bottom: 9px;
        font-family: 'Segoe UI', Tahoma, sans-serif;
        letter-spacing: 1px;
    }

    .card .valor {
        font-size: 2.45rem;
        font-weight: bold;
        color: var(--verde-matrix);
        font-family: 'Courier New', monospace;
    }

    /* Cores específicas para destacar os números dos cards se quiser */
        .card.novo .valor {
            color: var(--status-novo);
        }

        .card.atendimento .valor {
            color: var(--status-atendimento);
        }

        .card.pendente .valor {
            color: var(--status-pendente);
        }

        /* Estilo para a linha de detalhes que vai abrir ao clicar */
        .linha-detalhes {
            background-color: #151515 !important;
        }
        .conteudo-detalhes {
            padding: 15px;
            color: #00ff41;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            border-left: 3px solid var(--verde-matrix);
        }
        /* Deixa o cursor com cara de clicável no título */
        td.titulo-chamado {
            cursor: pointer;
            color: #fff;
        }
        td.titulo-chamado:hover {
            color: var(--verde-matrix);
            text-decoration: underline;
        }

        .sub-cards-container {
        display: flex;
        gap: 15px;
        margin-bottom: 25px;
        max-width: 1800px;
        margin-left: auto;
        margin-right: auto;
    }

    .sub-card {
        flex: 1.35 1 0;
        min-width: 0;

        background: #141414;
        border: 1px solid #2b2b2b;
        border-radius: 6px;
        padding: 12px 14px;
        min-height: 92px;

        text-align: center;

        display: flex;
        flex-direction: column;
        justify-content: center;

        overflow: hidden;
    }

    .sub-card h4 {
        font-size: 1rem;
        color: #999;
        text-transform: uppercase;
        margin-bottom: 7px;
        font-family: 'Segoe UI', Tahoma, sans-serif;
        font-weight: 600;
    }

    .sub-card .valor-sub {
    font-size: 1.75rem !important;
    font-weight: bold;
    color: #00b4d8;
    font-family: 'Courier New', monospace;
    }

    .card-painel {
    background-color: #1a1a1a;
    border: 1px solid #333;
    border-radius: 8px;
    padding: 14px;
    height: 308px;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    min-width: 0;
   }

    .card-painel h3 {
        font-size: 0.95rem;
        color: #00ff66;
        margin-bottom: 12px;
        text-transform: uppercase;
    }

    .tabela-container {
    overflow-y: auto;
    max-height: 238px;
   }

  .tabela-antigos {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.88rem;
    color: #ddd;
   }

    .tabela-antigos th,
    .tabela-antigos td {
        padding: 7px 9px;
        text-align: left;
        border-bottom: 1px solid #252525;
    }

    .tabela-antigos th {
        color: #00ff66;
        font-weight: 600;
        background-color: #1f1f1f;
        position: sticky;
        top: 0;
    }

    .tabela-antigos tr:hover {
        background-color: #222;
    }

    .detalhes-status {
        font-size: clamp(0.68rem, 0.75vw, 0.95rem);
        line-height: 1.35;
        white-space: nowrap;
        width: 100%;
        min-width: 0;
        text-align: center;
    }

        #dashboard {
        width: 1920px;
        transform-origin: top left;
        will-change: transform;
    }

.grafico-bloco,
.card-painel {
    background: var(--bg-table);
    border: 1px solid #333;
    border-radius: 8px;
    padding: 14px !important;
}

.grafico-bloco h3,
.card-painel h3 {
    font-size: 1.02rem !important;
    margin-bottom: 10px !important;
    color: var(--verde-matrix) !important;
    font-family: 'Courier New', monospace !important;
}
    
</style> 
</head>
<body>

    <!-- ÁREA PRINCIPAL DO DASHBOARD -->
    <div id="dashboard">

    <h2>Chamados em Aberto</h2>

   <!-- TODOS OS CARDS NA MESMA LINHA -->
        <div class="cards-container">

            <!-- CARDS GERAIS -->
            <div class="card novo">
                <h3>Novos</h3>
                <div class="valor" id="card-novos">
                    <?php echo $total_novos; ?>
                </div>
            </div>

            <div class="card atendimento">
                <h3>Em Atendimento</h3>
                <div class="valor" id="card-atendimento">
                    <?php echo $total_atendimento; ?>
                </div>
            </div>

            <div class="card pendente">
                <h3>Pendentes</h3>
                <div class="valor" id="card-pendentes">
                    <?php echo $total_pendentes; ?>
                </div>
            </div>

            <div class="card">
                <h3>Total Geral</h3>
                <div class="valor" id="card-geral">
                    <?php echo $total_geral; ?>
                </div>
            </div>


            <!-- CARDS POR SETOR -->
            <?php foreach($setores_dados as $dado): ?>

                <div class="sub-card">

                    <h4>
                        <?php echo $dado['entidade']; ?>
                    </h4>

                    <div class="detalhes-status">

                        <span style="color: #ff3e3e;">
                            Novos: <?php echo $dado['novos']; ?>
                        </span>

                        |

                        <span style="color: #00b4d8;">
                            Em Atendimento: <?php echo $dado['atendimento']; ?>
                        </span>

                        |

                        <span style="color: #f39c12;">
                            Pendentes: <?php echo $dado['pendente']; ?>
                        </span>

                    </div>

                    <div
                        class="valor-sub"
                        style="margin-top: 5px; font-size: 1.2rem;"
                    >
                        Total: <?php echo $dado['total_setor']; ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>
        <!-- FIM DOS CARDS -->
     
    <!-- CONTAINER DOS GRÁFICOS (Subiu para o Topo) -->
            <div class="graficos-container"
            style="display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 12px;
                    margin-top: 12px;
                    margin-bottom: 14px;">
        
        <!-- BLOCO 1: STATUS -->
        <div class="grafico-bloco" style="background: var(--bg-table); border: 1px solid #333; border-radius: 8px; padding: 20px; min-width: 0;">
            <h3 style="color: var(--verde-matrix); font-family: 'Courier New', monospace; font-size: 1rem; margin-bottom: 15px;">Distribuição por Status</h3>
                 <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="graficoStatus"></canvas>
            </div>
        </div>

        <!-- BLOCO 2: PRIORIDADE -->
        <div class="grafico-bloco" style="background: var(--bg-table); border: 1px solid #333; border-radius: 8px; padding: 20px; min-width: 0;">
            <h3 style="color: var(--verde-matrix); font-family: 'Courier New', monospace; font-size: 1rem; margin-bottom: 15px;">Chamados por Prioridade</h3>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="graficoPrioridade"></canvas>
            </div>
        </div>

        <!-- 3. BLOCO TOP REQUERENTES -->
        <div class="grafico-bloco" style="background: var(--bg-table); border: 1px solid #333; border-radius: 8px; padding: 20px; min-width: 0;">
            <h3 style="color: var(--verde-matrix); font-family: 'Courier New', monospace; font-size: 1rem; margin-bottom: 15px;">Top 5 Requerentes</h3>
            <div style="position: relative; height: 250px; width: 100%;">
                <canvas id="graficoRequerentes"></canvas>
            </div>
        </div>

        <!-- 4. BLOCO SETORES -->
        <div class="grafico-bloco" style="background: var(--bg-table); border: 1px solid #333; border-radius: 8px; padding: 20px; min-width: 0;">
            <h3 style="color: var(--verde-matrix); font-family: 'Courier New', monospace; font-size: 1rem; margin-bottom: 15px;">Volumes de Chamados por Setor</h3>
               <div style="position: relative; height: 250px; width: 100%;">
                <canvas id="graficoEntidades"></canvas>
            </div>
        </div>

           <!-- NOVO BLOCO: Localização / Departamento do Usuário -->
        <div class="grafico-bloco" style="background: var(--bg-table); border: 1px solid #333; border-radius: 8px; padding: 20px; min-width: 0;">
            <h3 style="color: var(--verde-matrix); font-family: 'Courier New', monospace; font-size: 1rem; margin-bottom: 15px;">Chamados por Localização do Usuário</h3>
            <div style="position: relative; height: 250px; width: 100%;">
                <canvas id="graficoLocalizacao"></canvas>
            </div>
        </div>

        <!-- TOP 10 CHAMADOS MAIS ANTIGOS (AGORA LADO A LADO NO GRID) -->
        <div class="card-painel">
            <h3>Top 10 Chamados Mais Antigos (Backlog)</h3>
            <div class="tabela-container">
                <table class="tabela-antigos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Abertura</th>
                            <th>Requerente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($chamados_antigos)): ?>
                            <?php foreach($chamados_antigos as $c): ?>
                            <tr>
                                <td>#<?php echo $c['id']; ?></td>
                                <td><?php echo htmlspecialchars(mb_strimwidth($c['name'], 0, 22, "...")); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($c['date'])); ?></td>
                                <td><?php echo htmlspecialchars($c['requerente'] ?? 'Não Inf.'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #777;">Nenhum chamado em aberto no momento!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
   </div> <!-- FIM DA .graficos-container -->

        <!-- CONTAINER DAS TABELAS -->
            <div class="tabelas-container">
                    
       <!-- 1º Bloco da Esquerda: PENDENTES (Colapsável) -->
            <details class="bloco-pendentes-colapsavel">

                <summary class="titulo-pendentes">
                    📂 Chamados Pendentes
                </summary>

                <div class="conteudo-pendentes">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Entidade</th>
                                <th>Requerente</th>
                                <th>Data</th>
                                <th>Prioridade</th>
                            </tr>
                        </thead>

                        <tbody id="corpo-tabela-pendentes">

                            <?php
                            while($chamado = mysqli_fetch_assoc($res_pendentes)) {

                                $prioridade_final = isset($priority_map[$chamado['priority']])
                                    ? $priority_map[$chamado['priority']]
                                    : "Indefinida";

                                $dataObj = new DateTime($chamado['date']);
                                $dataFormatada = $dataObj->format('d/m/Y H:i:s');

                                $tituloLimpo = htmlspecialchars(html_entity_decode($chamado['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');

                                $descricaoPura = html_entity_decode($chamado['descricao']);
                                $descricaoLimpa = strip_tags($descricaoPura);
                                $descricaoTooltip = htmlspecialchars(
                                    $descricaoLimpa,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                $entidade = !empty($chamado['entidade'])
                                    ? htmlspecialchars($chamado['entidade'], ENT_QUOTES, 'UTF-8')
                                    : 'Não Inf.';

                                $requerente = !empty($chamado['requerente'])
                                    ? htmlspecialchars($chamado['requerente'], ENT_QUOTES, 'UTF-8')
                                    : 'Não Inf.';

                                echo "
                                <tr class='linha-principal'
                                    data-descricao='{$descricaoTooltip}'>

                                    <td>{$chamado['id']}</td>

                                    <td class='titulo-chamado'
                                        title='{$descricaoTooltip}'
                                        style='cursor:pointer; color:#fff;'>
                                        {$tituloLimpo}
                                    </td>

                                    <td>{$entidade}</td>

                                    <td>{$requerente}</td>

                                    <td>{$dataFormatada}</td>

                                    <td>{$prioridade_final}</td>

                                </tr>";
                            }
                            ?>

                        </tbody>
                    </table>
                </div>

            </details>

          <!-- 2º Bloco do Meio: EM ATENDIMENTO (Colapsável) -->
        <details class="bloco-atendimento-colapsavel">

            <summary class="titulo-atendimento">
                📂 Em Atendimento
            </summary>

            <div class="conteudo-atendimento">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Entidade</th>
                            <th>Requerente</th>
                            <th>Data</th>
                            <th>Prioridade</th>
                        </tr>
                    </thead>

                    <tbody id="corpo-tabela-atendimento">
                        <?php
                        while($chamado = mysqli_fetch_assoc($res_atendimento)) {

                            $prioridade_final = isset($priority_map[$chamado['priority']])
                                ? $priority_map[$chamado['priority']]
                                : "Indefinida";

                            $dataObj = new DateTime($chamado['date']);
                            $dataFormatada = $dataObj->format('d/m/Y H:i:s');

                            $tituloLimpo = htmlspecialchars(html_entity_decode($chamado['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');

                            // Garante que entidades HTML complexas virem texto legível
                            $descricaoPura = html_entity_decode(
                                $chamado['descricao'],
                                ENT_QUOTES | ENT_HTML5,
                                'UTF-8'
                            );

                            $descricaoLimpa = strip_tags($descricaoPura);

                            $descricaoTooltip = htmlspecialchars(
                                $descricaoLimpa,
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            $entidade = !empty($chamado['entidade'])
                                ? htmlspecialchars($chamado['entidade'], ENT_QUOTES, 'UTF-8')
                                : 'Não Inf.';

                            $requerente = !empty($chamado['requerente'])
                                ? htmlspecialchars($chamado['requerente'], ENT_QUOTES, 'UTF-8')
                                : 'Não Inf.';

                            echo "
                            <tr class='linha-principal'
                                data-descricao='{$descricaoTooltip}'>

                                <td>{$chamado['id']}</td>

                                <td class='titulo-chamado'
                                    title='{$descricaoTooltip}'
                                    style='cursor:pointer; color:#fff;'>
                                    {$tituloLimpo}
                                </td>

                                <td>{$entidade}</td>
                                <td>{$requerente}</td>
                                <td>{$dataFormatada}</td>
                                <td>{$prioridade_final}</td>

                            </tr>";
                        }
                        ?>
                    </tbody>

                </table>
            </div>

        </details>

           <!-- 3º Bloco da Direita: NOVOS (Colapsável) -->
            <details class="bloco-novos-colapsavel">

                <summary class="titulo-novos">
                    📂 Novos
                </summary>

                <div class="conteudo-novos">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Entidade</th>
                                <th>Requerente</th>
                                <th>Data</th>
                                <th>Prioridade</th>
                            </tr>
                        </thead>

                        <tbody id="corpo-tabela-novos">
                            <?php
                            while($chamado = mysqli_fetch_assoc($res_novos)) {

                                $prioridade_final = isset($priority_map[$chamado['priority']])
                                    ? $priority_map[$chamado['priority']]
                                    : "Indefinida";

                                $dataObj = new DateTime($chamado['date']);
                                $dataFormatada = $dataObj->format('d/m/Y H:i:s');

                                $tituloLimpo = htmlspecialchars(html_entity_decode($chamado['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');

                                // Garante que entidades HTML complexas virem texto legível
                                $descricaoPura = html_entity_decode(
                                    $chamado['descricao'],
                                    ENT_QUOTES | ENT_HTML5,
                                    'UTF-8'
                                );

                                $descricaoLimpa = strip_tags($descricaoPura);

                                $descricaoTooltip = htmlspecialchars(
                                    $descricaoLimpa,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                $entidade = !empty($chamado['entidade'])
                                    ? htmlspecialchars($chamado['entidade'], ENT_QUOTES, 'UTF-8')
                                    : 'Não Inf.';

                                $requerente = !empty($chamado['requerente'])
                                    ? htmlspecialchars($chamado['requerente'], ENT_QUOTES, 'UTF-8')
                                    : 'Não Inf.';

                                echo "
                                <tr class='linha-principal'
                                    data-descricao='{$descricaoTooltip}'>

                                    <td>{$chamado['id']}</td>

                                    <td class='titulo-chamado'
                                        title='{$descricaoTooltip}'
                                        style='cursor:pointer; color:#fff;'>
                                        {$tituloLimpo}
                                    </td>

                                    <td>{$entidade}</td>
                                    <td>{$requerente}</td>
                                    <td>{$dataFormatada}</td>
                                    <td>{$prioridade_final}</td>

                                </tr>";
                            }
                            ?>
                        </tbody>

                    </table>
                </div>

            </details>
        </div>
          <!-- FIM .tabelas-container -->
    </div>
          <!-- FIM #dashboard -->    

        <!-- Modal Flutuante para os Detalhes do Chamado -->
            <div id="modalDetalhes" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; justify-content:center; align-items:center;">
                <div style="background:#111; border: 2px solid #00ff41; padding: 25px; width: 600px; max-width: 90%; border-radius: 8px; font-family: sans-serif; color: #fff; box-shadow: 0 0 20px rgba(0,255,65,0.4);">
                    <h3 style="color: #00ff41; margin-top: 0; border-bottom: 1px solid #333; padding-bottom: 10px;">Detalhes do Chamado</h3>
                    <p id="textoModalDetalhes" style="line-height: 1.6; color: #ccc; font-size: 0.95rem; max-height: 400px; overflow-y: auto;"></p>
                    <div style="text-align: right; margin-top: 20px;">
                        <button onclick="fecharModal()" style="background: #00ff41; color: #000; border: none; padding: 8px 20px; font-weight: bold; border-radius: 4px; cursor: pointer;">Fechar</button>
                    </div>
                </div>
            </div>

        </body>

    </html>
   
<script>
    // 1. Pede permissão para notificar assim que a página carregar
    if (Notification.permission !== "granted") {
        Notification.requestPermission();
    }

    // 2. Função que dispara a notificação
    function dispararNotificacao(titulo, corpo) {
        if (Notification.permission === "granted") {
            new Notification(titulo, {
                body: corpo,
                icon: 'https://cdn-icons-png.flaticon.com/512/1048/1048325.png' // Ícone qualquer pra teste
            });
        }
    }
     let ultimoIdConhecido = <?php echo $id_inicial ? $id_inicial : 0; ?>;  
   
       function verificarNovosChamados() {
    // Passamos o ID atual para o PHP saber o que buscar (ajuste no seu PHP conforme sugeri antes)
    fetch('checar_chamados.php?ultimo_id=' + ultimoIdConhecido) 
        .then(response => response.json()) // Agora esperamos um JSON
        .then(data => {
            // Se o JSON tiver um ID válido e for maior que o que a gente tem
            if (data.id > ultimoIdConhecido) {
                console.log("Novo chamado detectado:", data);
                
                // 1. Dispara o aviso
                dispararNotificacao("NOC GLPI", "Novo chamado: #" + data.id);
                
                // 2. A MÁGICA: Chama a função que insere na tabela
                adicionarLinhaTabela(data);
                
                // 3. Atualiza o estado
                ultimoIdConhecido = data.id;
            }
        })
        .catch(error => console.error('Erro na checagem:', error));
}

       function escaparHtml(valor) {
            const el = document.createElement('div');
            el.textContent = valor ?? '';
            return el.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function textoPuro(html) {
            const doc = new DOMParser().parseFromString(html ?? '', 'text/html');
            return doc.body.textContent;
        }

       function adicionarLinhaTabela(chamado) {
            const statusMap = {
                '1': 'Novo',
                '2': 'Em Atendimento',
                '3': 'Solucionado',
                '4': 'Pendente'
            };
            
            const priorityMap = {
                '1': 'Muito Baixa',
                '2': 'Baixa',
                '3': 'Média',
                '4': 'Alta',
                '5': 'Muito Alta'
            };

            const prioridadeFinal = priorityMap[chamado.priority] || 'Indefinida';
            
            // Tratamentos equivalentes aos que o PHP faz
            const entidade = escaparHtml(chamado.entidade || 'Não Inf.');
            const requerente = escaparHtml(chamado.requerente || 'Não Inf.');
            
            // Se o backend mandar a data crua, ou se a gente formatar ela de leve:
            const dataFormatada = chamado.date; // Ou formata se necessário

            // Mapeia qual tbody receberá o chamado com base no status do GLPI
            let tbodyId = 'corpo-tabela-novos';
            if (chamado.status == '2') {
                tbodyId = 'corpo-tabela-atendimento';
            } else if (chamado.status == '4') {
                tbodyId = 'corpo-tabela-pendentes';
            }

            const tbody = document.getElementById(tbodyId);
            if (!tbody) return;

            // Monta a linha idêntica à estrutura que o PHP renderiza no carregamento
            const novaLinha = `<tr class='linha-principal' data-descricao='${escaparHtml(textoPuro(chamado.descricao))}'>
                <td>${chamado.id}</td>
                <td class='titulo-chamado' style='cursor:pointer; color:#fff;'>${escaparHtml(textoPuro(chamado.name))}</td>
                <td>${entidade}</td>
                <td>${requerente}</td>
                <td>${dataFormatada}</td>
                <td>${prioridadeFinal}</td>
            </tr>`;
            
            tbody.insertAdjacentHTML('afterbegin', novaLinha);
        }
    // Rodar a verificação a cada 10 segundos
    setInterval(verificarNovosChamados, 10000);

        function atualizarGraficos() {
        fetch('atualizar_kpis.php')
            .then(response => response.json())
            .then(data => {

                // Atualiza Prioridade
                graficoPrioridade.data.labels = data.prioridade.labels;
                graficoPrioridade.data.datasets[0].data = data.prioridade.dados;
                graficoPrioridade.update();

                // Atualiza Status (Doughnut)
                graficoStatus.data.labels = data.status.labels;
                graficoStatus.data.datasets[0].data = data.status.dados;
                graficoStatus.update();

                // Atualiza Requerentes
                graficoReq.data.labels = data.requerentes.labels;
                graficoReq.data.datasets[0].data = data.requerentes.dados;
                graficoReq.update();

                // Atualiza Entidades / Setores
                graficoEnt.data.labels = data.setores.labels;
                graficoEnt.data.datasets[0].data = data.setores.dados;
                graficoEnt.update();
            })
            .catch(error => console.error('Erro ao atualizar os gráficos:', error));
    }

            // Joga junto com o setInterval dos chamados (por exemplo, a cada 15 segundos)
            setInterval(atualizarGraficos, 10000);

            function atualizarCardsEmTempoReal() {
                fetch('pegar_cards.php')
                    .then(response => response.json())
                    .then(data => {
                        // 1. Atualiza os cards principais usando a chave 'geral' do nosso JSON mestre
                        document.getElementById('card-novos').innerText = data.geral.total_novos;
                        document.getElementById('card-atendimento').innerText = data.geral.total_atendimento;
                        document.getElementById('card-pendentes').innerText = data.geral.total_pendentes;
                        document.getElementById('card-geral').innerText = data.geral.total_geral;

                        // 2. Atualiza os sub-cards dos setores dinamicamente em tempo real
                        const container = document.getElementById('container-subcards');
                        if (container && data.setores) {
                            container.innerHTML = ''; // Limpa os antigos

                            data.setores.forEach(setor => {
                                const subCardHTML = `
                                    <div class="sub-card">
                                        <h4>${escaparHtml(setor.entidade)}</h4>
                                        <div class="detalhes-status">
                                            <span style="color: #ff3e3e;">Novos: ${setor.novos}</span> | 
                                            <span style="color: #00b4d8;">Em Atendimento: ${setor.atendimento}</span> | 
                                            <span style="color: #f39c12;">Pendentes: ${setor.pendente}</span>
                                        </div>
                                        <div class="valor-sub" style="margin-top: 5px; font-size: 1.2rem;">Total: ${setor.total_setor}</div>
                                    </div>
                                `;
                                container.innerHTML += subCardHTML;
                            });
                        }
                    })
                    .catch(error => console.error('Erro ao atualizar os cards e setores:', error));
            }

            // Continua rodando a cada 10 segundos junto com o resto
            setInterval(atualizarCardsEmTempoReal, 10000);

            // ==========================================
            // PALETAS DE CORES DOS GRÁFICOS
            // ==========================================
            const estilosCSS = getComputedStyle(document.documentElement);

            // Cores exclusivas para os setores
            const coresSetores = [
                estilosCSS.getPropertyValue('--setor-ti').trim(),
                estilosCSS.getPropertyValue('--setor-manutencao').trim(),
                estilosCSS.getPropertyValue('--setor-contas-pagar').trim()
            ];

            // Cores exclusivas para o Top 5 Requerentes
            const coresRequerentes = [
                estilosCSS.getPropertyValue('--requerente-1').trim(),
                estilosCSS.getPropertyValue('--requerente-2').trim(),
                estilosCSS.getPropertyValue('--requerente-3').trim(),
                estilosCSS.getPropertyValue('--requerente-4').trim(),
                estilosCSS.getPropertyValue('--requerente-5').trim()
            ];

            function calcularEscalaDashboard() {

                const dashboard = document.getElementById('dashboard');

                if (!dashboard) {
                    return;
                }

                /* ==========================================
                1. ÁREA REAL DISPONÍVEL
                ========================================== */

                const estiloRaiz = getComputedStyle(document.documentElement);

                const paddingHorizontal =
                    (parseFloat(estiloRaiz.paddingLeft) || 0) +
                    (parseFloat(estiloRaiz.paddingRight) || 0);

                const paddingVertical =
                    (parseFloat(estiloRaiz.paddingTop) || 0) +
                    (parseFloat(estiloRaiz.paddingBottom) || 0);

                const larguraDisponivel =
                    window.innerWidth - paddingHorizontal;

                const alturaDisponivel =
                    window.innerHeight - paddingVertical;


                /* ==========================================
                2. VOLTA AO TAMANHO DE REFERÊNCIA
                PARA MEDIR CORRETAMENTE
                ========================================== */

                dashboard.style.transform = 'none';
                dashboard.style.width = '1920px';

                const alturaBaseDashboard =
                    dashboard.scrollHeight;


                /* ==========================================
                3. DESCOBRE A ESCALA NECESSÁRIA
                PARA CABER NA ALTURA
                ========================================== */

                let escala =
                    alturaDisponivel / alturaBaseDashboard;


                /* ==========================================
                4. COMPENSA A LARGURA

                Exemplo:
                tela disponível = 1860px
                escala = 0.53

                largura lógica necessária:
                1860 / 0.53 = aproximadamente 3500px
                ========================================== */

                let larguraLogica =
                    larguraDisponivel / escala;

                dashboard.style.width =
                    larguraLogica + 'px';


                /* ==========================================
                5. MEDE NOVAMENTE APÓS A NOVA LARGURA
                ========================================== */

                const alturaAjustada =
                    dashboard.scrollHeight;

                escala =
                    alturaDisponivel / alturaAjustada;

                larguraLogica =
                    larguraDisponivel / escala;


                /* ==========================================
                6. APLICA O RESULTADO FINAL
                ========================================== */

                dashboard.style.width =
                    larguraLogica + 'px';

                dashboard.style.transform =
                    `scale(${escala})`;


                /* ==========================================
                DIAGNÓSTICO
                ========================================== */

                console.log('====================================');
                console.log('DASHBOARD - ENCAIXE TELA');
                console.log(
                    'Janela:',
                    window.innerWidth + ' x ' + window.innerHeight
                );
                console.log(
                    'Área disponível:',
                    larguraDisponivel + ' x ' + alturaDisponivel
                );
                console.log(
                    'Altura base:',
                    alturaBaseDashboard
                );
                console.log(
                    'Altura ajustada:',
                    alturaAjustada
                );
                console.log(
                    'Largura lógica:',
                    larguraLogica.toFixed(2)
                );
                console.log(
                    'ESCALA FINAL:',
                    escala.toFixed(4)
                );
                console.log(
                    'Largura visual:',
                    (larguraLogica * escala).toFixed(2)
                );
                console.log('====================================');
            }

           /* ==========================================
            CONTROLE ESTÁVEL
            AUTO-FIT X ZOOM MANUAL
            ========================================== */

            const DPR_PADRAO = window.devicePixelRatio || 1;

            let modoZoomManual = false;
            let timerEstabilizacao = null;


            /* ==========================================
            ATIVA O AUTO-FIT
            ========================================== */

            function ativarAutoFitDashboard() {

                const dashboard = document.getElementById('dashboard');

                if (!dashboard) return;

                modoZoomManual = false;

                calcularEscalaDashboard();

                console.log('AUTO-FIT ATIVO');
            }


            /* ==========================================
            ATIVA O ZOOM NATIVO DO NAVEGADOR
            ========================================== */

            function ativarZoomManualDashboard() {

                const dashboard = document.getElementById('dashboard');

                if (!dashboard) return;

                /*
                * Depois que o usuário mexer no zoom,
                * o navegador passa a controlar tudo.
                */
                modoZoomManual = true;

                dashboard.style.transform = 'none';
                dashboard.style.width = '100%';

                console.log('ZOOM MANUAL ATIVO');
            }


            /* ==========================================
            PRIMEIRA ABERTURA
            ========================================== */

            ativarAutoFitDashboard();


            /* ==========================================
            CONTROLE DE RESIZE / ZOOM
            ========================================== */

            window.addEventListener('resize', function () {

                const dprAtual = window.devicePixelRatio || 1;

                const zoomAlterado =
                    Math.abs(dprAtual - DPR_PADRAO) > 0.01;


                /*
                * Se o usuário já entrou em modo manual,
                * não voltamos mais para o auto-fit.
                *
                * O Chrome controla 80%, 90%, 100%, 110% etc.
                * O auto-fit só volta ao recarregar a página.
                */
                if (modoZoomManual) {

                    const dashboard = document.getElementById('dashboard');

                    if (dashboard) {
                        dashboard.style.transform = 'none';
                        dashboard.style.width = '100%';
                    }

                    return;
                }


                /*
                * Detectou alteração manual de zoom.
                */
                if (zoomAlterado) {

                    clearTimeout(timerEstabilizacao);

                    ativarZoomManualDashboard();

                    return;
                }


                /*
                * Se ainda estiver em auto-fit,
                * provavelmente foi apenas redimensionamento
                * da janela/monitor.
                */
                clearTimeout(timerEstabilizacao);

                timerEstabilizacao = setTimeout(function () {

                    if (!modoZoomManual) {
                        calcularEscalaDashboard();
                    }

                }, 350);

            });
          
        // ==========================================
        // 1. GRÁFICO DE PRIORIDADES
        // ==========================================
        const ctxPrioridade = document
            .getElementById('graficoPrioridade')
            .getContext('2d');

        const graficoPrioridade = new Chart(ctxPrioridade, {
            type: 'bar',

            data: {
                labels: <?php echo json_encode($labels_prioridade); ?>,

                datasets: [{
                    label: 'Chamados por Prioridade',

                    data: <?php echo json_encode($dados_prioridade); ?>,

                    backgroundColor: [
                        estilosCSS.getPropertyValue('--prioridade-media').trim(),
                        estilosCSS.getPropertyValue('--prioridade-alta').trim()
                    ],

                    borderColor: [
                        estilosCSS.getPropertyValue('--prioridade-media').trim(),
                        estilosCSS.getPropertyValue('--prioridade-alta').trim()
                    ],

                    borderWidth: 1,

                    /* BARRAS MAIS ROBUSTAS */
                    categoryPercentage: 0.72,
                    barPercentage: 0.88
                }]
            },

            plugins: [ChartDataLabels],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        top: 16,
                        right: 12,
                        bottom: 4,
                        left: 4
                    }
                },

                plugins: {
                    legend: {
                        labels: {
                            color: '#d1d1d1',

                            font: {
                                size: 16
                            },

                            boxWidth: 28,
                            boxHeight: 12,
                            padding: 14
                        }
                    },

                    datalabels: {
                        color: '#ffffff',

                        anchor: 'end',
                        align: 'top',

                        offset: 4,

                        font: {
                            weight: 'bold',
                            size: 18
                        },

                        clamp: true
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 15
                            },

                            padding: 6
                        },

                        grid: {
                            color: '#333'
                        }
                    },

                    x: {
                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 15,
                                weight: 'bold'
                            },

                            padding: 6
                        },

                        grid: {
                            color: '#333'
                        }
                    }
                }
            }
        });


        // ==========================================
        // 2. GRÁFICO DE STATUS - DOUGHNUT
        // ==========================================
        const ctxStatus = document
            .getElementById('graficoStatus')
            .getContext('2d');

        const graficoStatus = new Chart(ctxStatus, {
            type: 'doughnut',

            data: {
                labels: <?php echo json_encode($labels_status); ?>,

                datasets: [{
                    data: <?php echo json_encode($dados_status); ?>,

                    backgroundColor: [
                        '#ff3e3e',
                        '#00b4d8',
                        '#f39c12',
                        '#00ff41'
                    ],

                    borderColor: '#1a1a1a',
                    borderWidth: 3,

                    radius: '96%',
                    cutout: '42%'
                }]
            },

            plugins: [ChartDataLabels],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                /*
                * ANTES ESTAVA 30.
                * Isso roubava bastante área útil.
                */
               layout: {
                    padding: {
                        top: 28,      // espaço para aparecer "Novo: 2"
                        right: 20,
                        bottom: 28,
                        left: 20
                    }
                },

                plugins: {
                    legend: {
                        display: false
                    },

                    datalabels: {
                        color: '#ffffff',

                        font: {
                            weight: 'bold',
                            size: 17
                        },

                        anchor: 'end',
                        align: 'end',

                        offset: 3,

                        clamp: true,
                        clip: false,

                        formatter: (value, context) => {
                            const label =
                                context.chart.data.labels[
                                    context.dataIndex
                                ];

                            return `${label}: ${value}`;
                        }
                    }
                }
            }
        });


        // ==========================================
        // 3. GRÁFICO TOP 5 REQUERENTES
        // ==========================================
        const ctxReq = document
            .getElementById('graficoRequerentes')
            .getContext('2d');

        const graficoReq = new Chart(ctxReq, {
            type: 'bar',

            data: {
                labels: <?php echo json_encode($labels_req); ?>,

                datasets: [{
                    label: 'Total de Chamados',

                    data: <?php echo json_encode($dados_req); ?>,

                    backgroundColor: coresRequerentes,
                    borderColor: coresRequerentes,

                    borderWidth: 1,

                    categoryPercentage: 0.72,
                    barPercentage: 0.84
                }]
            },

            plugins: [ChartDataLabels],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        top: 14,
                        right: 8,
                        bottom: 0,
                        left: 4
                    }
                },

                plugins: {
                    legend: {
                        labels: {
                            color: '#d1d1d1',

                            font: {
                                size: 15
                            },

                            boxWidth: 28,
                            boxHeight: 12
                        }
                    },

                    datalabels: {
                        color: '#ffffff',

                        anchor: 'end',
                        align: 'top',

                        offset: 3,

                        font: {
                            weight: 'bold',
                            size: 17
                        },

                        clamp: true
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 14
                            }
                        },

                        grid: {
                            color: '#333'
                        }
                    },

                    x: {
                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 13,
                                weight: 'bold'
                            }
                        },

                        grid: {
                            color: '#333'
                        }
                    }
                }
            }
        });


        // ==========================================
        // 4. GRÁFICO DE SETORES
        // BARRAS HORIZONTAIS
        // ==========================================
        const ctxEnt = document
            .getElementById('graficoEntidades')
            .getContext('2d');

        const graficoEnt = new Chart(ctxEnt, {
            type: 'bar',

            data: {
                labels: <?php echo json_encode($labels_ent); ?>,

                datasets: [{
                    label: 'Volume por Setor',

                    data: <?php echo json_encode($dados_ent); ?>,

                    backgroundColor: coresSetores,
                    borderColor: coresSetores,

                    borderWidth: 1,

                    categoryPercentage: 0.68,
                    barPercentage: 0.86
                }]
            },

            plugins: [ChartDataLabels],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                indexAxis: 'y',

                layout: {
                    padding: {
                        top: 12,
                        right: 30,
                        bottom: 0,
                        left: 6
                    }
                },

                plugins: {
                    legend: {
                        labels: {
                            color: '#d1d1d1',

                            font: {
                                size: 15
                            },

                            boxWidth: 28,
                            boxHeight: 12
                        }
                    },

                    datalabels: {
                        color: '#ffffff',

                        anchor: 'end',
                        align: 'right',

                        offset: 5,

                        font: {
                            weight: 'bold',
                            size: 17
                        },

                        clamp: true
                    }
                },

                scales: {
                    y: {
                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 14,
                                weight: 'bold'
                            },

                            padding: 7
                        },

                        grid: {
                            color: '#333'
                        }
                    },

                    x: {
                        beginAtZero: true,

                        ticks: {
                            color: '#d1d1d1',

                            font: {
                                size: 14
                            }
                        },

                        grid: {
                            color: '#333'
                        }
                    }
                }
            }
        });


        // ==========================================
        // MODAL
        // ==========================================
        document.addEventListener('click', function(e) {

            const tdTitulo =
                e.target.closest('.titulo-chamado');

            if (!tdTitulo) return;

            const linhaPrincipal =
                tdTitulo.closest('tr');

            const descricao =
                linhaPrincipal.getAttribute('data-descricao');

            document
                .getElementById('textoModalDetalhes')
                .innerText = descricao;

            document
                .getElementById('modalDetalhes')
                .style.display = 'flex';
        });


        function fecharModal() {

            document
                .getElementById('modalDetalhes')
                .style.display = 'none';
        }


        // ==========================================
        // 5. GRÁFICO POR LOCALIZAÇÃO
        // ==========================================
        const ctxLoc = document
            .getElementById('graficoLocalizacao')
            .getContext('2d');

        const graficoLocalizacao = new Chart(ctxLoc, {
            type: 'bar',

            data: {
                labels: <?php echo json_encode($labels_loc); ?>,

                datasets: [{
                    label: 'Chamados por Localização',

                    data: <?php echo json_encode($dados_loc); ?>,

                    backgroundColor: '#00ff41',
                    borderColor: '#00cc33',

                    borderWidth: 1,

                    categoryPercentage: 0.74,
                    barPercentage: 0.82
                }]
            },

            plugins: [ChartDataLabels],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        top: 14,
                        right: 8,
                        bottom: 4,
                        left: 4
                    }
                },

                plugins: {
                    legend: {
                        display: false
                    },

                    datalabels: {
                        color: '#ffffff',

                        anchor: 'end',
                        align: 'top',
                        offset: 4,

                        clamp: true,
                        clip: false,

                        font: {
                            weight: 'bold',
                            size: 16
                        }
                    }
                },

                scales: {
                    x: {
                        ticks: {
                            color: '#ffffff',

                            font: {
                                size: 13,
                                weight: 'bold'
                            },

                            /*
                            * Como existem vários setores,
                            * mantém inclinado para não amontoar.
                            */
                            minRotation: 35,
                            maxRotation: 35,

                            autoSkip: false
                        },

                        grid: {
                            color: '#222222'
                        }
                    },

                    y: {
                        beginAtZero: true,

                        /* Cria espaço acima da maior barra */
                        grace: '20%',

                        ticks: {
                            color: '#ffffff',

                            font: {
                                size: 14
                            }
                        },

                        grid: {
                            color: '#222222'
                        }
                    }
                }
            }
        });

</script>
</body>
</html> 