<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireCidadao();

$usuario_id = $_SESSION['usuario_id'];
$usuario_nome = $_SESSION['usuario_nome'];


$registros_por_pagina = 20;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $registros_por_pagina;


$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pontuacoes WHERE usuario_id = ?");
$stmt->execute([$usuario_id]);
$total_registros = $stmt->fetch()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);


$sql = "
    SELECT p.*, 
           CASE 
               WHEN p.ocorrencia_id IS NOT NULL THEN 
                   (SELECT t.nome FROM ocorrencias o 
                    JOIN tipos_ocorrencia t ON o.tipo_id = t.id 
                    WHERE o.id = p.ocorrencia_id)
               ELSE NULL 
           END as tipo_ocorrencia
    FROM pontuacoes p
    WHERE p.usuario_id = ?
    ORDER BY p.data_pontuacao DESC
    LIMIT $offset, $registros_por_pagina
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$usuario_id]);
$pontuacoes = $stmt->fetchAll();


$stmt = $pdo->prepare("
    SELECT 
        SUM(pontos) as total_pontos,
        COUNT(*) as total_transacoes,
        SUM(CASE WHEN pontos > 0 THEN pontos ELSE 0 END) as pontos_ganhos,
        SUM(CASE WHEN pontos < 0 THEN pontos ELSE 0 END) as pontos_gastos
    FROM pontuacoes 
    WHERE usuario_id = ?
");
$stmt->execute([$usuario_id]);
$resumo = $stmt->fetch();


if (!$resumo) {
    $resumo = [
        'total_pontos' => 0,
        'total_transacoes' => 0,
        'pontos_ganhos' => 0,
        'pontos_gastos' => 0
    ];
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-clock-history"></i> Meu Histórico de Pontuação</h2>
            <a href="dashboard_cidadao.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>


<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-trophy"></i> Pontuação Total</h5>
                <p class="card-text display-4"><?php echo number_format($resumo['total_pontos'] ?? 0); ?></p>
                <small>pts acumulados</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-plus-circle"></i> Pontos Ganhos</h5>
                <p class="card-text display-4"><?php echo number_format($resumo['pontos_ganhos'] ?? 0); ?></p>
                <small>pts em recompensas</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-activity"></i> Total de Transações</h5>
                <p class="card-text display-4"><?php echo number_format($resumo['total_transacoes'] ?? 0); ?></p>
                <small>registros</small>
            </div>
        </div>
    </div>
</div>


<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Histórico Completo</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pontuacoes)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Você ainda não possui nenhum registro de pontuação.
                <br><small>Registre ocorrências e vote para ganhar pontos!</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Pontos</th>
                            <th>Motivo</th>
                            <th>Ocorrência</th>
                        </thead>
                    </thead>
                    <tbody>
                        <?php foreach ($pontuacoes as $pontuacao): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($pontuacao['data_pontuacao'])); ?></td>
                                <td>
                                    <span class="badge <?php echo $pontuacao['pontos'] > 0 ? 'bg-success' : 'bg-danger'; ?> fs-6 p-2">
                                        <?php echo $pontuacao['pontos'] > 0 ? '+' : ''; ?><?php echo $pontuacao['pontos']; ?> pts
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($pontuacao['motivo']); ?></td>
                                <td>
                                    <?php if ($pontuacao['ocorrencia_id']): ?>
                                        <a href="dashboard_cidadao.php?ocorrencia=<?php echo $pontuacao['ocorrencia_id']; ?>" class="text-decoration-none">
                                            #<?php echo $pontuacao['ocorrencia_id']; ?>
                                            <?php if ($pontuacao['tipo_ocorrencia']): ?>
                                                (<?php echo htmlspecialchars($pontuacao['tipo_ocorrencia']); ?>)
                                            <?php endif; ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            

            <?php if ($total_paginas > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?>">Anterior</a>
                        </li>
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <li class="page-item <?php echo $i == $pagina ? 'active' : ''; ?>">
                                <a class="page-link" href="?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $pagina >= $total_paginas ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?>">Próxima</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
            

            <div class="alert alert-light mt-3">
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Como ganhar pontos:</strong>
                    <ul class="mb-0 mt-1">
                        <li>📝 Registrar ocorrência: pontos variam por tipo (mínimo 10 pts)</li>
                        <li>👍 Votar em ocorrência de outro cidadão: +5 pontos</li>
                        <li>🎉 Ocorrência resolvida (bônus para o autor): + pontos base</li>
                        <li>🎯 Ocorrência resolvida (bônus para quem votou): +5 pontos</li>
                    </ul>
                </small>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>