<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireGestor();

$gestor_id = $_SESSION['usuario_id'];
$aviso_id = $_GET['id'] ?? 0;

if ($aviso_id) {

    $stmt = $pdo->prepare("SELECT id FROM avisos_manutencao WHERE id = ? AND gestor_id = ?");
    $stmt->execute([$aviso_id, $gestor_id]);
    
    if ($stmt->fetch()) {

        $stmt = $pdo->prepare("DELETE FROM avisos_manutencao WHERE id = ?");
        $stmt->execute([$aviso_id]);
        $_SESSION['mensagem_sucesso'] = "Aviso excluído com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Você não tem permissão para excluir este aviso.";
    }
} else {
    $_SESSION['mensagem_erro'] = "Aviso não encontrado.";
}

header('Location: dashboard_gestor.php');
exit();
?>