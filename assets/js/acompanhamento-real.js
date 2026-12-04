(() => {
  const fallbackDados = {
    onibus: {
      nome: "Ônibus 200AB",
      codigo: "458-B",
      duracaoRotaMin: 14,
      posicaoInicial: { lat: -2.5565, lng: -44.3085 }
    },
    motorista: {
      nome: "Carlos Silva",
      matricula: "8842",
      foto: ""
    },
    rota: {
      origem: "UFMA",
      destino: "IFMA",
      sentido: "UFMA → IFMA"
    },
    pontoEmbarque: {
      nome: "Ponto de Embarque",
      lat: -2.5360,
      lng: -44.2960
    },
    trajeto: [
      { nome: "Saída UFMA", lat: -2.5565, lng: -44.3085 },
      { nome: "Av. Principal", lat: -2.5510, lng: -44.3045 },
      { nome: "Trecho Central", lat: -2.5450, lng: -44.3010 },
      { nome: "Chegada IFMA", lat: -2.5360, lng: -44.2960 }
    ],
    referencias: [
      { nome: "Delegacia", categoria: "delegacia", lat: -2.5465, lng: -44.3025 },
      { nome: "Supermercado Ideal", categoria: "supermercado", lat: -2.5415, lng: -44.2988 }
    ]
  };

  const dados = window.TEI_ACOMPANHAMENTO_DATA || fallbackDados;

  const estado = {
    indiceTrajeto: 0,
    posicaoOnibus: { ...dados.onibus.posicaoInicial },
    posicaoUsuario: null,
    usandoGpsReal: false,
    timerSimulacao: null,
    watchId: null,
    mapa: null,
    marcadorOnibus: null,
    marcadorDestino: null,
    linhaRota: null
  };

  const el = {
    telaFicha: document.getElementById("tela-ficha"),
    telaTempoReal: document.getElementById("tela-tempo-real"),
    btnVerTempoReal: document.getElementById("btn-ver-tempo-real"),
    btnVoltar: document.getElementById("btn-voltar"),
    btnAtualizar: document.getElementById("btn-atualizar"),

    fichaOnibusNome: document.getElementById("ficha-onibus-nome"),
    fichaOnibusCodigo: document.getElementById("ficha-onibus-codigo"),
    fichaMotoristaNome: document.getElementById("ficha-motorista-nome"),
    fichaMotoristaMatricula: document.getElementById("ficha-motorista-matricula"),
    fichaMotoristaFoto: document.getElementById("ficha-motorista-foto"),
    fichaRotaOrigem: document.getElementById("ficha-rota-origem"),
    fichaRotaDestino: document.getElementById("ficha-rota-destino"),
    fichaEstimativaHora: document.getElementById("ficha-estimativa-hora"),
    fichaPontoEmbarque: document.getElementById("ficha-ponto-embarque"),

    trBadgeOnibus: document.getElementById("tr-badge-onibus"),
    trMinutos: document.getElementById("tr-minutos"),
    trHoraChegada: document.getElementById("tr-hora-chegada"),
    trSentido: document.getElementById("tr-sentido"),
    trRef1: document.getElementById("tr-ref-1"),
    trRef2: document.getElementById("tr-ref-2"),
    trStatusSinal: document.getElementById("tr-status-sinal"),
    trMapa: document.getElementById("tr-mapa"),
    trMapaFallback: document.getElementById("tr-mapa-fallback"),
    trMarcadorEsquema: document.getElementById("tr-marcador-esquema"),
    trEsquemaPontos: document.getElementById("tr-esquema-pontos")
  };

  function calcularDistanciaKm(a, b) {
    const R = 6371;
    const dLat = ((b.lat - a.lat) * Math.PI) / 180;
    const dLng = ((b.lng - a.lng) * Math.PI) / 180;
    const lat1 = (a.lat * Math.PI) / 180;
    const lat2 = (b.lat * Math.PI) / 180;

    const h =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);

    return 2 * R * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
  }

  function calcularEstimativa(posicaoOnibus, destino) {
    const pontos = dados.trajeto || [];
    let distanciaTotalKm = 0;

    for (let i = 0; i < pontos.length - 1; i++) {
      distanciaTotalKm += calcularDistanciaKm(pontos[i], pontos[i + 1]);
    }

    const distanciaRestanteKm = calcularDistanciaKm(posicaoOnibus, destino);
    const duracaoBase = Math.max(Number(dados.onibus.duracaoRotaMin) || 12, 1);

    let minutos;
    if (distanciaTotalKm > 0.05) {
      const proporcao = Math.min(distanciaRestanteKm / distanciaTotalKm, 1.5);
      minutos = Math.max(1, Math.round(proporcao * duracaoBase));
    } else {
      minutos = Math.max(1, Math.round((distanciaRestanteKm / 24) * 60 + 1));
    }

    const chegada = new Date(Date.now() + minutos * 60000);
    const horaFormatada = chegada.toLocaleTimeString("pt-BR", {
      hour: "2-digit",
      minute: "2-digit"
    });

    return { minutos, horaFormatada };
  }

  function obterReferenciasProximas(posicaoOnibus) {
    return [...(dados.referencias || [])]
      .map((ref) => ({
        ...ref,
        distanciaKm: calcularDistanciaKm(posicaoOnibus, ref)
      }))
      .sort((a, b) => a.distanciaKm - b.distanciaKm);
  }

  function renderizarTelaFicha() {
    const destinoInicial = dados.pontoEmbarque;
    const est = calcularEstimativa(estado.posicaoOnibus, destinoInicial);

    el.fichaOnibusNome.textContent = dados.onibus.nome;
    el.fichaOnibusCodigo.textContent = `Código: ${dados.onibus.codigo}`;
    el.fichaMotoristaNome.textContent = `Motorista: ${dados.motorista.nome}`;
    el.fichaMotoristaMatricula.textContent = `Matrícula: ${dados.motorista.matricula}`;

    if (dados.motorista.foto) {
      el.fichaMotoristaFoto.src = dados.motorista.foto;
    }

    el.fichaRotaOrigem.textContent = dados.rota.origem;
    el.fichaRotaDestino.textContent = dados.rota.destino;
    el.fichaPontoEmbarque.textContent = `Ponto: ${dados.pontoEmbarque.nome}`;
    el.fichaEstimativaHora.textContent = est.horaFormatada;
  }

  function atualizarMapa() {
    const destino = estado.posicaoUsuario || dados.pontoEmbarque;

    if (typeof window.L !== "undefined") {
      el.trMapa.classList.remove("tei-oculto");
      el.trMapaFallback.classList.add("tei-oculto");

      if (!estado.mapa) {
        estado.mapa = window.L.map("tr-mapa").setView(
          [estado.posicaoOnibus.lat, estado.posicaoOnibus.lng],
          14
        );

        window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          attribution: "© OpenStreetMap"
        }).addTo(estado.mapa);

        if (Array.isArray(dados.trajeto) && dados.trajeto.length > 1) {
          const coords = dados.trajeto.map((p) => [p.lat, p.lng]);
          estado.linhaRota = window.L.polyline(coords, {
            color: "#1b4d38",
            weight: 4,
            dashArray: "6, 8"
          }).addTo(estado.mapa);
        }

        (dados.referencias || []).forEach((ref) => {
          window.L.circleMarker([ref.lat, ref.lng], {
            radius: 6,
            color: "#143d2b",
            fillColor: "#e3d2b4",
            fillOpacity: 1
          })
            .addTo(estado.mapa)
            .bindPopup(ref.nome);
        });
      }

      if (!estado.marcadorOnibus) {
        estado.marcadorOnibus = window.L.marker([
          estado.posicaoOnibus.lat,
          estado.posicaoOnibus.lng
        ])
          .addTo(estado.mapa)
          .bindPopup(`${dados.onibus.nome} (${dados.onibus.codigo})`);
      } else {
        estado.marcadorOnibus.setLatLng([
          estado.posicaoOnibus.lat,
          estado.posicaoOnibus.lng
        ]);
      }

      if (!estado.marcadorDestino) {
        estado.marcadorDestino = window.L.circleMarker([destino.lat, destino.lng], {
          radius: 7,
          color: "#c96a38",
          fillColor: "#c96a38",
          fillOpacity: 0.9
        })
          .addTo(estado.mapa)
          .bindPopup(estado.usandoGpsReal ? "Sua localização (GPS)" : dados.pontoEmbarque.nome);
      } else {
        estado.marcadorDestino.setLatLng([destino.lat, destino.lng]);
      }

      estado.mapa.panTo([estado.posicaoOnibus.lat, estado.posicaoOnibus.lng]);
      setTimeout(() => estado.mapa.invalidateSize(), 100);
    } else {
      el.trMapa.classList.add("tei-oculto");
      el.trMapaFallback.classList.remove("tei-oculto");
      el.trMarcadorEsquema.textContent = `${dados.onibus.nome} (${dados.onibus.codigo})`;

      const refs = obterReferenciasProximas(estado.posicaoOnibus);
      el.trEsquemaPontos.innerHTML = [
        `<div class="tei-esquema-item"><strong>Ônibus:</strong> ${dados.onibus.nome} — ${dados.rota.sentido}</div>`,
        `<div class="tei-esquema-item"><strong>Embarque:</strong> ${
          estado.usandoGpsReal ? "Sua posição (GPS)" : dados.pontoEmbarque.nome
        }</div>`,
        ...refs.map(
          (r) =>
            `<div class="tei-esquema-item"><strong>Referência:</strong> ${r.nome} (${r.distanciaKm.toFixed(1)} km)</div>`
        )
      ].join("");
    }
  }

  function atualizarTelaTempoReal() {
    const destino = estado.posicaoUsuario || dados.pontoEmbarque;
    const est = calcularEstimativa(estado.posicaoOnibus, destino);
    const refs = obterReferenciasProximas(estado.posicaoOnibus);

    el.trBadgeOnibus.textContent = `${dados.onibus.nome} • Cód. ${dados.onibus.codigo}`;
    el.trMinutos.textContent = `${est.minutos} min`;
    el.trHoraChegada.textContent = est.horaFormatada;
    el.trSentido.textContent = dados.rota.sentido;

    el.trRef1.textContent = refs[0] ? `Próximo à ${refs[0].nome}` : "Sem referência cadastrada";
    el.trRef2.textContent = refs[1] ? `Próximo ao ${refs[1].nome}` : "";

    el.trStatusSinal.textContent = estado.usandoGpsReal
      ? "● GPS do dispositivo ativo"
      : "● Sinal ao vivo (simulação)";

    atualizarMapa();
  }

  function avancarSimulacao() {
    const pontos = dados.trajeto || [];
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
  }

  el.btnVerTempoReal.addEventListener("click", abrirTempoReal);
  el.btnVoltar.addEventListener("click", voltarParaFicha);
  el.btnAtualizar.addEventListener("click", () => {
    solicitarGeolocalizacao();
    avancarSimulacao();
  });

  renderizarTelaFicha();
})();