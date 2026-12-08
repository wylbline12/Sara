/** Aba "Indisponíveis" da página do ministério: avisos das pessoas do banco de voluntários. */

import {
  criarIndisponibilidadeNoMinisterio,
  listarIndisponibilidadesDoMinisterio,
  removerIndisponibilidadeNoMinisterio,
} from "../escala-api";
import { montarIndisponibilidades } from "./indisponibilidades";

export function ligarAbaIndisponiveis(ministerioId: number): void {
  const aba = document.getElementById("nav-item-indisponiveis");
  const container = document.getElementById("volunteer-indisponiveis");
  if (!aba || !container) {
    return;
  }
  let componente: { carregar(): Promise<void> } | null = null;
  aba.addEventListener("shown.bs.tab", () => {
    componente ??= montarIndisponibilidades(container, "aviso-ministerio", {
      comPessoa: true,
      listar: () => listarIndisponibilidadesDoMinisterio(ministerioId),
      criar: (dados) => criarIndisponibilidadeNoMinisterio(ministerioId, dados),
      remover: (aviso) => removerIndisponibilidadeNoMinisterio(ministerioId, aviso.id),
    });
    void componente.carregar();
  });
}
