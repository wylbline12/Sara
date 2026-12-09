/**
 * Financeiro (SARA): confirmações, os campos de repetição da conta nova e o botão de imprimir.
 */

import "./financeiro.css";
import { initConfirmForms } from "../common/confirm-forms";

initConfirmForms();

function atualizarRepeticao(form) {
  const escolhida = form.querySelector("[data-financeiro-repeticao]:checked")?.value ?? "unica";
  const quantas = form.querySelector("[data-financeiro-quantas]");
  const jaPaga = form.querySelector("[data-financeiro-ja-paga]");
  if (quantas) quantas.hidden = escolhida === "unica";
  if (jaPaga) jaPaga.hidden = escolhida !== "unica";
}

document.addEventListener("change", (event) => {
  const alvo = event.target;
  if (alvo.matches("[data-financeiro-repeticao]")) {
    atualizarRepeticao(alvo.form);
  }
  if (alvo.matches("[data-financeiro-ja-paga-caixa]")) {
    const forma = alvo.form.querySelector("[data-financeiro-forma]");
    if (forma) forma.hidden = !alvo.checked;
  }
});

document.addEventListener("click", (event) => {
  if (event.target.closest("[data-financeiro-imprimir]")) {
    window.print();
  }
});
