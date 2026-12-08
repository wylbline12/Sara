/**
 * Aba "Matriz" da página do ministério: pessoa × data. Cada célula mostra tudo o que a
 * pessoa tem no dia, em qualquer ministério ou igreja; bloqueios em vermelho, alertas em
 * amarelo, e o aviso de indisponibilidade quando houver.
 */

import { errorMessage } from "../api";
import { type Conflito, carregarMatriz, type EscalaNaMatriz, type MatrizDeEscala } from "../escala-api";
import { montarGerador } from "./gerador-escala";
import { appLocale, escapeAttribute, escapeHtml, isoDate } from "./ui";

function cabecalhoDoDia(iso: string): string {
  const data = new Date(`${iso}T12:00:00`);
  const dia = data.toLocaleDateString(appLocale(), { weekday: "short" });
  const numero = data.toLocaleDateString(appLocale(), { day: "2-digit", month: "2-digit" });

  return `<span class="d-block text-body-secondary small">${escapeHtml(dia)}</span>${escapeHtml(numero)}`;
}

function classeDaEscala(escala: EscalaNaMatriz): string {
  if (escala.conflitos.some((c) => c.severidade === "bloqueio")) {
    return "bg-danger-lt text-danger";
  }
  if (escala.conflitos.length > 0) {
    return "bg-warning-lt text-warning";
  }

  return escala.doMinisterio ? "bg-primary-lt" : "bg-secondary-lt";
}

function dica(escala: EscalaNaMatriz): string {
  const linhas = [escala.descricao, escala.posicao];
  if (escala.status === "pending") {
    linhas.push(i18next.t("Ainda não respondeu"));
  }
  for (const c of escala.conflitos as Conflito[]) {
    linhas.push(`${c.severidade === "bloqueio" ? i18next.t("Bloqueia:") : i18next.t("Atenção:")} ${c.mensagem}`);
  }

  return linhas.filter((l) => l !== "").join("\n");
}

function celula(escalas: EscalaNaMatriz[], indisponivel: string | undefined): string {
  const raiz = window.CRM?.root ?? "";
  const partes = escalas.map((e) => {
    const icone = e.conflitos.some((c) => c.severidade === "bloqueio")
      ? "fa-ban"
      : e.conflitos.length > 0
        ? "fa-triangle-exclamation"
        : e.status === "pending"
          ? "fa-hourglass-half"
          : "fa-check";
    const texto = e.doMinisterio ? e.posicao : e.descricao.split(" · ")[0];

    return `<a class="badge ${classeDaEscala(e)} text-wrap text-start d-block mb-1 sara-matriz-escala" href="${escapeAttribute(
      `${raiz}/ministries/occurrences/${e.ocorrenciaId}`,
    )}" title="${escapeAttribute(dica(e))}">
      <i class="fa-solid ${icone} me-1" aria-hidden="true"></i>${escapeHtml(texto)}</a>`;
  });
  if (indisponivel) {
    partes.push(
      `<span class="d-block small text-body-secondary" title="${escapeAttribute(indisponivel)}">
        <i class="fa-solid fa-calendar-xmark me-1" aria-hidden="true"></i>${escapeHtml(i18next.t("Indisponível"))}</span>`,
    );
  }

  return partes.join("");
}

function tabela(matriz: MatrizDeEscala): string {
  if (matriz.datas.length === 0) {
    return `<div class="empty"><p class="empty-title">${escapeHtml(i18next.t("O ministério não serve nessas semanas."))}</p>
      <p class="empty-subtitle text-body-secondary">${escapeHtml(i18next.t("Escolha outra data ou gere as ocorrências das escalas."))}</p></div>`;
  }
  if (matriz.pessoas.length === 0) {
    return `<div class="empty"><p class="empty-title">${escapeHtml(i18next.t("Ninguém no banco de voluntários."))}</p></div>`;
  }
  const cabecalho = matriz.datas
    .map(
      (d) =>
        `<th scope="col" class="text-center" title="${escapeAttribute(d.ocorrencias.map((o) => (o.inicio ? `${o.nome} ${o.inicio}` : o.nome)).join("\n"))}">${cabecalhoDoDia(d.data)}</th>`,
    )
    .join("");
  const linhas = matriz.pessoas
    .map((p) => {
      const celulas = matriz.datas
        .map((d) => {
          const dia = p.dias[d.data];
          const classe = dia?.indisponivel ? " sara-matriz-indisponivel" : "";
          return `<td class="${classe.trim()}">${dia ? celula(dia.escalas ?? [], dia.indisponivel) : ""}</td>`;
        })
        .join("");
      return `<tr><th scope="row" class="sara-matriz-pessoa">${escapeHtml(p.nome)}
        <span class="badge bg-secondary-lt ms-1" title="${escapeAttribute(i18next.t("Escalas neste ministério no período"))}">${p.total}</span></th>${celulas}</tr>`;
    })
    .join("");

  return `<div class="table-responsive sara-matriz"><table class="table table-bordered table-sm mb-0">
    <thead><tr><th scope="col" class="sara-matriz-pessoa">${escapeHtml(i18next.t("Pessoa"))}</th>${cabecalho}</tr></thead>
    <tbody>${linhas}</tbody></table></div>`;
}

function resumo(matriz: MatrizDeEscala): string {
  const r = matriz.resumo;
  const item = (classe: string, icone: string, texto: string): string =>
    `<span class="badge ${classe} me-2"><i class="fa-solid ${icone} me-1" aria-hidden="true"></i>${escapeHtml(texto)}</span>`;

  return [
    item(
      "bg-danger-lt text-danger",
      "fa-ban",
      r.bloqueios === 1 ? i18next.t("1 bloqueio") : i18next.t("{{n}} bloqueios", { n: r.bloqueios }),
    ),
    item(
      "bg-warning-lt text-warning",
      "fa-triangle-exclamation",
      r.alertas === 1 ? i18next.t("1 alerta") : i18next.t("{{n}} alertas", { n: r.alertas }),
    ),
    item(
      "bg-secondary-lt",
      "fa-calendar-xmark",
      r.indisponiveis === 1
        ? i18next.t("1 dia indisponível")
        : i18next.t("{{n}} dias indisponíveis", { n: r.indisponiveis }),
    ),
    `<span class="text-body-secondary small">${escapeHtml(
      i18next.t("Azul: este ministério. Cinza: outro ministério. Passe o mouse para ver os detalhes."),
    )}</span>`,
  ].join("");
}

export function ligarAbaMatriz(ministerioId: number): void {
  const aba = document.getElementById("nav-item-matriz");
  const container = document.getElementById("volunteer-matriz");
  if (!aba || !container) {
    return;
  }
  container.innerHTML = `
    <div class="row g-2 align-items-end mb-3">
      <div class="col-6 col-md-3">
        <label class="form-label" for="matriz-de">${escapeHtml(i18next.t("A partir de"))}</label>
        <input type="date" class="form-control" id="matriz-de" value="${isoDate(0)}">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="matriz-semanas">${escapeHtml(i18next.t("Período"))}</label>
        <select class="form-select" id="matriz-semanas">
          <option value="4">${escapeHtml(i18next.t("4 semanas"))}</option>
          <option value="8" selected>${escapeHtml(i18next.t("8 semanas"))}</option>
          <option value="12">${escapeHtml(i18next.t("12 semanas"))}</option>
        </select>
      </div>
      <div class="col-12 col-md-auto ms-md-auto">
        <button type="button" class="btn btn-primary w-100" id="gerador-simular">
          <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i>${escapeHtml(i18next.t("Gerar escala"))}
        </button>
      </div>
    </div>
    <div id="gerador-resultado"></div>
    <div class="mb-2" id="matriz-resumo"></div>
    <div id="matriz-corpo"></div>`;
  const de = container.querySelector<HTMLInputElement>("#matriz-de");
  const semanas = container.querySelector<HTMLSelectElement>("#matriz-semanas");
  const corpo = container.querySelector<HTMLElement>("#matriz-corpo");
  const caixaResumo = container.querySelector<HTMLElement>("#matriz-resumo");
  if (!de || !semanas || !corpo || !caixaResumo) {
    return;
  }

  let pedido = 0;
  const carregar = (): void => {
    const meu = ++pedido;
    corpo.innerHTML = `<div class="text-center py-4 text-body-secondary"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(i18next.t("Loading"))}</div>`;
    caixaResumo.innerHTML = "";
    carregarMatriz(ministerioId, de.value, Number(semanas.value))
      .then((matriz) => {
        if (meu !== pedido) {
          return;
        }
        caixaResumo.innerHTML = resumo(matriz);
        corpo.innerHTML = tabela(matriz);
      })
      .catch((e: unknown) => {
        if (meu === pedido) {
          corpo.innerHTML = `<div class="alert alert-danger">${escapeHtml(errorMessage(e, i18next.t("Não foi possível carregar a matriz")))}</div>`;
        }
      });
  };
  const botaoGerar = container.querySelector<HTMLButtonElement>("#gerador-simular");
  const saidaGerador = container.querySelector<HTMLElement>("#gerador-resultado");
  if (botaoGerar && saidaGerador) {
    montarGerador(
      botaoGerar,
      saidaGerador,
      ministerioId,
      () => ({ de: de.value, semanas: Number(semanas.value) }),
      carregar,
    );
  }
  de.addEventListener("change", carregar);
  semanas.addEventListener("change", carregar);

  let carregada = false;
  aba.addEventListener("shown.bs.tab", () => {
    if (!carregada) {
      carregada = true;
      carregar();
    }
  });
}
