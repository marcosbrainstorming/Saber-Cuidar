<?php
// admin/dashboard.php - Painel de Controle Administrativo (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas administradores acessem esta página
verificarNivelAcesso('admin');

$mensagem = "";
$tipo_mensagem = "";

// ==========================================================================
// 1. LÓGICA DE AÇÃO: APROVAR, RECUSAR, EXCLUIR OU ATRIBUIR ALUNO
// ==========================================================================
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id_agendamento = (int)$_GET['id'];
    $acao = $_GET['acao'];

    // --- AÇÃO: APROVAR (Agora exige aluno_id) ---
    if ($acao === 'aprovar') {
        $aluno_id = $_POST['aluno_id'] ?? null;

        if (empty($aluno_id)) {
            $mensagem = "⚠️ Erro: Você deve selecionar um aluno antes de aprovar este agendamento.";
            $tipo_mensagem = "danger";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'aprovado', aluno_id = :aluno_id WHERE id = :id");
                $stmt->execute([':aluno_id' => $aluno_id, ':id' => $id_agendamento]);
                $mensagem = "✅ Agendamento aprovado e aluno vinculado com sucesso!";
                $tipo_mensagem = "success";
            } catch (PDOException $e) {
                $mensagem = "Erro ao aprovar: " . $e->getMessage();
                $tipo_mensagem = "danger";
            }
        }
    } 
    // --- AÇÃO: RECUSAR ---
    elseif ($acao === 'recusar') {
        try {
            $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'recusado' WHERE id = :id");
            $stmt->execute([':id' => $id_agendamento]);
            $mensagem = "❌ Agendamento recusado e devolvido ao aluno.";
            $tipo_mensagem = "warning";
        } catch (PDOException $e) {
            $mensagem = "Erro ao recusar: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } 
    // --- AÇÃO: EXCLUIR ---
    elseif ($acao === 'excluir_individual') {
        try {
            $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE id = :id");
            $stmt->execute([':id' => $id_agendamento]);
            $mensagem = "🗑️ Agendamento excluído permanentemente do sistema.";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao excluir agendamento: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// ==========================================================================
// 2. LÓGICA DE AÇÃO GLOBAL: RESETAR SISTEMA OU EXCLUIR AGENDAMENTOS
// ==========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_global'])) {
    $acao_global = $_POST['acao_global'];

    if ($acao_global === 'limpar_agenda') {
        try {
            $pdo->exec("DELETE FROM agendamentos");
            $mensagem = "🗑️ Histórico limpo! Todos os agendamentos foram excluídos.";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao limpar agenda: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } elseif ($acao_global === 'reset_total') {
        try {
            $pdo->exec("DELETE FROM agendamentos");
            $pdo->exec("DELETE FROM usuarios WHERE nivel = 'aluno'");
            $mensagem = "🎓 Ciclo Encerrado! Todos os alunos e agendamentos foram removidos.";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao resetar o ciclo: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// ==========================================================================
// 3. BUSCAR DADOS DE EXIBIÇÃO
// ==========================================================================
$total_horas_semana = "00:00";
try {
    $sql_horas = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) as total 
                  FROM agendamentos a
                  JOIN servicos s ON a.servico_id = s.id
                  WHERE a.status = 'concluido' 
                  AND YEARWEEK(a.data_agendamento, 1) = YEARWEEK(CURDATE(), 1)";
    $res_horas = $pdo->query($sql_horas)->fetch();
    if (!empty($res_horas['total'])) {
        $total_horas_semana = date('H:i', strtotime($res_horas['total']));
    }
} catch (PDOException $e) {}

$pendentes = [];
try {
    $sql_pendentes = "SELECT a.*, s.nome_servico 
                      FROM agendamentos a
                      JOIN servicos s ON a.servico_id = s.id
                      WHERE a.status = 'pendente'
                      ORDER BY a.data_agendamento ASC, a.horario_inicial ASC";
    $pendentes = $pdo->query($sql_pendentes)->fetchAll();
} catch (PDOException $e) {}

$lista_alunos = [];
try {
    $sql_alunos = "SELECT id, nome FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC";
    $lista_alunos = $pdo->query($sql_alunos)->fetchAll();
} catch (PDOException $e) {}

$agenda = [];
try {
    // Certificando que relato_aluno e devolutiva_professor sejam retornados para os Modais de Avaliação funcionar
    $sql_agenda = "SELECT a.*, u.nome as executante_nome, s.nome_servico 
                   FROM agendamentos a
                   LEFT JOIN usuarios u ON a.aluno_id = u.id
                   JOIN servicos s ON a.servico_id = s.id
                   WHERE a.status = 'aprovado' AND a.data_agendamento >= CURDATE()
                   ORDER BY a.data_agendamento ASC, a.horario_inicial ASC 
                   LIMIT 10";
    $agenda = $pdo->query($sql_agenda)->fetchAll();
} catch (PDOException $e) {}

$titulo_pagina = "Painel de Controle Administrativo";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4 flex-grow-1">
    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <?= $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4 align-items-center">
        <div class="col-md-8">
            <h3 class="fw-bold m-0" style="color: #2c3e50;">Olá, <?= htmlspecialchars($_SESSION['usuario_nome']); ?>!</h3>
            <p class="text-muted small m-0">Bem-vinda ao centro de gestão prática do seu salão-escola.</p>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-success border-4" style="border-radius: 8px;">
                <div class="card-body py-3 text-end">
                    <span class="text-muted small fw-bold text-uppercase d-block mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Horas Concluídas (Esta Semana)</span>
                    <span class="display-6 fw-bold text-success m-0" style="font-size: 2rem;"><?= $total_horas_semana; ?>h</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabela de Pendentes com Formulário de Aprovação -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 10px;">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
                <i class="bi bi-clock-history text-warning me-2"></i> Solicitações Aguardando Aprovação
                <?php if (count($pendentes) > 0): ?>
                    <span class="badge bg-danger ms-2 rounded-pill" style="font-size: 0.75rem;"><?= count($pendentes); ?></span>
                <?php endif; ?>
            </h5>
            <hr class="mt-0 mb-3" style="opacity: 0.1;">

            <?php if (empty($pendentes)): ?>
                <div class="text-center py-5 text-muted">Não há solicitações pendentes.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Data / Horário</th>
                                <th>Cliente</th>
                                <th>Serviço</th>
                                <th>Observação</th>
                                <th>Atribuir Aluno e Aprovar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendentes as $p): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($p['data_agendamento'])); ?><br><small><?= date('H:i', strtotime($p['horario_inicial'])); ?>h</small></td>
                                    <td><?= htmlspecialchars($p['cliente_nome']); ?></td>
                                    <td><?= htmlspecialchars($p['nome_servico']); ?></td>
                                    <td><?= !empty($p['observacao']) ? htmlspecialchars($p['observacao']) : '<small class="text-muted">---</small>'; ?></td>
                                    <td>
                                        <form action="dashboard.php?acao=aprovar&id=<?= $p['id']; ?>" method="POST" class="d-flex gap-2">
                                            <select name="aluno_id" class="form-select form-select-sm" required style="width: 150px;">
                                                <option value="">Selecione...</option>
                                                <?php foreach ($lista_alunos as $aluno): 
                                                    $selected = ($p['aluno_id'] == $aluno['id']) ? 'selected' : '';
                                                ?>
                                                    <option value="<?= $aluno['id']; ?>" <?= $selected; ?>><?= htmlspecialchars($aluno['nome']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                                            <a href="dashboard.php?acao=recusar&id=<?= $p['id']; ?>" class="btn btn-sm btn-warning"><i class="bi bi-x-lg"></i></a>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabela de Confirmados -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 10px;">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
                <i class="bi bi-calendar-check text-primary me-2"></i> Próximos Atendimentos Confirmados
            </h5>
            <hr class="mt-0 mb-3" style="opacity: 0.1;">
            <?php if (empty($agenda)): ?>
                <div class="text-center py-5 text-muted">Nenhum atendimento confirmado.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Data / Horário</th>
                                <th>Responsável</th>
                                <th>Cliente</th>
                                <th>Serviço</th>
                                <th class="text-center">Relato / Avaliação</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agenda as $ag): 
                                $tem_relato = !empty($ag['relato_aluno']);
                                $tem_devolutiva = !empty($ag['devolutiva_professor']);
                            ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($ag['data_agendamento'])); ?><br><small><?= date('H:i', strtotime($ag['horario_inicial'])); ?>h</small></td>
                                    <td><?= htmlspecialchars($ag['executante_nome'] ?? 'Sem aluno'); ?></td>
                                    <td><?= htmlspecialchars($ag['cliente_nome']); ?></td>
                                    <td><?= htmlspecialchars($ag['nome_servico']); ?></td>
                                    <td class="text-center">
                                        <?php if ($tem_relato): ?>
                                            <button type="button" class="btn btn-sm <?= $tem_devolutiva ? 'btn-success' : 'btn-primary' ?>" data-bs-toggle="modal" data-bs-target="#modalAvaliacao<?= $ag['id'] ?>">
                                                <i class="bi bi-chat-right-text-fill me-1"></i> <?= $tem_devolutiva ? 'Ver/Editar Feed' : 'Dar Feedback' ?>
                                            </button>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">Aguardando relato</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="dashboard.php?acao=excluir_individual&id=<?= $ag['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir?');"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ferramentas -->
    <div class="card border-0 shadow-sm border-start border-danger border-4 mb-5" style="border-radius: 8px;">
        <div class="card-body p-4">
            <h5 class="fw-bold text-danger d-flex align-items-center mb-1"><i class="bi bi-sliders me-2"></i> Ferramentas Administrativas</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <form action="dashboard.php" method="POST" onsubmit="return confirm('Excluir todos os agendamentos?');">
                        <input type="hidden" name="acao_global" value="limpar_agenda">
                        <button type="submit" class="btn btn-outline-danger w-100">Excluir Todos os Agendamentos</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <form action="dashboard.php" method="POST" onsubmit="return confirm('Zerar todos os dados?');">
                        <input type="hidden" name="acao_global" value="reset_total">
                        <button type="submit" class="btn btn-danger w-100">Zerar Dados da Turma</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modais de Avaliação para o Professor responder aos Relatos dos Alunos -->
<?php foreach ($agenda as $ag): ?>
    <?php if (!empty($ag['relato_aluno'])): ?>
        <div class="modal fade" id="modalAvaliacao<?= $ag['id'] ?>" tabindex="-1" aria-labelledby="labelModal<?= $ag['id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="salvar_devolutiva.php">
                    <div class="modal-header">
                        <h5 class="modal-title" id="labelModal<?= $ag['id'] ?>">Avaliação do Procedimento</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="agendamento_id" value="<?= $ag['id'] ?>">
                        
                        <p class="fw-bold mb-1 text-secondary">Relato do Aluno (<?= htmlspecialchars($ag['executante_nome'] ?? 'Estudante') ?>):</p>
                        <div class="bg-light p-3 mb-3 border rounded text-dark" style="font-size: 0.95rem;">
                            <?= nl2br(htmlspecialchars($ag['relato_aluno'])) ?>
                        </div>
                        
                        <label class="fw-bold mb-2">Sua Devolutiva / Feedback:</label>
                        <textarea name="devolutiva" class="form-control" rows="4" placeholder="Escreva a avaliação técnica aqui..." required><?= htmlspecialchars($ag['devolutiva_professor'] ?? '') ?></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-save2 me-1"></i> Salvar Avaliação</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php require_once '../includes/footer.php'; ?>