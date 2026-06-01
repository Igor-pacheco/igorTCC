<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$usuario_id = $_SESSION['usuario_id'];
$usuario_cidade = $_SESSION['usuario_cidade'];
$usuario_perfil = $_SESSION['perfil'];


$stmt = $pdo->prepare("
    SELECT a.*, u.nome as gestor_nome, u.cidade as gestor_cidade
    FROM avisos_manutencao a
    JOIN usuarios u ON a.gestor_id = u.id
    WHERE u.cidade = ?
    ORDER BY a.data_publicacao DESC
");
$stmt->execute([$usuario_cidade]);
$avisos = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-megaphone"></i> Avisos de Manutenção</h2>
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


<div class="alert alert-info mb-4">
    <i class="bi bi-geo-alt"></i> Exibindo avisos para a cidade: <strong><?php echo htmlspecialchars($usuario_cidade); ?></strong>
</div>


<div class="row">
    <div class="col-md-12">
        <?php if (empty($avisos)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Nenhum aviso de manutenção encontrado para sua cidade.
                <br><small>Os gestores ainda não publicaram avisos para <?php echo htmlspecialchars($usuario_cidade); ?>.</small>
            </div>
        <?php else: ?>
            <?php foreach ($avisos as $aviso): ?>
                <div class="card shadow mb-3">
                    <div class="card-header bg-danger text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-megaphone"></i> <?php echo htmlspecialchars($aviso['titulo']); ?></h5>
                            <small><i class="bi bi-calendar"></i> Publicado em: <?php echo date('d/m/Y H:i', strtotime($aviso['data_publicacao'])); ?></small>
                        </div>
                    </div>
                    <div class="card-body">
                        <p><strong><i class="bi bi-file-text"></i> Descrição:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($aviso['descricao'])); ?></p>
                        
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <strong><i class="bi bi-calendar-date"></i> Data de Início:</strong><br>
                                <?php echo date('d/m/Y', strtotime($aviso['data_inicio'])); ?>
                            </div>
                            <?php if ($aviso['data_termino']): ?>
                                <div class="col-md-4">
                                    <strong><i class="bi bi-calendar-check"></i> Data de Término:</strong><br>
                                    <?php echo date('d/m/Y', strtotime($aviso['data_termino'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($aviso['bairro_afetado']): ?>
                                <div class="col-md-4">
                                    <strong><i class="bi bi-geo-alt"></i> Bairro(s) Afetado(s):</strong><br>
                                    <?php echo htmlspecialchars($aviso['bairro_afetado']); ?>
                                </div>
                            <?php else: ?>
                                <div class="col-md-4">
                                    <strong><i class="bi bi-building"></i> Abrangência:</strong><br>
                                    <span class="badge bg-warning text-dark">Toda a cidade</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <hr>
                        <small class="text-muted">
                            <i class="bi bi-person-circle"></i> Publicado por: <?php echo htmlspecialchars($aviso['gestor_nome']); ?>
                        </small>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>