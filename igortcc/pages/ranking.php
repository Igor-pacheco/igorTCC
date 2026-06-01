<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireLogin();

$usuario_id = $_SESSION['usuario_id'];
$usuario_perfil = $_SESSION['perfil'];


$sql = "
    SELECT id, nome, email, cidade, pontuacao_total, data_cadastro
    FROM usuarios 
    WHERE perfil = 'cidadao' AND bloqueado = 0
    ORDER BY pontuacao_total DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$ranking = $stmt->fetchAll();


$posicao_usuario = null;
foreach ($ranking as $index => $c) {
    if ($c['id'] == $usuario_id) {
        $posicao_usuario = $index + 1;
        break;
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-trophy"></i> Ranking de Cidadãos</h2>
            <div>
                <?php if ($usuario_perfil == 'cidadao'): ?>
                    <a href="dashboard_cidadao.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                <?php else: ?>
                    <a href="dashboard_gestor.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<?php if ($usuario_perfil == 'cidadao' && $posicao_usuario): ?>
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle"></i> 
        Sua posição no ranking: <strong><?php echo $posicao_usuario; ?>º lugar</strong> 
        (entre <?php echo count($ranking); ?> cidadãos)
    </div>
<?php endif; ?>


<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-trophy"></i> Classificação Geral</h5>
    </div>
    <div class="card-body">
        <?php if (empty($ranking)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Nenhum cidadão encontrado.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th width="80">Posição</th>
                            <th>Nome</th>
                            <th>Cidade</th>
                            <th width="120">Pontuação</th>
                            <th width="120">Desde</th>
                        </thead>
                    </thead>
                    <tbody>
                        <?php 
                        $posicao = 1;
                        foreach ($ranking as $cidadao): 
                            $medalha = '';
                            $row_class = '';
                            
                            if ($posicao == 1) {
                                $medalha = '🥇 ';
                                $row_class = 'table-warning';
                            } elseif ($posicao == 2) {
                                $medalha = '🥈 ';
                                $row_class = 'table-secondary';
                            } elseif ($posicao == 3) {
                                $medalha = '🥉 ';
                                $row_class = 'table-warning';
                            }
                            
                            // Destacar linha do usuário logado
                            if ($usuario_perfil == 'cidadao' && $cidadao['id'] == $usuario_id) {
                                $row_class = 'table-primary';
                            }
                        ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td>
                                    <strong><?php echo $medalha . $posicao++; ?>º</strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($cidadao['nome']); ?>
                                    <?php if ($usuario_perfil == 'cidadao' && $cidadao['id'] == $usuario_id): ?>
                                        <span class="badge bg-primary ms-2">Você</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($cidadao['cidade'] ?? '-'); ?>
                                </td>
                                <td>
                                    <span class="badge bg-success fs-6 p-2">
                                        <i class="bi bi-star-fill"></i> <?php echo number_format($cidadao['pontuacao_total']); ?> pts
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('d/m/Y', strtotime($cidadao['data_cadastro'])); ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            

            <div class="mt-3 text-muted">
                <small>
                    <i class="bi bi-people"></i> Total de cidadãos: <?php echo count($ranking); ?>
                </small>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php if (count($ranking) >= 3): ?>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-award"></i> Destaques do Ranking</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="p-3 border rounded">
                            <h2>🥇</h2>
                            <h5><?php echo htmlspecialchars($ranking[0]['nome'] ?? '-'); ?></h5>
                            <p class="mb-0"><strong><?php echo number_format($ranking[0]['pontuacao_total'] ?? 0); ?> pts</strong></p>
                            <small><?php echo htmlspecialchars($ranking[0]['cidade'] ?? '-'); ?></small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 border rounded">
                            <h2>🥈</h2>
                            <h5><?php echo htmlspecialchars($ranking[1]['nome'] ?? '-'); ?></h5>
                            <p class="mb-0"><strong><?php echo number_format($ranking[1]['pontuacao_total'] ?? 0); ?> pts</strong></p>
                            <small><?php echo htmlspecialchars($ranking[1]['cidade'] ?? '-'); ?></small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 border rounded">
                            <h2>🥉</h2>
                            <h5><?php echo htmlspecialchars($ranking[2]['nome'] ?? '-'); ?></h5>
                            <p class="mb-0"><strong><?php echo number_format($ranking[2]['pontuacao_total'] ?? 0); ?> pts</strong></p>
                            <small><?php echo htmlspecialchars($ranking[2]['cidade'] ?? '-'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>