<?php
session_start();
require "db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Acesso negado.");
}

$erro = "";
$sucesso = "";

$tiposReciclagem = [
    "Vidro",
    "EcoIlha",
    "Ecoilha Subterrânea",
    "Ecoponto de superfície",
    "Ecoilha Bilateral"
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['adicionar_ponto'])) {
    $latitude       = trim($_POST['latitude'] ?? '');
    $longitude      = trim($_POST['longitude'] ?? '');
    $ruaSelecionada = trim($_POST['top_mod_1'] ?? '');
    $freguesia      = trim($_POST['fre_ab'] ?? '');
    $tipoReciclagem = trim($_POST['tprs_desc'] ?? '');
    $localNome      = trim($_POST['local_nome'] ?? '');
    $codSig         = trim($_POST['cod_sig'] ?? '');

    if ($latitude === "" || $longitude === "" || $ruaSelecionada === "" || $tipoReciclagem === "") {
        $erro = "Preenche latitude, longitude, rua e tipo de reciclagem.";
    } elseif (!is_numeric($latitude) || !is_numeric($longitude)) {
        $erro = "Latitude e longitude têm de ser números válidos.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO pontos_recolha (
                    latitude,
                    longitude,
                    local_nome,
                    COD_SIG,
                    FRE_AB,
                    TPRS_DESC,
                    TOP_MOD_1,
                    PRSL_LOCAL
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                (float)$latitude,
                (float)$longitude,
                $localNome !== '' ? $localNome : $ruaSelecionada,
                $codSig !== '' ? (int)$codSig : null,
                $freguesia !== '' ? $freguesia : null,
                $tipoReciclagem,
                $ruaSelecionada,
                $localNome !== '' ? $localNome : $ruaSelecionada
            ]);

            $sucesso = "Ponto adicionado com sucesso.";
        } catch (Exception $e) {
            $erro = "Erro ao adicionar o ponto: " . $e->getMessage();
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM pontos_recolha WHERE id_pontos = ?");
    $stmt->execute([$id]);

    header("Location: Painel_Admin.php");
    exit();
}

$stmt = $pdo->query("
    SELECT
        id_pontos,
        latitude,
        longitude,
        local_nome,
        COD_SIG,
        FRE_AB,
        TPRS_DESC,
        TOP_MOD_1
    FROM pontos_recolha
    ORDER BY id_pontos DESC
");
$pontos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Painel Admin | ZeroLixo</title>
    <link rel="stylesheet" href="CSS.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .search-results {
            background: #fff;
            border: 1px solid #d6d6d6;
            border-radius: 8px;
            margin-top: 6px;
            max-height: 220px;
            overflow-y: auto;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            display: none;
        }

        .search-item {
            padding: 10px 12px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.94rem;
        }

        .search-item:last-child {
            border-bottom: none;
        }

        .search-item:hover {
            background: #f0f9f4;
        }

        .small-note {
            font-size: 0.85rem;
            color: #666;
            margin-top: 4px;
        }
    </style>
</head>
<body class="admin-body">
<div class="admin-container">
    <header class="admin-header">
        <div class="admin-title">Painel de Administração</div>
        <div class="admin-user">
            <?php if (isset($_SESSION['user']['username'])): ?>
                <span class="user-badge">Olá, <?= htmlspecialchars($_SESSION['user']['username']) ?></span>
            <?php endif; ?>
            <a href="index.php" class="nav-btn">Voltar ao site</a>
            <a href="Mapa.php" class="nav-btn">Mapa</a>
        </div>
    </header>

    <main class="admin-main">
        <section class="admin-card">
            <h2 class="admin-section-title">Adicionar ponto de recolha</h2>

            <?php if ($erro): ?>
                <div class="alert-error"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <?php if ($sucesso): ?>
                <div class="alert-success"><?= htmlspecialchars($sucesso) ?></div>
            <?php endif; ?>

            <form method="POST" class="admin-form" autocomplete="off">
                <div class="form-group">
                    <label for="rua_pesquisa">Pesquisar rua em Portugal</label>
                    <input type="text" id="rua_pesquisa" class="form-control" placeholder="Ex.: Rua de Santa Catarina, Porto">
                    <div class="small-note">Escolhe uma sugestão para preencher automaticamente os dados.</div>
                    <div id="search-results" class="search-results"></div>
                </div>

                <input type="hidden" id="top_mod_1" name="top_mod_1" required>
                <input type="hidden" id="fre_ab" name="fre_ab">
                <input type="hidden" id="local_nome" name="local_nome">

                <div class="form-group">
                    <label for="rua_escolhida">Rua selecionada</label>
                    <input type="text" id="rua_escolhida" class="form-control" readonly>
                </div>

                <div class="form-group">
                    <label for="freguesia_mostrar">Freguesia</label>
                    <input type="text" id="freguesia_mostrar" class="form-control" readonly>
                </div>

                <div class="form-group">
                    <label for="latitude">Latitude</label>
                    <input type="text" id="latitude" name="latitude" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="longitude">Longitude</label>
                    <input type="text" id="longitude" name="longitude" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="tprs_desc">Tipo de reciclagem</label>
                    <select id="tprs_desc" name="tprs_desc" class="form-select" required>
                        <option value="">Seleciona uma opção</option>
                        <?php foreach ($tiposReciclagem as $tipo): ?>
                            <option value="<?= htmlspecialchars($tipo) ?>"><?= htmlspecialchars($tipo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cod_sig">Código (opcional)</label>
                    <input type="number" id="cod_sig" name="cod_sig" class="form-control" placeholder="Ex.: 21996">
                </div>

                <button type="submit" name="adicionar_ponto" class="btn-primary">Adicionar ponto</button>
            </form>
        </section>

        <section class="admin-card">
            <h2 class="admin-section-title">Pontos registados</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Rua</th>
                            <th>Freguesia</th>
                            <th>Tipo</th>
                            <th>Código</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pontos)): ?>
                            <?php foreach ($pontos as $p): ?>
                                <tr>
                                    <td><?= (int)$p['id_pontos'] ?></td>
                                    <td><?= htmlspecialchars($p['latitude']) ?></td>
                                    <td><?= htmlspecialchars($p['longitude']) ?></td>
                                    <td><?= htmlspecialchars($p['TOP_MOD_1'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($p['FRE_AB'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($p['TPRS_DESC'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($p['COD_SIG'] ?? '') ?></td>
                                    <td>
                                        <a href="?delete=<?= (int)$p['id_pontos'] ?>" class="admin-link-danger"
                                           onclick="return confirm('Tens a certeza que queres apagar este ponto?');">
                                            Apagar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="admin-empty">Ainda não existem pontos registados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
const pesquisaInput = document.getElementById('rua_pesquisa');
const resultsBox = document.getElementById('search-results');
const topMod1 = document.getElementById('top_mod_1');
const freAb = document.getElementById('fre_ab');
const localNome = document.getElementById('local_nome');
const ruaEscolhida = document.getElementById('rua_escolhida');
const freguesiaMostrar = document.getElementById('freguesia_mostrar');
const latitudeInput = document.getElementById('latitude');
const longitudeInput = document.getElementById('longitude');

let timer = null;

pesquisaInput.addEventListener('input', function () {
    const query = this.value.trim();

    clearTimeout(timer);

    if (query.length < 3) {
        resultsBox.style.display = 'none';
        resultsBox.innerHTML = '';
        return;
    }

    timer = setTimeout(() => {
        fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&countrycodes=pt&addressdetails=1&limit=6&q=' + encodeURIComponent(query), {
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            resultsBox.innerHTML = '';

            if (!Array.isArray(data) || data.length === 0) {
                resultsBox.innerHTML = '<div class="search-item">Nenhuma rua encontrada.</div>';
                resultsBox.style.display = 'block';
                return;
            }

            data.forEach(item => {
                const rua = item.address?.road || item.address?.pedestrian || item.address?.footway || item.display_name;
                const freguesia = item.address?.suburb || item.address?.city_district || item.address?.town || item.address?.city || '';
                const local = item.display_name || rua;

                const div = document.createElement('div');
                div.className = 'search-item';
                div.textContent = item.display_name;

                div.addEventListener('click', function () {
                    pesquisaInput.value = item.display_name;
                    topMod1.value = rua;
                    freAb.value = freguesia;
                    localNome.value = local;

                    ruaEscolhida.value = rua;
                    freguesiaMostrar.value = freguesia;

                    if (item.lat) {
                        latitudeInput.value = item.lat;
                    }

                    if (item.lon) {
                        longitudeInput.value = item.lon;
                    }

                    resultsBox.style.display = 'none';
                    resultsBox.innerHTML = '';
                });

                resultsBox.appendChild(div);
            });

            resultsBox.style.display = 'block';
        })
        .catch(() => {
            resultsBox.innerHTML = '<div class="search-item">Erro ao pesquisar ruas.</div>';
            resultsBox.style.display = 'block';
        });
    }, 400);
});

document.addEventListener('click', function (e) {
    if (!resultsBox.contains(e.target) && e.target !== pesquisaInput) {
        resultsBox.style.display = 'none';
    }
});
</script>
</body>
</html>