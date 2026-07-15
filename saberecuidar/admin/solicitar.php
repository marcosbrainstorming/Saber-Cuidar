<?php
// admin/solicitar.php - Novo Agendamento Administrativo (Saber & Cuidar)
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Segurança: Garante que apenas administradores acessem esta página
verificarNivelAcesso('admin');

$mensagem = "";
$tipo_mensagem = "";

// 1. BUSCAR TODOS OS ALUNOS ATIVOS PARA O SELECT DE VINCULAÇÃO
$alunos = [];
try {
    $stmt_alunos = $pdo->query("SELECT id, nome FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC");
    $alunos = $stmt_alunos->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar alunos: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

// 2. BUSCAR OS SERVIÇOS ATIVOS NO BANCO
$servicos = [];
try {
    $stmt_servicos = $pdo->query("SELECT id, nome_servico, tempo_estimado FROM servicos ORDER BY nome_servico ASC");
    $servicos = $stmt_servicos->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar serviços: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

// 3. PROCESSAR O ENVIO DO FORMULÁRIO PELO ADMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_atendimento = $_POST['data_atendimento'] ?? '';
    $horario_inicial  = $_POST['horario_inicial'] ?? '';
    $cliente_nome     = trim($_POST['cliente_nome'] ?? '');
    $cliente_fone     = trim($_POST['cliente_fone'] ?? '');
    $servico_id       = $_POST['servico_id'] ?? '';
    $previsao_termino = $_POST['previsao_termino'] ?? '';
    
    // Captura o responsável escolhido no formulário (ID do administrador ou de um aluno)
    $responsavel_id   = $_POST['responsavel_id'] ?? ''; 

    if (!empty($data_atendimento) && !empty($horario_inicial) && !empty($cliente_nome) && !empty($servico_id) && !empty($previsao_termino) && !empty($responsavel_id)) {
        try {
            // Descobre o dia da semana em português baseado na data escolhida
            $dias_semana = [
                'Sunday' => 'Domingo', 'Monday' => 'Segunda', 'Tuesday' => 'Terça',
                'Wednesday' => 'Quarta', 'Thursday' => 'Quinta', 'Friday' => 'Sexta', 'Saturday' => 'Sábado'
            ];
            $dia_ingles = date('l', strtotime($data_atendimento));
            $dia_semana_pt = $dias_semana[$dia_ingles] ?? 'Segunda';

            // Agendamentos criados pelo administrador já nascem aprovados
            $stmt = $pdo->prepare("INSERT INTO agendamentos 
                (data_agendamento, dia_semana, cliente_nome, cliente_fone, servico_id, aluno_id, horario_inicial, previsao_termino, status, criado_em) 
                VALUES (:data, :dia, :cliente, :fone, :servico, :aluno, :inicio, :termino, 'aprovado', NOW())");
            
            $stmt->execute([
                ':data'     => $data_atendimento,
                ':dia'      => $dia_semana_pt,
                ':cliente'  => $cliente_nome,
                ':fone'     => $cliente_fone,
                ':servico'  => $servico_id,
                ':aluno'    => $responsavel_id,
                ':inicio'   => $horario_inicial,
                ':termino'  => $previsao_termino
            ]);

            // Redireciona para o painel com parâmetro de sucesso
            header("Location: dashboard.php?sucesso_agendamento=1");
            exit();

        } catch (PDOException $e) {
            $mensagem = "❌ Erro ao salvar agendamento: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "⚠️ Por favor, preencha todos os campos obrigatórios (*).";
        $tipo_mensagem = "warning";
    }
}

$titulo_pagina = "Novo Agendamento";
require_once '../includes/header.php';
include 'menu.php';
?>

<div class="container my-4 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <!-- Feedbacks do Sistema -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <?= $mensagem; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Card Principal -->
            <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                <div class="card-body p-4 p-md-5">
                    <div class="mb-4">
                        <h4 class="fw-bold mb-1" style="color: #1e293b;">
                            <i class="bi bi-calendar-plus text-warning me-2"></i> Lançar Novo Agendamento
                        </h4>
                        <p class="text-muted small m-0">Insira atendimentos diretamente pelo painel administrativo. Agendamentos criados por aqui são marcados como aprovados imediatamente.</p>
                    </div>

                    <form action="solicitar.php" method="POST">
                        <div class="row g-3">
                            
                            <!-- Responsável pelo Atendimento -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-secondary">Responsável pelo Atendimento *</label>
                                <select name="responsavel_id" id="responsavel_id" class="form-select text-dark fw-semibold" style="border-left: 4px solid #ffc107; border-radius: 6px;" required>
                                    <option value="<?= $_SESSION['usuario_id']; ?>" class="fw-bold">
                                        ⭐ Atendimento Direto por: Professora (<?= htmlspecialchars($_SESSION['usuario_nome']); ?>)
                                    </option>
                                    
                                    <?php if (!empty($alunos)): ?>
                                        <optgroup label="Delegar/Vincular a um Aluno:">
                                            <?php foreach ($alunos as $aluno): ?>
                                                <option value="<?= $aluno['id']; ?>">
                                                    👤 Aluno: <?= htmlspecialchars($aluno['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Data do Atendimento -->
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Data do Atendimento *</label>
                                <input type="date" name="data_atendimento" id="data_atendimento" class="form-control" required min="<?= date('Y-m-d'); ?>" style="border-radius: 6px;">
                            </div>

                            <!-- Horário de Início -->
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Horário Inicial *</label>
                                <input type="time" name="horario_inicial" id="horario_inicial" class="form-control" required style="border-radius: 6px;">
                            </div>

                            <!-- Nome do Cliente -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-secondary">Nome da Cliente Modelo *</label>
                                <input type="text" name="cliente_nome" class="form-control" placeholder="Ex: Maria de Souza" required autocomplete="off" style="border-radius: 6px;">
                            </div>

                            <!-- Telefone do Cliente -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-secondary">Telefone da Cliente</label>
                                <input type="text" name="cliente_fone" class="form-control" placeholder="Ex: (31) 99999-9999" autocomplete="off" style="border-radius: 6px;">
                            </div>

                            <!-- Seleção do Serviço -->
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Serviço / Procedimento *</label>
                                <select name="servico_id" id="servico_id" class="form-select" style="border-radius: 6px;" required>
                                    <option value="">-- Selecione o Procedimento --</option>
                                    <?php foreach ($servicos as $servico): 
                                        $tempo_limpo = date('H:i', strtotime($servico['tempo_estimado']));
                                    ?>
                                        <option value="<?= $servico['id']; ?>" data-tempo="<?= $tempo_limpo; ?>">
                                            <?= htmlspecialchars($servico['nome_servico']) . " (" . $tempo_limpo . "h)"; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Previsão de Término (Calculada Automaticamente) -->
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold text-secondary">Previsão de Término</label>
                                <input type="text" name="previsao_termino" id="previsao_termino" class="form-control fw-bold bg-light" style="color: #c29d0b; border-radius: 6px;" readonly placeholder="Preenchimento automático">
                            </div>
                        </div>

                        <hr class="my-4" style="opacity: 0.1;">

                        <!-- Botões de Ação -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="dashboard.php" class="btn btn-outline-secondary px-4 py-2" style="border-radius: 6px; font-weight: 500;">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning text-dark px-4 py-2 fw-bold" style="background-color: #ffc107; border: none; border-radius: 6px;">
                                <i class="bi bi-calendar-check-fill me-2"></i> Confirmar Agendamento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lógica Client-Side para Auto-cálculo da hora de término -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const selectServico = document.getElementById("servico_id");
    const inputInicio = document.getElementById("horario_inicial");
    const inputTermino = document.getElementById("previsao_termino");

    function atualizarTermino() {
        const opcaoSelecionada = selectServico.options[selectServico.selectedIndex];
        const horarioInicio = inputInicio.value;

        if (!opcaoSelecionada || !opcaoSelecionada.value || !horarioInicio) {
            inputTermino.value = "";
            return;
        }

        const tempoEstimado = opcaoSelecionada.getAttribute("data-tempo"); // Formato "HH:MM"
        if (!tempoEstimado) return;

        // Desmembrando horários
        const [horasIni, minutosIni] = horarioInicio.split(":").map(Number);
        const [horasDur, minutosDur] = tempoEstimado.split(":").map(Number);

        // Somando os minutos e horas
        let totalMinutos = minutosIni + minutosDur;
        let totalHoras = horasIni + horasDur + Math.floor(totalMinutos / 60);
        
        totalMinutos = totalMinutos % 60;
        totalHoras = totalHoras % 24; // Formato 24h

        // Formatação com preenchimento à esquerda (zero à esquerda se < 10)
        const strHoras = String(totalHoras).padStart(2, "0");
        const strMinutos = String(totalMinutos).padStart(2, "0");

        inputTermino.value = `${strHoras}:${strMinutos}`;
    }

    // Ouvidores de evento para atualizar dinamicamente
    selectServico.addEventListener("change", atualizarTermino);
    inputInicio.addEventListener("input", atualizarTermino);
});
</script>

<!-- Importação de cálculos auxiliares externos se necessário -->
<script src="../assets/js/calculos.js"></script>

<?php 
require_once '../includes/footer.php'; 
?>