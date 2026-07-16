<?php
// aluno/salvar_relato.php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';

verificarNivelAcesso('aluno');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['agendamento_id'];
    $relato = $_POST['relato'];

    // Prepara e executa a atualização
    $stmt = $pdo->prepare("UPDATE agendamentos SET relato_aluno = :relato WHERE id = :id AND aluno_id = :aluno_id");
    $stmt->execute([
        ':relato' => $relato, 
        ':id' => $id, 
        ':aluno_id' => $_SESSION['usuario_id']
    ]);
    
    // Redireciona de volta para o histórico
    header("Location: historico.php");
    exit;
}
?>