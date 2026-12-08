/**
 * Conflitos no diálogo de escalar: ao escolher a pessoa, pergunta ao motor de conflitos
 * e mostra bloqueios e alertas. Havendo bloqueio, pede a justificativa que o servidor
 * exige para escalar mesmo assim.
 */

import { errorMessage } from "../api";
import { type Conflito, verificarConflitos } from "../escala-api";
import { escapeHtml } from "./ui";

let consulta = 0;

function el<T extends HTMLElement>(id: string): T | null {
  return document.getElementById(id) as T | null;
}

export function limparConflitos(): void {
  consulta++;
  el("assign-escala-conflitos")?.classList.add("d-none");
  el("assign-justificativa-bloco")?.classList.add("d-none");
  const texto = el<HTMLTextAreaElement>("assign-justificativa");
  if (texto) {
    texto.value = "";
  }
}

function desenhar(conflitos: Conflito[]): void {
  const lista = el("assign-escala-conflitos-lista");
  if (!lista) {
    return;
  }
  const bloqueios = conflitos.filter((c) => c.severidade === "bloqueio");
  lista.innerHTML = conflitos
    .map((c) => {
      const bloqueia = c.severidade === "bloqueio";
      return `<li class="alert ${bloqueia ? "alert-danger" : "alert-warning"} py-2 mb-2">
        <i class="fa-solid ${bloqueia ? "fa-ban" : "fa-triangle-exclamation"} me-1" aria-hidden="true"></i>
        <strong>${escapeHtml(bloqueia ? i18next.t("Bloqueia:") : i18next.t("Atenção:"))}</strong>
        ${escapeHtml(c.mensagem)}
      </li>`;
    })
    .join("");
  el("assign-escala-conflitos")?.classList.toggle("d-none", conflitos.length === 0);
  el("assign-justificativa-bloco")?.classList.toggle("d-none", bloqueios.length === 0);
}

export function mostrarConflitos(ocorrenciaId: number, pessoaId: number | null): void {
  limparConflitos();
  if (pessoaId === null) {
    return;
  }
  const minha = consulta;
  verificarConflitos(ocorrenciaId, pessoaId)
    .then((resposta) => {
      if (minha === consulta) {
        desenhar(resposta.conflitos);
      }
    })
    .catch((e: unknown) => {
      if (minha === consulta) {
        desenhar([
          {
            regra: "erro",
            severidade: "alerta",
            mensagem: errorMessage(e, i18next.t("Não foi possível verificar os conflitos desta pessoa.")),
          },
        ]);
      }
    });
}

/** A justificativa digitada, quando o diálogo a pediu. */
export function justificativaDigitada(): string | undefined {
  const bloco = el("assign-justificativa-bloco");
  const texto = el<HTMLTextAreaElement>("assign-justificativa")?.value.trim() ?? "";

  return bloco && !bloco.classList.contains("d-none") && texto !== "" ? texto : undefined;
}
