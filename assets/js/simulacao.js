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
    camadaRota: null,
    camadaRefs: []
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
    const primeiroPonto = estado.rotaAtual.pontos[0];
    estado.posicaoOnibus = primeiroPonto
      ? { lat: primeiroPonto.lat, lng: primeiroPonto.lng }
      : {
          lat: estado.rotaAtual.onibus.latInicial,
          lng: estado.rotaAtual.onibus.lngInicial
        };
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

    // Camada de mapas Stadia Maps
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

    // Verifica se as imagens do mapa estão carregando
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
  }

  // Remove a rota anterior
  if (estado.camadaRota) {
    estado.mapa.removeLayer(estado.camadaRota);
    estado.camadaRota = null;
  }

  // Desenha o trajeto
  const coords = (estado.rotaAtual.pontos || []).map(
    (p) => [p.lat, p.lng]
  );

  if (coords.length > 1) {
    estado.camadaRota = window.L.polyline(coords, {
      color: "#1b4d38",
      weight: 4,
      dashArray: "6, 8"
    }).addTo(estado.mapa);
  }

  // Atualiza os pontos de referência
  estado.camadaRefs.forEach((layer) => {
    estado.mapa.removeLayer(layer);
  });

  estado.camadaRefs = (estado.rotaAtual.referencias || []).map((ref) =>
    window.L.circleMarker([ref.lat, ref.lng], {
      radius: 6,
      color: "#143d2b",
      fillColor: "#e3d2b4",
      fillOpacity: 1
    })
      .addTo(estado.mapa)
      .bindPopup(ref.nome)
  );

  // Atualiza o marcador do ônibus
  if (!estado.marcadorOnibus) {
    estado.marcadorOnibus = window.L.marker([
      estado.posicaoOnibus.lat,
      estado.posicaoOnibus.lng
    ]).addTo(estado.mapa);
  } else {
    estado.marcadorOnibus.setLatLng([
      estado.posicaoOnibus.lat,
      estado.posicaoOnibus.lng
    ]);
  }

  estado.marcadorOnibus.bindPopup(
    `${estado.rotaAtual.onibus.nome} (${estado.rotaAtual.onibus.codigo})`
  );

  // Atualiza o marcador do destino ou localização do usuário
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

  // Centraliza a visualização no ônibus
  estado.mapa.panTo([
    estado.posicaoOnibus.lat,
    estado.posicaoOnibus.lng
  ]);

  // Corrige as dimensões do mapa após abrir a tela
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
    el.trRef2.textContent = refs[1] ? `Próximo ao ${refs[1].nome}` : "";

    el.trState.textContent = estado.usandoGpsReal
      ? "GPS do dispositivo ativo"
      : "Simulação em andamento";

    el.trClock.textContent = `Última atualização: ${new Date().toLocaleTimeString(
      "pt-BR"
    )}`;

    atualizarMapa();
  }

  function avancarSimulacao() {
    const pontos = estado.rotaAtual.pontos || [];
    if (pontos.length === 0) return;

    estado.indiceTrajeto = (estado.indiceTrajeto + 1) % pontos.length;
    estado.posicaoOnibus = {
      lat: pontos[estado.indiceTrajeto].lat,
      lng: pontos[estado.indiceTrajeto].lng
    };
    atualizarTelaTempoReal();
  }

  function iniciarSimulacao() {
    pararSimulacao();
    estado.timerSimulacao = window.setInterval(avancarSimulacao, 5000);
  }

  function pararSimulacao() {
    if (estado.timerSimulacao) {
      window.clearInterval(estado.timerSimulacao);
      estado.timerSimulacao = null;
    }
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

  function abrirTempoReal() {
    el.telaFicha.classList.add("tei-oculto");
    el.telaTempoReal.classList.remove("tei-oculto");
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
    const novaRota = rotasNormalizadas.find((r) => r.id === Number(e.target.value));
    if (!novaRota) return;
    estado.rotaAtual = novaRota;
    popularPontosDaRota();
    resetarPosicaoOnibus();
    renderizarTelaFicha();
    if (!el.telaTempoReal.classList.contains("tei-oculto")) {
      atualizarTelaTempoReal();
    }
  });

  el.selectPonto?.addEventListener("change", (e) => {
    const novoPonto = estado.rotaAtual.pontos.find(
      (p) => p.id === Number(e.target.value)
    );
    if (!novoPonto) return;
    estado.pontoSelecionado = novoPonto;
    renderizarTelaFicha();
    if (!el.telaTempoReal.classList.contains("tei-oculto")) {
      atualizarTelaTempoReal();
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
    solicitarGeolocalizacao();
  });

  popularPontosDaRota();
  resetarPosicaoOnibus();
  renderizarTelaFicha();
})();