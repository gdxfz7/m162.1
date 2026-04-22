<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mapa | ZeroLixo</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <link rel="stylesheet" href="CSS.css">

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
            position: absolute;
            z-index: 2000;
            width: 320px;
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

        .map-search-wrapper {
            position: relative;
            display: inline-block;
        }

        .map-input {
            height: 40px;
            border-radius: 8px;
            border: 1px solid #ccc;
            padding: 0 12px;
            min-width: 320px;
        }
    </style>
</head>
<body class="map-body">

    <div class="map-topbar">
        <div class="map-topbar-left">
            <a href="index.php" class="map-btn">Voltar ao Início</a>
            <a href="Painel_Admin.php" class="map-btn">Painel Admin</a>
        </div>

        <div class="map-topbar-right">
            <div class="map-search-wrapper">
                <input type="text" id="rua_pesquisa" class="map-input" placeholder="Pesquisar rua em Portugal">
                <div id="search-results" class="search-results"></div>
            </div>

            <select id="filtro-codigo" class="map-select">
                <option value="">Todos os códigos</option>
            </select>

            <select id="filtro-distrito" class="map-select">
                <option value="">Todas as freguesias</option>
            </select>

            <select id="filtro-tipo-reciclagem" class="map-select">
                <option value="">Todos os tipos de reciclagem</option>
            </select>

            <select id="filtro-tipo" class="map-select">
                <option value="">Todas as ruas</option>
            </select>
        </div>
    </div>

    <div id="map"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <script>
        var map = L.map('map').setView([39.5, -8.0], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: 'Map data © <a href="http://www.openstreetmap.org">OpenStreetMap</a>'
        }).addTo(map);

        var allFeaturesLayer;
        var allData = { type: 'FeatureCollection', features: [] };
        var searchMarker = null;

        var tipoSelect = document.getElementById('filtro-tipo');
        var distritoSelect = document.getElementById('filtro-distrito');
        var reciclagemSelect = document.getElementById('filtro-tipo-reciclagem');
        var codigoSelect = document.getElementById('filtro-codigo');

        Promise.all([
            fetch('pontos.json').then(function(response) { return response.json(); }),
            fetch('pontos_bd.php').then(function(response) { return response.json(); })
        ])
        .then(function(resultados) {
            var dadosJson = resultados[0];
            var dadosBd = resultados[1];

            var featuresJson = Array.isArray(dadosJson.features) ? dadosJson.features : [];
            var featuresBd = Array.isArray(dadosBd.features) ? dadosBd.features : [];

            var todasFeatures = featuresJson.concat(featuresBd);

            allData = {
                type: 'FeatureCollection',
                features: todasFeatures
            };

            preencherFiltros(todasFeatures);
            aplicarFiltro();
        })
        .catch(function(err) {
            console.error("Erro ao carregar pontos:", err);
        });

        function preencherFiltros(features) {
            var tiposSet = new Set();
            var distritosSet = new Set();
            var reciclagensSet = new Set();
            var codigosSet = new Set();

            features.forEach(function(f) {
                var props = f.properties || {};

                if (props.TOP_MOD_1) tiposSet.add(props.TOP_MOD_1);
                if (props.FRE_AB) distritosSet.add(props.FRE_AB);
                if (props.TPRS_DESC) reciclagensSet.add(props.TPRS_DESC);

                if (props.COD_SIG !== null && props.COD_SIG !== undefined && props.COD_SIG !== "") {
                    codigosSet.add(props.COD_SIG);
                }
            });

            preencherSelect(tipoSelect, Array.from(tiposSet).sort(), "Todas as ruas");
            preencherSelect(distritoSelect, Array.from(distritosSet).sort(), "Todas as freguesias");
            preencherSelect(reciclagemSelect, Array.from(reciclagensSet).sort(), "Todos os tipos de reciclagem");
            preencherSelect(codigoSelect, Array.from(codigosSet).sort(function(a, b) { return a - b; }), "Todos os códigos");
        }

        function preencherSelect(select, valores, textoDefault) {
            select.innerHTML = "";

            var defaultOption = document.createElement('option');
            defaultOption.value = "";
            defaultOption.textContent = textoDefault;
            select.appendChild(defaultOption);

            valores.forEach(function(valor) {
                var opt = document.createElement('option');
                opt.value = valor;
                opt.textContent = valor;
                select.appendChild(opt);
            });
        }

        function criarPopupContent(props) {
            var linhas = [];
            var jaAdicionados = [];

            function adicionar(valor, destaque) {
                if (valor === null || valor === undefined) return;

                var texto = String(valor).trim();
                if (texto === "") return;

                var chave = texto.toLowerCase();
                if (jaAdicionados.indexOf(chave) !== -1) return;

                jaAdicionados.push(chave);

                if (destaque) {
                    linhas.push("<strong>" + texto + "</strong>");
                } else {
                    linhas.push(texto);
                }
            }

            adicionar(props.TOP_MOD_1, true);
            adicionar(props.TPRS_DESC);
            adicionar(props.PRSL_LOCAL);
            adicionar(props.local_nome);
            adicionar(props.FRE_AB);
            adicionar(props.COD_SIG);

            if (linhas.length === 0) {
                return "Sem informação disponível";
            }

            return linhas.join("<br>");
        }

        function aplicarFiltro() {
            var tipoValor = tipoSelect.value;
            var distritoValor = distritoSelect.value;
            var reciclagemValor = reciclagemSelect.value;
            var codigoValor = codigoSelect.value;

            if (allFeaturesLayer) {
                map.removeLayer(allFeaturesLayer);
            }

            var featuresFiltradas = (allData.features || []).filter(function(feature) {
                var props = feature.properties || {};

                var matchTipo = !tipoValor || props.TOP_MOD_1 === tipoValor;
                var matchDistrito = !distritoValor || props.FRE_AB === distritoValor;
                var matchReciclagem = !reciclagemValor || props.TPRS_DESC === reciclagemValor;
                var matchCodigo = !codigoValor || String(props.COD_SIG) === String(codigoValor);

                return matchTipo && matchDistrito && matchReciclagem && matchCodigo;
            });

            var filtrado = {
                type: 'FeatureCollection',
                features: featuresFiltradas
            };

            allFeaturesLayer = L.geoJSON(filtrado, {
                onEachFeature: function(feature, layer) {
                    var props = feature.properties || {};
                    layer.bindPopup(criarPopupContent(props));
                }
            }).addTo(map);

            if (featuresFiltradas.length > 0) {
                try {
                    map.fitBounds(allFeaturesLayer.getBounds(), { padding: [20, 20] });
                } catch (e) {
                    console.warn("Não foi possível ajustar os limites do mapa.");
                }
            }
        }

        tipoSelect.addEventListener('change', aplicarFiltro);
        distritoSelect.addEventListener('change', aplicarFiltro);
        reciclagemSelect.addEventListener('change', aplicarFiltro);
        codigoSelect.addEventListener('change', aplicarFiltro);

        const pesquisaInput = document.getElementById('rua_pesquisa');
        const resultsBox = document.getElementById('search-results');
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
                        const div = document.createElement('div');
                        div.className = 'search-item';
                        div.textContent = item.display_name;

                        div.addEventListener('click', function () {
                            pesquisaInput.value = item.display_name;

                            const lat = parseFloat(item.lat);
                            const lon = parseFloat(item.lon);

                            if (!isNaN(lat) && !isNaN(lon)) {
                                map.setView([lat, lon], 17);

                                if (searchMarker) {
                                    map.removeLayer(searchMarker);
                                }

                                searchMarker = L.marker([lat, lon]).addTo(map);
                                searchMarker.bindPopup(item.display_name).openPopup();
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