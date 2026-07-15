<?php
// admin/alunos.php - Gerenciamento de Alunos pelo Administrador / Coordenação
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas administradores acessem esta página
verificarNivelAcesso('admin');

$mensagem = "";
$tipo_mensagem = "";

// 1. LÓGICA DE CADASTRO DO ALUNO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? ''); // Texto limpo

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        try {
            // Verifica se o e-mail já está cadastrado no sistema
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
            $check->execute([':email' => $email]);
            
            if ($check->rowCount() > 0) {
                $mensagem = "❌ Este e-mail já está cadastrado no sistema.";
                $tipo_mensagem = "danger";
            } else {
                // Insere o novo aluno no banco de dados
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel) VALUES (:nome, :email, :senha, 'aluno')");
                $stmt->execute([
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':senha' => $senha
                ]);
                $mensagem = "✅ Aluno cadastrado com sucesso!";
                $tipo_mensagem = "success";
            }
        } catch (PDOException $e) {
            $mensagem = "❌ Erro ao cadastrar aluno: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "⚠️ Por favor, preencha todos os campos obrigatórios.";
        $tipo_mensagem = "warning";
    }
}

// 2. LÓGICA DE EXCLUSÃO DE ALUNO
if (isset($_GET['excluir'])) {
    $id_excluir = (int)$_GET['excluir'];
    try {
        $del = $pdo->prepare("DELETE FROM usuarios WHERE id = :id AND nivel = 'aluno'");
        $del->execute([':id' => $id_excluir]);
        header("Location: alunos.php?sucesso=1");
        exit();
    } catch (PDOException $e) {
        $mensagem = "❌ Não é possível excluir este aluno pois ele possui agendamentos de prática vinculados.";
        $tipo_mensagem = "danger";
    }
}

if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1) {
    $mensagem = "✅ Aluno removido com sucesso!";
    $tipo_mensagem = "success";
}

// 3. BUSCAR TODOS OS ALUNOS MATRICULADOS
$alunos = [];
try {
    $stmt = $pdo->query("SELECT id, nome, email, criado_em FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC");
    $alunos = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao buscar alunos: " . $e->getMessage();
}

$titulo_pagina = "Gerenciar Alunos";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-5 flex-grow-1">
    <!-- Cabeçalho de Título da Página -->
    <div class="mb-4">
        <h3 class="fw-bold" style="color: #2c3e50;">Gerenciar Alunos</h3>
        <p class="text-muted small">Cadastre novos estudantes e gerencie as permissões de acesso ao painel de agendamento de práticas.</p>
    </div>

    <!-- Mensagens de Alerta -->
    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulário de Cadastro (Coluna da Esquerda) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3" style="color: #2c3e50;">Novo Aluno</h5>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">
                    
                    <form action="alunos.php" method="POST">
                        <input type="hidden" name="acao" value="cadastrar">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Nome Completo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-secondary"><i class="bi bi-person"></i></span>
                                <input type="text" name="nome" class="form-control" placeholder="Ex: Maria Souza" required autocomplete="off">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">E-mail Corporativo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-secondary"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="aluno@email.com" required autocomplete="off">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-secondary">Senha de Acesso Inicial</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-secondary"><i class="bi bi-key"></i></span>
                                <input type="password" name="senha" class="form-control" placeholder="Defina a senha provisória" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn w-100 py-2 text-white fw-bold" style="background-color: #2c3e50; border: none;">
                            <i class="bi bi-person-plus-fill me-2"></i>Cadastrar Aluno
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabela de Alunos Cadastrados (Coluna da Direita) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3" style="color: #2c3e50;">Alunos Ativos</h5>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">

                    <?php if (empty($alunos)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-people text-light mb-3" style="font-size: 3rem; display: block;"></i>
                            Nenhum aluno cadastrado no sistema até o momento.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nome</th>
                                        <th>E-mail</th>
                                        <th>Data de Cadastro</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alunos as $aluno): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary fw-bold" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                                        <?= strtoupper(substr($aluno['nome'], 0, 2)); ?>
                                                    </div>
                                                    <span class="fw-semibold text-dark"><?= htmlspecialchars($aluno['nome']); ?></span>
                                                </div>
                                            </td>
                                            <td class="text-muted small"><?= htmlspecialchars($aluno['email']); ?></td>
                                            <td class="small text-muted">
                                                <?= date('d/m/Y \à\s H:i', strtotime($aluno['criado_em'])); ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="alunos.php?excluir=<?= $aluno['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   style="border-radius: 6px;"
                                                   onclick="return confirm('Tem certeza que deseja desativar e remover o acesso do aluno <?= htmlspecialchars($aluno['nome'], ENT_QUOTES); ?>?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once '../includes/footer.php'; 
?>