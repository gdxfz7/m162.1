<?php
session_start();

if(isset($_POST['Botão_index_mapa'])){
    header("Location: Mapa.php");
    exit();
}
if(isset($_POST['Botão_index_registo'])){
    header("Location: registo.php");
    exit();
}
if(isset($_POST['Botão_index_login'])){
    header("Location: Login.php");
    exit();
}
if(isset($_POST['Botão_index_contactos'])){
    header("Location: contactos.php");
    exit();
}
if(isset($_POST['Botão_index_logout'])){
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="CSS.css">
   
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" integrity="sha384-HSMxcRTRxnN+Bdg0JdbxYKrThecOKuH5zCYotlSAcp1+c8xmyTe9GYg1l9a69psu" crossorigin="anonymous">

    <title>ZeroLixo</title>
</head>
<body>
    <table>
        <th class="site-logo">
            ZeroLixo
        </th>
        <td class="site-nav">
            <div class="container">
                <form method="post" action="" style="display:inline;">
                    <button type="submit" name="Botão_index_mapa" class="nav-btn">Mapa</button>
                    <button type="submit" name="Botão_index_registo" class="nav-btn">Registo</button>
                    <button type="submit" name="Botão_index_login" class="nav-btn">Login</button>
                    <button type="submit" name="Botão_index_contactos" class="nav-btn">Contactos</button>
                    <?php if (isset($_SESSION['user'])): ?>
                        <button type="submit" name="Botão_index_logout" class="nav-btn">Sair</button>
                    <?php endif; ?>
                </form>

                <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
                    <a href="Painel_Admin.php" class="nav-btn">Dashboard</a>
                <?php endif; ?>

                <?php if (isset($_SESSION['user'])): ?>
                    <span class="user-badge">
                        Olá, <?php echo htmlspecialchars($_SESSION['user']['username']); ?>
                    </span>
                <?php endif; ?>
            </div>
        </td>
    </table>
    
    
    <h2 class="page-title">
        ZEROLIXO é um website que mostra os pontos de recolha e reciclagem em Lisboa, facilitando aos cidadãos saber onde depositar corretamente os resíduos. 
        O objetivo é promover a reciclagem e contribuir para uma cidade mais limpa e sustentável.
    </h2>

    <div class="statistics-section">
        <h2>Estatísticas de Lixo Eletrónico</h2>
        
        <div class="stats-container">
            <div class="stat-box">
                <h3>Portugal vs Mundo</h3>
                <p><strong>Produção Mundial:</strong> ~57 milhões de toneladas/ano</p>
                <p><strong>Portugal:</strong> ~90 mil toneladas/ano</p>
                <p class="stat-info">Portugal representa aproximadamente 0,16% da produção mundial de lixo eletrónico</p>
            </div>

            <div class="stat-box">
                <h3>Reciclagem</h3>
                <p><strong>Taxa Global:</strong> ~20% reciclado</p>
                <p><strong>Portugal:</strong> ~45% reciclado</p>
                <p class="stat-info">Portugal está acima da média europeia em taxas de reciclagem</p>
            </div>

            <div class="stat-box">
                <h3>Resíduos por Habitante</h3>
                <p><strong>Média Mundial:</strong> ~7,3 kg/pessoa/ano</p>
                <p><strong>Portugal:</strong> ~8,5 kg/pessoa/ano</p>
                <p class="stat-info">Portugal está ligeiramente acima da média global</p>
            </div>

            <div class="stat-box">
                <h3>Impacto Ambiental</h3>
                <p><strong>Materiais Valiosos:</strong> 50 toneladas de ouro por ano</p>
                <p><strong>Substâncias Tóxicas:</strong> Chumbo, Mercúrio, Cádmio</p>
                <p class="stat-info">A reciclagem cria empregos e economiza recursos naturais</p>
            </div>
        </div>

        <div class="stats-message">
            <p>📱 Cada smartphone contém o equivalente a mais ouro do que uma mina de ouro inteira!</p>
            <p>💻 Um computador pode levar até 1000 anos a decompor-se</p>
            <p>♻️ Reciclar 1 tonelada de lixo eletrónico evita 2 toneladas de CO2</p>
        </div>
    </div>

<footer>
<br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
    <p style="text-align: center;">&copy;2026 ZeroLixo. Todos os direitos reservados.</p>
</footer>

</