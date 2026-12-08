import "leaflet/dist/leaflet.css";
import L from "../leaflet-global";

function texto(valor) {
  const span = document.createElement("span");
  span.textContent = valor;
  return span;
}

function popup(ponto) {
  const div = document.createElement("div");
  const nome = document.createElement("strong");
  nome.textContent = ponto.nome;
  div.append(nome, document.createElement("br"), texto(`${ponto.dia} · ${ponto.horario}`));
  if (ponto.bairro) {
    div.append(document.createElement("br"), texto(ponto.bairro));
  }
  return div;
}

function desenhar(el) {
  let pontos = [];
  try {
    pontos = JSON.parse(el.dataset.pontos || "[]");
  } catch {
    return;
  }
  if (pontos.length === 0) {
    return;
  }
  const cor = getComputedStyle(el).getPropertyValue("--site-cor-forte").trim() || "#9a37b2";
  const mapa = L.map(el, { scrollWheelZoom: false });
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 17,
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
  }).addTo(mapa);
  const limites = [];
  for (const ponto of pontos) {
    const centro = [ponto.lat, ponto.lng];
    L.circle(centro, { radius: 600, color: cor, weight: 2, fillColor: cor, fillOpacity: 0.25 })
      .bindPopup(popup(ponto))
      .addTo(mapa);
    limites.push(centro);
  }
  if (limites.length === 1) {
    mapa.setView(limites[0], 14);
  } else {
    mapa.fitBounds(limites, { padding: [40, 40], maxZoom: 14 });
  }
}

for (const el of document.querySelectorAll(".site-celulas-mapa[data-pontos]")) {
  desenhar(el);
}
