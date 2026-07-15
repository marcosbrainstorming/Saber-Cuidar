<?php
// logout.php - Encerramento de sessão para o Saber & Cuidar Estética
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Limpa todas as variáveis de sessão
$_SESSION = array();

// Se desejar destruir completamente os cookies de sessão, faz isso também
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destrói a sessão no servidor
session_destroy();

// Inicia uma nova sessão rápida apenas para enviar a mensagem de sucesso de logout ao index.php
session_start();
$_SESSION['sucesso'] = "Sua sessão foi encerrada com sucesso. Até logo!";

// Redireciona de volta para a tela de login
header("Location: index.php");
exit();
?>