<?php
// admin/relatorios.php - Relatórios de Produtividade (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas administradores acessem esta página
verificarNivelAcesso('admin');

// Consultas matemáticas para somar tempo de serviço por aluno usando funções nativas SQL SEC_TO_TIME e SUM
try {
    // 1. Relatório Semanal (Últimos 7 dias)
    $querySemanal = "SELECT u.nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas
                     FROM agendamentos a
                     JOIN usuarios u ON a.aluno_id = u.id
                     JOIN servicos s ON a.servico_id = s.id
                     WHERE a.status IN ('aprovado', 'concluido') 
                       AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                     GROUP BY u.id ORDER BY total_horas DESC";
    $relatorioSemanal = $pdo->query($querySemanal)->fetchAll();

    // 2. Relatório Mensal (Últimos 30 dias)
    $queryMensal = "SELECT u.nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas, COUNT(a.id) as total_atendimentos
                    FROM agendamentos a
                    JOIN usuarios u ON a.aluno_id = u.id
                    JOIN servicos s ON a.servico_id = s.id
                    WHERE a.status IN ('aprovado', 'concluido') 
                      AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY u.id ORDER BY total_horas DESC";
    $relatorioMensal = $pdo->query($queryMensal)->fetchAll();
} catch (PDOException $e) {
    die("Erro ao consolidar relatórios: " . $e->getMessage());
}

$titulo_pagina = "Relatórios de Produtividade";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4 flex-grow-1">
    <!-- Cabeçalho da Página -->
    <div class="mb-4">
        <h3 class="fw-bold m-0" style="color: #2c3e50;">
            <i class="bi bi-bar-chart-line-fill text-warning me-2"></i> Relatórios de Controle Horário
        </h3>
        <p class="text-muted small m-0">Acompanhe a volumetria de horas práticas de atendimento acumuladas pelos alunos do salão-escola.</p>
    </div>

    <div class="row g-4">
        <!-- Desempenho Semanal -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm border-top border-warning border-4 h-100" style="border-radius: 8px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1 text-dark d-flex align-items-center">
                        <i class="bi bi-calendar-range text-warning me-2"></i> Desempenho Semanal
                    </h5>
                    <p class="text-muted small mb-3">Atendimentos aprovados ou concluídos nos últimos 7 dias.</p>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Aluno</th>
                                    <th class="text-end">Total de Horas Práticas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($relatorioSemanal)): ?>
                                    <tr>
                                        <td colspan="2" class="text-center py-4 text-muted">
                                            <i class="bi bi-calendar-x d-block mb-2 text-muted-light" style="font-size: 1.5rem;"></i>
                                            Nenhum atendimento finalizado nesta semana.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($relatorioSemanal as $dado): ?>
                                        <tr>
                                            <td class="fw-bold text-dark">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning fw-bold" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                                        <?= strtoupper(substr($dado['nome'], 0, 2)); ?>
                                                    </div>
                                                    <span><?= htmlspecialchars($dado['nome']); ?></span>
                                                </div>
                                            </td>
                                            <td class="text-end text-success fw-bold">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill" style="font-size: 0.85rem;">
                                                    <i class="bi bi-clock-history me-1"></i>
                                                    <?= date('H:i', strtotime($dado['total_horas'])); ?>h
                                                </span>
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

        <!-- Consolidado Mensal -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm border-top border-primary border-4 h-100" style="border-radius: 8px; --bs-border-color: #1e293b !important;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1 text-dark d-flex align-items-center">
                        <i class="bi bi-calendar3 text-primary me-2" style="color: #1e293b !important;"></i> Consolidado Mensal
                    </h5>
                    <p class="text-muted small mb-3">Histórico de volumetria dos últimos 30 dias.</p>
                    <hr class="mt-0 mb-3" style="opacity: 0.1;">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Aluno</th>
                                    <th class="text-center">Atendimentos</th>
                                    <th class="text-end">Total de Horas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($relatorioMensal)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            <i class="bi bi-calendar-x d-block mb-2 text-muted-light" style="font-size: 1.5rem;"></i>
                                            Nenhum dado computado no último mês.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($relatorioMensal as $dadoM): ?>
                                        <tr>
                                            <td class="fw-bold text-dark">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary fw-bold" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                                        <?= strtoupper(substr($dadoM['nome'], 0, 2)); ?>
                                                    </div>
                                                    <span><?= htmlspecialchars($dadoM['nome']); ?></span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill" style="font-size: 0.8rem;">
                                                    <i class="bi bi-person-heart text-secondary me-1"></i>
                                                    <?= $dadoM['total_atendimentos']; ?> <?= $dadoM['total_atendimentos'] == 1 ? 'modelo' : 'modelos'; ?>
                                                </span>
                                            </td>
                                            <td class="text-end text-primary fw-bold">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill" style="font-size: 0.85rem; --bs-primary-rgb: 30, 41, 59;">
                                                    <?= date('H:i', strtotime($dadoM['total_horas'])); ?>h
                                                </span>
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