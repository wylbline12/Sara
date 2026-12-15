/**
 * Questionários (SARA): a lista da igreja ativa e o construtor de perguntas.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { copiarLink, el, mensagemDe, pedir, respostasTexto, t } from "./api";

type Tipo =
  | "unica"
  | "multipla"
  | "lista"
  | "simnao"
  | "escala"
  | "nps"
  | "texto"
  | "paragrafo"
  | "numero"
  | "email"
  | "telefone"
  | "data";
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
  condicao?: Condicao | null;
  ministerios?: Record<string, number>;
}

interface Ministerio {
  id: number;
  nome: string;
}

/** Ministérios ativos da igreja, para ligar às opções; vêm da página do editor. */
function ministeriosDaIgreja(): Ministerio[] {
  return (window.CRM as { questionario?: { ministerios?: Ministerio[] } } | undefined)?.questionario?.ministerios ?? [];
}

interface Condicao {
  pergunta: string;
  valores: string[];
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
  { tipo: "lista", icone: "fa-caret-down", nome: () => t("Lista suspensa") },
  { tipo: "simnao", icone: "fa-toggle-on", nome: () => t("Sim ou não") },
  { tipo: "escala", icone: "fa-star-half-stroke", nome: () => t("Escala de 1 a 5") },
  { tipo: "nps", icone: "fa-gauge-high", nome: () => t("Nota de 0 a 10") },
  { tipo: "texto", icone: "fa-font", nome: () => t("Resposta curta") },
  { tipo: "paragrafo", icone: "fa-align-left", nome: () => t("Parágrafo") },
  { tipo: "numero", icone: "fa-hashtag", nome: () => t("Número") },
  { tipo: "email", icone: "fa-at", nome: () => t("E-mail") },
  { tipo: "telefone", icone: "fa-phone", nome: () => t("Telefone") },
  { tipo: "data", icone: "fa-calendar-day", nome: () => t("Data") },
];

const COM_OPCOES: Tipo[] = ["unica", "multipla", "lista", "simnao"];
const EDITA_OPCOES: Tipo[] = ["unica", "multipla", "lista"];
const COM_ROTULOS: Tipo[] = ["escala", "nps"];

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
          <td class="text-nowrap"><a class="text-reset" href="${raiz}/v2/questionarios/${q.id}/resultados"><i class="fa-solid fa-chart-column me-1 text-body-secondary"></i>${escapeHtml(respostasTexto(q.respostas))}</a></td>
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
    opcoes: tipo === "simnao" ? ["Sim", "Não"] : EDITA_OPCOES.includes(tipo) ? [t("Opção 1"), t("Opção 2")] : [],
    rotuloMin: "",
    rotuloMax: "",
    condicao: null,
    ministerios: {},
  };
}

const MODULOS: { icone: string; nome: () => string; tipo: Tipo; titulo: () => string; opcoes?: () => string[] }[] = [
  { icone: "fa-user", nome: () => t("Nome completo"), tipo: "texto", titulo: () => t("Nome completo") },
  { icone: "fa-phone", nome: () => t("Telefone"), tipo: "telefone", titulo: () => t("Telefone ou WhatsApp") },
  { icone: "fa-at", nome: () => t("E-mail"), tipo: "email", titulo: () => t("E-mail") },
  { icone: "fa-cake-candles", nome: () => t("Nascimento"), tipo: "data", titulo: () => t("Data de nascimento") },
  { icone: "fa-location-dot", nome: () => t("Endereço"), tipo: "texto", titulo: () => t("Endereço (rua e número)") },
  { icone: "fa-map", nome: () => t("Bairro"), tipo: "texto", titulo: () => t("Bairro") },
  {
    icone: "fa-ring",
    nome: () => t("Estado civil"),
    tipo: "lista",
    titulo: () => t("Estado civil"),
    opcoes: () => [t("Solteiro(a)"), t("Casado(a)"), t("Divorciado(a)"), t("Viúvo(a)"), t("União estável")],
  },
  { icone: "fa-church", nome: () => t("É membro?"), tipo: "simnao", titulo: () => t("Você é membro da igreja?") },
  {
    icone: "fa-house-user",
    nome: () => t("Quer uma visita?"),
    tipo: "simnao",
    titulo: () => t("Gostaria de receber uma visita?"),
  },
];

class Construtor {
  private id: number | null;
  private perguntas: Pergunta[] = [];
  private respostas = 0;
  private alterado = false;
  /** Perguntas com o quadro de ministérios aberto, mesmo sem nenhum ligado ainda. */
  private readonly comMinisterios = new Set<string>();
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
    this.form.addEventListener("change", (evento) => this.aoDigitar(evento.target as HTMLElement, "change"));
    this.lista.addEventListener("click", (evento) => this.aoClicar(evento));
    this.lista.addEventListener("keydown", (evento) => this.aoTeclar(evento));
    this.ativarArrastar();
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
    tipos.innerHTML =
      TIPOS.map(
        (item) =>
          `<button type="button" class="btn btn-sm" data-tipo="${item.tipo}"><i class="fa-solid ${item.icone} me-2 text-primary"></i>${escapeHtml(item.nome())}</button>`,
      ).join("") +
      `<div class="w-100 text-body-secondary small mt-2">${escapeHtml(t("Campos prontos"))}</div>` +
      MODULOS.map(
        (item, i) =>
          `<button type="button" class="btn btn-sm" data-modulo="${i}"><i class="fa-solid ${item.icone} me-2 text-primary"></i>${escapeHtml(item.nome())}</button>`,
      ).join("");
    tipos.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("button[data-tipo], button[data-modulo]");
      if (!botao) {
        return;
      }
      const modulo = botao.dataset.modulo !== undefined ? MODULOS[Number(botao.dataset.modulo)] : undefined;
      if (modulo) {
        const nova = perguntaNova(modulo.tipo);
        nova.titulo = modulo.titulo();
        nova.opcoes = modulo.opcoes ? modulo.opcoes() : nova.opcoes;
        this.perguntas.push(nova);
      } else {
        this.perguntas.push(perguntaNova(botao.dataset.tipo as Tipo));
      }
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
    el<HTMLAnchorElement>("questionarioResultados").href =
      `${window.CRM?.root ?? ""}/v2/questionarios/${q.id}/resultados`;
    const qr = `${window.CRM?.root ?? ""}/api/questionarios/${q.id}/qrcode?v=${encodeURIComponent(q.link)}`;
    el<HTMLImageElement>("questionarioQr").src = `${qr}&formato=svg`;
    el<HTMLAnchorElement>("questionarioQrPng").href = `${qr}&formato=png&baixar=1`;
    el<HTMLAnchorElement>("questionarioQrSvg").href = `${qr}&formato=svg&baixar=1`;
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
    if (p.tipo === "simnao") {
      corpo = `<div class="sara-questionario-exemplo mt-3" aria-hidden="true">${escapeHtml(t("Sim"))} / ${escapeHtml(t("Não"))}</div>`;
    } else if (EDITA_OPCOES.includes(p.tipo)) {
      const marcador =
        p.tipo === "unica"
          ? "fa-regular fa-circle"
          : p.tipo === "lista"
            ? "fa-solid fa-caret-down"
            : "fa-regular fa-square";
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
        <div class="d-flex flex-wrap gap-3">
          <button type="button" class="btn btn-link btn-sm px-0" data-acao="maisOpcao"><i class="fa-solid fa-plus me-1"></i>${escapeHtml(t("Adicionar opção"))}</button>
          ${
            ministeriosDaIgreja().length > 0 && !this.mostraMinisterios(p)
              ? `<button type="button" class="btn btn-link btn-sm px-0" data-acao="ministerios"><i class="fa-solid fa-hand-holding-heart me-1"></i>${escapeHtml(t("Sugerir ministério conforme a opção"))}</button>`
              : ""
          }
        </div>
      </div>
      ${this.blocoDeMinisterios(p)}`;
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
        p.tipo === "paragrafo"
          ? t("Resposta longa")
          : p.tipo === "data"
            ? t("dd/mm/aaaa")
            : p.tipo === "numero"
              ? t("Só números")
              : p.tipo === "email"
                ? t("nome@exemplo.com")
                : p.tipo === "telefone"
                  ? t("(00) 00000-0000")
                  : t("Resposta curta");
      corpo = `<div class="sara-questionario-exemplo mt-3" aria-hidden="true">${escapeHtml(exemplo)}</div>`;
    }

    const anteriores = this.perguntas.slice(0, indice).filter((q) => COM_OPCOES.includes(q.tipo));

    return `<div class="card sara-questionario-pergunta" data-indice="${indice}">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="sara-questionario-alca" draggable="true" data-alca title="${escapeAttribute(t("Arraste para mudar a ordem"))}" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
          <span class="avatar avatar-sm bg-primary-lt"><i class="fa-solid ${iconeDoTipo(p.tipo)}"></i></span>
          <span class="fw-semibold">${escapeHtml(t("Pergunta {{n}}", { n: indice + 1 }))}</span>
          <select class="form-select form-select-sm w-auto ms-auto" data-campo="tipo" aria-label="${escapeAttribute(t("Tipo da pergunta {{n}}", { n: indice + 1 }))}">${tipos}</select>
        </div>
        <input type="text" class="form-control" maxlength="300" value="${escapeAttribute(p.titulo)}" data-campo="titulo" placeholder="${escapeAttribute(t("Escreva a pergunta"))}" aria-label="${escapeAttribute(t("Texto da pergunta {{n}}", { n: indice + 1 }))}" id="pergunta-${sufixo}">
        <input type="text" class="form-control form-control-sm mt-2 border-0 px-0 text-body-secondary sara-questionario-ajuda" maxlength="500" value="${escapeAttribute(p.ajuda)}" data-campo="ajuda" placeholder="${escapeAttribute(t("Explicação opcional, abaixo da pergunta"))}" aria-label="${escapeAttribute(t("Explicação da pergunta {{n}}", { n: indice + 1 }))}">
        ${corpo}
        ${this.blocoDaCondicao(p, indice)}
      </div>
      <div class="card-footer d-flex align-items-center gap-1 py-2">
        <label class="form-check form-switch mb-0 me-auto">
          <input class="form-check-input" type="checkbox" data-campo="obrigatoria"${p.obrigatoria ? " checked" : ""}>
          <span class="form-check-label">${escapeHtml(t("Obrigatória"))}</span>
        </label>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="condicao" aria-label="${escapeAttribute(t("Mostrar conforme uma resposta anterior"))}" title="${escapeAttribute(anteriores.length ? t("Mostrar conforme uma resposta anterior") : t("Para mostrar conforme uma resposta, coloque antes uma escolha única ou caixas de seleção"))}"${anteriores.length === 0 || p.condicao ? " disabled" : ""}><i class="fa-solid fa-code-branch"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="subir" aria-label="${escapeAttribute(t("Subir"))}" title="${escapeAttribute(t("Subir"))}"${indice === 0 ? " disabled" : ""}><i class="fa-solid fa-arrow-up"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="descer" aria-label="${escapeAttribute(t("Descer"))}" title="${escapeAttribute(t("Descer"))}"${indice === total - 1 ? " disabled" : ""}><i class="fa-solid fa-arrow-down"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-acao="copiar" aria-label="${escapeAttribute(t("Duplicar pergunta"))}" title="${escapeAttribute(t("Duplicar pergunta"))}"><i class="fa-regular fa-clone"></i></button>
        <button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-acao="apagar" aria-label="${escapeAttribute(t("Apagar pergunta"))}" title="${escapeAttribute(t("Apagar pergunta"))}"><i class="fa-solid fa-trash-can"></i></button>
      </div>
    </div>`;
  }

  private blocoDaCondicao(p: Pergunta, indice: number): string {
    if (!p.condicao) {
      return "";
    }
    const condicao = p.condicao;
    const posicao = this.perguntas.findIndex((q) => q.id === condicao.pergunta);
    const alvo = posicao >= 0 ? this.perguntas[posicao] : null;
    const valida = alvo !== null && posicao < indice && COM_OPCOES.includes(alvo.tipo);
    const anteriores = this.perguntas
      .map((q, i) => ({ q, i }))
      .filter(({ q, i }) => i < indice && COM_OPCOES.includes(q.tipo));
    const escolhas = [
      ...(valida ? [] : [`<option value="" selected>${escapeHtml(t("Escolha a pergunta"))}</option>`]),
      ...anteriores.map(
        ({ q, i }) =>
          `<option value="${escapeAttribute(q.id)}"${q.id === condicao.pergunta ? " selected" : ""}>${escapeHtml(
            t("Pergunta {{n}}", { n: i + 1 }) +
              (q.titulo.trim()
                ? ` · ${q.titulo.trim().length > 40 ? `${q.titulo.trim().slice(0, 39)}…` : q.titulo.trim()}`
                : ""),
          )}</option>`,
      ),
    ].join("");
    const opcoes =
      valida && alvo
        ? alvo.opcoes
            .map((opcao, o) =>
              opcao.trim() === ""
                ? ""
                : `<label class="form-selectgroup-item"><input type="checkbox" class="form-selectgroup-input" data-campo="condicaoValor" data-de="${escapeAttribute(alvo.id)}" data-valor-indice="${o}"${condicao.valores.includes(opcao) ? " checked" : ""}><span class="form-selectgroup-label">${escapeHtml(opcao)}</span></label>`,
            )
            .join("")
        : "";
    const ajuda = !valida
      ? `<p class="form-text text-danger mb-0">${escapeHtml(t("A pergunta de que esta depende precisa vir antes dela e ser de escolha única ou caixas de seleção."))}</p>`
      : condicao.valores.length === 0
        ? `<p class="form-text mb-0">${escapeHtml(t("Marque pelo menos uma resposta."))}</p>`
        : "";

    return `<div class="sara-questionario-condicao mt-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <i class="fa-solid fa-code-branch text-body-secondary" aria-hidden="true"></i>
        <label class="mb-0" for="condicao-${indice}">${escapeHtml(t("Mostrar só para quem respondeu"))}</label>
        <select class="form-select form-select-sm w-auto mw-100" id="condicao-${indice}" data-campo="condicaoPergunta">${escolhas}</select>
        <button type="button" class="btn btn-link btn-sm ms-auto px-0 text-body-secondary" data-acao="tirarCondicao">${escapeHtml(t("Tirar condição"))}</button>
      </div>
      ${opcoes ? `<div class="form-selectgroup form-selectgroup-pills mt-2" role="group" aria-label="${escapeAttribute(t("Respostas que mostram esta pergunta"))}">${opcoes}</div>` : ""}
      ${ajuda}
    </div>`;
  }

  private mostraMinisterios(p: Pergunta): boolean {
    return this.comMinisterios.has(p.id) || Object.keys(p.ministerios ?? {}).length > 0;
  }

  private blocoDeMinisterios(p: Pergunta): string {
    const ministerios = ministeriosDaIgreja();
    if (!EDITA_OPCOES.includes(p.tipo) || ministerios.length === 0 || !this.mostraMinisterios(p)) {
      return "";
    }
    const linhas = p.opcoes
      .map((opcao, o) => {
        const escolhido = p.ministerios?.[opcao] ?? 0;
        const escolhas = [`<option value="">${escapeHtml(t("Nenhum"))}</option>`]
          .concat(
            ministerios.map(
              (m) => `<option value="${m.id}"${m.id === escolhido ? " selected" : ""}>${escapeHtml(m.nome)}</option>`,
            ),
          )
          .join("");
        return `<div class="sara-questionario-ministerio">
          <label class="text-truncate" for="ministerio-${escapeAttribute(p.id)}-${o}" data-rotulo-opcao="${o}">${escapeHtml(opcao || t("Opção {{n}}", { n: o + 1 }))}</label>
          <select class="form-select form-select-sm" id="ministerio-${escapeAttribute(p.id)}-${o}" data-campo="ministerio" data-opcao-ministerio="${o}">${escolhas}</select>
        </div>`;
      })
      .join("");

    return `<div class="sara-questionario-condicao mt-3">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i class="fa-solid fa-hand-holding-heart text-body-secondary" aria-hidden="true"></i>
        <span>${escapeHtml(t("Sugerir ministério a quem marcar"))}</span>
        <button type="button" class="btn btn-link btn-sm ms-auto px-0 text-body-secondary" data-acao="tirarMinisterios">${escapeHtml(t("Tirar"))}</button>
      </div>
      <div class="d-grid gap-2">${linhas}</div>
      <p class="form-text mb-0">${escapeHtml(t("Quem responder identificado aparece nos resultados como sugestão de voluntário. Ninguém entra na equipe sem a confirmação de quem cuida do ministério."))}</p>
    </div>`;
  }

  /** Renomear uma opção leva junto as condições e o ministério que a usam. */
  private renomearOpcao(pergunta: Pergunta, antigo: string, novo: string): void {
    if (pergunta.ministerios && antigo in pergunta.ministerios) {
      const ministerio = pergunta.ministerios[antigo];
      delete pergunta.ministerios[antigo];
      if (novo !== "") {
        pergunta.ministerios[novo] = ministerio;
      }
    }
    for (const outra of this.perguntas) {
      if (outra.condicao?.pergunta === pergunta.id) {
        outra.condicao.valores = outra.condicao.valores.map((v) => (v === antigo ? novo : v));
      }
    }
  }

  private indiceDe(alvo: HTMLElement): number | null {
    const cartao = alvo.closest<HTMLElement>(".sara-questionario-pergunta");
    return cartao ? Number(cartao.dataset.indice) : null;
  }

  /** Redesenha depois que o foco saiu de um campo, devolvendo o foco ao campo equivalente. */
  private redesenharMantendoFoco(): void {
    window.setTimeout(() => {
      const ativo = document.activeElement as HTMLElement | null;
      const cartao = ativo?.closest<HTMLElement>(".sara-questionario-pergunta");
      const seletor =
        ativo && cartao && this.lista.contains(ativo)
          ? `[data-indice="${cartao.dataset.indice}"] ${[...ativo.attributes]
              .filter((a) => a.name.startsWith("data-") && a.name !== "data-indice")
              .map((a) => `[${a.name}="${CSS.escape(a.value)}"]`)
              .join("")}`
          : null;
      this.desenhar();
      if (seletor) {
        this.lista.querySelector<HTMLElement>(seletor)?.focus();
      }
    });
  }

  private aoDigitar(alvo: HTMLElement, evento = "input"): void {
    this.marcarAlterado();
    const indice = this.indiceDe(alvo);
    if (indice === null) {
      return;
    }
    const pergunta = this.perguntas[indice];
    const campo = alvo.dataset.campo;
    if (alvo.dataset.opcao !== undefined) {
      const posicao = Number(alvo.dataset.opcao);
      const novo = (alvo as HTMLInputElement).value;
      this.renomearOpcao(pergunta, pergunta.opcoes[posicao], novo);
      pergunta.opcoes[posicao] = novo;
      const rotulo = alvo.closest(".sara-questionario-pergunta")?.querySelector(`[data-rotulo-opcao="${posicao}"]`);
      if (rotulo) {
        rotulo.textContent = novo || t("Opção {{n}}", { n: posicao + 1 });
      }
      for (const marca of this.lista.querySelectorAll<HTMLInputElement>(
        `[data-campo="condicaoValor"][data-de="${CSS.escape(pergunta.id)}"][data-valor-indice="${posicao}"]`,
      )) {
        const rotulo = marca.nextElementSibling;
        if (rotulo) {
          rotulo.textContent = novo;
        }
      }
      return;
    }
    if (campo === "ministerio") {
      const opcao = pergunta.opcoes[Number(alvo.dataset.opcaoMinisterio)] ?? "";
      const ministerio = Number((alvo as HTMLSelectElement).value);
      pergunta.ministerios = { ...(pergunta.ministerios ?? {}) };
      if (ministerio > 0 && opcao !== "") {
        pergunta.ministerios[opcao] = ministerio;
      } else {
        delete pergunta.ministerios[opcao];
      }
      return;
    }
    if (campo === "condicaoPergunta" && pergunta.condicao) {
      if (evento === "change") {
        pergunta.condicao = { pergunta: (alvo as HTMLSelectElement).value, valores: [] };
        this.desenhar();
        this.lista
          .querySelector<HTMLSelectElement>(`[data-indice="${indice}"] [data-campo="condicaoPergunta"]`)
          ?.focus();
      }
      return;
    }
    if (campo === "condicaoValor" && pergunta.condicao) {
      if (evento === "change") {
        const alvoDaCondicao = this.perguntas.find((q) => q.id === pergunta.condicao?.pergunta);
        const valor = alvoDaCondicao?.opcoes[Number(alvo.dataset.valorIndice)] ?? "";
        const valores = pergunta.condicao.valores.filter((v) => v !== valor);
        if ((alvo as HTMLInputElement).checked) {
          valores.push(valor);
        }
        pergunta.condicao.valores = alvoDaCondicao ? alvoDaCondicao.opcoes.filter((o) => valores.includes(o)) : valores;
        this.redesenharMantendoFoco();
      }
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
      if (tipo === "simnao") {
        pergunta.opcoes = ["Sim", "Não"];
      } else if (EDITA_OPCOES.includes(tipo) && pergunta.opcoes.length < 2) {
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
        this.perguntas.splice(indice + 1, 0, {
          ...pergunta,
          id: idProvisorio(),
          opcoes: [...pergunta.opcoes],
          condicao: pergunta.condicao ? { ...pergunta.condicao, valores: [...pergunta.condicao.valores] } : null,
          ministerios: { ...(pergunta.ministerios ?? {}) },
        });
        foco = "[data-campo='titulo']";
        focoIndice = indice + 1;
        break;
      case "apagar":
        this.perguntas.splice(indice, 1);
        for (const outra of this.perguntas) {
          if (outra.condicao?.pergunta === pergunta.id) {
            outra.condicao = null;
          }
        }
        break;
      case "condicao": {
        const anterior = this.perguntas
          .slice(0, indice)
          .reverse()
          .find((q) => COM_OPCOES.includes(q.tipo));
        if (!anterior) {
          return;
        }
        pergunta.condicao = { pergunta: anterior.id, valores: [] };
        foco = "[data-campo='condicaoValor']";
        break;
      }
      case "ministerios":
        this.comMinisterios.add(pergunta.id);
        foco = "[data-campo='ministerio']";
        break;
      case "tirarMinisterios":
        this.comMinisterios.delete(pergunta.id);
        pergunta.ministerios = {};
        foco = "[data-acao='ministerios']";
        break;
      case "tirarCondicao":
        pergunta.condicao = null;
        foco = "[data-acao='condicao']";
        break;
      case "maisOpcao":
        this.novaOpcao(indice, pergunta.opcoes.length);
        return;
      case "tirarOpcao": {
        const [tirada] = pergunta.opcoes.splice(Number(botao.dataset.opcaoIndice), 1);
        for (const outra of this.perguntas) {
          if (outra.condicao?.pergunta === pergunta.id) {
            outra.condicao.valores = outra.condicao.valores.filter((v) => v !== tirada);
          }
        }
        if (pergunta.ministerios) {
          delete pergunta.ministerios[tirada];
        }
        foco = "[data-acao='maisOpcao']";
        break;
      }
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

  private ativarArrastar(): void {
    let origem: number | null = null;
    const limpar = (): void => {
      for (const cartao of this.lista.querySelectorAll(".sara-arrastando, .sara-solte-antes, .sara-solte-depois")) {
        cartao.classList.remove("sara-arrastando", "sara-solte-antes", "sara-solte-depois");
      }
    };
    const cartaoDe = (alvo: EventTarget | null): HTMLElement | null =>
      (alvo as HTMLElement | null)?.closest<HTMLElement>("[data-indice]") ?? null;
    this.lista.addEventListener("dragstart", (evento) => {
      const alca = (evento.target as HTMLElement).closest("[data-alca]");
      const cartao = cartaoDe(evento.target);
      if (!alca || !cartao || !evento.dataTransfer) {
        evento.preventDefault();
        return;
      }
      origem = Number(cartao.dataset.indice);
      evento.dataTransfer.effectAllowed = "move";
      evento.dataTransfer.setData("text/plain", String(origem));
      cartao.classList.add("sara-arrastando");
    });
    this.lista.addEventListener("dragover", (evento) => {
      const cartao = cartaoDe(evento.target);
      if (origem === null || !cartao) {
        return;
      }
      evento.preventDefault();
      const caixa = cartao.getBoundingClientRect();
      const antes = evento.clientY < caixa.top + caixa.height / 2;
      for (const outro of this.lista.querySelectorAll(".sara-solte-antes, .sara-solte-depois")) {
        outro.classList.remove("sara-solte-antes", "sara-solte-depois");
      }
      cartao.classList.add(antes ? "sara-solte-antes" : "sara-solte-depois");
    });
    this.lista.addEventListener("drop", (evento) => {
      const cartao = cartaoDe(evento.target);
      if (origem === null || !cartao) {
        return;
      }
      evento.preventDefault();
      const caixa = cartao.getBoundingClientRect();
      let destino = Number(cartao.dataset.indice) + (evento.clientY < caixa.top + caixa.height / 2 ? 0 : 1);
      const [movida] = this.perguntas.splice(origem, 1);
      if (origem < destino) {
        destino--;
      }
      this.perguntas.splice(destino, 0, movida);
      this.perguntas.forEach((pergunta, posicao) => {
        const fonte = pergunta.condicao ? this.perguntas.findIndex((q) => q.id === pergunta.condicao?.pergunta) : -1;
        if (pergunta.condicao && (fonte < 0 || fonte >= posicao)) {
          pergunta.condicao = null;
        }
      });
      origem = null;
      limpar();
      this.marcarAlterado();
      this.desenhar();
    });
    this.lista.addEventListener("dragend", () => {
      origem = null;
      limpar();
    });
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
