/** Portal → Voluntariado → "Quando não posso": os avisos do próprio voluntário. */

import { montarIndisponibilidades } from "../ministries/components/indisponibilidades";
import {
  criarMinhaIndisponibilidade,
  listarMinhasIndisponibilidades,
  removerMinhaIndisponibilidade,
} from "../ministries/escala-api";

function init(): void {
  const container = document.getElementById("volunteer-indisponibilidades");
  if (!container) {
    return;
  }
  void montarIndisponibilidades(container, "meus-avisos", {
    comPessoa: false,
    listar: listarMinhasIndisponibilidades,
    criar: criarMinhaIndisponibilidade,
    remover: (aviso) => removerMinhaIndisponibilidade(aviso.id),
  }).carregar();
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(init);
} else {
  document.addEventListener("DOMContentLoaded", init);
}
