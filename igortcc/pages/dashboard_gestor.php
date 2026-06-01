<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireGestor();

$gestor_id = $_SESSION['usuario_id'];
$cidade = $_SESSION['usuario_cidade'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_usuario'])) {
    $ocorrencia_id = $_POST['ocorrencia_id'];
    $acao = $_POST['acao_usuario'];

  
    $stmt = $pdo->prepare("SELECT usuario_id FROM ocorrencias WHERE id = ?");
    $stmt->execute([$ocorrencia_id]);
    $cidadao_id = $stmt->fetchColumn();

    if ($cidadao_id) {
        if ($acao === 'bloquear') {
            $stmt = $pdo->prepare("UPDATE usuarios SET bloqueado = 1 WHERE id = ?");
            $stmt->execute([$cidadao_id]);
            $_SESSION['mensagem_sucesso'] = "Usuário bloqueado com sucesso!";
        } elseif ($acao === 'desbloquear') {
            $stmt = $pdo->prepare("UPDATE usuarios SET bloqueado = 0 WHERE id = ?");
            $stmt->execute([$cidadao_id]);
            $_SESSION['mensagem_sucesso'] = "Usuário desbloqueado com sucesso!";
        }
    }

    header('Location: dashboard_gestor.php');
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_aviso'])) {
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $data_inicio = $_POST['data_inicio'] ?? '';
    $data_termino = $_POST['data_termino'] ?? '';  // Agora é obrigatório
    $bairro_afetado = trim($_POST['bairro_afetado'] ?? '');
    
   
    if (empty($titulo) || empty($descricao) || empty($data_inicio) || empty($data_termino)) {
        $_SESSION['mensagem_erro'] = 'Preencha todos os campos obrigatórios.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO avisos_manutencao (titulo, descricao, data_inicio, data_termino, bairro_afetado, gestor_id) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$titulo, $descricao, $data_inicio, $data_termino, $bairro_afetado, $gestor_id]);
        $_SESSION['mensagem_sucesso'] = 'Aviso de manutenção publicado com sucesso!';
    }
    header('Location: dashboard_gestor.php');
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_status'])) {
    $ocorrencia_id = $_POST['ocorrencia_id'];
    $novo_status = $_POST['status'];
    $observacao = trim($_POST['observacao'] ?? '');
    $resposta = trim($_POST['resposta_gestor'] ?? '');
    $data_agendada = null;

    if ($novo_status == 'agendado' && !empty($_POST['data_agendada'])) {
        $data_agendada = $_POST['data_agendada'];
    }


    $stmt = $pdo->prepare("
        SELECT o.*, u.id as cidadao_id, u.nome as cidadao_nome, t.pontos_base
        FROM ocorrencias o
        JOIN usuarios u ON o.usuario_id = u.id
        JOIN tipos_ocorrencia t ON o.tipo_id = t.id
        WHERE o.id = ?
    ");
    $stmt->execute([$ocorrencia_id]);
    $ocorrencia = $stmt->fetch();

    if ($ocorrencia) {
        $status_anterior = $ocorrencia['status'];

    
        $stmt = $pdo->prepare("
            UPDATE ocorrencias 
            SET status = ?, 
                observacao_gestor = ?,
                resposta_gestor = ?,
                data_agendada = ?,
                gestor_responsavel = ?, 
                data_atualizacao = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$novo_status, $observacao, $resposta, $data_agendada, $gestor_id, $ocorrencia_id]);


        $stmt = $pdo->prepare("
            INSERT INTO historico_status (ocorrencia_id, status_anterior, status_novo, gestor_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$ocorrencia_id, $status_anterior, $novo_status, $gestor_id]);


        if ($novo_status == 'resolvido' && $status_anterior != 'resolvido') {
            $bonus = $ocorrencia['pontos_base'];
            adicionarPontos($pdo, $ocorrencia['cidadao_id'], $bonus, "Bônus: ocorrência #$ocorrencia_id resolvida", $ocorrencia_id);


            $stmt = $pdo->prepare("SELECT DISTINCT usuario_id FROM votos_ocorrencias WHERE ocorrencia_id = ?");
            $stmt->execute([$ocorrencia_id]);
            $votantes = $stmt->fetchAll();

            foreach ($votantes as $votante) {
                $stmt = $pdo->prepare("SELECT * FROM pontuacoes WHERE usuario_id = ? AND ocorrencia_id = ? AND motivo LIKE '%voto validado%'");
                $stmt->execute([$votante['usuario_id'], $ocorrencia_id]);

                if ($stmt->rowCount() == 0) {
                    adicionarPontos($pdo, $votante['usuario_id'], 5, "Bônus: voto validado na ocorrência #$ocorrencia_id", $ocorrencia_id);
                }
            }

            $_SESSION['mensagem_sucesso'] = "Ocorrência #$ocorrencia_id resolvida! Cidadão recebeu $bonus pontos. Votantes receberam +5 pontos.";
        }

        elseif ($novo_status == 'rejeitado') {
            $_SESSION['mensagem_aviso'] = "Ocorrência #$ocorrencia_id foi rejeitada. Motivo: " . ($resposta ?: 'Não informado');
        } else {
            $_SESSION['mensagem_sucesso'] = "Status da ocorrência #$ocorrencia_id atualizado para: " . strtoupper($novo_status);
        }
    }

    header('Location: dashboard_gestor.php');
    exit();
}


$status_filtro = $_GET['status'] ?? 'todos';
$bairro_filtro = $_GET['bairro'] ?? '';
$busca = $_GET['busca'] ?? '';

$sql = "
    SELECT o.*, t.nome as tipo_nome, t.pontos_base, u.id as cidadao_id, u.nome as cidadao_nome, u.cidade as cidadao_cidade
    FROM ocorrencias o
    JOIN usuarios u ON o.usuario_id = u.id
    JOIN tipos_ocorrencia t ON o.tipo_id = t.id
    WHERE u.cidade = ?
";
$params = [$cidade];

if ($status_filtro != 'todos') {
    $sql .= " AND o.status = ?";
    $params[] = $status_filtro;
}

if (!empty($bairro_filtro)) {
    $sql .= " AND o.bairro = ?";
    $params[] = $bairro_filtro;
}

if (!empty($busca)) {
    $sql .= " AND (o.descricao LIKE ? OR o.endereco LIKE ? OR u.nome LIKE ?)";
    $params[] = "%$busca%";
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


$stmt = $pdo->prepare("
    SELECT * FROM avisos_manutencao 
    WHERE gestor_id = ? 
    ORDER BY data_publicacao DESC
");
$stmt->execute([$gestor_id]);
$avisos = $stmt->fetchAll();


$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
        SUM(CASE WHEN status = 'agendado' THEN 1 ELSE 0 END) as agendados,
        SUM(CASE WHEN status = 'resolvido' THEN 1 ELSE 0 END) as resolvidos,
        SUM(CASE WHEN status = 'rejeitado' THEN 1 ELSE 0 END) as rejeitados
    FROM ocorrencias o
    JOIN usuarios u ON o.usuario_id = u.id
    WHERE u.cidade = ?
");
$stmt->execute([$cidade]);
$stats = $stmt->fetch();

$mensagem = $_SESSION['mensagem_sucesso'] ?? '';
$aviso = $_SESSION['mensagem_aviso'] ?? '';
$erro = $_SESSION['mensagem_erro'] ?? '';
unset($_SESSION['mensagem_sucesso'], $_SESSION['mensagem_aviso'], $_SESSION['mensagem_erro']);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-building"></i> Painel do Gestor - <?php echo htmlspecialchars($cidade); ?></h2>
            <a href="relatorio_bairro.php" class="btn btn-info">
                <i class="bi bi-bar-chart"></i> Relatório por Bairro
            </a>
        </div>
    </div>
</div>


<div class="row mb-4">
    <div class="col-md-2">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">Total</h5>
                <p class="card-text display-4"><?php echo $stats['total']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title">Pendentes</h5>
                <p class="card-text display-4"><?php echo $stats['pendentes']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">Agendados</h5>
                <p class="card-text display-4"><?php echo $stats['agendados']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">Resolvidos</h5>
                <p class="card-text display-4"><?php echo $stats['resolvidos']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5 class="card-title">Rejeitados</h5>
                <p class="card-text display-4"><?php echo $stats['rejeitados']; ?></p>
            </div>
        </div>
    </div>
</div>


<?php if ($mensagem): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?php echo $mensagem; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($aviso): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert"><?php echo $aviso; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($erro): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?php echo $erro; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">

    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-megaphone"></i> Publicar Aviso de Manutenção</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Título *</label>
                        <input type="text" name="titulo" class="form-control" placeholder="Ex: Interrupção no abastecimento" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descrição *</label>
                        <textarea name="descricao" class="form-control" rows="3" placeholder="Detalhes sobre la manutenção..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Data de Início *</label>
                        <input type="date" name="data_inicio" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Data de Término *</label>
                        <input type="date" name="data_termino" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bairro Afetado</label>
                        <input type="text" name="bairro_afetado" class="form-control" placeholder="Ex: Centro (deixe em branco para toda a cidade)">
                    </div>
                    <button type="submit" name="registrar_aviso" class="btn btn-danger w-100">
                        <i class="bi bi-megaphone"></i> Publicar Aviso
                    </button>
                </form>
            </div>
        </div>


        <div class="card shadow">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> Meus Avisos Publicados</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (empty($avisos)): ?>
                    <p class="text-muted text-center">Nenhum aviso publicado ainda.</p>
                <?php else: ?>
                    <?php foreach ($avisos as $aviso_item): ?>
                        <div class="alert alert-light border mb-2" style="border-left: 4px solid #dc3545;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong><?php echo htmlspecialchars($aviso_item['titulo']); ?></strong>
                                    <p class="small mb-1"><?php echo htmlspecialchars(substr($aviso_item['descricao'], 0, 60)); ?>...</p>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar"></i> <?php echo date('d/m/Y', strtotime($aviso_item['data_inicio'])); ?>
                                        <?php if ($aviso_item['bairro_afetado']): ?>
                                            <br><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($aviso_item['bairro_afetado']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <div class="ms-2">
                                    <button type="button" class="btn btn-sm btn-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalExcluirAviso<?php echo $aviso_item['id']; ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

 
                        <div class="modal fade" id="modalExcluirAviso<?php echo $aviso_item['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">Confirmar exclusão</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Tem certeza que deseja excluir o aviso:</p>
                                        <p class="fw-bold">"<?php echo htmlspecialchars($aviso_item['titulo']); ?>"</p>
                                        <p class="text-danger">Esta ação não pode ser desfeita.</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                        <a href="excluir_aviso.php?id=<?php echo $aviso_item['id']; ?>" class="btn btn-danger">Excluir</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Ocorrências do Município</h5>
            </div>
            <div class="card-body">

                <div class="card shadow mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="todos" <?php echo $status_filtro == 'todos' ? 'selected' : ''; ?>>Todos</option>
                                    <option value="pendente" <?php echo $status_filtro == 'pendente' ? 'selected' : ''; ?>>Pendentes</option>
                                    <option value="agendado" <?php echo $status_filtro == 'agendado' ? 'selected' : ''; ?>>Agendados</option>
                                    <option value="resolvido" <?php echo $status_filtro == 'resolvido' ? 'selected' : ''; ?>>Resolvidos</option>
                                    <option value="rejeitado" <?php echo $status_filtro == 'rejeitado' ? 'selected' : ''; ?>>Rejeitados</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Bairro</label>
                                <select name="bairro" class="form-select">
                                    <option value="">Todos os bairros</option>
                                    <?php foreach ($bairros as $b): ?>
                                        <option value="<?php echo $b['bairro']; ?>" <?php echo $bairro_filtro == $b['bairro'] ? 'selected' : ''; ?>>
                                            <?php echo $b['bairro']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Buscar</label>
                                <input type="text" name="busca" class="form-control" placeholder="Descrição, endereço ou cidadão..." value="<?php echo htmlspecialchars($busca); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cidadão</th>
                                <th>Tipo</th>
                                <th>Bairro</th>
                                <th>Endereço</th>
                                <th>Foto</th>
                                <th>Status</th>
                                <th>Votos</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ocorrencias as $ocorrencia): ?>
                                <tr>
                                    <td><?php echo $ocorrencia['id']; ?></td>
                                    <td><?php echo htmlspecialchars($ocorrencia['cidadao_nome']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($ocorrencia['tipo_nome']); ?></span></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($ocorrencia['bairro'] ?? 'Não informado'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($ocorrencia['endereco'], 0, 30)); ?>...</td>
                                    <td>
                                        <?php if ($ocorrencia['foto']): ?>
                                            <a href="#" data-bs-toggle="modal" data-bs-target="#fotoModal<?php echo $ocorrencia['id']; ?>">
                                                <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>"
                                                    style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px; cursor: pointer;">
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Sem foto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php
                                                            if ($ocorrencia['status'] == 'pendente') echo 'bg-warning text-dark';
                                                            elseif ($ocorrencia['status'] == 'agendado') echo 'bg-info';
                                                            elseif ($ocorrencia['status'] == 'resolvido') echo 'bg-success';
                                                            elseif ($ocorrencia['status'] == 'rejeitado') echo 'bg-danger';
                                                            else echo 'bg-secondary';
                                                            ?>">
                                            <?php
                                            if ($ocorrencia['status'] == 'pendente') echo '⏳ Pendente';
                                            elseif ($ocorrencia['status'] == 'agendado') echo '📅 Agendado';
                                            elseif ($ocorrencia['status'] == 'resolvido') echo '✅ Resolvido';
                                            elseif ($ocorrencia['status'] == 'rejeitado') echo '❌ Rejeitado';
                                            else echo $ocorrencia['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-dark">
                                            <i class="bi bi-hand-thumbs-up"></i> <?php echo $ocorrencia['votos']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($ocorrencia['data_registro'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalStatus<?php echo $ocorrencia['id']; ?>">
                                            Atualizar
                                        </button>
                                    </td>
                                </tr>


                                <div class="modal fade" id="fotoModal<?php echo $ocorrencia['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Foto da Ocorrência #<?php echo $ocorrencia['id']; ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" style="max-width: 100%; border-radius: 8px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                <div class="modal fade" id="modalStatus<?php echo $ocorrencia['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Atualizar Ocorrência #<?php echo $ocorrencia['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="ocorrencia_id" value="<?php echo $ocorrencia['id']; ?>">

                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label>Cidadão</label>
                                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ocorrencia['cidadao_nome']); ?>" disabled>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label>Tipo</label>
                                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ocorrencia['tipo_nome']); ?>" disabled>
                                                            </div>
                                                        </div>
                                                    </div>


                                                    <div class="mb-3">
                                                        <label>Status do Cidadão</label><br>
                                                        <?php

                                                        $stmt_verifica = $pdo->prepare("SELECT bloqueado FROM usuarios WHERE id = ?");
                                                        $stmt_verifica->execute([$ocorrencia['cidadao_id']]);
                                                        $cidadao_bloqueado = $stmt_verifica->fetchColumn();
                                                        ?>
                                                        <?php if ($cidadao_bloqueado): ?>
                                                            <span class="badge bg-danger">Usuário BLOQUEADO</span>
                                                            <button type="submit" name="acao_usuario" value="desbloquear" class="btn btn-sm btn-success ms-2">
                                                                <i class="bi bi-unlock"></i> Desbloquear Usuário
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Usuário ATIVO</span>
                                                            <button type="submit" name="acao_usuario" value="bloquear" class="btn btn-sm btn-danger ms-2" onclick="return confirm('Tem certeza que deseja BLOQUEAR este usuário? Ele não poderá mais registrar ocorrências nem votar.')">
                                                                <i class="bi bi-lock"></i> Bloquear Usuário
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label>Bairro</label>
                                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ocorrencia['bairro'] ?? 'Não informado'); ?>" disabled>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label>Endereço</label>
                                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ocorrencia['endereco']); ?>" disabled>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label>Descrição</label>
                                                        <textarea class="form-control" rows="2" disabled><?php echo htmlspecialchars($ocorrencia['descricao']); ?></textarea>
                                                    </div>

                                                    <?php if ($ocorrencia['foto']): ?>
                                                        <div class="mb-3">
                                                            <label>Foto</label><br>
                                                            <img src="../assets/uploads/<?php echo $ocorrencia['foto']; ?>" style="max-width: 150px; border-radius: 8px;">
                                                        </div>
                                                    <?php endif; ?>

                                                    <div class="mb-3">
                                                        <label>Votos Recebidos</label>
                                                        <input type="text" class="form-control" value="<?php echo $ocorrencia['votos']; ?>" disabled>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label>Novo Status</label>
                                                        <select name="status" class="form-select" id="status_<?php echo $ocorrencia['id']; ?>" required>
                                                            <option value="pendente" <?php echo $ocorrencia['status'] == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                                            <option value="agendado" <?php echo $ocorrencia['status'] == 'agendado' ? 'selected' : ''; ?>>Agendado</option>
                                                            <option value="resolvido" <?php echo $ocorrencia['status'] == 'resolvido' ? 'selected' : ''; ?>>Resolvido</option>
                                                            <option value="rejeitado" <?php echo $ocorrencia['status'] == 'rejeitado' ? 'selected' : ''; ?>>Rejeitado</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3" id="div_data_<?php echo $ocorrencia['id']; ?>" style="display: none;">
                                                        <label>Data/Horário Agendado</label>
                                                        <input type="datetime-local" name="data_agendada" class="form-control"
                                                            value="<?php echo $ocorrencia['data_agendada'] ? date('Y-m-d\TH:i', strtotime($ocorrencia['data_agendada'])) : ''; ?>">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label>Resposta para o Cidadão</label>
                                                        <textarea name="resposta_gestor" class="form-control" rows="2"
                                                            placeholder="Informe ao cidadão o que está sendo feito..."><?php echo htmlspecialchars($ocorrencia['resposta_gestor'] ?? ''); ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" name="atualizar_status" class="btn btn-primary">Salvar Alterações</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <script>
                                    document.getElementById('status_<?php echo $ocorrencia['id']; ?>').addEventListener('change', function() {
                                        var divData = document.getElementById('div_data_<?php echo $ocorrencia['id']; ?>');
                                        divData.style.display = this.value === 'agendado' ? 'block' : 'none';
                                    });
                                    if (document.getElementById('status_<?php echo $ocorrencia['id']; ?>').value === 'agendado') {
                                        document.getElementById('div_data_<?php echo $ocorrencia['id']; ?>').style.display = 'block';
                                    }
                                </script>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>