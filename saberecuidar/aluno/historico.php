<?php
// aluno/historico.php - Histórico de Práticas do Aluno (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas alunos acessem esta página
verificarNivelAcesso('aluno');

$aluno_id = $_SESSION['usuario_id'];
$mensagem_erro = "";
$historico = [];

try {
    // Consulta otimizada trazendo o nome do serviço (nome_servico) e formatando o tempo
    $query = "SELECT 
                a.id, 
                a.data_agendamento, 
                a.dia_semana, 
                a.cliente_nome, 
                a.horario_inicial, 
                a.previsao_termino, 
                a.status, 
                s.nome_servico,
                s.tempo_estimado
              FROM agendamentos a
              JOIN servicos s ON a.servico_id = s.id
              WHERE a.aluno_id = :aluno_id
              ORDER BY a.data_agendamento DESC, a.horario_inicial DESC";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([':aluno_id' => $aluno_id]);
    $historico = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensagem_erro = "Erro ao carregar histórico de práticas: " . $e->getMessage();
}

$titulo_pagina = "Meu Histórico de Práticas";
require_once '../includes/header.php';
?>

<!-- Menu Superior -->
<nav class="navbar navbar-expand-lg navbar-dark mb-4 shadow-sm" style="background-color: #1e293b; border-bottom: 3px solid #e2e8f0;">
    <div class="container">
        <span class="navbar-brand fw-bold">
            <i class="bi bi-scissors text-warning me-2"></i>
            <span class="text-warning">saber</span><span class="text-white">&</span><span class="text-light">cuidar</span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-white-50 small d-none d-sm-inline">
                Aluno: <strong class="text-white"><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Estudante'); ?></strong>
            </span>
            <!-- Atalho Rápido na Navbar -->
            <a class="btn btn-sm btn-warning text-dark fw-bold px-3 d-none d-md-inline-block" href="solicitar.php">
                <i class="bi bi-calendar-plus me-1"></i> Nova Prática
            </a>
            <a class="btn btn-sm btn-outline-danger px-3" href="../logout.php">
                <i class="bi bi-box-arrow-right me-1"></i> Sair
            </a>
        </div>
    </div>
</nav>

<div class="container my-4 flex-grow-1">
    
    <!-- Cabeçalho com Alinhamento Flexbox e Botão de Solicitação -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #2c3e50;">
                <i class="bi bi-journal-bookmark-fill text-warning me-2"></i> Meu Histórico de Práticas
            </h3>
            <p class="text-muted small m-0">Acompanhe todos os seus atendimentos realizados, agendados ou concluídos no salão-escola.</p>
        </div>
        <div>
            <!-- Botão Principal de Acesso para Nova Solicitação -->
            <a href="solicitar.php" class="btn btn-warning text-dark fw-bold px-4 py-2 shadow-sm d-flex align-items-center justify-content-center" style="border-radius: 8px; font-size: 0.95rem;">
                <i class="bi bi-calendar-plus-fill me-2"></i> Solicitar Novo Agendamento
            </a>
        </div>
    </div>

    <!-- Feedback de Erro -->
    <?php if (!empty($mensagem_erro)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($mensagem_erro); ?>
        </div>
    <?php endif; ?>

    <!-- Tabela / Lista de Histórico -->
    <div class="card border-0 shadow-sm" style="border-radius: 10px;">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>Data / Dia</th>
                            <th>Procedimento</th>
                            <th>Cliente Modelo</th>
                            <th class="text-center">Horário</th>
                            <th class="text-center">Duração</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historico)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x d-block mb-2 text-muted-light" style="font-size: 2.5rem;"></i>
                                    Nenhuma prática ou atendimento registrado em seu nome até o momento.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($historico as $registro): 
                                // Formata data para o padrão brasileiro de forma segura
                                $data_formatada = !empty($registro['data_agendamento']) ? date('d/m/Y', strtotime($registro['data_agendamento'])) : 'N/A';
                                $hora_inicio = !empty($registro['horario_inicial']) ? date('H:i', strtotime($registro['horario_inicial'])) : '00:00';
                                $hora_termino = !empty($registro['previsao_termino']) ? date('H:i', strtotime($registro['previsao_termino'])) : '00:00';
                                
                                // Tratamento seguro para o tempo estimado de duração
                                if (!empty($registro['tempo_estimado'])) {
                                    // Se estiver no formato TIME (02:00:00), remove os segundos finais (:00)
                                    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $registro['tempo_estimado'])) {
                                        $duracao = substr($registro['tempo_estimado'], 0, 5);
                                    } else {
                                        $duracao = date('H:i', strtotime($registro['tempo_estimado']));
                                    }
                                } else {
                                    $duracao = '--:--';
                                }

                                // Define a cor do Badge baseada no status
                                $badge_class = "bg-secondary";
                                $status_nome = ucfirst($registro['status'] ?? 'desconhecido');
                                if ($registro['status'] === 'aprovado') {
                                    $badge_class = "bg-primary-subtle text-primary border border-primary-subtle";
                                    $status_nome = "Aprovado";
                                } elseif ($registro['status'] === 'concluido') {
                                    $badge_class = "bg-success-subtle text-success border border-success-subtle";
                                    $status_nome = "Concluído";
                                } elseif ($registro['status'] === 'cancelado') {
                                    $badge_class = "bg-danger-subtle text-danger border border-danger-subtle";
                                    $status_nome = "Cancelado";
                                } elseif ($registro['status'] === 'pendente') {
                                    $badge_class = "bg-warning-subtle text-warning border border-warning-subtle";
                                    $status_nome = "Aguardando Aprovação";
                                }
                            ?>
                                <tr>
                                    <!-- Data -->
                                    <td>
                                        <div class="fw-bold text-dark"><?= $data_formatada; ?></div>
                                        <span class="text-muted small"><?= htmlspecialchars($registro['dia_semana'] ?? ''); ?></span>
                                    </td>
                                    
                                    <!-- Procedimento -->
                                    <td class="fw-bold text-dark">
                                        <i class="bi bi-sparkles text-warning me-1"></i>
                                        <?= htmlspecialchars($registro['nome_servico'] ?? 'Serviço Não Identificado'); ?>
                                    </td>
                                    
                                    <!-- Cliente -->
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php 
                                            $nome_cliente = $registro['cliente_nome'] ?? 'Cliente';
                                            $inicial = strtoupper(mb_substr($nome_cliente, 0, 1, 'UTF-8'));
                                            ?>
                                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-secondary fw-bold" style="width: 28px; height: 28px; font-size: 0.8rem;">
                                                <?= htmlspecialchars($inicial); ?>
                                            </div>
                                            <span><?= htmlspecialchars($nome_cliente); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Horário -->
                                    <td class="text-center fw-semibold text-dark">
                                        <?= $hora_inicio; ?> - <?= $hora_termino; ?>
                                    </td>
                                    
                                    <!-- Duração -->
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border px-2 py-1.5" style="font-size: 0.8rem;">
                                            <i class="bi bi-clock text-secondary me-1"></i> <?= $duracao; ?>h
                                        </span>
                                    </td>
                                    
                                    <!-- Status -->
                                    <td class="text-end">
                                        <span class="badge <?= $badge_class; ?> px-3 py-1.5 rounded-pill" style="font-size: 0.8rem; font-weight: 600;">
                                            <?= $status_nome; ?>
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

<?php 
require_once '../includes/footer.php'; 
?>