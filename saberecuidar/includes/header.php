<?php
// includes/header.php - Cabeçalho Geral do Saber & Cuidar Estética

// Inicia a sessão caso ela ainda não tenha sido aberta em nenhum script anterior
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Lógica simples para ajustar o caminho relativo do CSS dependendo de onde o header é chamado
$caminho_base = (strpos($_SERVER['REQUEST_METHOD'] === 'GET' ? $_SERVER['SCRIPT_NAME'] : $_SERVER['PHP_SELF'], '/admin/') !== false || 
                 strpos($_SERVER['SCRIPT_NAME'], '/aluno/') !== false || 
                 strpos($_SERVER['SCRIPT_NAME'], '/cliente/') !== false) ? '../' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Título Dinâmico do Saber & Cuidar -->
    <title><?= isset($titulo_pagina) ? $titulo_pagina . " - Saber & Cuidar" : "Saber & Cuidar - Clínica-Escola de Estética"; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- CSS Customizado com caminho dinâmico -->
    <link href="<?= $caminho_base; ?>assets/css/estilo.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">