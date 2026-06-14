<?php 
include 'config.php';

// Define o fuso horário para não dar erro na hora de exibir
date_default_timezone_set('America/Sao_Paulo');

// Verifica se o usuário está logado
if(!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// --- INTEGRAÇÃO COM A API (AwesomeAPI) ---
$url_api = "https://economia.awesomeapi.com.br/last/USD-BRL,EUR-BRL";

// Contexto para evitar que o servidor da API bloqueie o PHP
$opcoes = array("ssl" => array("verify_peer" => false, "verify_peer_name" => false));
$resposta_api = @file_get_contents($url_api, false, stream_context_create($opcoes));

// Valores padrão caso a internet caia ou a API falhe
$valor_dolar = "Indisponível";
$valor_euro = "Indisponível";

if ($resposta_api) {
    $dados_moedas = json_decode($resposta_api, true);
    
    if (isset($dados_moedas['USDBRL']['bid'])) {
        $valor_dolar = "R$ " . number_format($dados_moedas['USDBRL']['bid'], 2, ',', '.');
    }
    if (isset($dados_moedas['EURBRL']['bid'])) {
        $valor_euro = "R$ " . number_format($dados_moedas['EURBRL']['bid'], 2, ',', '.');
    }
}
// -------------------------------------------------------

// LÓGICA DE CONTTAGEM DE VAGAS
$max_vagas = 20;
$res_ocupadas = $conn->query("SELECT COUNT(*) as total FROM estadias WHERE horario_saida IS NULL");
$row_ocupadas = $res_ocupadas->fetch_assoc();
$vagas_ocupadas_count = $row_ocupadas['total'];
$vagas_livres = $max_vagas - $vagas_ocupadas_count;

// PROCESSAR ENTRADA
if(isset($_POST['registrar_entrada'])){
    $placa = $_POST['placa'];
    $mod = $_POST['modelo'];
    $cor = $_POST['cor'];
    $vaga = $_POST['vaga'];
    $hora_atual = date('H:i:s');

    // Verifica se a vaga está livre
    $check = $conn->query("SELECT * FROM estadias WHERE numero_vaga = '$vaga' AND horario_saida IS NULL");
    if($check->num_rows > 0){
        echo "<script>alert('ERRO: A vaga $vaga já está ocupada!');</script>";
    } else {
        // Insere ou atualiza o veículo
        $conn->query("INSERT INTO veiculos (placa, modelo, cor) VALUES ('$placa', '$mod', '$cor') 
                      ON DUPLICATE KEY UPDATE modelo='$mod', cor='$cor'");
        
        $v = $conn->query("SELECT id_veiculo FROM veiculos WHERE placa='$placa'")->fetch_assoc();
        $id_v = $v['id_veiculo'];
        $id_u = $_SESSION['usuario']['id_usuario'];

        // Registra a estadia com NOW()
        $sql = "INSERT INTO estadias (id_veiculo, numero_vaga, id_usuario_entrada, horario_entrada) 
                VALUES ('$id_v', '$vaga', '$id_u', NOW())";
        
        if($conn->query($sql)){
            echo "<script>
                    alert('ENTRADA CONFIRMADA\\nPlaca: $placa\\nHora: $hora_atual\\nVaga: $vaga');
                    window.location.href='painel.php';
                  </script>";
        }
    }
}

// PROCESSAR SAÍDA
if(isset($_POST['registrar_saida'])){
    $placa = $_POST['placa_saida'];
    $hora_saida_formatada = date('H:i:s');

    $sql = "SELECT e.*, v.placa FROM estadias e 
            JOIN veiculos v ON e.id_veiculo = v.id_veiculo 
            WHERE v.placa = '$placa' AND e.horario_saida IS NULL LIMIT 1";
    $res = $conn->query($sql);

    if($res->num_rows > 0){
        $estadia = $res->fetch_assoc();
        $id_e = $estadia['id_estadia'];
        
        // Cálculo do Valor (R$ 10/hora)
        $entrada = new DateTime($estadia['horario_entrada']);
        $saida = new DateTime(); // Hora atual
        $intervalo = $entrada->diff($saida);
        $horas = $intervalo->h + ($intervalo->days * 24) + ($intervalo->i > 0 ? 1 : 0);
        $valor = $horas * 10;

        // Atualiza a saída no banco
        $conn->query("UPDATE estadias SET horario_saida = NOW(), valor_pago = '$valor' WHERE id_estadia = '$id_e'");
        
        echo "<script>
                alert('SAÍDA CONFIRMADA\\nPlaca: $placa\\nHora Saída: $hora_saida_formatada\\nTempo: {$horas}h\\nVALOR: R$ " . number_format($valor,2,',','.') . "');
                window.location.href='painel.php';
              </script>";
    } else {
        echo "<script>alert('Veículo não encontrado ou já saiu!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Estacionamento</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
        nav { background: #333; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        nav a { color: white; text-decoration: none; font-weight: bold; margin-right: 20px; }
        .stats { background: #fff; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .container { display: flex; gap: 20px; flex-wrap: wrap; }
        .card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); flex: 1; min-width: 300px; }
        h3 { margin-top: 0; color: #444; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-entrar { background: #28a745; }
        .btn-entrar:hover { background: #218838; }
        .btn-sair { background: #dc3545; }
        .btn-sair:hover { background: #c82333; }
        .mapa { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; margin-top: 30px; }
        .vaga { padding: 15px; border-radius: 8px; text-align: center; font-weight: bold; border: 2px solid transparent; }
        .livre { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .ocupada { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }
    </style>
</head>
<body>

    <nav>
        <div>
            <a href="painel.php">Painel Inicial</a>
            <a href="historico.php">Histórico</a>
        </div>
        <a href="logout.php" style="background: #555; padding: 8px 15px; border-radius: 5px;">Sair do Sistema</a>
    </nav>

    <div class="stats" style="display: flex; justify-content: space-around; align-items: center; flex-wrap: wrap; gap: 15px;">
        <h2 style="margin: 0;">Vagas Disponíveis: <?php echo $vagas_livres; ?> / <?php echo $max_vagas; ?></h2>
        <div style="background: #e9ecef; padding: 10px 20px; border-radius: 6px; font-size: 0.95em; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);">
            <strong>Cotação do Dia (Turismo):</strong> 
            <span style="margin-left: 15px; color: #28a745;">💵 Dólar: <strong><?php echo $valor_dolar; ?></strong></span>
            <span style="margin-left: 15px; color: #007bff;">💶 Euro: <strong><?php echo $valor_euro; ?></strong></span>
        </div>
    </div>

    <div class="container">
        <!-- REGISTRO DE ENTRADA -->
        <div class="card">
            <h3>Registrar Entrada</h3>
            <form method="POST">
                <input type="text" name="placa" placeholder="Placa do Veículo" required>
                <input type="text" name="modelo" placeholder="Modelo">
                <input type="text" name="cor" placeholder="Cor">
                <input type="number" name="vaga" placeholder="Número da Vaga (1-20)" min="1" max="20" required>
                <button type="submit" name="registrar_entrada" class="btn-entrar">Confirmar Entrada</button>
            </form>
        </div>

        <!-- REGISTRO DE SAÍDA -->
        <div class="card">
            <h3>Registrar Saída</h3>
            <form method="POST">
                <input type="text" name="placa_saida" placeholder="Digite a Placa para Saída" required>
                <p style="font-size: 0.9em; color: #666;">O valor será calculado automaticamente (R$ 10,00/hora).</p>
                <button type="submit" name="registrar_saida" class="btn-sair">Finalizar e Liberar Vaga</button>
            </form>
        </div>
    </div>

    <h3>Mapa de Ocupação em Tempo Real</h3>
    <div class="mapa">
        <?php
        // Buscar ocupação atual
        $ocupadas = [];
        $res = $conn->query("SELECT e.numero_vaga, v.placa FROM estadias e JOIN veiculos v ON e.id_veiculo = v.id_veiculo WHERE e.horario_saida IS NULL");
        while($r = $res->fetch_assoc()) { 
            $ocupadas[$r['numero_vaga']] = $r['placa']; 
        }

        for($i=1; $i<=20; $i++){
            if(isset($ocupadas[$i])){
                echo "<div class='vaga ocupada'>Vaga $i<br><small>{$ocupadas[$i]}</small></div>";
            } else {
                echo "<div class='vaga livre'>Vaga $i<br><small>Livre</small></div>";
            }
        }
        ?>
    </div>

</body>
</html>