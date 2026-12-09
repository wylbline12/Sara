/**
 * Discipulado (SARA): editor de etapas da trilha (adicionar, remover, mudar a ordem), campos de
 * pessoa com busca, confirmações e o botão de imprimir do certificado.
 */

import "./discipulado.css";
import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";

function numerarEtapas(lista) {
  let numero = 0;
  for (const linha of lista.querySelectorAll(".discipulado-etapa-linha")) {
    numero += 1;
    const marca = linha.querySelector(".discipulado-numero");
    if (marca) marca.textContent = String(numero);
  }
}

function iniciarEditorDeEtapas() {
  const lista = document.getElementById("discipuladoEtapas");
  const modelo = document.getElementById("discipuladoEtapaModelo");
  const nova = document.getElementById("discipuladoNovaEtapa");
  if (!lista || !modelo || !nova) return;

  nova.addEventListener("click", () => {
    lista.appendChild(modelo.content.cloneNode(true));
    numerarEtapas(lista);
    lista.lastElementChild?.querySelector('input[name="etapa_nome[]"]')?.focus();
  });

  lista.addEventListener("click", (evento) => {
    const botao = evento.target.closest("[data-etapa]");
    if (!botao) return;
    const linha = botao.closest(".discipulado-etapa-linha");
    if (botao.dataset.etapa === "remover") {
      linha.remove();
      if (!lista.querySelector(".discipulado-etapa-linha")) {
        lista.appendChild(modelo.content.cloneNode(true));
      }
    } else if (botao.dataset.etapa === "subir" && linha.previousElementSibling) {
      lista.insertBefore(linha, linha.previousElementSibling);
      botao.focus();
    } else if (botao.dataset.etapa === "descer" && linha.nextElementSibling) {
      lista.insertBefore(linha.nextElementSibling, linha);
      botao.focus();
    }
    numerarEtapas(lista);
  });
  numerarEtapas(lista);

  const certificado = document.getElementById("trilhaCertificado");
  const texto = document.getElementById("trilhaTextoCertificado");
  if (certificado && texto) {
    const mostrar = () => {
      texto.hidden = !certificado.checked;
    };
    certificado.addEventListener("change", mostrar);
    mostrar();
  }
}

function iniciarImpressao() {
  for (const botao of document.querySelectorAll("[data-imprimir]")) {
    botao.addEventListener("click", () => window.print());
  }
}

iniciarEditorDeEtapas();
iniciarImpressao();

if (window.CRM) {
  initConfirmForms();
  if (window.CRM.onLocalesReady) {
    window.CRM.onLocalesReady(() => initAllPersonSelects());
  } else {
    document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
  }
}
