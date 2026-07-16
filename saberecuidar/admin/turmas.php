<?php
// admin/turmas.php - Gestão de Turmas
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';
verificarNivelAcesso('admin');

$mensagem = "";
$tipo_mensagem = "";

// 1. LÓGICA DE AÇÃO: CADASTRAR OU EXCLUIR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if ($_POST['acao'] === 'cadastrar') {
        $nome = trim($_POST['nome_turma']);
        if (!empty($nome)) {
            $stmt = $pdo->prepare("INSERT INTO turmas (nome_turma) VALUES (?)");
            $stmt->execute([$nome]);
            $mensagem = "✅ Turma cadastrada com sucesso!";
            $tipo_mensagem = "success";
        }
    }
}

if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM turmas WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $mensagem = "🗑️ Turma removida com sucesso!";
    $tipo_mensagem = "warning";
}

// 2. BUSCAR TURMAS
$turmas = $pdo->query("SELECT * FROM turmas ORDER BY nome_turma ASC")->fetchAll();

$titulo_pagina = "Gestão de Turmas";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4">
    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?>"><?= $mensagem; ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-folder-plus text-primary"></i> Cadastrar Nova Turma</h5>
            <form action="turmas.php" method="POST" class="row g-3">
                <input type="hidden" name="acao" value="cadastrar">
                <div class="col-md-10">
                    <input type="text" name="nome_turma" class="form-control" placeholder="Ex: Estética 2026/2" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Cadastrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-folder2-open text-warning"></i> Turmas Cadastradas</h5>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nome da Turma</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($turmas as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['nome_turma']); ?></td>
                            <td class="text-center">
                                <a href="turmas.php?acao=excluir&id=<?= $t['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Ao excluir, os alunos desta turma ficarão sem turma vinculada. Prosseguir?');">
                                   <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>