/**
 * Contribuições online (SARA): confirmar ações da tesouraria, copiar endereços e mostrar só os
 * campos do meio de pagamento escolhido.
 */

import { initConfirmForms } from "../common/confirm-forms";

function iniciarCopiar() {
  for (const botao of document.querySelectorAll("[data-copiar]")) {
    const campo = document.getElementById(botao.dataset.copiar);
    if (!campo) continue;
    botao.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(campo.value);
      } catch {
        campo.select();
        document.execCommand("copy");
      }
      window.CRM?.notify?.(window.i18next?.t("Copiado!") ?? "Copiado!", { type: "success", delay: 2000 });
    });
  }
}

function iniciarProvedor() {
  const opcoes = document.querySelectorAll('#contribuicoesProvedor input[name="provedor"]');
  if (opcoes.length === 0) return;
  const mostrar = () => {
    const escolhido =
      document.querySelector('#contribuicoesProvedor input[name="provedor"]:checked')?.value ?? "manual";
    for (const cartao of document.querySelectorAll("[data-provedor]")) {
      cartao.hidden = cartao.dataset.provedor !== escolhido;
    }
  };
  for (const opcao of opcoes) opcao.addEventListener("change", mostrar);
  mostrar();
}

initConfirmForms();
document.addEventListener("DOMContentLoaded", () => {
  iniciarCopiar();
  iniciarProvedor();
});
