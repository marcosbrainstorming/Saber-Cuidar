<?php
// cliente/solicitar.php - Formulário de Solicitação de Atendimento
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Garante que apenas Clientes acessem esta página
verificarNivelAcesso('cliente');

$titulo_pagina = "Solicitar Atendimento";
require_once '../includes/header.php';

$erro = "";
$sucesso = "";

// 1. Busca os serviços do banco
try {
    $stmt_servicos = $pdo->query("SELECT id, nome_servico FROM servicos ORDER BY nome_servico ASC");
    $servicos = $stmt_servicos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $servicos = [];
}

// 2. Busca todos os alunos cadastrados
try {
    $stmt_alunos = $pdo->query("SELECT id, nome FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC");
    $alunos = $stmt_alunos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $alunos = [];
}

// 3. Processa o envio do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servico_id = $_POST['procedimento'] ?? ''; 
    $data_agendamento = trim($_POST['data_agendamento'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $aluno_id = !empty($_POST['aluno_id']) ? (int)$_POST['aluno_id'] : null;
    $observacao = trim($_POST['observacoes'] ?? ''); // Captura a observação

    if (empty($servico_id) || empty($data_agendamento) || empty($horario)) {
        $erro = "Por favor, preencha todos os campos obrigatórios (*).";
    } else {
        try {
            // SQL corrigido para incluir a coluna 'observacao'
            $sql = "INSERT INTO agendamentos (data_agendamento, servico_id, aluno_id, horario_inicial, status, cliente_nome, observacao) 
                    VALUES (:data, :servico_id, :aluno_id, :horario, 'Pendente', :cliente_nome, :obs)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':data'          => $data_agendamento,
                ':servico_id'    => $servico_id,
                ':aluno_id'      => $aluno_id,
                ':horario'       => $horario,
                ':cliente_nome'  => $_SESSION['usuario_nome'],
                ':obs'           => $observacao // Salvando a observação no banco
            ]);

            $sucesso = "Solicitação de atendimento enviada com sucesso! Aguarde a confirmação.";
            header("Refresh: 2; url=dashboard.php");
        } catch (PDOException $e) {
            $erro = "Erro ao registrar solicitação: " . $e->getMessage();
        }
    }
}
?>

<div class="container my-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <div class="mb-3">
                <a href="dashboard.php" class="text-decoration-none text-secondary small fw-bold">
                    <i class="bi bi-arrow-left"></i> Voltar ao Painel
                </a>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-4 p-md-5">
                    
                    <div class="text-center mb-4">
                        <span class="fs-1" style="color: #d63384;"><i class="bi bi-calendar-heart"></i></span>
                        <h3 class="fw-bold text-dark mt-2">Agendar Procedimento</h3>
                        <p class="text-muted small">Preencha os dados abaixo para solicitar o seu atendimento em nossa clínica-escola.</p>
                    </div>

                    <?php if (!empty($erro)): ?>
                        <div class="alert alert-danger small py-2" role="alert"><strong>Erro:</strong> <?= htmlspecialchars($erro); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($sucesso)): ?>
                        <div class="alert alert-success small py-2" role="alert"><strong>Sucesso!</strong> <?= htmlspecialchars($sucesso); ?></div>
                    <?php endif; ?>

                    <form action="solicitar.php" method="POST">
                        
                        <!-- Seleção do Procedimento -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Escolha o Procedimento *</label>
                            <select name="procedimento" class="form-select" required>
                                <option value="" disabled selected>Selecione uma opção...</option>
                                <?php foreach ($servicos as $servico): ?>
                                    <option value="<?= $servico['id']; ?>">
                                        <?= htmlspecialchars($servico['nome_servico']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Seleção do Aluno -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Aluno Preferencial (Opcional)</label>
                            <select name="aluno_id" class="form-select">
                                <option value="">Não tenho Aluno Definido para o atendimento</option>
                                <?php foreach ($alunos as $aluno): ?>
                                    <option value="<?= $aluno['id']; ?>"><?= htmlspecialchars($aluno['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small" style="font-size: 0.75rem;">
                                Se você deseja ser atendido por um estudante específico, selecione-o acima. Caso contrário, nós definiremos um excelente profissional em treinamento para você!
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Data Desejada *</label>
                                <input type="date" name="data_agendamento" class="form-control" min="<?= date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Horário Desejado *</label>
                                <input type="time" name="horario" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-secondary">Observações / Avisos (Opcional)</label>
                            <textarea name="observacoes" class="form-control" rows="3" placeholder="Ex: Possuo alergia a algum produto, restrições médicas, ou dúvidas sobre o procedimento..."></textarea>
                        </div>

                        <button type="submit" class="btn w-100 fw-bold py-2 text-white" style="background-color: #d63384; border: none; border-radius: 8px;">
                            Enviar Solicitação de Agendamento
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once '../includes/footer.php';
?>