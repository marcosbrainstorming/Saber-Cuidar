<?php
// cliente/dashboard.php - Painel de Controle do Cliente
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Garante que apenas Clientes acessem esta página
verificarNivelAcesso('cliente');

$titulo_pagina = "Meu Painel";
require_once '../includes/header.php';

$cliente_nome = $_SESSION['usuario_nome'] ?? 'Cliente';

// Busca os agendamentos do cliente logado com JOIN na tabela de serviços
try {
    $sql = "SELECT a.*, u.nome AS aluno_nome, s.nome_servico 
            FROM agendamentos a 
            LEFT JOIN usuarios u ON a.aluno_id = u.id 
            LEFT JOIN servicos s ON a.servico_id = s.id 
            WHERE a.cliente_nome = :cliente_nome 
            ORDER BY a.data_agendamento DESC, a.horario_inicial DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':cliente_nome' => $cliente_nome]);
    $agendamentos = $stmt->fetchAll();
} catch (PDOException $e) {
    $erro_db = "Erro ao carregar histórico: " . $e->getMessage();
    $agendamentos = [];
}
?>

<div class="container my-5 flex-grow-1">
    
    <!-- Cabeçalho de Boas-Vindas -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-7 text-center text-md-start mb-3 mb-md-0">
            <h2 class="fw-bold text-dark">Olá, <?= htmlspecialchars($cliente_nome); ?>! 👋</h2>
            <p class="text-muted mb-0">Bem-vindo(a) ao seu painel.</p>
        </div>
        <div class="col-md-5 text-center text-md-end">
            <a href="../logout.php" class="btn btn-outline-danger me-2 shadow-sm" style="border-radius: 10px;">
                <i class="bi bi-box-arrow-right me-1"></i> Sair
            </a>
            <a href="solicitar.php" class="btn btn-lg text-white fw-bold shadow-sm" style="background-color: #d63384; border: none; border-radius: 10px;">
                <i class="bi bi-calendar-plus-fill me-2"></i> Solicitar Atendimento
            </a>
        </div>
    </div>

    <?php if (isset($erro_db)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($erro_db); ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-secondary mb-0">
                <i class="bi bi-clock-history me-2" style="color: #d63384;"></i> Meus Agendamentos
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($agendamentos)): ?>
                <div class="text-center py-5">
                    <span class="fs-1 text-muted"><i class="bi bi-calendar-x"></i></span>
                    <h5 class="text-muted mt-3">Nenhum agendamento encontrado</h5>
                    <a href="solicitar.php" class="btn btn-sm text-white mt-2" style="background-color: #d63384;">Fazer Solicitação</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Procedimento</th>
                                <th>Data</th>
                                <th>Horário</th>
                                <th>Atendente</th>
                                <th>Status</th>
                                <th class="pe-4 text-end">Observações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendamentos as $agendamento): ?>
                                <tr>
                                    <!-- Exibindo nome_servico vindo do JOIN -->
                                    <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($agendamento['nome_servico'] ?? 'N/A'); ?></td>
                                    <td><?= date('d/m/Y', strtotime($agendamento['data_agendamento'])); ?></td>
                                    <td><?= date('H:i', strtotime($agendamento['horario_inicial'])); ?></td>
                                    <td><?= htmlspecialchars($agendamento['aluno_nome'] ?? 'A definir'); ?></td>
                                    <td>
                                        <?php 
                                        $status = $agendamento['status'];
                                        $classes = ['Confirmado' => 'bg-success', 'Aprovado' => 'bg-success', 'Concluído' => 'bg-primary', 'Cancelado' => 'bg-danger'];
                                        $badge = $classes[$status] ?? 'bg-warning text-dark';
                                        ?>
                                        <span class="badge rounded-pill <?= $badge; ?> text-white px-3 py-2"><?= htmlspecialchars($status); ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <?php if (!empty($agendamento['observacoes'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary border-0" data-bs-toggle="tooltip" title="<?= htmlspecialchars($agendamento['observacoes']); ?>">
                                                <i class="bi bi-info-circle-fill"></i>
                                            </button>
                                        <?php endif; ?>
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

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
</script>

<?php require_once '../includes/footer.php'; ?>