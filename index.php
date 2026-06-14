<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Estacionamento</title>
    <style>
     

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center; /* Centraliza horizontalmente */
            align-items: center;     /* Centraliza verticalmente */
            height: 100vh;           /* Usa a altura total da tela */
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 350px;
            text-align: center;
        }

        .login-card h2 {
            margin-bottom: 25px;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box; 
            font-size: 16px;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }

        button:hover {
            background-color: #0056b3;
        }

        .error {
            color: #d9534f;
            margin-bottom: 15px;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h2>Acesso ao Sistema</h2>
        
        <?php
        if(isset($_POST['entrar'])){
            $login = $_POST['login'];
            $senha = $_POST['senha'];
            
            // Consulta simples 
            $sql = "SELECT * FROM usuarios WHERE login = '$login' AND senha = '$senha'";
            $res = $conn->query($sql);
            
            if($res->num_rows > 0){
                $_SESSION['usuario'] = $res->fetch_assoc();
                header("Location: painel.php");
                exit();
            } else {
                echo "<div class='error'>Usuário ou senha incorretos!</div>";
            }
        }
        ?>

        <form method="POST">
            <input type="text" name="login" placeholder="Nome de usuário" required autofocus>
            <input type="password" name="senha" placeholder="Sua senha" required>
            <button type="submit" name="entrar">Entrar</button>
        </form>
    </div>

</body>
</html>