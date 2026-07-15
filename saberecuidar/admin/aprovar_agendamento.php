<?php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

// Apenas admin (professor) pode acessar
verificarNivelAcesso('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id_agendamento = $_POST['id'];
    
    try {
        $sql = "UPDATE agendamentos SET status = 'Confirmado' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id_agendamento]);
        
        $_SESSION['mensagem'] = "Agendamento aprovado com sucesso!";
    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro ao aprovar: " . $e->getMessage();
    }
}

header("Location: dashboard.php");
exit();
?>