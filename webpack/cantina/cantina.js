/**
 * Cantina (SARA): botão de imprimir a comanda e impressão automática ao abrir (?imprimir=1).
 */

import "./comanda.css";

document.querySelectorAll("[data-sara-imprimir]").forEach((botao) => {
  botao.addEventListener("click", () => window.print());
});

if (document.body.dataset.saraAutoImprimir === "1") {
  window.addEventListener("load", () => window.print());
}
