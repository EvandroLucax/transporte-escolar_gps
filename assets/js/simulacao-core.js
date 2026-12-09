window.TEISimulacaoCore = (() => {
  function calcularDistanciaKm(a, b) {
    if (!a || !b || typeof a.lat !== "number" || typeof b.lat !== "number") {
      return 0;
    }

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

  
function normalizarRota(rotaBruta, indexRota = 0) {
  const pontosOriginais = Array.isArray(rotaBruta?.pontos)
    ? rotaBruta.pontos
    : Array.isArray(rotaBruta?.stops)
      ? rotaBruta.stops
      : [];

  const pontos = pontosOriginais
    .map((p, idx) => {
      const latitude = p.latitude ?? p.lat;
      const longitude = p.longitude ?? p.lng;

      return {
        id: Number(p.id ?? idx + 1),
        nome: p.nome || p.name || `Ponto ${idx + 1}`,
        referencia: p.referencia || p.reference || "",
        ordem: Number(p.ordem ?? p.order ?? idx + 1),
        lat: latitude !== null && latitude !== undefined
          ? Number(latitude)
          : null,
        lng: longitude !== null && longitude !== undefined
          ? Number(longitude)
          : null
      };
    })
    .sort((a, b) => a.ordem - b.ordem);

  const listaOnibus = Array.isArray(rotaBruta?.onibus)
    ? rotaBruta.onibus
    : Array.isArray(rotaBruta?.buses)
      ? rotaBruta.buses
      : [];

  const primeiroBus = listaOnibus[0] || {};
  const primeiroPonto = pontos[0];
  const ultimoPonto = pontos[pontos.length - 1];

  const origem = rotaBruta?.origem || primeiroPonto?.nome || "Origem";
  const destino = rotaBruta?.destino || ultimoPonto?.nome || "Destino";

  const referenciasBanco = Array.isArray(rotaBruta?.referencias)
    ? rotaBruta.referencias
    : [];

  const referencias =
    referenciasBanco.length > 0
      ? referenciasBanco.map((r, i) => ({
          nome: r.nome || `Referência ${i + 1}`,
          categoria: r.categoria || "geral",
          lat: Number(r.latitude ?? r.lat),
          lng: Number(r.longitude ?? r.lng)
        })).filter((r) =>
          Number.isFinite(r.lat) && Number.isFinite(r.lng)
        )
      : pontos
          .filter((p) =>
            p.referencia &&
            Number.isFinite(p.lat) &&
            Number.isFinite(p.lng)
          )
          .map((p) => ({
            nome: p.referencia,
            categoria: "ponto",
            lat: p.lat,
            lng: p.lng
          }));

  return {
    id: Number(rotaBruta?.id ?? indexRota + 1),
    nome: rotaBruta?.nome || rotaBruta?.name || "Rota Escolar",
    regiao: rotaBruta?.regiao || rotaBruta?.region || "",
    duracaoMin: Math.max(
      Number(rotaBruta?.duracao_min ?? rotaBruta?.duration ?? 14),
      1
    ),
    origem,
    destino,
    sentido: rotaBruta?.sentido || `${origem} → ${destino}`,

    onibus: {
      id: Number(primeiroBus.id ?? 1),
      codigo: primeiroBus.codigo || primeiroBus.code || "200AB",
      nome:
        primeiroBus.nome_exibicao ||
        primeiroBus.nome ||
        primeiroBus.codigo ||
        "Ônibus Escolar",
      latInicial:
        primeiroBus.lat_atual !== null &&
        primeiroBus.lat_atual !== undefined
          ? Number(primeiroBus.lat_atual)
          : primeiroPonto?.lat ?? 0,
      lngInicial:
        primeiroBus.lng_atual !== null &&
        primeiroBus.lng_atual !== undefined
          ? Number(primeiroBus.lng_atual)
          : primeiroPonto?.lng ?? 0
    },

    motorista: {
      nome:
        primeiroBus.motorista_nome ||
        rotaBruta?.motorista?.nome ||
        "Motorista não vinculado",
      matricula:
        primeiroBus.motorista_matricula ||
        primeiroBus.motorista_id ||
        rotaBruta?.motorista?.matricula ||
        "---",
      foto:
        primeiroBus.motorista_foto ||
        rotaBruta?.motorista?.foto ||
        ""
    },

    pontos,
    referencias
  };
}


  function calcularEstimativa(posicaoOnibus, destino, rota) {
  const pontos = rota.pontos || [];

  let distanciaRestanteKm = 0;
  let distanciaTotalKm = 0;

  const indiceDestino = pontos.findIndex(
    (p) => p.id === destino?.id
  );

  if (pontos.length > 1 && indiceDestino >= 0) {
    let indiceMaisProximo = 0;
    let menorDistancia = Infinity;

    pontos.forEach((p, i) => {
      const distancia = calcularDistanciaKm(posicaoOnibus, p);

      if (distancia < menorDistancia) {
        menorDistancia = distancia;
        indiceMaisProximo = i;
      }
    });

    for (let i = 0; i < indiceDestino; i++) {
      distanciaTotalKm += calcularDistanciaKm(
        pontos[i],
        pontos[i + 1]
      );
    }

    if (indiceMaisProximo <= indiceDestino) {
      distanciaRestanteKm = calcularDistanciaKm(
        posicaoOnibus,
        pontos[indiceMaisProximo]
      );

      for (let i = indiceMaisProximo; i < indiceDestino; i++) {
        distanciaRestanteKm += calcularDistanciaKm(
          pontos[i],
          pontos[i + 1]
        );
      }
    } else {
      distanciaRestanteKm = calcularDistanciaKm(
        posicaoOnibus,
        destino
      );
    }
  } else {
    distanciaRestanteKm = calcularDistanciaKm(
      posicaoOnibus,
      destino
    );

    for (let i = 0; i < pontos.length - 1; i++) {
      distanciaTotalKm += calcularDistanciaKm(
        pontos[i],
        pontos[i + 1]
      );
    }
  }

  let minutos;

  if (distanciaTotalKm > 0.05) {
    minutos = Math.max(
      1,
      Math.round(
        (distanciaRestanteKm / distanciaTotalKm) *
        rota.duracaoMin
      )
    );
  } else {
    minutos = Math.max(
      1,
      Math.round((distanciaRestanteKm / 24) * 60 + 1)
    );
  }

  const chegada = new Date(Date.now() + minutos * 60000);

  const horaFormatada = chegada.toLocaleTimeString("pt-BR", {
    hour: "2-digit",
    minute: "2-digit"
  });

  return {
    minutos,
    horaFormatada,
    distanciaRestanteKm
  };
}

  function ordenarReferenciasProximas(posicaoOnibus, referencias) {
    return [...(referencias || [])]
      .map((ref) => ({
        ...ref,
        distanciaKm: calcularDistanciaKm(posicaoOnibus, ref)
      }))
      .sort((a, b) => a.distanciaKm - b.distanciaKm);
  }

  return {
    calcularDistanciaKm,
    normalizarRota,
    calcularEstimativa,
    ordenarReferenciasProximas
  };
})();