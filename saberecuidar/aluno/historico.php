<?php
// aluno/historico.php - Histórico de Práticas do Aluno
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

verificarNivelAcesso('aluno');

$aluno_id = $_SESSION['usuario_id'];
$mensagem_erro = "";
$historico = [];

try {
    $query = "SELECT 
                a.id, 
                a.data_agendamento, 
                a.dia_semana, 
                a.cliente_nome, 
                a.horario_inicial, 
                a.status, 
                a.relato_aluno,
                a.devolutiva_professor,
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
    $mensagem_erro = "Erro ao carregar histórico: " . htmlspecialchars($e->getMessage());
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
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold m-0" style="color: #2c3e50;">
                <i class="bi bi-journal-bookmark-fill text-warning me-2"></i> Meu Histórico de Práticas
            </h3>
            <p class="text-muted small m-0">Acompanhe todos os seus atendimentos realizados no salão-escola.</p>
        </div>
        <div>
            <a href="solicitar.php" class="btn btn-warning text-dark fw-bold px-4 py-2 shadow-sm d-flex align-items-center justify-content-center" style="border-radius: 8px; font-size: 0.95rem;">
                <i class="bi bi-calendar-plus-fill me-2"></i> Solicitar Novo Agendamento
            </a>
        </div>
    </div>

    <?php if (!empty($mensagem_erro)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert"><?= $mensagem_erro; ?></div>
    <?php endif; ?>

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
                            <tr><td colspan="6" class="text-center py-5 text-muted">Nenhuma prática registrada.</td></tr>
                        <?php else: ?>
                            <?php foreach ($historico as $registro): 
                                $data = date('d/m/Y', strtotime($registro['data_agendamento']));
                                $hora = date('H:i', strtotime($registro['horario_inicial']));
                                $status_map = [
                                    'aprovado' => ['class' => 'bg-primary-subtle text-primary', 'nome' => 'Aprovado'],
                                    'concluido' => ['class' => 'bg-success-subtle text-success', 'nome' => 'Concluído'],
                                    'cancelado' => ['class' => 'bg-danger-subtle text-danger', 'nome' => 'Cancelado'],
                                    'pendente' => ['class' => 'bg-warning-subtle text-warning', 'nome' => 'Aguardando Aprovação']
                                ];
                                $s = $status_map[$registro['status']] ?? ['class' => 'bg-secondary', 'nome' => ucfirst($registro['status'])];
                            ?>
                                <tr>
                                    <td><strong><?= $data; ?></strong><br><small class="text-muted"><?= htmlspecialchars($registro['dia_semana']); ?></small></td>
                                    <td><?= htmlspecialchars($registro['nome_servico']); ?></td>
                                    <td><?= htmlspecialchars($registro['cliente_nome']); ?></td>
                                    <td class="text-center"><?= $hora; ?>h</td>
                                    <td class="text-center"><?= htmlspecialchars(substr($registro['tempo_estimado'], 0, 5)); ?>h</td>
                                    <td class="text-end">
                                        <span class="badge <?= $s['class']; ?> rounded-pill mb-1"><?= $s['nome']; ?></span>
                                        
                                        <?php if ($registro['status'] === 'concluido' || $registro['status'] === 'aprovado'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary ms-2" data-bs-toggle="modal" data-bs-target="#modalRelato<?= $registro['id'] ?>">
                                                <i class="bi bi-pencil-square"></i> Relato
                                            </button>
                                        <?php endif; ?>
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

<!-- Mova os modais para fora da tabela, aqui no final do arquivo -->
<?php foreach ($historico as $registro): ?>
    <div class="modal fade" id="modalRelato<?= $registro['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="salvar_relato.php">
                <div class="modal-header">
                    <h5 class="modal-title">Relato do Procedimento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="agendamento_id" value="<?= $registro['id'] ?>">
                    <label class="fw-bold">Como foi o atendimento?</label>
                    <textarea name="relato" class="form-control mb-3" rows="3"><?= htmlspecialchars($registro['relato_aluno'] ?? '') ?></textarea>
                    
                    <label class="fw-bold text-muted">Devolutiva do Professor:</label>
                    <div class="bg-light p-2 rounded mt-1 border">
                        <?= !empty($registro['devolutiva_professor']) ? nl2br(htmlspecialchars($registro['devolutiva_professor'])) : '<span class="text-muted">Aguardando avaliação...</span>' ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-warning">Salvar Relato</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once '../includes/footer.php'; ?>