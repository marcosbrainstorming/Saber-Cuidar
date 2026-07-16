<?php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';
verificarNivelAcesso('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE agendamentos SET devolutiva_professor = :devolutiva WHERE id = :id");
    $stmt->execute([
        ':devolutiva' => $_POST['devolutiva'],
        ':id' => $_POST['agendamento_id']
    ]);
    header("Location: dashboard.php");
    exit;
}