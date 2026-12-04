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
    const baseLat = -5.8194 + indexRota * 0.015;
    const baseLng = -46.1386 + indexRota * 0.012;

    const pontosOriginais = Array.isArray(rotaBruta?.pontos)
      ? rotaBruta.pontos
      : Array.isArray(rotaBruta?.stops)
        ? rotaBruta.stops
        : [];

    const pontos = pontosOriginais.map((p, idx) => ({
      id: Number(p.id ?? idx + 1),
      nome: p.nome || p.name || `Ponto ${idx + 1}`,
      referencia: p.referencia || p.reference || "",
      ordem: Number(p.ordem ?? p.order ?? idx + 1),
      lat: p.latitude !== undefined && p.latitude !== null
        ? Number(p.latitude)
        : p.lat !== undefined && p.lat !== null
          ? Number(p.lat)
          : baseLat + idx * 0.0055,
      lng: p.longitude !== undefined && p.longitude !== null
        ? Number(p.longitude)
        : p.lng !== undefined && p.lng !== null
          ? Number(p.lng)
          : baseLng + idx * 0.0038
    }));

    const listaOnibus = Array.isArray(rotaBruta?.onibus)
      ? rotaBruta.onibus
      : Array.isArray(rotaBruta?.buses)
        ? rotaBruta.buses
        : [];

    const primeiroBus = listaOnibus[0] || {};
    const primeiroPonto = pontos[0] || { lat: baseLat, lng: baseLng, nome: "Origem" };
    const ultimoPonto = pontos[pontos.length - 1] || {
      lat: baseLat + 0.016,
      lng: baseLng + 0.011,
      nome: "Destino"
    };

    const origem = rotaBruta?.origem || primeiroPonto.nome || "UFMA";
    const destino = rotaBruta?.destino || ultimoPonto.nome || "IFMA";

    const referenciasBanco = Array.isArray(rotaBruta?.referencias)
      ? rotaBruta.referencias
      : [];

    const referencias =
      referenciasBanco.length > 0
        ? referenciasBanco.map((r, i) => ({
            nome: r.nome || `Referência ${i + 1}`,
            categoria: r.categoria || "geral",
            lat: Number(r.latitude ?? r.lat ?? primeiroPonto.lat),
            lng: Number(r.longitude ?? r.lng ?? primeiroPonto.lng)
          }))
        : pontos
            .filter((p) => p.referencia)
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
      duracaoMin: Math.max(Number(rotaBruta?.duracao_min ?? rotaBruta?.duration ?? 14), 1),
      origem,
      destino,
      sentido: rotaBruta?.sentido || `${origem} → ${destino}`,
      onibus: {
        id: Number(primeiroBus.id ?? 1),
        codigo: primeiroBus.codigo || primeiroBus.code || "200AB",
        nome: primeiroBus.nome_exibicao || primeiroBus.nome || primeiroBus.codigo || "Ônibus 200AB",
        latInicial:
          primeiroBus.lat_atual !== undefined && primeiroBus.lat_atual !== null
            ? Number(primeiroBus.lat_atual)
            : primeiroPonto.lat,
        lngInicial:
          primeiroBus.lng_atual !== undefined && primeiroBus.lng_atual !== null
            ? Number(primeiroBus.lng_atual)
            : primeiroPonto.lng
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
    let distanciaTotalKm = 0;

    for (let i = 0; i < pontos.length - 1; i++) {
      distanciaTotalKm += calcularDistanciaKm(pontos[i], pontos[i + 1]);
    }

    const distanciaRestanteKm = calcularDistanciaKm(posicaoOnibus, destino);
    let minutos;

    if (distanciaTotalKm > 0.05) {
      const proporcao = Math.min(distanciaRestanteKm / distanciaTotalKm, 1.5);
      minutos = Math.max(1, Math.round(proporcao * rota.duracaoMin));
    } else {
      minutos = Math.max(1, Math.round((distanciaRestanteKm / 24) * 60 + 1));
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