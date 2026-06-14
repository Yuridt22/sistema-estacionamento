<?php 
include 'config.php';
if(!isset($_SESSION['usuario'])) header("Location: index.php");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Histórico de Movimentação</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; margin: 20px; }
        nav { background: #333; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        nav a { color: white; text-decoration: none; margin-right: 15px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #eee; }
        tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>
    <nav>
        <a href="logout.php">Sair do Sistema</a>
        <a href="painel.php">Painel</a>
        <a href="historico.php">Histórico de Movimentação</a>
    </nav>

    <h2>Histórico Completo</h2>
    <table>
        <thead>
            <tr>
                <th>Placa</th>
                <th>Modelo/Cor</th>
                <th>Vaga</th>
                <th>Entrada</th>
                <th>Saída</th>
                <th>Valor Pago</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT e.*, v.placa, v.modelo, v.cor 
                    FROM estadias e 
                    JOIN veiculos v ON e.id_veiculo = v.id_veiculo 
                    ORDER BY e.horario_entrada DESC";
            $res = $conn->query($sql);
            while($row = $res->fetch_assoc()){
                $saida = $row['horario_saida'] ? date('d/m/H:i', strtotime($row['horario_saida'])) : "---";
                $valor = $row['valor_pago'] ? "R$ " . number_format($row['valor_pago'], 2, ',', '.') : "Em aberto";
                echo "<tr>
                        <td>{$row['placa']}</td>
                        <td>{$row['modelo']} ({$row['cor']})</td>
                        <td>{$row['numero_vaga']}</td>
                        <td>".date('d/m/H:i', strtotime($row['horario_entrada']))."</td>
                        <td>$saida</td>
                        <td>$valor</td>
                      </tr>";
            }
            ?>
        </tbody>
    </table>
</body>
</html>