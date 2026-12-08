/**
 * Repertório do louvor (SARA): aumenta e diminui a letra da cifra (lembrado no aparelho)
 * abre a impressão das cifras do culto, pede confirmação ao remover e busca pessoas.
 */

import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";
import "./louvor.css";

const CHAVE_FONTE = "sara-louvor-fonte";
const MINIMO = 0.7;
const MAXIMO = 1.6;

function aplicarFonte(tamanho) {
  document.documentElement.style.setProperty("--louvor-fonte", `${tamanho}rem`);
}

function iniciarFonte() {
  const botoes = document.querySelectorAll("[data-louvor-fonte]");
  if (botoes.length === 0) return;
  let tamanho = Number.parseFloat(localStorage.getItem(CHAVE_FONTE) || "0.95");
  if (!Number.isFinite(tamanho)) tamanho = 0.95;
  aplicarFonte(tamanho);
  for (const botao of botoes) {
    botao.addEventListener("click", () => {
      const passo = Number.parseFloat(botao.dataset.louvorFonte);
      tamanho = Math.min(MAXIMO, Math.max(MINIMO, Math.round((tamanho + passo) * 100) / 100));
      localStorage.setItem(CHAVE_FONTE, String(tamanho));
      aplicarFonte(tamanho);
    });
  }
}

function iniciarImpressao() {
  for (const botao of document.querySelectorAll("[data-louvor-imprimir]")) {
    botao.addEventListener("click", () => window.print());
  }
}

iniciarFonte();
iniciarImpressao();
initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(() => initAllPersonSelects());
} else {
  document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
}
