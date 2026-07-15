<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ... restante do seu código existente
// Configurações de exibição de erros no nível mais alto do interpretador
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// index.php - Saber & Cuidar Estética
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pega o que foi digitado limpando espaços extras
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (!empty($email) && !empty($senha)) {
        try {
            // Busca o usuário pelo e-mail
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();

            // Verificação de credenciais
            if (!$usuario) {
                $erro = "Usuário não encontrado no banco com este e-mail.";
            } elseif ($senha !== $usuario['senha']) { 
                // Nota: Em produção, o ideal será migrar para password_verify() com hash seguro!
                $erro = "E-mail ou senha incorretos.";
            } else {
                // Se tudo bater, define a sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_nivel'] = $usuario['nivel'];

                // Redirecionamento baseado nos 3 perfis do sistema
                if ($usuario['nivel'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($usuario['nivel'] === 'aluno') {
                    header("Location: aluno/historico.php");
                } elseif ($usuario['nivel'] === 'cliente') {
                    header("Location: cliente/dashboard.php");
                } else {
                    $erro = "Nível de acesso inválido.";
                }
                exit();
            }
            
        } catch (PDOException $e) {
            $erro = "Erro de conexão com o Banco: " . $e->getMessage();
        }
    } else {
        $erro = "Por favor, digite o e-mail e a senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Saber & Cuidar Estética</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center vh-100 bg-light">

<div class="container" style="max-width: 420px;">
    <div class="card p-4 shadow-sm bg-white border-0" style="border-radius: 12px;">
        <div class="text-center mb-4">
            <h2 class="fw-bold m-0" style="color: #2c3e50; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
                Saber<span style="color: #d63384;">&Cuidar</span>
            </h2>
            <p class="text-muted small">Clínica-Escola de Estética</p>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger small py-2" role="alert">
                <strong>Atenção:</strong> <?= htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">E-mail</label>
                <input type="email" name="email" class="form-control" placeholder="exemplo@email.com" required autocomplete="off">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Senha</label>
                <input type="password" name="senha" class="form-control" placeholder="Digite sua senha" required>
            </div>
            <button type="submit" class="btn w-100 fw-bold py-2 text-white" style="background-color: #2c3e50; border: none; transition: 0.3s;">
                Entrar no Sistema
            </button>
        </form>

        <div class="text-center mt-4 border-top pt-3">
            <p class="text-muted small mb-0">Novo por aqui?</p>
            <a href="cadastro.php" class="text-decoration-none fw-bold small" style="color: #d63384;">Cadastre-se como Cliente</a>
        </div>
    </div>
</div>

</body>
</html>