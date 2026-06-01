<?php


function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}


function isGestor() {
    return isset($_SESSION['perfil']) && $_SESSION['perfil'] === 'gestor';
}


function isCidadao() {
    return isset($_SESSION['perfil']) && $_SESSION['perfil'] === 'cidadao';
}


function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /pages/login.php');
        exit();
    }
}


function requireGestor() {
    requireLogin();
    if (!isGestor()) {
        header('Location: /index.php');
        exit();
    }
}


function requireCidadao() {
    requireLogin();
    if (!isCidadao()) {
        header('Location: /index.php');
        exit();
    }
}


function getCidadeUsuario($pdo, $usuario_id = null) {
    if ($usuario_id === null) {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
    }
    if (!$usuario_id) return null;
    
    $stmt = $pdo->prepare("SELECT cidade FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $result = $stmt->fetch();
    return $result['cidade'] ?? null;
}


function atualizarPontuacaoTotal($usuario_id, $pdo) {
    $stmt = $pdo->prepare("SELECT SUM(pontos) as total FROM pontuacoes WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
    $result = $stmt->fetch();
    $total = $result['total'] ?? 0;
    
    $stmt = $pdo->prepare("UPDATE usuarios SET pontuacao_total = ? WHERE id = ?");
    $stmt->execute([$total, $usuario_id]);
}


function adicionarPontos($pdo, $usuario_id, $pontos, $motivo, $ocorrencia_id = null) {
    $stmt = $pdo->prepare("INSERT INTO pontuacoes (usuario_id, ocorrencia_id, pontos, motivo) VALUES (?, ?, ?, ?)");
    $stmt->execute([$usuario_id, $ocorrencia_id, $pontos, $motivo]);
    
    atualizarPontuacaoTotal($usuario_id, $pdo);
}


function getPontuacaoUsuario($usuario_id, $pdo) {
    $stmt = $pdo->prepare("SELECT pontuacao_total FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $result = $stmt->fetch();
    return $result['pontuacao_total'] ?? 0;
}


function getRankingPorCidade($pdo, $cidade, $limit = 20) {
    $stmt = $pdo->prepare("
        SELECT id, nome, cidade, pontuacao_total 
        FROM usuarios 
        WHERE perfil = 'cidadao' AND cidade = ? 
        ORDER BY pontuacao_total DESC 
        LIMIT ?
    ");
    $stmt->execute([$cidade, $limit]);
    return $stmt->fetchAll();
}


function getOcorrenciasPorCidade($pdo, $cidade, $status = null, $limit = 50) {
    if ($status) {
        $stmt = $pdo->prepare("
            SELECT o.*, t.nome as tipo_nome, u.nome as usuario_nome
            FROM ocorrencias o
            JOIN usuarios u ON o.usuario_id = u.id
            JOIN tipos_ocorrencia t ON o.tipo_id = t.id
            WHERE u.cidade = ? AND o.status = ?
            ORDER BY o.data_registro DESC
            LIMIT ?
        ");
        $stmt->execute([$cidade, $status, $limit]);
    } else {
        $stmt = $pdo->prepare("
            SELECT o.*, t.nome as tipo_nome, u.nome as usuario_nome
            FROM ocorrencias o
            JOIN usuarios u ON o.usuario_id = u.id
            JOIN tipos_ocorrencia t ON o.tipo_id = t.id
            WHERE u.cidade = ?
            ORDER BY o.data_registro DESC
            LIMIT ?
        ");
        $stmt->execute([$cidade, $limit]);
    }
    return $stmt->fetchAll();
}


function getOcorrenciasPorGestor($pdo, $gestor_id, $status = null, $limit = 50) {

    $cidade = getCidadeUsuario($pdo, $gestor_id);
    if (!$cidade) return [];
    
    if ($status) {
        $stmt = $pdo->prepare("
            SELECT o.*, t.nome as tipo_nome, u.nome as usuario_nome, u.cidade
            FROM ocorrencias o
            JOIN usuarios u ON o.usuario_id = u.id
            JOIN tipos_ocorrencia t ON o.tipo_id = t.id
            WHERE u.cidade = ? AND o.status = ?
            ORDER BY o.data_registro DESC
            LIMIT ?
        ");
        $stmt->execute([$cidade, $status, $limit]);
    } else {
        $stmt = $pdo->prepare("
            SELECT o.*, t.nome as tipo_nome, u.nome as usuario_nome, u.cidade
            FROM ocorrencias o
            JOIN usuarios u ON o.usuario_id = u.id
            JOIN tipos_ocorrencia t ON o.tipo_id = t.id
            WHERE u.cidade = ?
            ORDER BY o.data_registro DESC
            LIMIT ?
        ");
        $stmt->execute([$cidade, $limit]);
    }
    return $stmt->fetchAll();
}


function getAvisosPorCidade($pdo, $cidade, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nome as gestor_nome
        FROM avisos_manutencao a
        JOIN usuarios u ON a.gestor_id = u.id
        WHERE a.bairro_afetado LIKE ? OR a.bairro_afetado = '' OR a.bairro_afetado IS NULL
        ORDER BY a.data_publicacao DESC
        LIMIT ?
    ");
    $bairroLike = "%$cidade%";
    $stmt->execute([$bairroLike, $limit]);
    return $stmt->fetchAll();
}
?>