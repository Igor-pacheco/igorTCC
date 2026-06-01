<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Igor TCC - Gestão Colaborativa de Recursos Hídricos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>

</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="bi bi-droplet-half"></i> SISGECOL
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/pages/dashboard_<?php echo $_SESSION['perfil']; ?>.php">
                                <i class="bi bi-speedometer2"></i> Painel
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/pages/ranking.php">
                                <i class="bi bi-trophy"></i> Ranking
                            </a>
                        </li>

                        <li class="nav-item">
    <a class="nav-link" href="/pages/gerenciar_usuarios.php">
        <i class="bi bi-people"></i> Gerenciar Usuários
    </a>
</li>

                        <li class="nav-item">
                            <a class="nav-link" href="/pages/avisos.php">
                                <i class="bi bi-megaphone"></i> Avisos
                            </a>
                        </li>
                        <li class="nav-item">
    <a class="nav-link" href="/pages/votar_ocorrencias.php">
        <i class="bi bi-hand-thumbs-up"></i> Ocorrências
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="/pages/historico_pontuacao.php">
        <i class="bi bi-clock-history"></i> Meus Pontos
    </a>
    
</li>
<li class="nav-item">
    <a class="nav-link" href="/pages/relatorio_bairro.php">
        <i class="bi bi-bar-chart"></i> Relatórios
    </a>
</li>
                        <li class="nav-item">
                            <a class="nav-link" href="/pages/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Sair
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/pages/login.php">Entrar</a></li>
                        <li class="nav-item"><a class="nav-link" href="/pages/cadastro.php">Cadastrar</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container mt-4">