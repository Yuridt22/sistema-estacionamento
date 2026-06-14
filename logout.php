<?php
session_start(); // Inicia a sessão para poder fechá-la
session_unset(); // Limpa as variáveis da sessão
session_destroy(); // Destrói a sessão completamente

// Redireciona para a tela de login
header("Location: index.php");
exit();
?>