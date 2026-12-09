(() => {
  const core = window.TEISimulacaoCore;
  const trackingScript = document.getElementById("tracking-data");
  if (!core || !trackingScript) return;

  let rawPayload = { routes: [], selected: 1 };
  try {
    rawPayload = JSON.parse(trackingScript.textContent || "{}");
  } catch (err) {
    console.error("Erro ao ler #tracking-data:", err);
  }

  const rotasLista = Array.isArray(rawPayload.routes)
    ? rawPayload.routes
    : Object.values(rawPayload.routes || {});

  const rotasNormalizadas = rotasLista.map((r, idx) => core.normalizarRota(r, idx));
  if (rotasNormalizadas.length === 0) return;

  const estado = {
    rotaAtual:
      rotasNormalizadas.find((r) => r.id === Number(rawPayload.selected)) ||
      rotasNormalizadas[0],
    pontoSelecionado: null,
    indiceTrajeto: 0,
    posicaoOnibus: { lat: 0, lng: 0 },
    posicaoUsuario: null,
    usandoGpsReal: false,
    timerSimulacao: null,
    watchId: null,
    mapa: null,
    marcadorOnibus: null,
    marcadorDestino: null,
    seguirOnibus: false,
    camadaRota: null,
    camadaRefs: [],
    camadaPontos: [],
    trajetoRota: [],
    distanciasTrajeto: [],
    distanciaTotalTrajetoKm: 0,
    marcosPontosTrajeto: [],
    indicePontoAlcancado: -1,
    rotaCarregadaId: null,
    erroCarregamentoRota: "",
    duracaoTrechoMs: 2000,
    tempoTrechoMs: 0,
    tempoParadaMs: 0,
    ultimoTick: 0,
  };

  const el = {
    selectRota: document.getElementById("route"),
    selectPonto: document.getElementById("stop"),
    telaFicha: document.getElementById("tela-ficha"),
    telaTempoReal: document.getElementById("tela-tempo-real"),
    btnVerTempoReal: document.getElementById("btn-ver-tempo-real"),
    btnVoltar: document.getElementById("btn-voltar"),
    btnAtualizar: document.getElementById("pause"),
    btnReiniciar: document.getElementById("reset"),

    fichaOnibusNome: document.getElementById("ficha-onibus-nome"),
    fichaOnibusCodigo: document.getElementById("ficha-onibus-codigo"),
    fichaMotoristaNome: document.getElementById("ficha-motorista-nome"),
    fichaMotoristaMatricula: document.getElementById("ficha-motorista-matricula"),
    fichaMotoristaFoto: document.getElementById("ficha-motorista-foto"),
    fichaRotaOrigem: document.getElementById("ficha-rota-origem"),
    fichaRotaDestino: document.getElementById("ficha-rota-destino"),
    fichaEstimativaHora: document.getElementById("ficha-estimativa-hora"),
    fichaPontoNome: document.getElementById("ficha-ponto-nome"),

    trBadgeOnibus: document.getElementById("tr-badge-onibus"),
    trState: document.getElementById("state"),
    trMinutos: document.getElementById("tr-minutos"),
    trHoraChegada: document.getElementById("tr-hora-chegada"),
    trSentido: document.getElementById("tr-sentido"),
    trRef1: document.getElementById("tr-ref-1"),
    trRef2: document.getElementById("tr-ref-2"),
    trEmpty: document.getElementById("tracking-empty"),
    trClock: document.getElementById("clock"),
    trMapa: document.getElementById("tr-mapa"),
    svgMap: document.getElementById("map")
  };

  function popularPontosDaRota() {
    const pontos = estado.rotaAtual.pontos || [];
    el.selectPonto.innerHTML = "";

    if (pontos.length === 0) {
      const opt = document.createElement("option");
      opt.value = "";
      opt.textContent = "Nenhum ponto cadastrado";
      el.selectPonto.appendChild(opt);
      estado.pontoSelecionado = {
        nome: estado.rotaAtual.destino,
        lat: estado.rotaAtual.onibus.latInicial,
        lng: estado.rotaAtual.onibus.lngInicial
      };
      return;
    }

    pontos.forEach((p) => {
      const opt = document.createElement("option");
      opt.value = String(p.id);
      opt.textContent = p.nome;
      el.selectPonto.appendChild(opt);
    });

    const urlParams = new URLSearchParams(window.location.search);
    const pontoQuery = Number(urlParams.get("ponto") || 0);
    const encontrado =
      pontos.find((p) => p.id === pontoQuery) || pontos[pontos.length - 1];

    el.selectPonto.value = String(encontrado.id);
    estado.pontoSelecionado = encontrado;
  }

  function resetarPosicaoOnibus() {
    estado.indiceTrajeto = 0;
    estado.indicePontoAlcancado = 0;
    estado.tempoTrechoMs = 0;
    estado.tempoParadaMs = 0;
    estado.ultimoTick = 0;
    const primeiroPonto = estado.trajetoRota[0] || estado.rotaAtual.pontos[0];

    estado.posicaoOnibus = primeiroPonto
      ? { lat: primeiroPonto.lat, lng: primeiroPonto.lng }
      : {
          lat: estado.rotaAtual.onibus.latInicial,
          lng: estado.rotaAtual.onibus.lngInicial
        };
  }

  async function carregarTrajetoPelasRuas() {
    const rota = estado.rotaAtual;

    if (estado.rotaCarregadaId === rota.id && estado.trajetoRota.length > 1) {
      return true;
    }

    const pontos = (rota.pontos || []).filter(
      (p) => Number.isFinite(p.lat) && Number.isFinite(p.lng)
    );

    if (pontos.length < 2) {
      estado.trajetoRota = [];
      estado.erroCarregamentoRota = "Cadastre pelo menos dois pontos com latitude e longitude.";
      return false;
    }

    const coordenadas = pontos
      .map((p) => `${p.lng},${p.lat}`)
      .join(";");

    const url =
      `https://router.project-osrm.org/route/v1/driving/${coordenadas}` +
      "?overview=full&geometries=geojson&steps=false";

    try {
      estado.erroCarregamentoRota = "";

      const resposta = await fetch(url);

      if (!resposta.ok) {
        throw new Error(`O serviço de rotas respondeu com HTTP ${resposta.status}.`);
      }

      const dados = await resposta.json();

      if (
        dados.code !== "Ok" ||
        !Array.isArray(dados.routes) ||
        !dados.routes[0]?.geometry?.coordinates
      ) {
        throw new Error(dados.message || "O OSRM não encontrou um caminho entre os pontos.");
      }

      estado.trajetoRota = dados.routes[0].geometry.coordinates.map(
        ([lng, lat]) => ({ lat: Number(lat), lng: Number(lng) })
      );

      estado.distanciasTrajeto = [0];
      estado.distanciaTotalTrajetoKm = 0;

      for (let i = 1; i < estado.trajetoRota.length; i++) {
        estado.distanciaTotalTrajetoKm += calcularDistanciaKm(
          estado.trajetoRota[i - 1],
          estado.trajetoRota[i]
        );
        estado.distanciasTrajeto.push(estado.distanciaTotalTrajetoKm);
      }

      if (estado.trajetoRota.length < 2) {
        throw new Error("O serviço não retornou coordenadas suficientes para desenhar a rota.");
      }

      // Localiza cada ponto de embarque dentro do trajeto calculado pelo OSRM.
      estado.marcosPontosTrajeto = [];

      let indiceBusca = 0;

      for (const ponto of pontos) {
        let menorDistancia = Infinity;
        let melhorIndice = indiceBusca;

        for (let i = indiceBusca; i < estado.trajetoRota.length; i++) {
          const distancia = calcularDistanciaKm(
            ponto,
            estado.trajetoRota[i]
          );

          if (distancia < menorDistancia) {
            menorDistancia = distancia;
            melhorIndice = i;
          }
        }

        estado.marcosPontosTrajeto.push({
          id: ponto.id,
          nome: ponto.nome,
          indice: melhorIndice,
          distanciaKm: estado.distanciasTrajeto[melhorIndice]
        });

        indiceBusca = melhorIndice;
      }

      estado.rotaCarregadaId = rota.id;
      return true;
    } catch (erro) {
      console.error("Não foi possível carregar a rota pelo OSRM:", erro);
      estado.trajetoRota = [];
      estado.distanciasTrajeto = [];
      estado.distanciaTotalTrajetoKm = 0;
      estado.rotaCarregadaId = null;
      estado.erroCarregamentoRota =
        "Não foi possível calcular o caminho pelas ruas. Confira as coordenadas dos pontos e tente novamente.";
      return false;
    }
  }

  function calcularDistanciaKm(pontoA, pontoB) {
  const raioTerraKm = 6371;
  const rad = (graus) => (graus * Math.PI) / 180;

  const diferencaLat = rad(pontoB.lat - pontoA.lat);
  const diferencaLng = rad(pontoB.lng - pontoA.lng);
  const latA = rad(pontoA.lat);
  const latB = rad(pontoB.lat);

  const a =
    Math.sin(diferencaLat / 2) ** 2 +
    Math.cos(latA) * Math.cos(latB) *
    Math.sin(diferencaLng / 2) ** 2;

  return 2 * raioTerraKm * Math.asin(Math.sqrt(a));
}

  function obterDuracaoTotalSimulacao() {
  const duracaoMinutos = Number(estado.rotaAtual.duracaoMin) || 4;

  return duracaoMinutos * 60 * 1000 * 0.4;
}



  function obterPosicaoNoTrajeto(progresso) {
    const trajeto = estado.trajetoRota;

    if (trajeto.length < 2) return null;

    const distancias = estado.distanciasTrajeto;
    const distanciaTotal = estado.distanciaTotalTrajetoKm;

    if (distanciaTotal <= 0) return trajeto[0];

    const distanciaAlvo = distanciaTotal * Math.max(0, Math.min(progresso, 1));

    for (let i = 1; i < trajeto.length; i++) {
      if (distancias[i] >= distanciaAlvo) {
        const distanciaTrecho = distancias[i] - distancias[i - 1];
        const fracao = distanciaTrecho > 0
          ? (distanciaAlvo - distancias[i - 1]) / distanciaTrecho
          : 0;

        return {
          lat: trajeto[i - 1].lat +
            (trajeto[i].lat - trajeto[i - 1].lat) * fracao,
          lng: trajeto[i - 1].lng +
            (trajeto[i].lng - trajeto[i - 1].lng) * fracao
        };
      }
    }

    return trajeto[trajeto.length - 1];
  }

  function renderizarTelaFicha() {
    const rota = estado.rotaAtual;
    const destino = estado.pontoSelecionado || {
      nome: rota.destino,
      lat: rota.onibus.latInicial,
      lng: rota.onibus.lngInicial
    };
    const estimativa = core.calcularEstimativa(estado.posicaoOnibus, destino, rota);

    el.fichaOnibusNome.textContent = rota.onibus.nome;
    el.fichaOnibusCodigo.textContent = `Código: ${rota.onibus.codigo}`;
    el.fichaMotoristaNome.textContent = `Motorista: ${rota.motorista.nome}`;
    el.fichaMotoristaMatricula.textContent = `Matrícula: ${rota.motorista.matricula}`;

    if (rota.motorista.foto) {
      el.fichaMotoristaFoto.src = rota.motorista.foto;
    }

    el.fichaRotaOrigem.textContent = rota.origem;
    el.fichaRotaDestino.textContent = rota.destino;
    el.fichaEstimativaHora.textContent = estimativa.horaFormatada;
    el.fichaPontoNome.textContent = `Ponto: ${destino.nome}`;
  }

  function renderizarFallbackSvg() {
    el.trMapa.classList.add("tei-oculto");
    el.svgMap.classList.remove("tei-oculto");

    const pontos = estado.rotaAtual.pontos || [];
    const largura = 800;
    const altura = 500;
    const passoX = pontos.length > 1 ? 620 / (pontos.length - 1) : 0;

    const coordsSvg = pontos.map((p, i) => ({
      x: 90 + i * passoX,
      y: i % 2 === 0 ? 220 : 300,
      nome: p.nome,
      selecionado: estado.pontoSelecionado && p.id === estado.pontoSelecionado.id
    }));

    const busCoord = coordsSvg[estado.indiceTrajeto] || { x: 140, y: 220 };
    const linha = coordsSvg.map((c) => `${c.x},${c.y}`).join(" ");

    el.svgMap.innerHTML = `
      <rect width="${largura}" height="${altura}" fill="#eef2ee" />
      <polyline points="${linha}" fill="none" stroke="#1b4d38" stroke-width="5" stroke-dasharray="10,8" />
      ${coordsSvg
        .map(
          (c) => `
        <circle cx="${c.x}" cy="${c.y}" r="${c.selecionado ? 11 : 8}" fill="${
            c.selecionado ? "#c96a38" : "#143d2b"
          }" />
        <text x="${c.x}" y="${c.y - 18}" text-anchor="middle" font-size="14" fill="#143d2b">${
            c.nome
          }</text>
      `
        )
        .join("")}
      <circle cx="${busCoord.x}" cy="${busCoord.y}" r="14" fill="#e3d2b4" stroke="#143d2b" stroke-width="4" />
      <text x="${busCoord.x}" y="${busCoord.y + 32}" text-anchor="middle" font-size="14" font-weight="bold" fill="#143d2b">
        ${estado.rotaAtual.onibus.nome}
      </text>
    `;
  }

  function atualizarMapa() {
    const destino = estado.posicaoUsuario || estado.pontoSelecionado;

    if (typeof window.L === "undefined") {
      renderizarFallbackSvg();
      return;
    }

    el.svgMap.classList.add("tei-oculto");
    el.trMapa.classList.remove("tei-oculto");

    if (!estado.mapa) {
      estado.mapa = window.L.map("tr-mapa", {
        zoomControl: true
      }).setView(
        [estado.posicaoOnibus.lat, estado.posicaoOnibus.lng],
        15
      );

      const camadaMapa = window.L.tileLayer(
        "https://tiles.stadiamaps.com/tiles/alidade_smooth/{z}/{x}/{y}{r}.png",
        {
          attribution:
            '&copy; <a href="https://stadiamaps.com/attribution/" target="_blank">Stadia Maps</a>, ' +
            '&copy; <a href="https://openmaptiles.org/" target="_blank">OpenMapTiles</a>, ' +
            '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
          maxZoom: 20
        }
      );

      camadaMapa.on("tileerror", function (evento) {
        console.error("Erro ao carregar imagem do Stadia Maps:", {
          endereco: evento.tile?.src,
          coordenadas: evento.coords
        });
      });

      camadaMapa.on("tileload", function () {
        console.log("Imagem do mapa carregada!");
      });

      camadaMapa.addTo(estado.mapa);

      camadaMapa.on("load", function () {
        console.log("Mapa real carregado com sucesso!");
      });
      estado.controleCentralizarOnibus = window.L.control({
  position: "topright"
});

estado.controleCentralizarOnibus.onAdd = function () {
  const container = window.L.DomUtil.create("div", "leaflet-bar");
  const botao = window.L.DomUtil.create("a", "tei-centralizar-onibus", container);

  botao.href = "#";
  botao.title = "Centralizar no ônibus";
  botao.setAttribute("role", "button");
  botao.setAttribute("aria-label", "Centralizar no ônibus");
  botao.textContent = "Ônibus";

  window.L.DomEvent.disableClickPropagation(container);

  window.L.DomEvent.on(botao, "click", function (evento) {
    window.L.DomEvent.preventDefault(evento);

    estado.seguirOnibus = true;

    estado.mapa.panTo([
      estado.posicaoOnibus.lat,
      estado.posicaoOnibus.lng
    ]);
  });

  return container;
};

estado.controleCentralizarOnibus.addTo(estado.mapa);
    }

    if (estado.camadaRota) {
      estado.mapa.removeLayer(estado.camadaRota);
      estado.camadaRota = null;
    }

    const coords = estado.trajetoRota.map(
      (p) => [p.lat, p.lng]
    );

    if (coords.length > 1) {
      estado.camadaRota = window.L.polyline(coords, {
        color: "#7c3aed",
        weight: 5
      }).addTo(estado.mapa);
    }

    estado.camadaRefs.forEach((layer) => {
      estado.mapa.removeLayer(layer);
    });

    // Remove os marcadores anteriores dos pontos.
estado.camadaPontos.forEach((layer) => {
  estado.mapa.removeLayer(layer);
});

// Cria os pontos com seus nomes visíveis no mapa.
estado.camadaPontos = (estado.rotaAtual.pontos || []).map((ponto) => {
  const marcador = window.L.circleMarker(
    [ponto.lat, ponto.lng],
    {
      radius: 6,
      color: "#143d38",
      fillColor: "#e3d2b4",
      fillOpacity: 1,
      weight: 2
    }
  ).addTo(estado.mapa);

  marcador.bindTooltip(ponto.nome, {
    permanent: true,
    direction: "top",
    offset: [0, -8],
    className: "tei-ponto-label"
  });

  return marcador;
});

    estado.camadaRefs = (estado.rotaAtual.referencias || []).map((ref) =>
      window.L.circleMarker([ref.lat, ref.lng], {
        radius: 6,
        color: "#143d38",
        fillColor: "#e3d2b4",
        fillOpacity: 1
      })
        .addTo(estado.mapa)
        .bindPopup(ref.nome)
    );

    const iconeOnibus = window.L.icon({
  iconUrl: "/transporte-escolar/assets/img/onibus.png",
  iconSize: [48, 48],
  iconAnchor: [24, 24],
  popupAnchor: [0, -24]
});

if (!estado.marcadorOnibus) {
  estado.marcadorOnibus = window.L.marker(
    [
      estado.posicaoOnibus.lat,
      estado.posicaoOnibus.lng
    ],
    { icon: iconeOnibus }
  ).addTo(estado.mapa);
} else {
  estado.marcadorOnibus.setLatLng([
    estado.posicaoOnibus.lat,
    estado.posicaoOnibus.lng
  ]);
}

    estado.marcadorOnibus.bindPopup(
      `${estado.rotaAtual.onibus.nome} (${estado.rotaAtual.onibus.codigo})`
    );

    if (destino) {
      if (!estado.marcadorDestino) {
        estado.marcadorDestino = window.L.circleMarker(
          [destino.lat, destino.lng],
          {
            radius: 7,
            color: "#c96a38",
            fillColor: "#c96a38",
            fillOpacity: 0.9
          }
        ).addTo(estado.mapa);
      } else {
        estado.marcadorDestino.setLatLng([
          destino.lat,
          destino.lng
        ]);
      }

      estado.marcadorDestino.bindPopup(
        estado.usandoGpsReal ? "Sua localização (GPS)" : destino.nome
      );
    }

    // const centroMapa = estado.pontoSelecionado || estado.posicaoOnibus;

    // estado.mapa.panTo([
    //   centroMapa.lat,
    //   centroMapa.lng
    // ]);
    if (estado.seguirOnibus) {
  estado.mapa.panTo([
    estado.posicaoOnibus.lat,
    estado.posicaoOnibus.lng
  ]);
}

    setTimeout(() => {
      if (estado.mapa) {
        estado.mapa.invalidateSize(true);
      }
    }, 300);
  }

  function atualizarTelaTempoReal() {
    const rota = estado.rotaAtual;
    const destino = estado.posicaoUsuario || estado.pontoSelecionado;
    const estimativa = core.calcularEstimativa(estado.posicaoOnibus, destino, rota);
    const refs = core.ordenarReferenciasProximas(
      estado.posicaoOnibus,
      rota.referencias
    );

    el.trBadgeOnibus.textContent = `${rota.onibus.nome} · ${rota.onibus.codigo}`;
    el.trMinutos.textContent = `${estimativa.minutos} min`;
    el.trHoraChegada.textContent = estimativa.horaFormatada;
    el.trSentido.textContent = rota.sentido;

    el.trRef1.textContent = refs[0]
      ? `Próximo à ${refs[0].nome}`
      : "Sem referência próxima cadastrada";
    el.trRef2.textContent = refs[1] ? `Próximo à ${refs[1].nome}` : "";

    if (estado.erroCarregamentoRota) {
  el.trState.textContent = estado.erroCarregamentoRota;
} else {
  const ultimoPonto =
    estado.marcosPontosTrajeto[estado.indicePontoAlcancado];

  const proximoPonto =
    estado.marcosPontosTrajeto[estado.indicePontoAlcancado + 1];

  if (ultimoPonto && proximoPonto) {
    el.trState.textContent =
      `Último ponto alcançado: ${ultimoPonto.nome} · Próximo: ${proximoPonto.nome}`;
  } else if (proximoPonto) {
    el.trState.textContent =
      `A caminho do ponto: ${proximoPonto.nome}`;
  } else if (ultimoPonto) {
    el.trState.textContent =
      `Último ponto alcançado: ${ultimoPonto.nome}`;
  } else {
    el.trState.textContent = estado.usandoGpsReal
      ? "GPS do dispositivo ativo"
      : "Simulação em andamento";
  }
}

    el.trClock.textContent = `Última atualização: ${new Date().toLocaleTimeString(
      "pt-BR"
    )}`;

    atualizarMapa();
  }

  
function avancarSimulacao(deltaMs = 100) {
  const trajeto = estado.trajetoRota;

  if (trajeto.length < 2) {
    pararSimulacao();
    return;
  }

  // Se estiver parado, aguarda os 5 segundos.
  if (estado.tempoParadaMs > 0) {
    estado.tempoParadaMs = Math.max(
      0,
      estado.tempoParadaMs - deltaMs
    );

    const pontoAtual =
      estado.marcosPontosTrajeto[estado.indicePontoAlcancado];

    atualizarTelaTempoReal();

    if (estado.tempoParadaMs > 0) {
      el.trState.textContent =
        `Ônibus parado em ${pontoAtual.nome} · ` +
        `Retomando em ${Math.ceil(estado.tempoParadaMs / 1000)}s`;

      return;
    }
  }

  estado.tempoTrechoMs += deltaMs;

  const duracaoTotal = obterDuracaoTotalSimulacao();

  let progresso = Math.min(
    estado.tempoTrechoMs / duracaoTotal,
    1
  );

  const distanciaPercorrida =
    estado.distanciaTotalTrajetoKm * progresso;

  // Verifica o próximo ponto de embarque.
  const proximoIndice = estado.indicePontoAlcancado + 1;
  const proximoMarco = estado.marcosPontosTrajeto[proximoIndice];

  if (
    proximoMarco &&
    distanciaPercorrida >= proximoMarco.distanciaKm
  ) {
    estado.indicePontoAlcancado = proximoIndice;

    // Não faz parada adicional no destino final.
    const chegouAoDestino =
      proximoIndice === estado.marcosPontosTrajeto.length - 1;

    if (!chegouAoDestino) {
      // Ajusta a posição exatamente ao ponto de embarque.
      progresso = estado.distanciaTotalTrajetoKm > 0
        ? proximoMarco.distanciaKm / estado.distanciaTotalTrajetoKm
        : progresso;

      estado.tempoTrechoMs = progresso * duracaoTotal;

      estado.posicaoOnibus =
        trajeto[proximoMarco.indice];

      estado.tempoParadaMs = 5000;

      estado.indiceTrajeto = Math.min(
        estado.indicePontoAlcancado + 1,
        Math.max(estado.rotaAtual.pontos.length - 1, 0)
      );

      atualizarTelaTempoReal();

      el.trState.textContent =
        `Ônibus parado em ${proximoMarco.nome} · Retomando em 5s`;

      return;
    }
  }

  // Continua seguindo o trajeto calculado pelo OSRM.
  estado.posicaoOnibus = obterPosicaoNoTrajeto(progresso);

  estado.indiceTrajeto = Math.min(
    estado.indicePontoAlcancado + 1,
    Math.max(estado.rotaAtual.pontos.length - 1, 0)
  );

  atualizarTelaTempoReal();

  if (progresso >= 1) {
    pararSimulacao();
    el.trState.textContent = "Ônibus chegou ao destino";
  }
}


  function iniciarSimulacao() {
    console.log("INICIOU A SIMULAÇÃO:", estado.rotaAtual.nome);
    pararSimulacao();
    estado.ultimoTick = Date.now();

    estado.timerSimulacao = window.setInterval(() => {
      const agora = Date.now();
      const delta = Math.min(agora - estado.ultimoTick, 250);
      estado.ultimoTick = agora;
      avancarSimulacao(delta);
    }, 100);
  }

  function pararSimulacao() {
    if (estado.timerSimulacao) {
      window.clearInterval(estado.timerSimulacao);
      estado.timerSimulacao = null;
    }

    estado.ultimoTick = 0;
  }

  function solicitarGeolocalizacao() {
    if (!("geolocation" in navigator)) {
      estado.usandoGpsReal = false;
      atualizarTelaTempoReal();
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        estado.posicaoUsuario = {
          lat: pos.coords.latitude,
          lng: pos.coords.longitude
        };
        estado.usandoGpsReal = true;
        atualizarTelaTempoReal();
      },
      () => {
        estado.usandoGpsReal = false;
        atualizarTelaTempoReal();
      },
      { enableHighAccuracy: true, timeout: 7000, maximumAge: 15000 }
    );
  }

  async function abrirTempoReal() {
    pararSimulacao();
    el.telaFicha.classList.add("tei-oculto");
    el.telaTempoReal.classList.remove("tei-oculto");
    atualizarTelaTempoReal();
    el.trState.textContent = "Calculando caminho pelas ruas...";

    const rotaEncontrada = await carregarTrajetoPelasRuas();

    if (!rotaEncontrada) {
      atualizarTelaTempoReal();
      return;
    }

    resetarPosicaoOnibus();
    atualizarTelaTempoReal();
    solicitarGeolocalizacao();
    iniciarSimulacao();
  }

  function voltarParaFicha() {
    pararSimulacao();
    if (estado.watchId && "geolocation" in navigator) {
      navigator.geolocation.clearWatch(estado.watchId);
      estado.watchId = null;
    }
    el.telaTempoReal.classList.add("tei-oculto");
    el.telaFicha.classList.remove("tei-oculto");
    renderizarTelaFicha();
  }

  el.selectRota?.addEventListener("change", (e) => {
    const novaRota = rotasNormalizadas.find(
      (r) => r.id === Number(e.target.value)
    );

    if (!novaRota) return;

    pararSimulacao();

    // Atualiza a rota selecionada.
    estado.rotaAtual = novaRota;

    // Limpa os dados do trajeto anterior.
    estado.trajetoRota = [];
    estado.distanciasTrajeto = [];
    estado.distanciaTotalTrajetoKm = 0;
    estado.marcosPontosTrajeto = [];
    estado.indicePontoAlcancado = -1;
    estado.rotaCarregadaId = null;
    estado.erroCarregamentoRota = "";

    // Atualiza os pontos e a posição inicial do ônibus.
    popularPontosDaRota();
    resetarPosicaoOnibus();

    renderizarTelaFicha();

    // Se estiver na tela de acompanhamento, carrega a nova rota.
    if (!el.telaTempoReal.classList.contains("tei-oculto")) {
      abrirTempoReal();
    }
});

  el.selectPonto?.addEventListener("change", (e) => {
    const novoPonto = estado.rotaAtual.pontos.find(
      (p) => p.id === Number(e.target.value)
    );
    if (!novoPonto) return;
    estado.pontoSelecionado = novoPonto;
    estado.seguirOnibus = false;
    renderizarTelaFicha();
    if (!el.telaTempoReal.classList.contains("tei-oculto")) {
  atualizarTelaTempoReal();

  estado.mapa?.panTo([
    novoPonto.lat,
    novoPonto.lng
  ]);
}
  });

  el.btnVerTempoReal?.addEventListener("click", abrirTempoReal);
  el.btnVoltar?.addEventListener("click", voltarParaFicha);
  el.btnAtualizar?.addEventListener("click", () => {
    solicitarGeolocalizacao();
    avancarSimulacao();
  });
  el.btnReiniciar?.addEventListener("click", () => {
    estado.posicaoUsuario = null;
    estado.usandoGpsReal = false;
    resetarPosicaoOnibus();
    atualizarTelaTempoReal();
    solicitarGeolocalizacao();
    if (estado.trajetoRota.length > 1) {
      iniciarSimulacao();
    }
  });
  
  popularPontosDaRota();
  resetarPosicaoOnibus();
  renderizarTelaFicha();
})();
