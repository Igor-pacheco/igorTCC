<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireGestor();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $usuario_id = $_POST['usuario_id'];
    $acao = $_POST['acao'];
    
    if ($acao === 'bloquear') {
        $stmt = $pdo->prepare("UPDATE usuarios SET bloqueado = 1 WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $_SESSION['mensagem_sucesso'] = "Usuário bloqueado com sucesso!";
    } elseif ($acao === 'desbloquear') {
        $stmt = $pdo->prepare("UPDATE usuarios SET bloqueado = 0 WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $_SESSION['mensagem_sucesso'] = "Usuário desbloqueado com sucesso!";
    }
    
    header('Location: gerenciar_usuarios.php');
    exit();
}


$stmt = $pdo->prepare("
    SELECT id, nome, email, cidade, perfil, pontuacao_total, ativo, bloqueado 
    FROM usuarios 
    WHERE id != ? 
    ORDER BY perfil DESC, nome ASC
");
$stmt->execute([$_SESSION['usuario_id']]);
$usuarios = $stmt->fetchAll();

$mensagem = $_SESSION['mensagem_sucesso'] ?? '';
unset($_SESSION['mensagem_sucesso']);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people"></i> Gerenciar Usuários</h2>
            <a href="dashboard_gestor.php" class="btn btn-outline-secondary">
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

<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Lista de Usuários</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Cidade</th>
                        <th>Perfil</th>
                        <th>Pontuação</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?php echo $usuario['id']; ?></td>
                            <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['cidade']); ?></td>
                            <td>
                                <span class="badge <?php echo $usuario['perfil'] == 'gestor' ? 'bg-danger' : 'bg-secondary'; ?>">
                                    <?php echo $usuario['perfil'] == 'gestor' ? 'Gestor' : 'Cidadão'; ?>
                                </span>
                            </td>
                            <td><?php echo number_format($usuario['pontuacao_total']); ?> pts</td>
                            <td>
                                <?php if ($usuario['bloqueado'] == 1): ?>
                                    <span class="badge bg-danger">Bloqueado</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Ativo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($usuario['bloqueado'] == 1): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                        <input type="hidden" name="acao" value="desbloquear">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-unlock"></i> Desbloquear
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                        <input type="hidden" name="acao" value="bloquear">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja bloquear este usuário?')">
                                            <i class="bi bi-lock"></i> Bloquear
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>