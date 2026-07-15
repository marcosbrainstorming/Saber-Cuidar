<?php
// login_processar.php - Processamento de Login para o Saber & Cuidar Estética
require_once 'config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $_SESSION['erro'] = "Por favor, preencha todos os campos.";
        header("Location: index.php");
        exit();
    }

    try {
        // Busca o usuário pelo e-mail informado
        $stmt = $pdo->prepare("SELECT id, nome, email, senha, nivel FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        // Se encontrou o usuário e a senha criptografada (ou texto plano provisório) bate
        if ($usuario && ($senha === $usuario['senha'] || password_verify($senha, $usuario['senha']))) {
            
            // Cria as variáveis de sessão para manter o usuário logado
            $_SESSION['usuario_id']    = $usuario['id'];
            $_SESSION['usuario_nome']  = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_nivel'] = $usuario['nivel'];

            // Redirecionamento baseado nos 3 perfis do sistema
            if ($usuario['nivel'] === 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($usuario['nivel'] === 'aluno') {
                header("Location: aluno/historico.php");
            } elseif ($usuario['nivel'] === 'cliente') {
                header("Location: cliente/dashboard.php");
            } else {
                $_SESSION['erro'] = "Nível de acesso não reconhecido.";
                header("Location: index.php");
            }
            exit();
        } else {
            // Falha na autenticação
            $_SESSION['erro'] = "E-mail ou senha incorretos.";
            header("Location: index.php");
            exit();
        }

    } catch (PDOException $e) {
        // Registra o erro internamente e exibe uma mensagem amigável para o usuário
        $_SESSION['erro'] = "Erro de conexão com o banco de dados. Tente novamente mais tarde.";
        header("Location: index.php");
        exit();
    }
} else {
    // Se tentarem acessar esse script diretamente por GET, joga de volta para a tela de login
    header("Location: index.php");
    exit();
}
?>