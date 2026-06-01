<?php

require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if (isGestor()) {
        header('Location: pages/dashboard_gestor.php');
    } else {
        header('Location: pages/dashboard_cidadao.php');
    }
    exit();
}

?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8 text-center">
        <h1 class="display-4"><i class="bi bi-droplet-half"></i> SISGECOL</h1>
        <p class="lead">SISTEMA DE GESTÃO COLABORATIVA DE OCORRÊNCIAS HÍDRICAS</p>
        <hr class="my-4">
        <p>Registre problemas como vazamentos, esgoto a céu aberto, descarte irregular de resíduos, ligações irregulares e intermitência no abastecimento.</p>
        

        <div class="alert alert-info alert-dismissible fade show mt-4" role="alert">
            <i class="bi bi-envelope-paper-fill"></i>
            <strong>Caro(a) professor(a),</strong><br>
            Informo que os bairros cadastrados no banco de dados são do município de <strong>Angra dos Reis</strong>. 
            O sistema foi populado com usuários fictícios e um gestor de teste também da cidade de <strong>Angra dos Reis</strong>. 
            Portanto, solicito por gentileza que os testes sejam realizados com contas criadas informando a cidade <strong>"Angra dos Reis"</strong> na hora da criação. Desde de já, agradeço!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
        
        <div class="mt-4">
            <a href="pages/cadastro.php" class="btn btn-success btn-lg">Comece agora</a>
            <a href="pages/login.php" class="btn btn-outline-primary btn-lg">Já tenho conta</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>