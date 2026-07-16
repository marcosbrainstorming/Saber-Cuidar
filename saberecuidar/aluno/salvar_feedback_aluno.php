<?php
// aluno/salvar_feedback_aluno.php - Processamento do Relatório do Aluno
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Verifica se o usuário tem permissão de aluno
verificarNivelAcesso('aluno');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $agendamento_id = (int)$_POST['agendamento_id'];
    $descricao_aluno = trim($_POST['descricao_aluno'] ?? '');

    if (!empty($agendamento_id) && !empty($descricao_aluno)) {
        try {
            // Atualiza o agendamento com a descrição enviada pelo aluno
            $sql = "UPDATE agendamentos 
                    SET descricao_aluno = :descricao 
                    WHERE id = :id AND aluno_id = :aluno_id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':descricao' => $descricao_aluno,
                ':id'        => $agendamento_id,
                ':aluno_id'  => $_SESSION['usuario_id'] // Garante que o aluno só edita o seu próprio agendamento
            ]);

            // Redireciona de volta com sucesso
            header("Location: historico.php?feedback=sucesso");
            exit();

        } catch (PDOException $e) {
            // Log de erro (ou exibição simples)
            die("Erro ao salvar feedback: " . $e->getMessage());
        }
    } else {
        // Caso tente enviar vazio
        header("Location: historico.php?feedback=erro");
        exit();
    }
} else {
    // Acesso indevido ao arquivo via URL direta
    header("Location: historico.php");
    exit();
}
?>