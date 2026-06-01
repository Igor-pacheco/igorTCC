<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';

requireCidadao();

$usuario_id = $_SESSION['usuario_id'];
$cidade = $_SESSION['usuario_cidade'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['votar'])) {
    $ocorrencia_id = $_POST['ocorrencia_id'];

    $stmt = $pdo->prepare("SELECT bloqueado FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $usuario_bloqueado = $stmt->fetchColumn();
    
    if ($usuario_bloqueado) {
        $_SESSION['mensagem_erro'] = "Você está bloqueado e não pode votar em ocorrências.";
    } else {

        $stmt = $pdo->prepare("SELECT status FROM ocorrencias WHERE id = ?");
        $stmt->execute([$ocorrencia_id]);
        $status = $stmt->fetchColumn();
        
        if ($status == 'rejeitado') {
            $_SESSION['mensagem_erro'] = "Não é possível votar em ocorrências rejeitadas.";
        } else {

            $stmt = $pdo->prepare("SELECT * FROM votos_ocorrencias WHERE ocorrencia_id = ? AND usuario_id = ?");
            $stmt->execute([$ocorrencia_id, $usuario_id]);
            
            if ($stmt->rowCount() == 0) {

                $stmt = $pdo->prepare("INSERT INTO votos_ocorrencias (ocorrencia_id, usuario_id) VALUES (?, ?)");
                $stmt->execute([$ocorrencia_id, $usuario_id]);
                
                $stmt = $pdo->prepare("UPDATE ocorrencias SET votos = votos + 1 WHERE id = ?");
                $stmt->execute([$ocorrencia_id]);
                
                adicionarPontos($pdo, $usuario_id, 5, "Voto na ocorrência #$ocorrencia_id", $ocorrencia_id);
                
                $_SESSION['usuario_pontuacao'] = getPontuacaoUsuario($usuario_id, $pdo);
                $_SESSION['mensagem_sucesso'] = "Voto computado! Você ganhou 5 pontos.";
            } else {
                $_SESSION['mensagem_erro'] = "Você já votou nesta ocorrência.";
            }
        }
    }
    
    header('Location: votar_ocorrencias.php');
    exit();
}


$bairro_filtro = $_GET['bairro'] ?? '';
$busca = $_GET['busca'] ?? '';

$sql = "
    SELECT o.*, t.nome as tipo_nome, u.nome as usuario_nome, u.cidade
    FROM ocorrencias o
    JOIN usuarios u ON o.usuario_id = u.id
    JOIN tipos_ocorrencia t ON o.tipo_id = t.id
    WHERE u.cidade = ? 
    AND o.usuario_id != ?
    AND o.status != 'rejeitado'
    AND u.bloqueado = 0  -- ADICIONAR ESTA LINHA: excluir usuários bloqueados
";
$params = [$cidade, $usuario_id];

if (!empty($bairro_filtro)) {
    $sql .= " AND o.bairro = ?";
    $params[] = $bairro_filtro;
}

if (!empty($busca)) {
    $sql .= " AND (o.descricao LIKE ? OR o.endereco LIKE ?)";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

$sql .= " ORDER BY o.votos DESC, o.data_registro DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ocorrencias = $stmt->fetchAll();


$stmt = $pdo->prepare("SELECT DISTINCT bairro FROM ocorrencias WHERE bairro IS NOT NULL AND bairro != '' ORDER BY bairro");
$stmt->execute();
$bairros = $stmt->fetchAll();

$mensagem = $_SESSION['mensagem_sucesso'] ?? '';
$erro = $_SESSION['mensagem_erro'] ?? '';
unset($_SESSION['mensagem_sucesso'], $_SESSION['mensagem_erro']);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-hand-thumbs-up"></i> Ocorrências para Votar</h2>
            <a href="dashboard_cidadao.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<?php if ($mensagem): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $mensagem; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($erro): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $erro; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


<div class="card shadow mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Filtrar por bairro</label>
                <select name="bairro" class="form-select">
                    <option value="">Todos os bairros</option>
                    <?php foreach ($bairros as $b): ?>
                        <option value="<?php echo htmlspecialchars($b['bairro']); ?>" 
                            <?php echo $bairro_filtro == $b['bairro'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($b['bairro']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control" 
                       placeholder="Descrição ou endereço..." 
                       value="<?php echo htmlspecialchars($busca); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filtrar
                </button>
            </div>
        </form>
    </div>
</div>


<div class="row">
    <?php if (empty($ocorrencias)): ?>
        <div class="col-md-12">
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Nenhuma ocorrência disponível para votar no momento.
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($ocorrencias as $ocorrencia): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100 shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong><i class="bi bi-tag"></i> <?php echo htmlspecialchars($ocorrencia['tipo_nome']); ?></strong>
                        <span class="badge bg-info">
                            <i class="bi bi-hand-thumbs-up"></i> <?php echo $ocorrencia['votos']; ?> votos
                        </span>
                    </div>
                    <div class="card-body">
                        <p><strong><i class="bi bi-person"></i> Autor:</strong> <?php echo htmlspecialchars($ocorrencia['usuario_nome']); ?></p>
                        <p><strong><i class="bi bi-building"></i> Bairro:</strong> 
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($ocorrencia['bairro'] ?? 'Não informado'); ?></span>
                        </p>
                        <p><strong><i class="bi bi-geo-alt"></i> Endereço:</strong> <?php echo htmlspecialchars($ocorrencia['endereco']); ?></p>
                        <p><strong><i class="bi bi-file-text"></i> Descrição:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars(substr($ocorrencia['descricao'], 0, 150))); ?>...</p>
                        
                        <?php if ($ocorrencia['foto']): ?>
                            <div class="mt-2">
                                <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" 
                                     alt="Foto" style="max-width: 100%; max-height: 150px; border-radius: 8px;">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-transparent">
                        <form method="POST" class="d-inline w-100">
                            <input type="hidden" name="ocorrencia_id" value="<?php echo $ocorrencia['id']; ?>">
                            <button type="submit" name="votar" class="btn btn-success w-100">
                                <i class="bi bi-hand-thumbs-up"></i> Votar (+5 pontos)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>