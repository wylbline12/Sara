/**
 * Células (SARA): escolher líder e anfitrião pelo nome, o formulário do relatório semanal e o
 * mapa das células.
 */

import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";
import L from "../leaflet-global";
import { escapeHtml } from "../ministries/components/ui";

const t = (texto, opcoes) => window.i18next.t(texto, opcoes);

function relatorio() {
  const formulario = document.getElementById("celulaRelatorio");
  if (!formulario) return;

  const doEncontro = document.getElementById("celulaDoEncontro");
  const aconteceu = () => formulario.querySelector('input[name="realizada"]:checked')?.value !== "0";
  formulario.querySelectorAll('input[name="realizada"]').forEach((radio) => {
    radio.addEventListener("change", () => {
      if (doEncontro) doEncontro.hidden = !aconteceu();
    });
  });

  const caixas = Array.from(formulario.querySelectorAll('input[name="presentes[]"]'));
  const contagem = document.getElementById("celulaContagem");
  const contar = () => {
    if (!contagem) return;
    const marcados = caixas.filter((caixa) => caixa.checked).length;
    contagem.textContent = t("{{presentes}} de {{total}} presentes", { presentes: marcados, total: caixas.length });
  };
  caixas.forEach((caixa) => {
    caixa.addEventListener("change", contar);
  });
  contar();

  document.getElementById("celulaMarcarTodos")?.addEventListener("click", () => {
    const todos = caixas.every((caixa) => caixa.checked);
    caixas.forEach((caixa) => {
      caixa.checked = !todos;
    });
    contar();
  });

  const consentimento = document.getElementById("celulaConsentiram");
  const exigirConsentimento = () => {
    if (!consentimento) return;
    const comNome = Array.from(formulario.querySelectorAll('input[name="visitante_nome[]"]')).some(
      (campo) => campo.value.trim() !== "",
    );
    consentimento.required = comNome && aconteceu();
  };
  formulario.addEventListener("input", exigirConsentimento);
  formulario.addEventListener("change", exigirConsentimento);

  const lista = document.getElementById("celulaVisitantes");
  const modelo = document.getElementById("celulaVisitanteModelo");
  document.getElementById("celulaMaisVisitante")?.addEventListener("click", () => {
    if (!lista || !modelo) return;
    const linha = modelo.content.firstElementChild?.cloneNode(true);
    if (!linha) return;
    const numero = lista.children.length + 1;
    const [nome, telefone] = Array.from(linha.querySelectorAll("input"));
    nome?.setAttribute("aria-label", t("Nome do visitante {{n}}", { n: numero }));
    telefone?.setAttribute("aria-label", t("Telefone do visitante {{n}}", { n: numero }));
    lista.appendChild(linha);
    nome?.focus();
  });
}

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
  relatorio();
  mapa();
}

initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
