/**
 * Formulário e lista de avisos de "não posso servir". O mesmo componente serve o
 * voluntário no portal (os avisos dele) e o coordenador na página do ministério
 * (os avisos das pessoas do banco, com a escolha da pessoa no formulário).
 */

import { confirmAction } from "../../common/confirm-action";
import { errorMessage, notifyError, notifySuccess } from "../api";
import type { Indisponibilidade, NovaIndisponibilidade, PessoaDoBanco, TipoIndisponibilidade } from "../escala-api";
import { escapeHtml } from "./ui";

export interface FonteDeIndisponibilidades {
  listar(): Promise<{ indisponibilidades: Indisponibilidade[]; pessoas?: PessoaDoBanco[] }>;
  criar(dados: NovaIndisponibilidade): Promise<unknown>;
  remover(aviso: Indisponibilidade): Promise<unknown>;
  /** O coordenador escolhe a pessoa; o voluntário não. */
  comPessoa: boolean;
}

function diasDaSemana(): string[] {
  return [
    i18next.t("domingo"),
    i18next.t("segunda-feira"),
    i18next.t("terça-feira"),
    i18next.t("quarta-feira"),
    i18next.t("quinta-feira"),
    i18next.t("sexta-feira"),
    i18next.t("sábado"),
  ];
}

function semanasDoMes(): string[] {
  return [
    i18next.t("1ª semana"),
    i18next.t("2ª semana"),
    i18next.t("3ª semana"),
    i18next.t("4ª semana"),
    i18next.t("Última semana"),
  ];
}

function opcoes(rotulos: string[], primeiroValor: number): string {
  return rotulos.map((r, i) => `<option value="${i + primeiroValor}">${escapeHtml(r)}</option>`).join("");
}

function marcacao(p: string, comPessoa: boolean): string {
  const pessoa = comPessoa
    ? `<div class="col-12 col-md-6">
        <label class="form-label" for="${p}-pessoa">${escapeHtml(i18next.t("Pessoa"))}</label>
        <select class="form-select" id="${p}-pessoa" required></select>
      </div>`
    : "";

  return `
  <form class="card mb-3" id="${p}-form" novalidate>
    <div class="card-header"><h3 class="card-title">${escapeHtml(i18next.t(comPessoa ? "Registrar um aviso" : "Avisar que não posso servir"))}</h3></div>
    <div class="card-body">
      <div class="row g-3">
        ${pessoa}
        <div class="col-12 col-md-6">
          <label class="form-label" for="${p}-tipo">${escapeHtml(i18next.t("Quando"))}</label>
          <select class="form-select" id="${p}-tipo">
            <option value="periodo">${escapeHtml(i18next.t("Em um período (férias, viagem)"))}</option>
            <option value="semanal">${escapeHtml(i18next.t("Toda semana, num dia fixo"))}</option>
            <option value="mensal">${escapeHtml(i18next.t("Numa semana do mês"))}</option>
          </select>
        </div>
        <div class="col-6 col-md-3" data-campo="periodo">
          <label class="form-label" for="${p}-inicio">${escapeHtml(i18next.t("De"))}</label>
          <input type="date" class="form-control" id="${p}-inicio">
        </div>
        <div class="col-6 col-md-3" data-campo="periodo">
          <label class="form-label" for="${p}-fim">${escapeHtml(i18next.t("Até"))}</label>
          <input type="date" class="form-control" id="${p}-fim">
        </div>
        <div class="col-6 col-md-3 d-none" data-campo="mensal">
          <label class="form-label" for="${p}-ordem">${escapeHtml(i18next.t("Semana"))}</label>
          <select class="form-select" id="${p}-ordem">${opcoes(semanasDoMes(), 1)}</select>
        </div>
        <div class="col-6 col-md-3 d-none" data-campo="semanal mensal">
          <label class="form-label" for="${p}-dia">${escapeHtml(i18next.t("Dia"))}</label>
          <select class="form-select" id="${p}-dia">${opcoes(diasDaSemana(), 0)}</select>
        </div>
        <div class="col-12">
          <label class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="${p}-parte">
            <span class="form-check-label">${escapeHtml(i18next.t("Só parte do dia"))}</span>
          </label>
        </div>
        <div class="col-6 col-md-3 d-none" data-campo="parte">
          <label class="form-label" for="${p}-hora-inicio">${escapeHtml(i18next.t("Das"))}</label>
          <input type="time" class="form-control" id="${p}-hora-inicio">
        </div>
        <div class="col-6 col-md-3 d-none" data-campo="parte">
          <label class="form-label" for="${p}-hora-fim">${escapeHtml(i18next.t("Às"))}</label>
          <input type="time" class="form-control" id="${p}-hora-fim">
        </div>
        <div class="col-12">
          <label class="form-label" for="${p}-motivo">${escapeHtml(i18next.t("Motivo (opcional)"))}</label>
          <input type="text" class="form-control" id="${p}-motivo" maxlength="255">
        </div>
      </div>
      <div class="alert alert-danger mt-3 mb-0 d-none" role="alert" id="${p}-erro"></div>
    </div>
    <div class="card-footer text-end">
      <button type="submit" class="btn btn-primary" id="${p}-salvar">${escapeHtml(i18next.t("Salvar aviso"))}</button>
    </div>
  </form>
  <div class="card">
    <div class="card-header"><h3 class="card-title">${escapeHtml(i18next.t(comPessoa ? "Quem avisou que não pode" : "Meus avisos"))}</h3></div>
    <div class="list-group list-group-flush" id="${p}-lista" aria-live="polite"></div>
  </div>`;
}

export function montarIndisponibilidades(
  container: HTMLElement,
  prefixo: string,
  fonte: FonteDeIndisponibilidades,
): { carregar(): Promise<void> } {
  container.innerHTML = marcacao(prefixo, fonte.comPessoa);
  const el = <T extends HTMLElement>(sufixo: string): T => container.querySelector(`#${prefixo}-${sufixo}`) as T;
  const tipo = el<HTMLSelectElement>("tipo");
  const parte = el<HTMLInputElement>("parte");
  const erro = el<HTMLElement>("erro");
  const lista = el<HTMLElement>("lista");
  let avisos: Indisponibilidade[] = [];

  const alternarCampos = (): void => {
    for (const campo of container.querySelectorAll<HTMLElement>("[data-campo]")) {
      const nomes = (campo.dataset.campo ?? "").split(" ");
      const visivel = nomes.includes("parte") ? parte.checked : nomes.includes(tipo.value);
      campo.classList.toggle("d-none", !visivel);
    }
  };
  tipo.addEventListener("change", alternarCampos);
  parte.addEventListener("change", alternarCampos);

  const desenharLista = (): void => {
    if (avisos.length === 0) {
      lista.innerHTML = `<div class="list-group-item text-body-secondary">${escapeHtml(
        i18next.t(
          fonte.comPessoa
            ? "Ninguém deste ministério avisou que não pode servir."
            : "Você não tem avisos. Quando não puder servir, avise aqui.",
        ),
      )}</div>`;
      return;
    }
    lista.innerHTML = avisos
      .map(
        (a) => `<div class="list-group-item d-flex align-items-center gap-2">
          <i class="fa-solid ${a.tipo === "periodo" ? "fa-plane" : "fa-repeat"} text-body-secondary" aria-hidden="true"></i>
          <div class="flex-fill">
            ${a.nome ? `<div class="fw-medium">${escapeHtml(a.nome)}</div>` : ""}
            <div>${escapeHtml(a.descricao.charAt(0).toUpperCase() + a.descricao.slice(1))}</div>
          </div>
          <button type="button" class="btn btn-sm btn-ghost-danger" data-remover="${a.id}" aria-label="${escapeHtml(i18next.t("Apagar aviso"))}">
            <i class="fa-solid fa-trash" aria-hidden="true"></i>
          </button>
        </div>`,
      )
      .join("");
  };

  lista.addEventListener("click", (evento) => {
    const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("[data-remover]");
    const aviso = avisos.find((a) => a.id === Number(botao?.dataset.remover));
    if (!aviso) {
      return;
    }
    confirmAction(i18next.t("Apagar aviso"), escapeHtml(aviso.descricao), () => {
      fonte
        .remover(aviso)
        .then(() => {
          notifySuccess(i18next.t("Aviso apagado"));
          return carregar();
        })
        .catch((e: unknown) => notifyError(errorMessage(e, i18next.t("Não foi possível apagar o aviso"))));
    });
  });

  el<HTMLFormElement>("form").addEventListener("submit", (evento) => {
    evento.preventDefault();
    const valor = (sufixo: string): string => el<HTMLInputElement>(sufixo).value.trim();
    const t = tipo.value as TipoIndisponibilidade;
    const dados: NovaIndisponibilidade = { tipo: t, motivo: valor("motivo") };
    if (fonte.comPessoa) {
      dados.personId = Number(valor("pessoa"));
    }
    if (t === "periodo") {
      dados.dataInicio = valor("inicio");
      dados.dataFim = valor("fim") || valor("inicio");
    } else {
      dados.diaSemana = Number(valor("dia"));
      if (t === "mensal") {
        dados.ordem = Number(valor("ordem"));
      }
    }
    if (parte.checked) {
      dados.horaInicio = valor("hora-inicio");
      dados.horaFim = valor("hora-fim");
    }
    erro.classList.add("d-none");
    const salvar = el<HTMLButtonElement>("salvar");
    salvar.disabled = true;
    fonte
      .criar(dados)
      .then(() => {
        notifySuccess(i18next.t("Aviso salvo"));
        el<HTMLInputElement>("motivo").value = "";
        return carregar();
      })
      .catch((e: unknown) => {
        erro.textContent = errorMessage(e, i18next.t("Não foi possível salvar o aviso"));
        erro.classList.remove("d-none");
      })
      .finally(() => {
        salvar.disabled = false;
      });
  });

  const carregar = async (): Promise<void> => {
    lista.innerHTML = `<div class="list-group-item text-body-secondary"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(i18next.t("Loading"))}</div>`;
    try {
      const resposta = await fonte.listar();
      avisos = resposta.indisponibilidades;
      if (fonte.comPessoa && resposta.pessoas) {
        const select = el<HTMLSelectElement>("pessoa");
        const escolhida = select.value;
        select.innerHTML =
          `<option value="">${escapeHtml(i18next.t("Escolha…"))}</option>` +
          resposta.pessoas.map((p) => `<option value="${p.id}">${escapeHtml(p.nome)}</option>`).join("");
        select.value = escolhida;
      }
      desenharLista();
    } catch (e) {
      lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(errorMessage(e, i18next.t("Não foi possível carregar os avisos")))}</div>`;
    }
  };

  alternarCampos();

  return { carregar };
}
