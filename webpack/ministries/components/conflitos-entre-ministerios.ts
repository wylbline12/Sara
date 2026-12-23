/**
 * Lista de pessoas já escaladas em dois ministérios ao mesmo tempo. Usada no painel de
 * escalas e na página da ocorrência.
 */

import type { ConflitoEntreMinisterios, LadoDoConflito } from "../escala-api";
import { escapeAttribute, escapeHtml, shortDate } from "./ui";

function lado(escala: LadoDoConflito, ocorrenciaAtual: number | null): string {
  const raiz = window.CRM?.root ?? "";
  const texto = escapeHtml(escala.descricao);
  const destino =
    escala.ocorrenciaId === ocorrenciaAtual
      ? `<span class="fw-medium">${texto}</span> <span class="badge bg-secondary-lt">${escapeHtml(i18next.t("esta escala"))}</span>`
      : escala.podeAbrir
        ? `<a href="${escapeAttribute(`${raiz}/ministries/occurrences/${escala.ocorrenciaId}`)}">${texto}</a>`
        : texto;
  const detalhes = [escala.posicao, escala.status === "pending" ? i18next.t("Ainda não respondeu") : ""].filter(
    (parte) => parte !== "",
  );

  return `<li class="sara-conflito-lado" data-occurrence-id="${escala.ocorrenciaId}">${destino}${
    detalhes.length === 0 ? "" : ` <span class="text-body-secondary">· ${escapeHtml(detalhes.join(" · "))}</span>`
  }</li>`;
}

export function rotuloDoConflito(conflito: ConflitoEntreMinisterios): string {
  return conflito.mesmoHorario
    ? i18next.t("Escalado(a) em dois ministérios no mesmo horário")
    : i18next.t("Escalado(a) em dois ministérios no mesmo dia, sem horário para comparar");
}

/** Itens de `.list-group`, um por conflito. */
export function itensDeConflito(conflitos: ConflitoEntreMinisterios[], ocorrenciaAtual: number | null = null): string {
  const raiz = window.CRM?.root ?? "";

  return conflitos
    .map((c) => {
      const bloqueia = c.severidade === "bloqueio";

      return `<div class="list-group-item sara-conflito" data-person-id="${c.pessoaId}" data-severidade="${escapeAttribute(c.severidade)}">
        <div class="d-flex flex-wrap gap-2 align-items-start justify-content-between">
          <div class="min-w-0">
            <i class="fa-solid ${bloqueia ? "fa-ban text-danger" : "fa-triangle-exclamation text-warning"} me-1" aria-hidden="true"></i>
            <a class="fw-bold" href="${escapeAttribute(`${raiz}/people/view/${c.pessoaId}`)}">${escapeHtml(c.pessoa)}</a>
            <span class="text-body-secondary small ms-1">${escapeHtml(shortDate(c.data))}</span>
            <div class="small">${escapeHtml(rotuloDoConflito(c))}</div>
          </div>
          <span class="badge ${bloqueia ? "bg-danger-lt text-danger" : "bg-warning-lt text-warning"} text-nowrap">${escapeHtml(
            c.mesmoHorario ? i18next.t("Mesmo horário") : i18next.t("Mesmo dia"),
          )}</span>
        </div>
        <ul class="list-unstyled small mb-0 mt-1 ps-4">${c.escalas.map((e) => lado(e, ocorrenciaAtual)).join("")}</ul>
      </div>`;
    })
    .join("");
}
