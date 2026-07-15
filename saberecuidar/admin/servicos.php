<?php
// admin/servicos.php - Gerenciar Serviços (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas administradores acessem esta página
verificarNivelAcesso('admin');

$mensagem = "";
$tipo_mensagem = "";

// Trata mensagens passadas via GET para manter o padrão sem quebrar redirecionamentos
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'sucesso_cadastro') {
        $mensagem = "✅ Novo serviço adicionado ao catálogo com sucesso!";
        $tipo_mensagem = "success";
    } elseif ($_GET['msg'] === 'sucesso_exclusao') {
        $mensagem = "🗑️ Serviço removido do catálogo com sucesso.";
        $tipo_mensagem = "success";
    } elseif ($_GET['msg'] === 'erro_vinculo') {
        $mensagem = "⚠️ Não é possível excluir este serviço, pois existem agendamentos (ativos ou históricos) vinculados a ele.";
        $tipo_mensagem = "warning";
    } elseif ($_GET['msg'] === 'erro') {
        $mensagem = "❌ Ocorreu um erro ao processar a operação no banco de dados.";
        $tipo_mensagem = "danger";
    }
}

// Processar Cadastro de Novo Serviço
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_servico'])) {
    $nome_servico = filter_input(INPUT_POST, 'nome_servico', FILTER_SANITIZE_SPECIAL_CHARS);
    $tempo = $_POST['tempo_estimado'] ?? ''; // formato hh:mm

    if (!empty($nome_servico) && !empty($tempo)) {
        // Formata o tempo hh:mm para o padrão do mysql hh:mm:ss
        $tempo_completo = $tempo . ":00";
        try {
            $stmt = $pdo->prepare("INSERT INTO servicos (nome_servico, tempo_estimado) VALUES (:nome, :tempo)");
            $stmt->execute([':nome' => $nome_servico, ':tempo' => $tempo_completo]);
            header("Location: servicos.php?msg=sucesso_cadastro");
            exit();
        } catch (PDOException $e) {
            header("Location: servicos.php?msg=erro");
            exit();
        }
    }
}

// Processar Exclusão de Serviço
if (isset($_GET['excluir'])) {
    $id_excluir = (int)$_GET['excluir'];
    try {
        $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = :id");
        $stmt->execute([':id' => $id_excluir]);
        header("Location: servicos.php?msg=sucesso_exclusao");
    } catch (PDOException $e) {
        header("Location: servicos.php?msg=erro_vinculo");
    }
    exit();
}

// Listar serviços cadastrados
$servicos = [];
try {
    $servicos = $pdo->query("SELECT * FROM servicos ORDER BY nome_servico ASC")->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar lista de serviços: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

$titulo_pagina = "Gerenciar Serviços";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4 flex-grow-1">
    <!-- Cabeçalho da Página -->
    <div class="mb-4">
        <h3 class="fw-bold m-0" style="color: #2c3e50;">
            <i class="bi bi-journal-check text-warning me-2"></i> Gerenciamento de Serviços
        </h3>
        <p class="text-muted small m-0">Cadastre novos procedimentos práticos ou gerencie os tempos estimados do salão-escola.</p>
    </div>

    <!-- Feedback do Sistema -->
    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <?= $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Card de Cadastro -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
                        <i class="bi bi-plus-circle-fill text-warning me-2"></i> Novo Serviço
                    </h5>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">

                    <form action="servicos.php" method="POST">
                        <input type="hidden" name="cadastrar_servico" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Nome do Procedimento</label>
                            <input type="text" name="nome_servico" class="form-control" required placeholder="Ex: Design de Sobrancelhas" style="border-radius: 6px;">
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-secondary">Tempo Estimado (Duração)</label>
                            <input type="time" name="tempo_estimado" class="form-control" required style="border-radius: 6px;">
                            <div class="form-text text-muted" style="font-size: 0.75rem;">Essencial para o cálculo automático do término do atendimento.</div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning text-dark w-100 fw-bold py-2 shadow-sm" style="background-color: #ffc107; border: none; border-radius: 6px;">
                            <i class="bi bi-bookmark-plus-fill me-1"></i> Salvar no Catálogo
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista de Serviços (Catálogo) -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
                        <i class="bi bi-scissors text-primary me-2" style="color: #1e293b !important;"></i> Catálogo Ativo do Salão
                    </h5>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Procedimento</th>
                                    <th>Duração Prevista</th>
                                    <th class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($servicos)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox d-block mb-2 text-muted-light" style="font-size: 2rem;"></i>
                                            Nenhum serviço mapeado no catálogo ainda.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($servicos as $servico): ?>
                                        <tr>
                                            <td class="fw-bold text-dark">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary" style="width: 28px; height: 28px; font-size: 0.85rem;">
                                                        <i class="bi bi-sparkles"></i>
                                                    </div>
                                                    <span><?= htmlspecialchars($servico['nome_servico']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill" style="font-size: 0.85rem; --bs-primary-rgb: 30, 41, 59;">
                                                    <i class="bi bi-clock me-1"></i>
                                                    <?= date('H:i', strtotime($servico['tempo_estimado'])); ?>h
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="servicos.php?excluir=<?= $servico['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger px-2.5 py-1" 
                                                   style="border-radius: 6px;"
                                                   onclick="return confirm('⚠️ Tem certeza que deseja remover o serviço &quot;<?= htmlspecialchars($servico['nome_servico'], ENT_QUOTES); ?>&quot; do catálogo?\n\nEsta operação só será concluída se não existirem registros associados no sistema.');">
                                                    <i class="bi bi-trash me-1"></i> Excluir
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once '../includes/footer.php'; 
?>