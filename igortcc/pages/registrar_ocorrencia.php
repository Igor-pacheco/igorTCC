<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


requireCidadao();

$usuario_id = $_SESSION['usuario_id'];
$cidade = $_SESSION['usuario_cidade'];


$stmt = $pdo->prepare("SELECT bloqueado FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$bloqueado = $stmt->fetchColumn();

if ($bloqueado) {
    $_SESSION['mensagem_erro'] = "Você está bloqueado e não pode registrar novas ocorrências.";
    header('Location: dashboard_cidadao.php');
    exit();
}


$stmt = $pdo->query("SELECT * FROM tipos_ocorrencia ORDER BY nome");
$tipos = $stmt->fetchAll();


$bairros = [
    'Centro',
    'Balneário',
    'Parque das Palmeiras',
    'Frade',
    'Vila Nova',
    'Santa Rita',
    'Ponta Leste',
    'Morro do Carmo',
    'Japuiba',
    'Jacuecanga',
    'Frade',
    'Bracuí',
    'Pq Mambucaba',
    'Outro'
];

$erro = '';
$sucesso = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_id = $_POST['tipo_id'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    

    if (empty($tipo_id) || empty($descricao) || empty($endereco) || empty($bairro)) {
        $erro = 'Por favor, preencha todos os campos obrigatórios.';
    } else {

        $foto_nome = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $foto_tmp = $_FILES['foto']['tmp_name'];
            $foto_original = $_FILES['foto']['name'];
            $extensao = strtolower(pathinfo($foto_original, PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($extensao, $extensoes_permitidas)) {
                $foto_nome = uniqid() . '.' . $extensao;
                $foto_destino = '../assets/uploads/' . $foto_nome;
                
                if (!is_dir('../assets/uploads')) {
                    mkdir('../assets/uploads', 0777, true);
                }
                
                move_uploaded_file($foto_tmp, $foto_destino);
            } else {
                $erro = 'Formato de imagem não permitido. Use JPG, PNG, GIF ou WEBP.';
            }
        }
        
        if (empty($erro)) {
            try {
  
                $stmt = $pdo->prepare("
                    INSERT INTO ocorrencias (usuario_id, tipo_id, descricao, foto, endereco, bairro, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'pendente')
                ");
                $stmt->execute([$usuario_id, $tipo_id, $descricao, $foto_nome, $endereco, $bairro]);
                
                $ocorrencia_id = $pdo->lastInsertId();
                
  
                $stmt = $pdo->prepare("SELECT pontos_base FROM tipos_ocorrencia WHERE id = ?");
                $stmt->execute([$tipo_id]);
                $tipo = $stmt->fetch();
                $pontos_base = $tipo['pontos_base'];
                
  
                adicionarPontos($pdo, $usuario_id, $pontos_base, "Registro de ocorrência #$ocorrencia_id", $ocorrencia_id);
                

                $_SESSION['usuario_pontuacao'] = getPontuacaoUsuario($usuario_id, $pdo);
                
                $sucesso = "Ocorrência registrada com sucesso! Você ganhou $pontos_base pontos.";
                

                $_POST = [];
                
            } catch (PDOException $e) {
                $erro = 'Erro ao registrar ocorrência. Tente novamente.';
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-plus-circle"></i> Registrar Nova Ocorrência</h4>
            </div>
            <div class="card-body">
                
                <?php if ($erro): ?>
                    <div class="alert alert-danger"><?php echo $erro; ?></div>
                <?php endif; ?>
                
                <?php if ($sucesso): ?>
                    <div class="alert alert-success"><?php echo $sucesso; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tipo_id" class="form-label">Tipo de Ocorrência *</label>
                                <select class="form-select" id="tipo_id" name="tipo_id" required>
                                    <option value="">Selecione</option>
                                    <?php foreach ($tipos as $tipo): ?>
                                        <option value="<?php echo $tipo['id']; ?>"><?php echo htmlspecialchars($tipo['nome']); ?> (+<?php echo $tipo['pontos_base']; ?> pts)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bairro" class="form-label">Bairro *</label>
                                <select class="form-select" id="bairro" name="bairro" required>
                                    <option value="">Selecione o bairro</option>
                                    <?php foreach ($bairros as $b): ?>
                                        <option value="<?php echo $b; ?>"><?php echo $b; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="endereco" class="form-label">Endereço *</label>
                        <input type="text" class="form-control" id="endereco" name="endereco" 
                               value="<?php echo htmlspecialchars($_POST['endereco'] ?? ''); ?>"
                               placeholder="Ex: Rua das Flores, 123" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descricao" class="form-label">Descrição do Problema *</label>
                        <textarea class="form-control" id="descricao" name="descricao" rows="4" 
                                  placeholder="Descreva detalhadamente o problema..." required><?php echo htmlspecialchars($_POST['descricao'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="foto" class="form-label">Foto (opcional)</label>
                        <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                        <div class="form-text">Envie uma foto do problema (JPG, PNG, GIF, WEBP).</div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        Ao registrar esta ocorrência, você receberá pontos. Seu bairro será usado para relatórios.
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard_cidadao.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Registrar Ocorrência</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>