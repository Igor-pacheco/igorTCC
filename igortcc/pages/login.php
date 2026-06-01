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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $captcha = $_POST['g-recaptcha-response'] ?? '';
    
    if (empty($captcha)) {
        $erro = 'Por favor, confirme que você não é um robô.';
    } else {
        // SUAS NOVAS CHAVES
        $secretKey = "6Lcvr-EsAAAAACXM9ij4AjqQqwpo8jWHTN_PgJh-";
        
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
            if (empty($email) || empty($senha)) {
                $erro = 'Preencha e-mail e senha.';
            } else {
                $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1");
                $stmt->execute([$email]);
                $usuario = $stmt->fetch();
                
                if ($usuario && password_verify($senha, $usuario['senha'])) {
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['usuario_nome'] = $usuario['nome'];
                    $_SESSION['usuario_email'] = $usuario['email'];
                    $_SESSION['usuario_cidade'] = $usuario['cidade'];
                    $_SESSION['perfil'] = $usuario['perfil'];
                    $_SESSION['usuario_pontuacao'] = $usuario['pontuacao_total'];
                    
                    if ($usuario['perfil'] === 'gestor') {
                        header('Location: dashboard_gestor.php');
                    } else {
                        header('Location: dashboard_cidadao.php');
                    }
                    exit();
                } else {
                    $erro = 'E-mail ou senha inválidos.';
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Login</h4>
            </div>
            <div class="card-body">
                
                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $erro; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha" required>
                    </div>
                    
                    <div class="mb-3">
                        <!-- SUA NOVA SITE KEY -->
                        <div class="g-recaptcha" data-sitekey="6Lcvr-EsAAAAABZA-Zxvrt0E0zFpye047MwuDB08"></div>
                        <small class="text-muted">Marque a caixa para confirmar que você não é um robô.</small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Entrar
                        </button>
                        <a href="cadastro.php" class="btn btn-outline-secondary">
                            <i class="bi bi-person-plus"></i> Criar conta
                        </a>
                    </div>
                </form>
                
                <hr>
                <div class="text-center">
                    <small class="text-muted">
                        <strong>Gestor para teste:</strong><br>
                        Gestor: admin@igortcc.com / 123456
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>