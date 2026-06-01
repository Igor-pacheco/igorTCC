<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireGestor();

$cidade = $_SESSION['usuario_cidade'];
$bairro_selecionado = $_GET['bairro'] ?? '';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';


$stmt = $pdo->prepare("
    SELECT DISTINCT o.bairro, COUNT(o.id) as total
    FROM ocorrencias o
    JOIN usuarios u ON o.usuario_id = u.id
    WHERE u.cidade = ? AND o.bairro IS NOT NULL AND o.bairro != ''
    GROUP BY o.bairro
    ORDER BY o.bairro
");
$stmt->execute([$cidade]);
$bairros = $stmt->fetchAll();


if ($bairro_selecionado) {
    $sql = "
        SELECT 
            o.*, 
            t.nome as tipo_nome,
            u.nome as cidadao_nome,
            DATE(o.data_registro) as data_registro
        FROM ocorrencias o
        JOIN usuarios u ON o.usuario_id = u.id
        JOIN tipos_ocorrencia t ON o.tipo_id = t.id
        WHERE u.cidade = ? AND o.bairro = ?
    ";
    $params = [$cidade, $bairro_selecionado];
    
    if ($data_inicio) {
        $sql .= " AND DATE(o.data_registro) >= ?";
        $params[] = $data_inicio;
    }
    if ($data_fim) {
        $sql .= " AND DATE(o.data_registro) <= ?";
        $params[] = $data_fim;
    }
    
    $sql .= " ORDER BY o.data_registro DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ocorrencias = $stmt->fetchAll();
    

    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'resolvido' THEN 1 ELSE 0 END) as resolvidos,
            SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
            SUM(CASE WHEN status = 'agendado' THEN 1 ELSE 0 END) as agendados,
            SUM(votos) as total_votos
        FROM ocorrencias o
        JOIN usuarios u ON o.usuario_id = u.id
        WHERE u.cidade = ? AND o.bairro = ?
    ");
    $stmt->execute([$cidade, $bairro_selecionado]);
    $estatisticas = $stmt->fetch();
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-bar-chart"></i> Relatório por Bairro</h2>
            <a href="dashboard_gestor.php" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </div>
</div>


<div class="row mb-4">
    <?php if (empty($bairros)): ?>
        <div class="col-md-12">
            <div class="alert alert-info">Nenhum bairro cadastrado ainda.</div>
        </div>
    <?php else: ?>
        <?php foreach ($bairros as $b): ?>
            <div class="col-md-3 mb-2">
                <a href="?bairro=<?php echo urlencode($b['bairro']); ?>" class="text-decoration-none">
                    <div class="card text-center bg-primary text-white">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($b['bairro']); ?></h5>
                            <h3><?php echo $b['total']; ?></h3>
                            <small>ocorrências</small>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($bairro_selecionado && !empty($ocorrencias)): ?>

    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Filtros para <?php echo htmlspecialchars($bairro_selecionado); ?></h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="bairro" value="<?php echo htmlspecialchars($bairro_selecionado); ?>">
                <div class="col-md-4">
                    <label>Data Início</label>
                    <input type="date" name="data_inicio" class="form-control" value="<?php echo $data_inicio; ?>">
                </div>
                <div class="col-md-4">
                    <label>Data Fim</label>
                    <input type="date" name="data_fim" class="form-control" value="<?php echo $data_fim; ?>">
                </div>
                <div class="col-md-4">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                </div>
            </form>
        </div>
    </div>
    

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h6>Total de Ocorrências</h6>
                    <h2><?php echo $estatisticas['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h6>Resolvidas</h6>
                    <h2><?php echo $estatisticas['resolvidos']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h6>Pendentes</h6>
                    <h2><?php echo $estatisticas['pendentes']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h6>Total de Votos</h6>
                    <h2><?php echo $estatisticas['total_votos']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Histórico de Ocorrências - <?php echo htmlspecialchars($bairro_selecionado); ?></h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Endereço</th>
                            <th>Status</th>
                            <th>Votos</th>
                            <th>Cidadão</th>
                            <th>Foto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ocorrencias as $ocorrencia): ?>
                            <tr>
                                <td><?php echo $ocorrencia['id']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($ocorrencia['data_registro'])); ?></td>
                                <td><?php echo htmlspecialchars($ocorrencia['tipo_nome']); ?></td>
                                <td><?php echo htmlspecialchars(substr($ocorrencia['endereco'], 0, 40)); ?>...</td>
                                <td>
                                    <span class="badge <?php echo $ocorrencia['status'] == 'pendente' ? 'bg-warning' : ($ocorrencia['status'] == 'agendado' ? 'bg-info' : 'bg-success'); ?>">
                                        <?php echo $ocorrencia['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo $ocorrencia['votos']; ?></td>
                                <td><?php echo htmlspecialchars($ocorrencia['cidadao_nome']); ?></td>
                                <td>
                                    <?php if ($ocorrencia['foto']): ?>
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#fotoModal<?php echo $ocorrencia['id']; ?>">
                                            <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" 
                                                 alt="Foto" 
                                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px; cursor: pointer;">
                                        </a>
                                        

                                        <div class="modal fade" id="fotoModal<?php echo $ocorrencia['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title">Foto da Ocorrência #<?php echo $ocorrencia['id']; ?></h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-center">
                                                        <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" 
                                                             alt="Foto" 
                                                             style="max-width: 100%; border-radius: 8px;">
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Sem foto</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php elseif ($bairro_selecionado && empty($ocorrencias)): ?>
    <div class="alert alert-info text-center">
        Nenhuma ocorrência encontrada para o bairro <strong><?php echo htmlspecialchars($bairro_selecionado); ?></strong> com os filtros selecionados.
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>