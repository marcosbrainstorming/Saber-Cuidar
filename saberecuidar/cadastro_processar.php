<?php
// cadastro_processar.php - Processamento do cadastro de Clientes para o Saber & Cuidar Estética
require_once 'config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitização e captura dos dados do formulário
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $senha_confirmar = trim($_POST['senha_confirmar'] ?? '');

    // Armazena temporariamente os valores para o usuário não ter que digitar tudo de novo se errar algo
    $_SESSION['form_values'] = [
        'nome' => $nome,
        'email' => $email,
        'telefone' => $telefone
    ];

    // Validações básicas
    if (empty($nome) || empty($email) || empty($telefone) || empty($senha) || empty($senha_confirmar)) {
        $_SESSION['erro'] = "Todos os campos são de preenchimento obrigatório.";
        header("Location: cadastro.php");
        exit();
    } 
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['erro'] = "Por favor, insira um e-mail válido.";
        header("Location: cadastro.php");
        exit();
    } 
    
    if ($senha !== $senha_confirmar) {
        $_SESSION['erro'] = "As senhas digitadas não coincidem.";
        header("Location: cadastro.php");
        exit();
    } 
    
    if (strlen($senha) < 6) {
        $_SESSION['erro'] = "A senha deve conter no mínimo 6 caracteres.";
        header("Location: cadastro.php");
        exit();
    }

    try {
        // Verifica se o e-mail já está cadastrado no sistema
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);
        
        if ($stmt->fetch()) {
            $_SESSION['erro'] = "Este e-mail já está cadastrado em nosso sistema.";
            header("Location: cadastro.php");
            exit();
        }

        // Insere o novo cliente no banco de dados com nível 'cliente'
        $sql = "INSERT INTO usuarios (nome, email, telefone, senha, nivel) 
                VALUES (:nome, :email, :telefone, :senha, 'cliente')";
        
        $stmt_insert = $pdo->prepare($sql);
        $stmt_insert->execute([
            ':nome' => $nome,
            ':email' => $email,
            ':telefone' => $telefone,
            ':senha' => $senha // Nota: Em produção, o ideal é usar password_hash()
        ]);

        // Se o cadastro deu certo, limpamos os rascunhos e definimos a mensagem de sucesso
        unset($_SESSION['form_values']);
        $_SESSION['sucesso'] = "Cadastro realizado com sucesso! Faça seu login abaixo.";
        
        // Redireciona direto para a tela de login
        header("Location: index.php");
        exit();

    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro ao salvar no banco de dados: " . $e->getMessage();
        header("Location: cadastro.php");
        exit();
    }
} else {
    // Impede o acesso direto via URL (GET) redirecionando para o formulário
    header("Location: cadastro.php");
    exit();
}
?>