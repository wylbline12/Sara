/**
 * Questionários (SARA): a lista da igreja ativa e o construtor de perguntas.
 */

import { confirmAction } from "../common/confirm-action";
import { copyText } from "../common/copy-to-clipboard";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

type Tipo = "unica" | "multipla" | "escala" | "nps" | "texto" | "paragrafo" | "data";
type Situacao = "rascunho" | "aberto" | "encerrado";

interface Pergunta {
  id: string;
  tipo: Tipo;
  titulo: string;
  ajuda: string;
  obrigatoria: boolean;
  opcoes: string[];
  rotuloMin: string;
  rotuloMax: string;
}

interface Resumo {
  id: number;
  titulo: string;
  slug: string;
  status: Situacao;
  identificacao: string;
  encerraEm: string;
  aceitaRespostas: boolean;
  respostas: number;
  atualizadoEm: string;
  link: string;
}

interface Questionario extends Resumo {
  descricao: string;
  agradecimento: string;
  perguntas: Pergunta[];
}

const TIPOS: { tipo: Tipo; icone: string; nome: () => string }[] = [
  { tipo: "unica", icone: "fa-circle-dot", nome: () => t("Escolha única") },
  { tipo: "multipla", icone: "fa-square-check", nome: () => t("Caixas de seleção") },
  { tipo: "escala", icone: "fa-star-half-stroke", nome: () => t("Escala de 1 a 5") },
  { tipo: "nps", icone: "fa-gauge-high", nome: () => t("Nota de 0 a 10") },
  { tipo: "texto", icone: "fa-font", nome: () => t("Resposta curta") },
  { tipo: "paragrafo", icone: "fa-align-left", nome: () => t("Parágrafo") },
  { tipo: "data", icone: "fa-calendar-day", nome: () => t("Data") },
];

const COM_OPCOES: Tipo[] = ["unica", "multipla"];
const COM_ROTULOS: Tipo[] = ["escala", "nps"];

class ErroDaApi extends Error {}

async function pedir<T>(caminho: string, metodo = "GET", corpo?: unknown): Promise<T> {
  const resposta = await fetch(`${window.CRM?.root ?? ""}/api/questionarios${caminho}`, {
    method: metodo,
    credentials: "same-origin",
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: corpo === undefined ? undefined : JSON.stringify(corpo),
  });
  let dados: unknown = null;
  try {
    dados = await resposta.json();
  } catch {
    dados = null;
  }
  if (!resposta.ok) {
    throw new ErroDaApi(
      (dados as { message?: string } | null)?.message || t("Não foi possível salvar. Tente de novo."),
    );
  }
  return dados as T;
}

const mensagemDe = (erro: unknown): string =>
  erro instanceof Error && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");

const el = <T extends HTMLElement>(id: string): T => document.getElementById(id) as T;

function iconeDoTipo(tipo: Tipo): string {
  return TIPOS.find((item) => item.tipo === tipo)?.icone ?? "fa-question";
}

function selo(status: Situacao, aceita: boolean): string {
  if (status === "aberto" && aceita) {
    return `<span class="badge bg-green-lt">${escapeHtml(t("Aberto"))}</span>`;
  }
  if (status === "rascunho") {
    return `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
  }
  return `<span class="badge bg-orange-lt">${escapeHtml(t("Encerrado"))}</span>`;
}

function respostasTexto(total: number): string {
  return total === 1 ? t("1 resposta") : t("{{n}} respostas", { n: total });
}

async function copiarLink(link: string): Promise<void> {
  if (await copyText(link)) {
    notifySuccess(t("Link copiado."));
  } else {
    notifyError(t("Não deu para copiar. Selecione o link e copie à mão."));
  }
}

/* ---------- Lista ---------- */

class ListaDeQuestionarios {
  private readonly conteudo = el<HTMLElement>("questionariosConteudo");
  private questionarios: Resumo[] = [];

  async iniciar(): Promise<void> {
    this.conteudo.addEventListener("click", (evento) => this.aoClicar(evento));
    await this.carregar();
  }

  private async carregar(): Promise<void> {
    try {
      this.questionarios = (await pedir<{ questionarios: Resumo[] }>("")).questionarios;
    } catch (erro) {
      this.conteudo.innerHTML = `<div class="card-body text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    this.desenhar();
  }

  private desenhar(): void {
    const raiz = window.CRM?.root ?? "";
    if (this.questionarios.length === 0) {
      this.conteudo.innerHTML = `<div class="empty">
        <div class="empty-icon"><i class="fa-solid fa-clipboard-question fa-2x"></i></div>
        <p class="empty-title">${escapeHtml(t("Nenhum questionário ainda"))}</p>
        <p class="empty-subtitle text-body-secondary">${escapeHtml(
          t("Crie um censo de membros, uma avaliação de evento ou uma pesquisa de dons e mande o link para a igreja."),
        )}</p>
        <div class="empty-action"><a class="btn btn-primary" href="${raiz}/v2/questionarios/novo"><i class="fa-solid fa-plus me-1"></i>${escapeHtml(t("Novo questionário"))}</a></div>
      </div>`;
      return;
    }
    const linhas = this.questionarios
      .map(
        (q) => `<tr>
          <td>
            <a class="fw-semibold text-reset" href="${raiz}/v2/questionarios/${q.id}">${escapeHtml(q.titulo)}</a>
            <div class="small text-body-secondary text-truncate sara-questionario-endereco">/questionario/${escapeHtml(q.slug)}</div>
          </td>
          <td>${selo(q.status, q.aceitaRespostas)}${
            q.encerraEm && q.status === "aberto"
              ? `<div class="small text-body-secondary mt-1">${escapeHtml(t("até {{data}}", { data: q.encerraEm.split("-").reverse().join("/") }))}</div>`
              : ""
          }</td>
          <td class="text-nowrap">${escapeHtml(respostasTexto(q.respostas))}</td>
          <td class="text-end">
            <div class="btn-list flex-nowrap justify-content-end">
              ${
                q.status === "rascunho"
                  ? ""
                  : `<button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-copiar="${q.id}" aria-label="${escapeAttribute(t("Copiar link"))}" title="${escapeAttribute(t("Copiar link"))}"><i class="fa-regular fa-copy"></i></button>`
              }
              <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-duplicar="${q.id}" aria-label="${escapeAttribute(t("Duplicar"))}" title="${escapeAttribute(t("Duplicar"))}"><i class="fa-regular fa-clone"></i></button>
              <button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-apagar="${q.id}" aria-label="${escapeAttribute(t("Apagar"))}" title="${escapeAttribute(t("Apagar"))}"><i class="fa-solid fa-trash-can"></i></button>
            </div>
          </td>
        </tr>`,
      )
      .join("");
    this.conteudo.innerHTML = `<div class="table-responsive"><table class="table table-vcenter card-table">
      <thead><tr><th>${escapeHtml(t("Questionário"))}</th><th>${escapeHtml(t("Situação"))}</th><th>${escapeHtml(t("Respostas"))}</th><th class="w-1"><span class="visually-hidden">${escapeHtml(t("Ações"))}</span></th></tr></thead>
      <tbody>${linhas}</tbody>
    </table></div>`;
  }

  private aoClicar(evento: Event): void {
    const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>(
      "button[data-copiar], button[data-duplicar], button[data-apagar]",
    );
    if (!botao) {
      return;
    }
    const id = Number(botao.dataset.copiar ?? botao.dataset.duplicar ?? botao.dataset.apagar);
    const questionario = this.questionarios.find((q) => q.id === id);
    if (!questionario) {
      return;
    }
    if (botao.dataset.copiar) {
      void copiarLink(questionario.link);
    } else if (botao.dataset.duplicar) {
      void this.duplicar(questionario, botao);
    } else {
      this.apagar(questionario);
    }
  }

  private async duplicar(questionario: Resumo, botao: HTMLButtonElement): Promise<void> {
    botao.disabled = true;
    try {
      const { questionario: copia } = await pedir<{ questionario: Resumo }>(`/${questionario.id}/duplicar`, "POST");
      window.location.href = `${window.CRM?.root ?? ""}/v2/questionarios/${copia.id}`;
    } catch (erro) {
      notifyError(mensagemDe(erro));
      botao.disabled = false;
    }
  }

  private apagar(questionario: Resumo): void {
    const aviso =
      questionario.respostas > 0
        ? t("As {{n}} respostas recebidas também serão apagadas. Não dá para desfazer.", { n: questionario.respostas })
        : t("Não dá para desfazer.");
    confirmAction(
      t("Apagar “{{titulo}}”?", { titulo: escapeHtml(questionario.titulo), interpolation: { escapeValue: false } }),
      escapeHtml(aviso),
      () => {
        void (async () => {
          try {
            await pedir(`/${questionario.id}`, "DELETE");
            notifySuccess(t("Questionário apagado."));
            await this.carregar();
          } catch (erro) {
            notifyError(mensagemDe(erro));
          }
        })();
      },
      { tone: "danger", confirmLabel: t("Apagar"), cancelLabel: t("Cancelar") },
    );
  }
}

/* ---------- Construtor ---------- */

let sequencia = 0;
const idProvisorio = (): string => `n${Date.now().toString(36).slice(-5)}${(sequencia++).toString(36)}`;

function perguntaNova(tipo: Tipo): Pergunta {
  return {
    id: idProvisorio(),
    tipo,
    titulo: "",
    ajuda: "",
    obrigatoria: false,
    opcoes: COM_OPCOES.includes(tipo) ? [t("Opção 1"), t("Opção 2")] : [],
    rotuloMin: "",
    rotuloMax: "",
  };
}

class Construtor {
  private id: number | null;
  private perguntas: Pergunta[] = [];
  private respostas = 0;
  private alterado = false;
  private salvando = false;

  private readonly form = el<HTMLFormElement>("questionarioEditor");
  private readonly lista = el<HTMLElement>("questionarioPerguntas");
  private readonly titulo = el<HTMLInputElement>("questionarioTitulo");
  private readonly descricao = el<HTMLTextAreaElement>("questionarioDescricao");
  private readonly status = el<HTMLSelectElement>("questionarioStatus");
  private readonly encerraEm = el<HTMLInputElement>("questionarioEncerraEm");
  private readonly identificacao = el<HTMLSelectElement>("questionarioIdentificacao");
  private readonly slug = el<HTMLInputElement>("questionarioSlug");
  private readonly agradecimento = el<HTMLTextAreaElement>("questionarioAgradecimento");
  private readonly salvar = el<HTMLButtonElement>("questionarioSalvar");
  private readonly estado = el<HTMLElement>("questionarioEstado");

  constructor(id: number | null) {
    this.id = id;
  }

  async iniciar(): Promise<void> {
    this.montarTipos();
    if (this.id !== null) {
      try {
        const { questionario } = await pedir<{ questionario: Questionario }>(`/${this.id}`);
        this.preencher(questionario);
      } catch (erro) {
        notifyError(mensagemDe(erro));
        return;
      }
    } else {
      this.perguntas = [perguntaNova("unica")];
      this.desenhar();
      this.titulo.focus();
    }

    this.form.addEventListener("submit", (evento) => {
      evento.preventDefault();
      void this.gravar();
    });
    this.form.addEventListener("input", (evento) => this.aoDigitar(evento.target as HTMLElement));
    this.form.addEventListener("change", (evento) => this.aoDigitar(evento.target as HTMLElement));
    this.lista.addEventListener("click", (evento) => this.aoClicar(evento));
    this.lista.addEventListener("keydown", (evento) => this.aoTeclar(evento));
    el("questionarioCopiar").addEventListener(
      "click",
      () => void copiarLink(el<HTMLInputElement>("questionarioLink").value),
    );
    window.addEventListener("beforeunload", (evento) => {
      if (this.alterado) {
        evento.preventDefault();
      }
    });
  }

  private montarTipos(): void {
    const tipos = el<HTMLElement>("questionarioTipos");
    tipos.innerHTML = TIPOS.map(
      (item) =>
        `<button type="button" class="btn btn-sm" data-tipo="${item.tipo}"><i class="fa-solid ${item.icone} me-2 text-primary"></i>${escapeHtml(item.nome())}</button>`,
    ).join("");
    tipos.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("button[data-tipo]");
      if (!botao) {
        return;
      }
      this.perguntas.push(perguntaNova(botao.dataset.tipo as Tipo));
      this.marcarAlterado();
      this.desenhar();
      const ultima = this.lista.lastElementChild?.querySelector<HTMLInputElement>("[data-campo='titulo']");
      ultima?.focus();
      ultima?.scrollIntoView({ block: "center", behavior: "smooth" });
    });
  }

  private preencher(q: Questionario): void {
    this.titulo.value = q.titulo;
    this.descricao.value = q.descricao;
    this.status.value = q.status;
    this.encerraEm.value = q.encerraEm;
    this.identificacao.value = q.identificacao;
    this.slug.value = q.slug;
    this.agradecimento.value = q.agradecimento;
    this.perguntas = q.perguntas;
    this.respostas = q.respostas;
    this.mostrarDivulgacao(q);
    this.desenhar();
  }

  private mostrarDivulgacao(q: Resumo): void {
    const cartao = el<HTMLElement>("questionarioDivulgar");
    cartao.hidden = q.status === "rascunho";
    el<HTMLInputElement>("questionarioLink").value = q.link;
    el<HTMLAnchorElement>("questionarioAbrir").href = q.link;
    let texto = respostasTexto(q.respostas);
    if (q.status === "aberto" && !q.aceitaRespostas) {
      texto += ` · ${t("prazo encerrado")}`;
    }
    el<HTMLElement>("questionarioRespostas").textContent = texto;
  }

  private desenhar(): void {
    if (this.perguntas.length === 0) {
      this.lista.innerHTML = `<div class="card card-body text-center text-body-secondary">${escapeHtml(
        t("Nenhuma pergunta ainda. Escolha um tipo abaixo para começar."),
      )}</div>`;
      return;
    }
    const aviso =
      this.respostas > 0
        ? `<div class="alert alert-warning mb-0">${escapeHtml(
            t(
              "Este questionário já tem {{n}} respostas. Mudar o texto de uma opção separa as respostas antigas das novas nos resultados.",
              { n: this.respostas },
            ),
          )}</div>`
        : "";
    this.lista.innerHTML = aviso + this.perguntas.map((p, i) => this.cartao(p, i)).join("");
  }

  private cartao(p: Pergunta, indice: number): string {
    const total = this.perguntas.length;
    const sufixo = `${indice}`;
    const tipos = TIPOS.map(
      (item) =>
        `<option value="${item.tipo}"${item.tipo === p.tipo ? " selected" : ""}>${escapeHtml(item.nome())}</option>`,
    ).join("");
    let corpo = "";
    if (COM_OPCOES.includes(p.tipo)) {
      const marcador = p.tipo === "unica" ? "fa-regular fa-circle" : "fa-regular fa-square";
      corpo = `<div class="d-flex flex-column gap-2 mt-3" data-opcoes>
        ${p.opcoes
          .map(
            (opcao, o) => `<div class="input-group input-group-flat sara-questionario-opcao">
              <span class="input-group-text"><i class="${marcador} text-body-secondary"></i></span>
              <input type="text" class="form-control" maxlength="200" value="${escapeAttribute(opcao)}" data-opcao="${o}" aria-label="${escapeAttribute(t("Opção {{n}}", { n: o + 1 }))}">
              <span class="input-group-text">
                <button type="button" class="btn btn-link btn-sm p-0 text-body-secondary" data-acao="tirarOpcao" data-opcao-indice="${o}" aria-label="${escapeAttribute(t("Tirar a opção {{n}}", { n: o + 1 }))}"${p.opcoes.length <= 2 ? " disabled" : ""}><i class="fa-solid fa-xmark"></i></button>
              </span>
            </div>`,
          )
          .join("")}
        <div><button type="button" class="btn btn-link btn-sm px-0" data-acao="maisOpcao"><i class="fa-solid fa-plus me-1"></i>${escapeHtml(t("Adicionar opção"))}</button></div>
      </div>`;
    } else if (COM_ROTULOS.includes(p.tipo)) {
      const [minimo, maximo] = p.tipo === "nps" ? [0, 10] : [1, 5];
      const notas = Array.from(
        { length: maximo - minimo + 1 },
        (_, n) => `<span class="sara-questionario-nota">${minimo + n}</span>`,
      ).join("");
      corpo = `<div class="sara-questionario-escala mt-3" aria-hidden="true">${notas}</div>
        <div class="row g-2 mt-1">
          <div class="col-sm-6"><input type="text" class="form-control form-control-sm" maxlength="40" value="${escapeAttribute(p.rotuloMin)}" data-campo="rotuloMin" placeholder="${escapeAttribute(t("Rótulo do {{n}} (ex.: Pouco)", { n: minimo }))}" aria-label="${escapeAttribute(t("Rótulo da menor nota"))}"></div>
          <div class="col-sm-6"><input type="text" class="form-control form-control-sm" maxlength="40" value="${escapeAttribute(p.rotuloMax)}" data-campo="rotuloMax" placeholder="${escapeAttribute(t("Rótulo do {{n}} (ex.: Muito)", { n: maximo }))}" aria-label="${escapeAttribute(t("Rótulo da maior nota"))}"></div>
        </div>`;
    } else {
      const exemplo =
        p.tipo === "paragrafo" ? t("Resposta longa") : p.tipo === "data" ? t("dd/mm/aaaa") : t("Resposta curta");
      corpo = `<div class="sara-questionario-exemplo mt-3" aria-hidden="true">${escapeHtml(exemplo)}</div>`;
    }

    return `<div class="card sara-questionario-pergunta" data-indice="${indice}">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="avatar avatar-sm bg-primary-lt"><i class="fa-solid ${iconeDoTipo(p.tipo)}"></i></span>
          <span class="fw-semibold">${escapeHtml(t("Pergunta {{n}}", { n: indice + 1 }))}</span>
          <select class="form-select form-select-sm w-auto ms-auto" data-campo="tipo" aria-label="${escapeAttribute(t("Tipo da pergunta {{n}}", { n: indice + 1 }))}">${tipos}</select>
        </div>
        <input type="text" class="form-control" maxlength="300" value="${escapeAttribute(p.titulo)}" data-campo="titulo" placeholder="${escapeAttribute(t("Escreva a pergunta"))}" aria-label="${escapeAttribute(t("Texto da pergunta {{n}}", { n: indice + 1 }))}" id="pergunta-${sufixo}">
        <input type="text" class="form-control form-control-sm mt-2 border-0 px-0 text-body-secondary sara-questionario-ajuda" maxlength="500" value="${escapeAttribute(p.ajuda)}" data-campo="ajuda" placeholder="${escapeAttribute(t("Explicação opcional, abaixo da pergunta"))}" aria-label="${escapeAttribute(t("Explicação da pergunta {{n}}", { n: indice + 1 }))}">
        ${corpo}
      </div>
      <div class="card-footer d-flex align-items-center gap-1 py-2">
        <label class="form-check form-switch mb-0 me-auto">
          <input class="form-check-input" type="checkbox" data-campo="obrigatoria"${p.obrigatoria ? " checked" : ""}>
          <span class="form-check-label">${escapeHtml(t("Obrigatória"))}</span>
        </label>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="subir" aria-label="${escapeAttribute(t("Subir"))}" title="${escapeAttribute(t("Subir"))}"${indice === 0 ? " disabled" : ""}><i class="fa-solid fa-arrow-up"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="descer" aria-label="${escapeAttribute(t("Descer"))}" title="${escapeAttribute(t("Descer"))}"${indice === total - 1 ? " disabled" : ""}><i class="fa-solid fa-arrow-down"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="copiar" aria-label="${escapeAttribute(t("Duplicar pergunta"))}" title="${escapeAttribute(t("Duplicar pergunta"))}"><i class="fa-regular fa-clone"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-acao="apagar" aria-label="${escapeAttribute(t("Apagar pergunta"))}" title="${escapeAttribute(t("Apagar pergunta"))}"><i class="fa-solid fa-trash-can"></i></button>
      </div>
    </div>`;
  }

  private indiceDe(alvo: HTMLElement): number | null {
    const cartao = alvo.closest<HTMLElement>(".sara-questionario-pergunta");
    return cartao ? Number(cartao.dataset.indice) : null;
  }

  private aoDigitar(alvo: HTMLElement): void {
    this.marcarAlterado();
    const indice = this.indiceDe(alvo);
    if (indice === null) {
      return;
    }
    const pergunta = this.perguntas[indice];
    const campo = alvo.dataset.campo;
    if (alvo.dataset.opcao !== undefined) {
      pergunta.opcoes[Number(alvo.dataset.opcao)] = (alvo as HTMLInputElement).value;
      return;
    }
    if (campo === "titulo" || campo === "ajuda" || campo === "rotuloMin" || campo === "rotuloMax") {
      pergunta[campo] = (alvo as HTMLInputElement).value;
    } else if (campo === "obrigatoria") {
      pergunta.obrigatoria = (alvo as HTMLInputElement).checked;
    } else if (campo === "tipo") {
      const tipo = (alvo as HTMLSelectElement).value as Tipo;
      if (tipo === pergunta.tipo) {
        return;
      }
      pergunta.tipo = tipo;
      if (COM_OPCOES.includes(tipo) && pergunta.opcoes.length < 2) {
        pergunta.opcoes = [t("Opção 1"), t("Opção 2")];
      }
      this.desenhar();
      this.lista.querySelector<HTMLSelectElement>(`[data-indice="${indice}"] [data-campo="tipo"]`)?.focus();
    }
  }

  private aoTeclar(evento: KeyboardEvent): void {
    const alvo = evento.target as HTMLInputElement;
    if (evento.key !== "Enter" || alvo.dataset.opcao === undefined) {
      return;
    }
    evento.preventDefault();
    const indice = this.indiceDe(alvo);
    if (indice !== null) {
      this.novaOpcao(indice, Number(alvo.dataset.opcao) + 1);
    }
  }

  private aoClicar(evento: Event): void {
    const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("button[data-acao]");
    if (!botao) {
      return;
    }
    const indice = this.indiceDe(botao);
    if (indice === null) {
      return;
    }
    const acao = botao.dataset.acao;
    const pergunta = this.perguntas[indice];
    let foco: string | null = null;
    let focoIndice = indice;
    switch (acao) {
      case "subir":
      case "descer": {
        const destino = acao === "subir" ? indice - 1 : indice + 1;
        [this.perguntas[indice], this.perguntas[destino]] = [this.perguntas[destino], this.perguntas[indice]];
        foco = `[data-acao="${acao}"]`;
        focoIndice = destino;
        break;
      }
      case "copiar":
        this.perguntas.splice(indice + 1, 0, { ...pergunta, id: idProvisorio(), opcoes: [...pergunta.opcoes] });
        foco = "[data-campo='titulo']";
        focoIndice = indice + 1;
        break;
      case "apagar":
        this.perguntas.splice(indice, 1);
        break;
      case "maisOpcao":
        this.novaOpcao(indice, pergunta.opcoes.length);
        return;
      case "tirarOpcao":
        pergunta.opcoes.splice(Number(botao.dataset.opcaoIndice), 1);
        foco = "[data-acao='maisOpcao']";
        break;
      default:
        return;
    }
    this.marcarAlterado();
    this.desenhar();
    if (foco) {
      const alvo = this.lista.querySelector<HTMLElement>(`[data-indice="${focoIndice}"] ${foco}`);
      (alvo && !(alvo as HTMLButtonElement).disabled
        ? alvo
        : this.lista.querySelector<HTMLElement>(`[data-indice="${focoIndice}"] [data-campo='titulo']`)
      )?.focus();
    }
  }

  private novaOpcao(indice: number, posicao: number): void {
    const pergunta = this.perguntas[indice];
    pergunta.opcoes.splice(posicao, 0, "");
    this.marcarAlterado();
    this.desenhar();
    this.lista.querySelector<HTMLInputElement>(`[data-indice="${indice}"] [data-opcao="${posicao}"]`)?.focus();
  }

  private marcarAlterado(): void {
    if (!this.alterado) {
      this.alterado = true;
      this.estado.textContent = t("Alterações não salvas");
    }
  }

  private async gravar(): Promise<void> {
    if (this.salvando) {
      return;
    }
    if (this.titulo.value.trim() === "") {
      notifyError(t("Dê um título ao questionário."));
      this.titulo.focus();
      return;
    }
    this.salvando = true;
    this.salvar.disabled = true;
    this.estado.textContent = t("Salvando…");
    const corpo = {
      titulo: this.titulo.value,
      descricao: this.descricao.value,
      status: this.status.value,
      encerraEm: this.encerraEm.value,
      identificacao: this.identificacao.value,
      slug: this.slug.value,
      agradecimento: this.agradecimento.value,
      perguntas: this.perguntas.map((p) => ({ ...p, opcoes: p.opcoes.filter((o) => o.trim() !== "") })),
    };
    try {
      const novo = this.id === null;
      const { questionario } = await pedir<{ questionario: Questionario }>(
        novo ? "" : `/${this.id}`,
        novo ? "POST" : "PUT",
        corpo,
      );
      this.id = questionario.id;
      this.alterado = false;
      this.preencher(questionario);
      this.estado.textContent = t("Salvo");
      notifySuccess(
        questionario.status === "aberto" ? t("Questionário salvo e aberto para respostas.") : t("Questionário salvo."),
      );
      if (novo) {
        window.history.replaceState(null, "", `${window.CRM?.root ?? ""}/v2/questionarios/${questionario.id}`);
      }
    } catch (erro) {
      this.estado.textContent = t("Alterações não salvas");
      notifyError(mensagemDe(erro));
    } finally {
      this.salvando = false;
      this.salvar.disabled = false;
    }
  }
}

function iniciar(): void {
  if (document.getElementById("questionariosLista")) {
    void new ListaDeQuestionarios().iniciar();
  }
  if (document.getElementById("questionarioEditor")) {
    const dados = (window.CRM as { questionario?: { id: number | null } } | undefined)?.questionario;
    void new Construtor(dados?.id ?? null).iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
