<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';


if (isLoggedIn()) {
    if (isGestor()) {
        header('Location: dashboard_gestor.php');
    } else {
        header('Location: dashboard_cidadao.php');
    }
    exit();
}

$erro = '';
$sucesso = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? '';
    $cidade = trim($_POST['cidade'] ?? '');
    $captcha = $_POST['g-recaptcha-response'] ?? '';
    $perfil = 'cidadao';
    


if (empty($captcha)) {
    $erro = 'Por favor, confirme que você não é um robô.';
} else {
    
    $secretKey = "6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe";
    
    $data = array(
        'secret' => $secretKey,
        'response' => $captcha,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    );
    
    $options = array(
        'http' => array(
            'method' => 'POST',
            'header' => 'Content-type: application/x-www-form-urlencoded',
            'content' => http_build_query($data)
        )
    );
    
    $context = stream_context_create($options);
    $verify = file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
    $captcha_success = json_decode($verify);
    
    if (!$captcha_success->success) {
        $erro = 'Falha na verificação do CAPTCHA. Tente novamente.';
    } else {

        if (empty($nome) || empty($email) || empty($senha) || empty($cidade)) {
            $erro = 'Por favor, preencha todos os campos obrigatórios.';
        } elseif ($senha !== $confirmar_senha) {
            $erro = 'As senhas não coincidem.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter no mínimo 6 caracteres.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Digite um e-mail válido.';
        } else {

            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios (nome, email, senha, cidade, perfil, pontuacao_total) 
                    VALUES (?, ?, ?, ?, ?, 0)
                ");
                
                if ($stmt->execute([$nome, $email, $senha_hash, $cidade, $perfil])) {
                    $sucesso = 'Cadastro realizado com sucesso! Faça login para continuar.';
                    $_POST = [];
                } else {
                    $erro = 'Erro ao realizar cadastro. Tente novamente.';
                }
            }
        }
    }
}
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-person-plus"></i> Cadastro de Usuário</h4>
            </div>
            <div class="card-body">
                
                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $erro; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($sucesso): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $sucesso; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome Completo *</label>
                        <input type="text" class="form-control" id="nome" name="nome" 
                               value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cidade" class="form-label">Cidade *</label>
                        <input type="text" class="form-control" id="cidade" name="cidade" 
                               value="<?php echo htmlspecialchars($_POST['cidade'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha * (mínimo 6 caracteres)</label>
                        <input type="password" class="form-control" id="senha" name="senha" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmar_senha" class="form-label">Confirmar Senha *</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required>
                    </div>
                    
                    
                    <div class="mb-3">
                        <div class="g-recaptcha" data-sitekey="6Lcvr-EsAAAAABZA-Zxvrt0E0zFpye047MwuDB08"></div>
                        <small class="text-muted">Marque a caixa para confirmar que você não é um robô.</small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg"></i> Cadastrar
                        </button>
                        <a href="login.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Já tenho conta
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>