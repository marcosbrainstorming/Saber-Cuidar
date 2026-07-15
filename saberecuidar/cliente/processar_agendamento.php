<?php
// cliente/processar_agendamento.php - Processamento de novos agendamentos
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Proteção: Apenas clientes logados podem agendar
verificarNivelAcesso('cliente');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Captura os dados do formulário (ajuste os nomes conforme o seu HTML)
    $aluno_id        = $_SESSION['usuario_id']; // O aluno responsável é o usuário logado
    $cliente_nome    = trim($_POST['cliente_nome'] ?? '');
    $servico_id      = (int)($_POST['servico_id'] ?? 0);
    $data_agendamento = $_POST['data_agendamento'] ?? '';
    $horario_inicial  = $_POST['horario_inicial'] ?? '';
    $previsao_termino = $_POST['previsao_termino'] ?? '';
    $dia_semana       = $_POST['dia_semana'] ?? ''; // Ex: 'Segunda-feira'

    if (!empty($cliente_nome) && $servico_id > 0 && !empty($data_agendamento)) {
        try {
            // O campo 'status' é fixado como 'pendente' para o professor aprovar
            $sql = "INSERT INTO agendamentos 
                    (aluno_id, cliente_nome, servico_id, data_agendamento, horario_inicial, previsao_termino, dia_semana, status, criado_em) 
                    VALUES 
                    (:aluno_id, :cliente_nome, :servico_id, :data_agendamento, :horario_inicial, :previsao_termino, :dia_semana, 'pendente', NOW())";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':aluno_id'        => $aluno_id,
                ':cliente_nome'    => $cliente_nome,
                ':servico_id'      => $servico_id,
                ':data_agendamento' => $data_agendamento,
                ':horario_inicial'  => $horario_inicial,
                ':previsao_termino' => $previsao_termino,
                ':dia_semana'       => $dia_semana
            ]);

            // Redireciona com sucesso para o dashboard do cliente
            header("Location: dashboard.php?sucesso=1");
            exit();

        } catch (PDOException $e) {
            die("Erro ao salvar agendamento: " . $e->getMessage());
        }
    } else {
        die("Preencha todos os campos obrigatórios.");
    }
} else {
    // Se acessarem o arquivo diretamente sem POST, volta ao dashboard
    header("Location: dashboard.php");
    exit();
}
?>