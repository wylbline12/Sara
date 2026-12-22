/**
 * "Gerar escala" na aba Matriz: simula o preenchimento das vagas do período, mostra as
 * propostas (marcadas para publicar), as vagas que ficaram sem ninguém e a carga de cada
 * pessoa. Só "Publicar" grava, e cada proposta passa de novo pelas checagens do servidor.
 */

import { confirmAction } from "../../common/confirm-action";
import { copyText } from "../../common/copy-to-clipboard";
import { errorMessage, notifyError, notifySuccess, notifyWarning } from "../api";
import {
  publicarGerador,
  type RevisaoDaEscala,
  revisarGerador,
  type SimulacaoDeEscala,
  simularGerador,
} from "../escala-api";
import { escapeAttribute, escapeHtml, shortDate } from "./ui";

export interface Periodo {
  de: string;
  semanas: number;
}

function tabelaDePropostas(sim: SimulacaoDeEscala): string {
  if (sim.propostas.length === 0) {
    return `<p class="text-body-secondary mb-0">${escapeHtml(i18next.t("Nenhuma vaga para preencher no período."))}</p>`;
  }
  const linhas = sim.propostas
    .map((p, i) => {
      const alertas = p.conflitos
        .map(
          (c) =>
            `<span class="badge bg-warning-lt text-warning d-block text-wrap text-start mt-1"><i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>${escapeHtml(c.mensagem)}</span>`,
        )
        .join("");
      return `<tr>
        <td><input class="form-check-input m-0" type="checkbox" data-proposta="${i}" checked aria-label="${escapeAttribute(
          i18next.t("Publicar {{nome}} em {{data}}", { nome: p.nome, data: shortDate(p.data) }),
        )}"></td>
        <td class="text-nowrap">${escapeHtml(shortDate(p.data))}</td>
        <td>${escapeHtml(p.posicao)}</td>
        <td>${escapeHtml(p.nome)}${alertas}</td>
      </tr>`;
    })
    .join("");

  return `<div class="table-responsive"><table class="table table-sm table-vcenter mb-0">
    <thead><tr>
      <th class="w-1"><input class="form-check-input m-0" type="checkbox" id="gerador-todas" checked aria-label="${escapeAttribute(i18next.t("Marcar todas"))}"></th>
      <th>${escapeHtml(i18next.t("Data"))}</th><th>${escapeHtml(i18next.t("Função"))}</th><th>${escapeHtml(i18next.t("Pessoa"))}</th>
    </tr></thead><tbody>${linhas}</tbody></table></div>`;
}

function lacunas(sim: SimulacaoDeEscala): string {
  if (sim.lacunas.length === 0) {
    return "";
  }
  const itens = sim.lacunas
    .map(
      (l) =>
        `<li class="mb-1"><strong>${escapeHtml(shortDate(l.data))} · ${escapeHtml(l.posicao)}</strong> — ${escapeHtml(l.motivo)}</li>`,
    )
    .join("");

  return `<div class="alert alert-danger mt-3 mb-0">
    <h4 class="alert-title">${escapeHtml(sim.lacunas.length === 1 ? i18next.t("1 vaga ficou sem ninguém") : i18next.t("{{n}} vagas ficaram sem ninguém", { n: sim.lacunas.length }))}</h4>
    <ul class="mb-0 ps-3">${itens}</ul></div>`;
}

function carga(sim: SimulacaoDeEscala): string {
  if (sim.carga.length === 0) {
    return "";
  }
  const itens = sim.carga
    .map(
      (c) => `<div class="list-group-item d-flex justify-content-between gap-2 py-2">
        <span>${escapeHtml(c.nome)}</span>
        <span class="text-nowrap"><span class="badge bg-primary-lt" title="${escapeAttribute(i18next.t("Propostas nesta simulação"))}">+${c.propostas}</span>
        <span class="badge bg-secondary-lt" title="${escapeAttribute(
          i18next.t("Escalas nas últimas {{n}} semanas e já marcadas no período", { n: sim.semanasDeHistorico }),
        )}">${c.historico}</span></span>
      </div>`,
    )
    .join("");

  return `<h4 class="mt-3 mt-lg-0">${escapeHtml(i18next.t("Carga por pessoa"))}</h4>
    <p class="small text-body-secondary">${escapeHtml(
      i18next.t("Azul: propostas agora. Cinza: escalas nas últimas {{n}} semanas e já marcadas no período.", {
        n: sim.semanasDeHistorico,
      }),
    )}</p>
    <div class="list-group list-group-flush border rounded">${itens}</div>`;
}

function revisao(r: RevisaoDaEscala): string {
  const pontos =
    r.atencao.length === 0
      ? ""
      : `<h4 class="mt-3">${escapeHtml(i18next.t("Para conferir"))}</h4>
        <ul class="ps-3">${r.atencao.map((p) => `<li class="mb-1">${escapeHtml(p)}</li>`).join("")}</ul>`;
  return `<div class="alert alert-info mt-3 mb-0" id="gerador-revisao-ia">
    <h4 class="alert-title"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>${escapeHtml(i18next.t("Revisão com IA"))}</h4>
    <p class="mb-0">${escapeHtml(r.resumo)}</p>
    ${pontos}
    <label class="form-label mt-3" for="gerador-mensagem">${escapeHtml(i18next.t("Mensagem para a equipe"))}</label>
    <textarea class="form-control" id="gerador-mensagem" rows="8">${escapeHtml(r.mensagem)}</textarea>
    <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
      <button type="button" class="btn btn-outline-secondary btn-sm" id="gerador-copiar-mensagem"><i class="fa-regular fa-copy me-1"></i>${escapeHtml(i18next.t("Copiar"))}</button>
      <span class="small text-body-secondary">${escapeHtml(i18next.t("Textos escritos por IA podem ter erros. Revise antes de enviar."))}</span>
    </div>
  </div>`;
}

export function montarGerador(
  botao: HTMLButtonElement,
  saida: HTMLElement,
  ministerioId: number,
  periodo: () => Periodo,
  depoisDePublicar: () => void,
): void {
  let simulacao: SimulacaoDeEscala | null = null;

  const marcadas = (): number[] =>
    Array.from(saida.querySelectorAll<HTMLInputElement>("[data-proposta]:checked")).map((c) =>
      Number(c.dataset.proposta),
    );

  const atualizarBotao = (): void => {
    const publicar = saida.querySelector<HTMLButtonElement>("#gerador-publicar");
    if (publicar) {
      const n = marcadas().length;
      publicar.disabled = n === 0;
      publicar.textContent = n === 1 ? i18next.t("Publicar 1 escala") : i18next.t("Publicar {{n}} escalas", { n });
    }
  };

  const desenhar = (sim: SimulacaoDeEscala): void => {
    saida.innerHTML = `<div class="card mb-3 border-primary">
      <div class="card-header">
        <h3 class="card-title">${escapeHtml(
          i18next.t("Simulação de {{de}} a {{ate}}", { de: shortDate(sim.de), ate: shortDate(sim.ate) }),
        )}</h3>
        <div class="card-actions"><button type="button" class="btn-close" id="gerador-fechar" aria-label="${escapeAttribute(i18next.t("Descartar"))}"></button></div>
      </div>
      <div class="card-body">
        <p class="text-body-secondary">${escapeHtml(
          i18next.t(
            "Nada foi gravado. Quem tem bloqueio ficou de fora; entre os demais, foi escolhido quem tem menos escalas, depois menos alertas, depois quem serviu há mais tempo. Desmarque o que não quiser.",
          ),
        )}</p>
        <div class="row g-3">
          <div class="col-12 col-lg-8">${tabelaDePropostas(sim)}${lacunas(sim)}<div id="gerador-revisao"></div></div>
          <div class="col-12 col-lg-4">${carga(sim)}</div>
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        ${
          sim.assistente && (sim.propostas.length > 0 || sim.lacunas.length > 0)
            ? `<button type="button" class="btn btn-outline-primary me-auto" id="gerador-revisar"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>${escapeHtml(i18next.t("Revisar com IA"))}</button>`
            : ""
        }
        <button type="button" class="btn btn-link" id="gerador-descartar">${escapeHtml(i18next.t("Descartar"))}</button>
        <button type="button" class="btn btn-primary" id="gerador-publicar"></button>
      </div>
    </div>`;
    atualizarBotao();
  };

  const simular = (): void => {
    const { de, semanas } = periodo();
    botao.disabled = true;
    saida.innerHTML = `<div class="text-center py-3 text-body-secondary"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(
      i18next.t("Simulando…"),
    )}</div>`;
    simularGerador(ministerioId, de, semanas)
      .then((sim) => {
        simulacao = sim;
        desenhar(sim);
      })
      .catch((e: unknown) => {
        saida.innerHTML = `<div class="alert alert-danger">${escapeHtml(errorMessage(e, i18next.t("Não foi possível simular a escala")))}</div>`;
      })
      .finally(() => {
        botao.disabled = false;
      });
  };

  const fechar = (): void => {
    simulacao = null;
    saida.innerHTML = "";
  };

  const publicar = (): void => {
    if (!simulacao) {
      return;
    }
    const escolhidas = marcadas()
      .map((i) => simulacao?.propostas[i])
      .filter((p) => p !== undefined);
    confirmAction(
      i18next.t("Publicar escalas"),
      escapeHtml(
        escolhidas.length === 1
          ? i18next.t("Gravar 1 escala? A pessoa recebe o pedido de confirmação de sempre.")
          : i18next.t("Gravar {{n}} escalas? Cada pessoa recebe o pedido de confirmação de sempre.", {
              n: escolhidas.length,
            }),
      ),
      () => {
        publicarGerador(
          ministerioId,
          escolhidas.map((p) => ({ ocorrenciaId: p.ocorrenciaId, posicaoId: p.posicaoId, pessoaId: p.pessoaId })),
        )
          .then((r) => {
            if (r.falhas.length === 0) {
              notifySuccess(
                r.publicadas === 1
                  ? i18next.t("1 escala publicada")
                  : i18next.t("{{n}} escalas publicadas", { n: r.publicadas }),
              );
              fechar();
            } else {
              notifyWarning(i18next.t("{{n}} publicadas, {{f}} recusadas", { n: r.publicadas, f: r.falhas.length }));
              const nomes = new Map(escolhidas.map((p) => [`${p.ocorrenciaId}-${p.posicaoId}-${p.pessoaId}`, p]));
              saida.innerHTML = `<div class="alert alert-warning">
                <h4 class="alert-title">${escapeHtml(i18next.t("Algumas escalas não foram gravadas"))}</h4>
                <ul class="mb-0 ps-3">${r.falhas
                  .map((f) => {
                    const p = nomes.get(`${f.ocorrenciaId}-${f.posicaoId}-${f.pessoaId}`);
                    const quem = p ? `${shortDate(p.data)} · ${p.posicao} · ${p.nome}` : "";
                    return `<li><strong>${escapeHtml(quem)}</strong> — ${escapeHtml(f.mensagem)}</li>`;
                  })
                  .join("")}</ul></div>`;
              simulacao = null;
            }
            depoisDePublicar();
          })
          .catch((e: unknown) => notifyError(errorMessage(e, i18next.t("Não foi possível publicar as escalas"))));
      },
      { tone: "primary", confirmLabel: i18next.t("Publicar") },
    );
  };

  const revisar = (alvo: HTMLButtonElement): void => {
    const lugar = saida.querySelector<HTMLElement>("#gerador-revisao");
    if (!simulacao || !lugar) {
      return;
    }
    const { de, semanas } = periodo();
    const original = alvo.innerHTML;
    alvo.disabled = true;
    alvo.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(i18next.t("Revisando…"))}`;
    revisarGerador(ministerioId, de, semanas)
      .then((r) => {
        lugar.innerHTML = revisao(r);
      })
      .catch((e: unknown) =>
        notifyError(errorMessage(e, i18next.t("O assistente não conseguiu revisar a escala agora"))),
      )
      .finally(() => {
        alvo.disabled = false;
        alvo.innerHTML = original;
      });
  };

  botao.addEventListener("click", simular);
  saida.addEventListener("change", (evento) => {
    const alvo = evento.target as HTMLInputElement;
    if (alvo.id === "gerador-todas") {
      for (const caixa of saida.querySelectorAll<HTMLInputElement>("[data-proposta]")) {
        caixa.checked = alvo.checked;
      }
    }
    atualizarBotao();
  });
  saida.addEventListener("click", (evento) => {
    const alvo = (evento.target as HTMLElement).closest("button");
    if (alvo?.id === "gerador-publicar") {
      publicar();
    } else if (alvo?.id === "gerador-descartar" || alvo?.id === "gerador-fechar") {
      fechar();
    } else if (alvo?.id === "gerador-revisar") {
      revisar(alvo);
    } else if (alvo?.id === "gerador-copiar-mensagem") {
      const texto = saida.querySelector<HTMLTextAreaElement>("#gerador-mensagem")?.value ?? "";
      void copyText(texto).then((ok) =>
        ok
          ? notifySuccess(i18next.t("Texto copiado."))
          : notifyError(i18next.t("Não foi possível copiar. Selecione o texto e copie.")),
      );
    }
  });
}
