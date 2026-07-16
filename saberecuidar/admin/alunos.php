<?php
// admin/alunos.php - Gerenciamento de Alunos pelo Administrador
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

verificarNivelAcesso('admin');

$mensagem = ""; $tipo_mensagem = "";

// 1. LÓGICA DE CADASTRO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $turma_id = !empty($_POST['turma_id']) ? (int)$_POST['turma_id'] : null;

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        try {
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
            $check->execute([':email' => $email]);
            if ($check->rowCount() > 0) {
                $mensagem = "❌ Este e-mail já está cadastrado."; $tipo_mensagem = "danger";
            } else {
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel, turma_id) VALUES (:nome, :email, :senha, 'aluno', :turma_id)");
                $stmt->execute([':nome' => $nome, ':email' => $email, ':senha' => $senha, ':turma_id' => $turma_id]);
                $mensagem = "✅ Aluno cadastrado com sucesso!"; $tipo_mensagem = "success";
            }
        } catch (PDOException $e) { $mensagem = "❌ Erro: " . $e->getMessage(); $tipo_mensagem = "danger"; }
    } else {
        $mensagem = "⚠️ Preencha todos os campos."; $tipo_mensagem = "warning";
    }
}

// 2. LÓGICA DE EXCLUSÃO
if (isset($_GET['excluir'])) {
    $id_excluir = (int)$_GET['excluir'];
    try {
        $del = $pdo->prepare("DELETE FROM usuarios WHERE id = :id AND nivel = 'aluno'");
        $del->execute([':id' => $id_excluir]);
        header("Location: alunos.php?sucesso=1"); exit();
    } catch (PDOException $e) {
        $mensagem = "❌ Não é possível excluir pois há agendamentos vinculados."; $tipo_mensagem = "danger";
    }
}

if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1) { $mensagem = "✅ Aluno removido!"; $tipo_mensagem = "success"; }

// 3. BUSCA ALUNOS E TURMAS
$alunos = $pdo->query("SELECT u.id, u.nome, u.email, u.criado_em, t.nome_turma 
                       FROM usuarios u 
                       LEFT JOIN turmas t ON u.turma_id = t.id 
                       WHERE u.nivel = 'aluno' ORDER BY u.nome ASC")->fetchAll();
$turmas = $pdo->query("SELECT id, nome_turma FROM turmas ORDER BY nome_turma ASC")->fetchAll();

$titulo_pagina = "Gerenciar Alunos";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-5 flex-grow-1">
    <div class="mb-4">
        <h3 class="fw-bold" style="color: #2c3e50;">Gerenciar Alunos</h3>
        <p class="text-muted small">Cadastre alunos e vincule-os às suas respectivas turmas.</p>
    </div>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show shadow-sm">
            <?= $mensagem; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
                <h5 class="fw-bold mb-3" style="color: #2c3e50;">Novo Aluno</h5>
                <form action="alunos.php" method="POST">
                    <input type="hidden" name="acao" value="cadastrar">
                    <div class="mb-3"><label class="form-label small fw-bold">Nome</label><input type="text" name="nome" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold">E-mail</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Turma</label>
                        <select name="turma_id" class="form-select">
                            <option value="">Sem turma</option>
                            <?php foreach ($turmas as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nome_turma']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4"><label class="form-label small fw-bold">Senha</label><input type="password" name="senha" class="form-control" required></div>
                    <button type="submit" class="btn w-100 text-white fw-bold" style="background-color: #2c3e50;">Cadastrar</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
                <h5 class="fw-bold mb-3" style="color: #2c3e50;">Alunos Ativos</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Nome</th><th>Turma</th><th>E-mail</th><th class="text-center">Ações</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alunos as $aluno): ?>
                                <tr>
                                    <td><span class="fw-semibold"><?= htmlspecialchars($aluno['nome']); ?></span></td>
                                    <td>
                                        <?php if ($aluno['nome_turma']): ?>
                                            <span class="badge bg-info text-dark"><?= htmlspecialchars($aluno['nome_turma']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Sem turma</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($aluno['email']); ?></td>
                                    <td class="text-center">
                                        <a href="alunos.php?excluir=<?= $aluno['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir aluno?');"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>