<?php
// cadastro.php - Autocadastro de Clientes para o Saber & Cuidar Estética
require_once 'config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$erro = "";
$sucesso = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanatização e captura dos dados do formulário
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $senha_confirmar = trim($_POST['senha_confirmar'] ?? '');

    // Validações básicas
    if (empty($nome) || empty($email) || empty($telefone) || empty($senha) || empty($senha_confirmar)) {
        $erro = "Todos os campos são de preenchimento obrigatório.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Por favor, insira um e-mail válido.";
    } elseif ($senha !== $senha_confirmar) {
        $erro = "As senhas digitadas não coincidem.";
    } elseif (strlen($senha) < 6) {
        $erro = "A senha deve conter no mínimo 6 caracteres.";
    } else {
        try {
            // Verifica se o e-mail já está cadastrado no sistema
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
            
            if ($stmt->fetch()) {
                $erro = "Este e-mail já está cadastrado em nosso sistema.";
            } else {
                // Insere o novo cliente no banco de dados
                // Nota: O nível é definido estritamente como 'cliente'
                $sql = "INSERT INTO usuarios (nome, email, telefone, senha, nivel) 
                        VALUES (:nome, :email, :telefone, :senha, 'cliente')";
                
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':telefone' => $telefone,
                    ':senha' => $senha // Em produção, mude para: password_hash($senha, PASSWORD_DEFAULT)
                ]);

                $sucesso = "Cadastro realizado com sucesso! Você já pode fazer o login.";
            }
        } catch (PDOException $e) {
            $erro = "Erro ao salvar no banco de dados: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Cliente - Saber & Cuidar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/estilo.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 bg-light py-5">

<div class="container" style="max-width: 480px;">
    <div class="card p-4 shadow-sm bg-white border-0" style="border-radius: 12px;">
        <div class="text-center mb-4">
            <h2 class="fw-bold m-0" style="color: #2c3e50; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
                Saber<span style="color: #d63384;">&Cuidar</span>
            </h2>
            <p class="text-muted small">Crie sua conta de cliente para solicitar atendimentos</p>
        </div>

        <!-- Alertas de Sucesso ou Erro -->
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger small py-2" role="alert">
                <strong>Erro:</strong> <?= htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($sucesso)): ?>
            <div class="alert alert-success small py-2" role="alert">
                <strong>Sucesso!</strong> <?= htmlspecialchars($sucesso); ?>
            </div>
        <?php endif; ?>

        <form action="cadastro.php" method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Nome Completo</label>
                <input type="text" name="nome" class="form-control" placeholder="Digite seu nome completo" value="<?= htmlspecialchars($nome ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">E-mail</label>
                <input type="email" name="email" class="form-control" placeholder="exemplo@email.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Telefone / WhatsApp</label>
                <input type="text" name="telefone" id="telefone" class="form-control" placeholder="(31) 99999-9999" value="<?= htmlspecialchars($telefone ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Senha</label>
                <input type="password" name="senha" class="form-control" placeholder="Mínimo 6 caracteres" required>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Confirmar Senha</label>
                <input type="password" name="senha_confirmar" class="form-control" placeholder="Confirme sua senha" required>
            </div>

            <button type="submit" class="btn w-100 fw-bold py-2 text-white" style="background-color: #2c3e50; border: none;">
                Finalizar Cadastro
            </button>
        </form>

        <div class="text-center mt-4 border-top pt-3">
            <p class="text-muted small mb-0">Já tem uma conta?</p>
            <a href="index.php" class="text-decoration-none fw-bold small" style="color: #d63384;">Voltar para o Login</a>
        </div>
    </div>
</div>

<!-- Script opcional para formatar dinamicamente o input de telefone -->
<script>
document.getElementById('telefone').addEventListener('input', function (e) {
    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,2})(\d{0,5})(\d{0,4})/);
    e.target.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
});
</script>

</body>
</html>