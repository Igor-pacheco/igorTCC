<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireCidadao();

$usuario_id = $_SESSION['usuario_id'];
$cidade = $_SESSION['usuario_cidade'];


$stmt = $pdo->prepare("
    SELECT o.*, t.nome as tipo_nome, t.pontos_base
    FROM ocorrencias o
    JOIN tipos_ocorrencia t ON o.tipo_id = t.id
    WHERE o.usuario_id = ?
    ORDER BY o.data_registro DESC
");
$stmt->execute([$usuario_id]);
$minhas_ocorrencias = $stmt->fetchAll();


$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_ocorrencias,
        SUM(CASE WHEN status = 'resolvido' THEN 1 ELSE 0 END) as resolvidas,
        SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
        SUM(CASE WHEN status = 'agendado' THEN 1 ELSE 0 END) as agendadas,
        SUM(CASE WHEN status = 'rejeitado' THEN 1 ELSE 0 END) as rejeitadas
    FROM ocorrencias 
    WHERE usuario_id = ?
");
$stmt->execute([$usuario_id]);
$estatisticas = $stmt->fetch();


$stmt = $pdo->prepare("
    SELECT id, nome, pontuacao_total 
    FROM usuarios 
    WHERE perfil = 'cidadao' AND cidade = ?
    ORDER BY pontuacao_total DESC 
    LIMIT 10
");
$stmt->execute([$cidade]);
$ranking_local = $stmt->fetchAll();


$stmt = $pdo->prepare("
    SELECT COUNT(*) + 1 as posicao
    FROM usuarios 
    WHERE perfil = 'cidadao' AND cidade = ? AND pontuacao_total > (
        SELECT pontuacao_total FROM usuarios WHERE id = ?
    )
");
$stmt->execute([$cidade, $usuario_id]);
$posicao = $stmt->fetch()['posicao'] ?? 1;

include '../includes/header.php'

;



$stmt = $pdo->prepare("SELECT bloqueado FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$bloqueado = $stmt->fetchColumn();

if ($bloqueado) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> 
            <strong>Atenção!</strong> Sua conta está bloqueada. Você não pode registrar novas ocorrências nem votar, mas ainda pode visualizar suas ocorrências passadas.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}

?>


<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-circle"></i> Olá, <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? ''); ?>!</h2>
            <div>
                <a href="registrar_ocorrencia.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Nova Ocorrência
                </a>
                <a href="historico_pontuacao.php" class="btn btn-info">
                    <i class="bi bi-clock-history"></i> Meus Pontos
                </a>
            </div>
        </div>
    </div>
</div>


<div class="row mb-4">
    <div class="col-md-2">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-trophy"></i> Sua Pontuação</h5>
                <p class="card-text display-4"><?php echo number_format($_SESSION['usuario_pontuacao'] ?? 0); ?></p>
                <small>pts acumulados</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bar-chart"></i> Posição</h5>
                <p class="card-text display-4"><?php echo $posicao; ?>º</p>
                <small>em <?php echo htmlspecialchars($cidade ?? ''); ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-check-circle"></i> Resolvidas</h5>
                <p class="card-text display-4"><?php echo $estatisticas['resolvidas'] ?? 0; ?></p>
                <small>ocorrências</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history"></i> Pendentes</h5>
                <p class="card-text display-4"><?php echo $estatisticas['pendentes'] ?? 0; ?></p>
                <small>aguardando</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-x-circle"></i> Rejeitadas</h5>
                <p class="card-text display-4"><?php echo $estatisticas['rejeitadas'] ?? 0; ?></p>
                <small>ocorrências</small>
            </div>
        </div>
    </div>
</div>


<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> Minhas Ocorrências</h5>
            </div>
            <div class="card-body">
                <?php if (empty($minhas_ocorrencias)): ?>
                    <div class="alert alert-info text-center">
                        Você ainda não registrou nenhuma ocorrência.
                        <br><a href="registrar_ocorrencia.php" class="btn btn-sm btn-primary mt-2">Registrar primeira ocorrência</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tipo</th>
                                    <th>Bairro</th>
                                    <th>Endereço</th>
                                    <th>Descrição</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                    <th>Votos</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($minhas_ocorrencias as $ocorrencia): ?>
                                    <tr>
                                        <td><?php echo $ocorrencia['id']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($ocorrencia['tipo_nome'] ?? ''); ?></span></td>
                                        <td><span class="badge bg-info"><?php echo htmlspecialchars($ocorrencia['bairro'] ?? 'Não informado'); ?></span></td>
                                        <td><?php echo htmlspecialchars(substr($ocorrencia['endereco'] ?? '', 0, 30)); ?>...</td>
                                        <td><?php echo htmlspecialchars(substr($ocorrencia['descricao'] ?? '', 0, 35)); ?>...</td>
                                        <td>
                                            <?php
                                            $status_class = match($ocorrencia['status'] ?? '') {
                                                'pendente' => 'bg-warning text-dark',
                                                'agendado' => 'bg-info',
                                                'resolvido' => 'bg-success',
                                                'rejeitado' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            $status_text = match($ocorrencia['status'] ?? '') {
                                                'pendente' => '⏳ Pendente',
                                                'agendado' => '📅 Agendado',
                                                'resolvido' => '✅ Resolvido',
                                                'rejeitado' => '❌ Rejeitado',
                                                default => $ocorrencia['status'] ?? ''
                                            };
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($ocorrencia['data_registro'] ?? 'now')); ?></td>
                                        <td><?php echo $ocorrencia['votos'] ?? 0; ?></td>
                                        <td>
                                         
                                            <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#modalDetalhes<?php echo $ocorrencia['id']; ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                  
                                    <div class="modal fade" id="modalDetalhes<?php echo $ocorrencia['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Detalhes da Ocorrência #<?php echo $ocorrencia['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p><strong>Tipo:</strong> <?php echo htmlspecialchars($ocorrencia['tipo_nome'] ?? ''); ?></p>
                                                    <p><strong>Bairro:</strong> <?php echo htmlspecialchars($ocorrencia['bairro'] ?? 'Não informado'); ?></p>
                                                    <p><strong>Endereço:</strong> <?php echo htmlspecialchars($ocorrencia['endereco'] ?? ''); ?></p>
                                                    <p><strong>Descrição:</strong> <?php echo nl2br(htmlspecialchars($ocorrencia['descricao'] ?? '')); ?></p>
                                                    <p><strong>Status:</strong> <?php echo $status_text; ?></p>
                                                    <p><strong>Votos recebidos:</strong> <?php echo $ocorrencia['votos'] ?? 0; ?></p>
                                                    <p><strong>Data do registro:</strong> <?php echo date('d/m/Y H:i', strtotime($ocorrencia['data_registro'] ?? 'now')); ?></p>
                                                    
                                                    <?php if (!empty($ocorrencia['foto'])): ?>
                                                        <p><strong>Foto:</strong><br>
                                                        <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" style="max-width: 100%; border-radius: 8px;"></p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($ocorrencia['data_agendada'])): ?>
                                                        <p class="text-info"><strong><i class="bi bi-calendar-event"></i> Data agendada:</strong> <?php echo date('d/m/Y H:i', strtotime($ocorrencia['data_agendada'])); ?></p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($ocorrencia['resposta_gestor'])): ?>
                                                        <div class="alert alert-info mt-2">
                                                            <strong><i class="bi bi-chat-dots"></i> Resposta do gestor:</strong><br>
                                                            <?php echo nl2br(htmlspecialchars($ocorrencia['resposta_gestor'])); ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-secondary mt-2">
                                                            <strong><i class="bi bi-chat-dots"></i> Resposta do gestor:</strong><br>
                                                            <span class="text-muted">Aguardando resposta do gestor...</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <div class="col-md-4">

        <div class="card shadow mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-trophy"></i> Ranking - <?php echo htmlspecialchars($cidade ?? ''); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($ranking_local)): ?>
                    <p class="text-muted">Nenhum cidadão cadastrado nesta cidade ainda.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php 
                        $rank_pos = 1;
                        foreach ($ranking_local as $r): 
                            $medalha = '';
                            if ($rank_pos == 1) $medalha = '🥇';
                            elseif ($rank_pos == 2) $medalha = '🥈';
                            elseif ($rank_pos == 3) $medalha = '🥉';
                            else $medalha = $rank_pos . 'º';
                        ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo $medalha; ?></strong>
                                    <span class="ms-2"><?php echo htmlspecialchars($r['nome'] ?? ''); ?></span>
                                    <?php if (($r['id'] ?? 0) == $usuario_id): ?>
                                        <span class="badge bg-primary ms-2">Você</span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge bg-success rounded-pill"><?php echo number_format($r['pontuacao_total'] ?? 0); ?> pts</span>
                            </div>
                        <?php 
                            $rank_pos++;
                        endforeach; 
                        ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="ranking.php" class="btn btn-sm btn-outline-warning">Ver ranking completo →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <div class="card shadow">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-megaphone"></i> Avisos de Manutenção</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php 
                $stmt_avisos = $pdo->prepare("
                    SELECT a.*, u.nome as gestor_nome 
                    FROM avisos_manutencao a
                    JOIN usuarios u ON a.gestor_id = u.id
                    WHERE u.cidade = ?
                    ORDER BY a.data_publicacao DESC
                    LIMIT 5
                ");
                $stmt_avisos->execute([$cidade]);
                $avisos = $stmt_avisos->fetchAll();
                ?>
                
                <?php if (empty($avisos)): ?>
                    <p class="text-muted text-center">Nenhum aviso de manutenção para sua cidade no momento.</p>
                <?php else: ?>
                    <?php foreach ($avisos as $aviso): ?>
                        <div class="alert alert-light border-left-danger mb-2" style="border-left: 4px solid #dc3545;">
                            <strong><i class="bi bi-calendar"></i> <?php echo htmlspecialchars($aviso['titulo'] ?? ''); ?></strong>
                            <p class="small mb-1 mt-1"><?php echo htmlspecialchars(substr($aviso['descricao'] ?? '', 0, 80)); ?>...</p>
                            <small class="text-muted">
                                <i class="bi bi-calendar-date"></i> Início: <?php echo date('d/m/Y', strtotime($aviso['data_inicio'] ?? 'now')); ?>
                                <?php if (!empty($aviso['bairro_afetado'])): ?>
                                    <br><i class="bi bi-geo-alt"></i> Bairro: <?php echo htmlspecialchars($aviso['bairro_afetado']); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                    <div class="text-center mt-2">
                        <a href="avisos.php" class="btn btn-sm btn-outline-danger">Ver todos os avisos →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>