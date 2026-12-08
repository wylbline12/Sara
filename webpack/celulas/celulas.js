/**
 * Células (SARA): escolher líder e anfitrião pelo nome, o formulário do relatório semanal e o
 * mapa das células.
 */

import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";
import L from "../leaflet-global";
import { escapeHtml } from "../ministries/components/ui";
import { iniciarRelatorioDaCelula } from "./relatorio-da-celula";

const t = (texto, opcoes) => window.i18next.t(texto, opcoes);

function mapa() {
  const elemento = document.getElementById("celulasNoMapa");
  const config = window.CRM?.celulasMapa;
  if (!elemento || !config) return;

  const centro = config.igreja
    ? [config.igreja.lat, config.igreja.lng]
    : config.pontos.length > 0
      ? [config.pontos[0].lat, config.pontos[0].lng]
      : [-15.78, -47.93];
  const mapa = L.map(elemento).setView(centro, config.zoom);
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
  }).addTo(mapa);

  const limites = [];
  if (config.igreja) {
    const icone = L.icon({
      iconUrl: `${window.CRM?.root ?? ""}/skin/icons/church.png`,
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
    L.marker([config.igreja.lat, config.igreja.lng], { icon: icone, title: config.igreja.nome })
      .bindTooltip(escapeHtml(config.igreja.nome))
      .addTo(mapa);
    limites.push([config.igreja.lat, config.igreja.lng]);
  }

  const marcadores = new Map();
  config.pontos.forEach((ponto) => {
    const detalhe = [
      `${ponto.dia}, ${ponto.horario}`,
      ponto.bairro,
      ponto.lider ? t("Líder: {{nome}}", { nome: ponto.lider }) : "",
    ]
      .filter(Boolean)
      .map((linha) => `<div class="small">${escapeHtml(linha)}</div>`)
      .join("");
    const marcador = L.marker([ponto.lat, ponto.lng], { title: ponto.nome })
      .bindPopup(
        `<a class="fw-bold" href="${escapeHtml(config.url + ponto.id)}">${escapeHtml(ponto.nome)}</a>${detalhe}`,
      )
      .addTo(mapa);
    marcadores.set(ponto.id, marcador);
    limites.push([ponto.lat, ponto.lng]);
  });

  if (limites.length > 1) {
    mapa.fitBounds(L.latLngBounds(limites), { padding: [32, 32], maxZoom: 15 });
  }

  document.querySelectorAll("#celulasLegenda [data-ponto]").forEach((item) => {
    item.addEventListener("mouseenter", () => marcadores.get(Number(item.dataset.ponto))?.openPopup());
  });
}

function iniciar() {
  initAllPersonSelects({}, document.getElementById("celulaFormulario") ?? document);
  iniciarRelatorioDaCelula(document.getElementById("celulaRelatorio"));
  mapa();
}

initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
