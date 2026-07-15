<?php
// includes/verificar_sessao.php - Controle de Acesso Limpo

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

function verificarNivelAcesso($niveisPermitidos) {
    // Limpa espaços extras e normaliza para minúsculo para evitar erros de banco
    $nivelUsuario = trim(strtolower($_SESSION['usuario_nivel'] ?? ''));
    $niveisAcesso = is_array($niveisPermitidos) ? array_map('strtolower', $niveisPermitidos) : [strtolower($niveisPermitidos)];

    if (!in_array($nivelUsuario, $niveisAcesso)) {
        // Redireciona para o login se não tiver permissão
        header("Location: ../index.php?erro=acesso_negado");
        exit();
    }
}
?>