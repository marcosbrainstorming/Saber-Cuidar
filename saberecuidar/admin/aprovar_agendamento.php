<?php
// admin/aprovar_agendamento.php - Gerencia Aprovação e Conclusão com Feedback
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

verificarNivelAcesso('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $status = $_POST['status']; // 'aprovado' ou 'concluido'
    $devolutiva = $_POST['devolutiva'] ?? null;
    $aluno_id = $_POST['aluno_id'] ?? null;
    
    try {
        // Se for conclusão, salvamos a devolutiva, senão apenas o status/aluno
        if ($status === 'concluido') {
            $sql = "UPDATE agendamentos 
                    SET status = :status, devolutiva_professor = :devolutiva 
                    WHERE id = :id";
            $params = [':status' => $status, ':devolutiva' => $devolutiva, ':id' => $id];
        } else {
            $sql = "UPDATE agendamentos 
                    SET status = :status, aluno_id = :aluno_id 
                    WHERE id = :id";
            $params = [':status' => $status, ':aluno_id' => $aluno_id, ':id' => $id];
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['mensagem'] = "Agendamento atualizado com sucesso!";
    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro ao atualizar: " . $e->getMessage();
    }
} else {
    $_SESSION['erro'] = "Dados insuficientes.";
}

header("Location: dashboard.php");
exit();
?>