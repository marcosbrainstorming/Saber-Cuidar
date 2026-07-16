<?php
// admin/relatorios.php - Relatórios de Produtividade (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

verificarNivelAcesso('admin');

// --- ADIÇÃO PILAR C: LÓGICA DAS PASTAS ---
$turmas = $pdo->query("SELECT * FROM turmas ORDER BY nome_turma ASC")->fetchAll();
$turma_id = isset($_GET['turma_id']) ? (int)$_GET['turma_id'] : null;
$atendimentos_turma = [];

if ($turma_id) {
    // CORRIGIDO: usando s.nome_servico conforme sua estrutura de banco
    $stmt = $pdo->prepare("SELECT a.*, u.nome as nome_aluno, s.nome_servico as servico_nome 
                           FROM agendamentos a 
                           JOIN usuarios u ON a.aluno_id = u.id 
                           JOIN servicos s ON a.servico_id = s.id 
                           WHERE u.turma_id = :tid 
                           ORDER BY a.data_agendamento DESC");
    $stmt->execute([':tid' => $turma_id]);
    $atendimentos_turma = $stmt->fetchAll();
}

// Consultas matemáticas originais
try {
    $querySemanal = "SELECT CASE WHEN a.aluno_id IS NULL THEN 'Sem aluno vinculado' WHEN u.nome IS NULL THEN 'Aluno excluído' ELSE u.nome END AS nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas FROM agendamentos a LEFT JOIN usuarios u ON a.aluno_id = u.id JOIN servicos s ON a.servico_id = s.id WHERE a.status IN ('aprovado', 'concluido') AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY a.aluno_id ORDER BY total_horas DESC";
    $relatorioSemanal = $pdo->query($querySemanal)->fetchAll();

    $queryMensal = "SELECT CASE WHEN a.aluno_id IS NULL THEN 'Sem aluno vinculado' WHEN u.nome IS NULL THEN 'Aluno excluído' ELSE u.nome END AS nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas, COUNT(a.id) as total_atendimentos FROM agendamentos a LEFT JOIN usuarios u ON a.aluno_id = u.id JOIN servicos s ON a.servico_id = s.id WHERE a.status IN ('aprovado', 'concluido') AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY a.aluno_id ORDER BY total_horas DESC";
    $relatorioMensal = $pdo->query($queryMensal)->fetchAll();
} catch (PDOException $e) { die("Erro: " . $e->getMessage()); }

$titulo_pagina = "Relatórios de Produtividade";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4 flex-grow-1">
    <!-- NOVO: SEÇÃO DE PASTAS -->
    <div class="mb-4">
        <h4 class="fw-bold"><i class="bi bi-folder2-open text-warning me-2"></i>Pastas por Turma</h4>
        <?php if (!$turma_id): ?>
            <div class="row g-2">
                <?php foreach ($turmas as $t): ?>
                    <div class="col-md-2">
                        <a href="?turma_id=<?= $t['id'] ?>" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-folder-fill text-warning"></i> <?= htmlspecialchars($t['nome_turma']) ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <span>Turma selecionada: <strong>ID <?= $turma_id ?></strong></span> 
                <a href="relatorios.php" class="btn btn-sm btn-dark">Voltar</a>
            </div>
            <table class="table table-sm bg-white shadow-sm rounded">
                <thead><tr><th>Aluno</th><th>Serviço</th><th>Data</th></tr></thead>
                <tbody>
                    <?php foreach ($atendimentos_turma as $at): ?>
                    <tr>
                        <td><?= htmlspecialchars($at['nome_aluno']) ?></td>
                        <td><?= htmlspecialchars($at['servico_nome']) ?></td>
                        <td><?= date('d/m/Y', strtotime($at['data_agendamento'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- SEÇÃO DE RELATÓRIOS HORÁRIOS -->
    <div class="mb-4"><h3 class="fw-bold m-0" style="color: #2c3e50;"><i class="bi bi-bar-chart-line-fill text-warning me-2"></i> Relatórios de Controle Horário</h3></div>

    <div class="row g-4">
        <!-- Coluna Semanal -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm border-top border-warning border-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-calendar-range text-warning me-2"></i> Desempenho Semanal</h5>
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light"><tr><th>Aluno</th><th class="text-end">Horas</th></tr></thead>
                        <tbody>
                            <?php foreach ($relatorioSemanal as $dado): ?>
                                <tr><td><?= htmlspecialchars($dado['nome']); ?></td><td class="text-end"><?= date('H:i', strtotime($dado['total_horas'])); ?>h</td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Coluna Mensal -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm border-top border-primary border-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-calendar3 text-primary me-2"></i> Consolidado Mensal</h5>
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light"><tr><th>Aluno</th><th>Atend.</th><th class="text-end">Horas</th></tr></thead>
                        <tbody>
                            <?php foreach ($relatorioMensal as $dadoM): ?>
                                <tr><td><?= htmlspecialchars($dadoM['nome']); ?></td><td><?= $dadoM['total_atendimentos']; ?></td><td class="text-end"><?= date('H:i', strtotime($dadoM['total_horas'])); ?>h</td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>