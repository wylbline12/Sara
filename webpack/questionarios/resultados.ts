/**
 * Resultados de um questionário (SARA): resumo por pergunta com barras, respostas uma a uma e
 * planilha, tudo com o mesmo filtro de período e de quem respondeu.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { el, mensagemDe, pedir, respostasTexto, t } from "./api";

interface Barra {
  texto: string;
  total: number;
  pct: number;
  removida: boolean;
}

interface Grupo {
  total: number;
  pct: number;
}

interface Resumo {
  id: string;
  tipo:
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
  titulo: string;
  respondentes: number;
  opcoes?: Barra[];
  media?: number | null;
  indice?: number | null;
  grupos?: { detratores: Grupo; neutros: Grupo; promotores: Grupo };
  textos?: { texto: string; em: string }[];
  outras?: number;
}

interface Painel {
  total: number;
  identificadas: number;
  ultima: string;
  resumo: Resumo[];
  limite: number;
  temMinisterios: boolean;
}

interface PessoaLigada {
  id: number;
  nome: string;
  url: string;
}

interface Sugestao {
  resposta: number;
  em: string;
  nome: string;
  email: string;
  pessoa: PessoaLigada | null;
  provavel: PessoaLigada | null;
  ministerios: { id: number; nome: string; jaServe: boolean; podeIncluir: boolean; semEquipe: boolean }[];
}

interface Resposta {
  id: number;
  em: string;
  nome: string;
  email: string;
  telefone: string;
  pessoa: PessoaLigada | null;
  itens: { pergunta: string; resposta: string }[];
}

interface Pagina {
  total: number;
  pagina: number;
  paginas: number;
  respostas: Resposta[];
}

const TEXTOS_NO_RESUMO = 20;
const numero = (valor: number, casas = 0): string =>
  valor.toLocaleString("pt-BR", { minimumFractionDigits: casas, maximumFractionDigits: casas });

/** Largura e altura das marcas vêm dos dados; ficam fora do HTML gerado. */
function aplicarMedidas(raiz: HTMLElement): void {
  for (const marca of raiz.querySelectorAll<HTMLElement>("[data-largura]")) {
    marca.style.width = `${marca.dataset.largura}%`;
  }
  for (const marca of raiz.querySelectorAll<HTMLElement>("[data-altura]")) {
    marca.style.height = `${marca.dataset.altura}%`;
  }
}

function barras(opcoes: Barra[], respondentes: number): string {
  return `<div class="sara-barras">${opcoes
    .map((o) => {
      const dica = t("{{n}} de {{total}} ({{pct}}%)", { n: o.total, total: respondentes, pct: o.pct });
      const removida = o.removida
        ? ` <span class="text-body-secondary small">${escapeHtml(t("(não está mais no questionário)"))}</span>`
        : "";
      return `<div class="sara-barra" title="${escapeAttribute(dica)}">
        <div class="sara-barra-rotulo">${escapeHtml(o.texto)}${removida}</div>
        <div class="sara-barra-trilho" aria-hidden="true"><div class="sara-barra-valor" data-largura="${o.pct}"></div></div>
        <div class="sara-barra-pct"><span class="visually-hidden">${escapeHtml(dica)}</span><span aria-hidden="true">${o.pct}%</span></div>
      </div>`;
    })
    .join("")}</div>`;
}

function nps(r: Resumo): string {
  if (!r.grupos || !r.opcoes || r.indice === null || r.indice === undefined) {
    return "";
  }
  const grupos = [
    { chave: "detratores", nome: t("Detratores (0 a 6)"), ...r.grupos.detratores },
    { chave: "neutros", nome: t("Neutros (7 e 8)"), ...r.grupos.neutros },
    { chave: "promotores", nome: t("Promotores (9 e 10)"), ...r.grupos.promotores },
  ];
  const maior = Math.max(...r.opcoes.map((o) => o.total), 1);
  const sinal = r.indice > 0 ? "+" : "";
  return `<div class="d-flex flex-wrap align-items-end gap-4 mb-3">
      <div>
        <div class="sara-nps-indice">${sinal}${r.indice}</div>
        <div class="small text-body-secondary">${escapeHtml(t("índice NPS, de −100 a +100"))}</div>
      </div>
      <div class="small text-body-secondary">${escapeHtml(t("Nota média {{media}}", { media: numero(r.media ?? 0, 1) }))}</div>
    </div>
    <div class="sara-nps" aria-hidden="true">${grupos
      .filter((g) => g.total > 0)
      .map(
        (g) =>
          `<div class="sara-nps-${g.chave}" data-largura="${g.pct}" title="${escapeAttribute(`${g.nome}: ${g.total} (${g.pct}%)`)}"></div>`,
      )
      .join("")}</div>
    <ul class="sara-legenda">${grupos
      .map(
        (g) =>
          `<li><span class="sara-legenda-cor sara-nps-${g.chave}" aria-hidden="true"></span>${escapeHtml(g.nome)} <strong>${g.pct}%</strong> <span class="text-body-secondary">(${g.total})</span></li>`,
      )
      .join("")}</ul>
    <div class="sara-colunas" role="img" aria-label="${escapeAttribute(
      t("Quantas pessoas deram cada nota: {{lista}}", {
        lista: r.opcoes.map((o) => `${o.texto}: ${o.total}`).join(", "),
      }),
    )}">${r.opcoes
      .map(
        (
          o,
        ) => `<div class="sara-coluna" title="${escapeAttribute(t("Nota {{nota}}: {{n}}", { nota: o.texto, n: o.total }))}">
          <div class="sara-coluna-area"><div class="sara-coluna-valor" data-altura="${Math.round((o.total * 100) / maior)}"></div></div>
          <div class="sara-coluna-rotulo">${escapeHtml(o.texto)}</div>
        </div>`,
      )
      .join("")}</div>`;
}

function textos(r: Resumo): string {
  const lista = r.textos ?? [];
  if (lista.length === 0) {
    return "";
  }
  const nota =
    r.respondentes > TEXTOS_NO_RESUMO
      ? `<p class="small text-body-secondary mt-3 mb-0">${escapeHtml(
          t("Mostrando as {{n}} mais recentes de {{total}}. Todas estão nas respostas uma a uma e na planilha.", {
            n: TEXTOS_NO_RESUMO,
            total: r.respondentes,
          }),
        )}</p>`
      : "";
  return `<ul class="sara-textos${r.tipo === "data" ? " sara-textos-datas" : ""}">${lista
    .map((item) => `<li><p>${escapeHtml(item.texto)}</p><span>${escapeHtml(item.em)}</span></li>`)
    .join("")}</ul>${nota}`;
}

function secao(r: Resumo, indice: number): string {
  let conteudo = "";
  if (r.respondentes === 0) {
    conteudo = `<p class="text-body-secondary mb-0">${escapeHtml(t("Ninguém respondeu esta pergunta ainda."))}</p>`;
  } else if (r.tipo === "nps") {
    conteudo = nps(r);
  } else if (r.opcoes) {
    const media =
      r.tipo === "escala" && r.media !== null && r.media !== undefined
        ? `<p class="mb-3"><span class="h2 mb-0">${numero(r.media, 1)}</span> <span class="text-body-secondary">${escapeHtml(t("de média, numa escala de 1 a 5"))}</span></p>`
        : "";
    const outras =
      r.tipo === "texto"
        ? `<p class="small text-body-secondary mt-3 mb-0">${escapeHtml(
            r.outras
              ? t(
                  "As respostas mais repetidas, sem diferença de maiúsculas. Outras {{n}} diferentes estão nas respostas uma a uma e na planilha.",
                  { n: r.outras },
                )
              : t("Respostas iguais, sem diferença de maiúsculas, contam juntas."),
          )}</p>`
        : "";
    conteudo = media + barras(r.opcoes, r.respondentes) + outras;
  } else {
    conteudo = textos(r);
  }
  const dica =
    r.tipo === "multipla" && r.respondentes > 0 ? ` · ${escapeHtml(t("cada pessoa pode marcar mais de uma"))}` : "";
  return `<section class="list-group-item py-4" aria-labelledby="resumo-${escapeAttribute(r.id)}">
    <h3 class="h4 mb-1" id="resumo-${escapeAttribute(r.id)}"><span class="text-body-secondary me-2">${indice + 1}</span>${escapeHtml(r.titulo)}</h3>
    <p class="small text-body-secondary mb-3">${escapeHtml(respostasTexto(r.respondentes))}${dica}</p>
    ${conteudo}
  </section>`;
}

class Resultados {
  private pagina = 1;
  private respostasCarregadas = false;
  private pedido = 0;

  private readonly de = el<HTMLInputElement>("resultadosDe");
  private readonly ate = el<HTMLInputElement>("resultadosAte");
  private readonly quem = el<HTMLSelectElement>("resultadosQuem");
  private readonly resumo = el<HTMLElement>("resultadosResumo");
  private readonly lista = el<HTMLElement>("resultadosLista");
  private readonly sugestoes = el<HTMLElement>("resultadosMinisterios");
  private sugestoesCarregadas = false;

  constructor(private readonly id: number) {}

  iniciar(): void {
    el("resultadosFiltro").addEventListener("change", () => this.aoFiltrar());
    el("resultadosFiltro").addEventListener("submit", (evento) => evento.preventDefault());
    el("resultadosAbaRespostas").addEventListener("shown.bs.tab", () => {
      if (!this.respostasCarregadas) {
        void this.carregarRespostas();
      }
    });
    el("resultadosAbaMinisterios").addEventListener("shown.bs.tab", () => {
      if (!this.sugestoesCarregadas) {
        void this.carregarSugestoes();
      }
    });
    this.sugestoes.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("button[data-resposta]");
      if (botao) {
        void this.agirNaSugestao(botao);
      }
    });
    el("resultadosAnterior").addEventListener("click", () => this.irPara(this.pagina - 1));
    el("resultadosProxima").addEventListener("click", () => this.irPara(this.pagina + 1));
    this.lista.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("button[data-apagar]");
      if (botao) {
        this.apagar(Number(botao.dataset.apagar));
      }
    });
    this.atualizarPlanilha();
    void this.carregarResumo();
  }

  private filtro(): string {
    const parametros = new URLSearchParams({ de: this.de.value, ate: this.ate.value, quem: this.quem.value });
    return parametros.toString();
  }

  private aoFiltrar(): void {
    this.atualizarPlanilha();
    this.pagina = 1;
    this.respostasCarregadas = false;
    void this.carregarResumo();
    if (el("resultadosRespostas").classList.contains("active")) {
      void this.carregarRespostas();
    }
  }

  private atualizarPlanilha(): void {
    el<HTMLAnchorElement>("resultadosPlanilha").href =
      `${window.CRM?.root ?? ""}/api/questionarios/${this.id}/planilha?${this.filtro()}`;
  }

  private async carregarResumo(): Promise<void> {
    const pedido = ++this.pedido;
    let painel: Painel;
    try {
      painel = await pedir<Painel>(`/${this.id}/resultados?${this.filtro()}`);
    } catch (erro) {
      this.resumo.innerHTML = `<div class="card-body text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    if (pedido !== this.pedido) {
      return;
    }
    el("resultadosAbaMinisteriosItem").hidden = !painel.temMinisterios;
    el("resultadosTotal").textContent = numero(painel.total);
    el("resultadosIdentificadas").textContent = numero(painel.identificadas);
    el("resultadosUltima").textContent = painel.ultima || "–";
    if (painel.total === 0) {
      this.resumo.innerHTML = `<div class="empty">
        <div class="empty-icon"><i class="fa-regular fa-comments fa-2x"></i></div>
        <p class="empty-title">${escapeHtml(t("Nenhuma resposta aqui"))}</p>
        <p class="empty-subtitle text-body-secondary">${escapeHtml(
          this.de.value || this.ate.value || this.quem.value !== "todas"
            ? t("Nenhuma resposta combina com o filtro. Tente outro período.")
            : t("Quando alguém responder pelo link, o resumo aparece aqui."),
        )}</p>
      </div>`;
      return;
    }
    const aviso =
      painel.total > painel.limite
        ? `<div class="alert alert-info m-3">${escapeHtml(
            t(
              "O resumo considera as {{limite}} primeiras respostas do filtro. Escolha um período menor para ver as demais.",
              {
                limite: numero(painel.limite),
              },
            ),
          )}</div>`
        : "";
    this.resumo.innerHTML = `${aviso}<div class="list-group list-group-flush">${painel.resumo.map(secao).join("")}</div>`;
    aplicarMedidas(this.resumo);
  }

  private irPara(pagina: number): void {
    this.pagina = pagina;
    void this.carregarRespostas();
    el("resultadosRespostas").scrollIntoView({ block: "start", behavior: "smooth" });
  }

  private async carregarRespostas(): Promise<void> {
    this.respostasCarregadas = true;
    let dados: Pagina;
    try {
      dados = await pedir<Pagina>(`/${this.id}/respostas?${this.filtro()}&pagina=${this.pagina}`);
    } catch (erro) {
      this.lista.innerHTML = `<div class="card-body text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    this.pagina = dados.pagina;
    const paginas = el<HTMLElement>("resultadosPaginas");
    paginas.hidden = dados.total === 0;
    el("resultadosPaginaTexto").textContent = t("Página {{p}} de {{total}} · {{n}}", {
      p: dados.pagina,
      total: dados.paginas,
      n: respostasTexto(dados.total),
    });
    el<HTMLButtonElement>("resultadosAnterior").disabled = dados.pagina <= 1;
    el<HTMLButtonElement>("resultadosProxima").disabled = dados.pagina >= dados.paginas;
    if (dados.total === 0) {
      this.lista.innerHTML = `<div class="card-body text-body-secondary">${escapeHtml(t("Nenhuma resposta com este filtro."))}</div>`;
      return;
    }
    this.lista.innerHTML = `<div class="list-group list-group-flush">${dados.respostas
      .map((r) => {
        const contato = [r.telefone, r.email].filter(Boolean).map(escapeHtml).join(" · ");
        const quem = r.pessoa
          ? `<a class="fw-semibold" href="${escapeAttribute(r.pessoa.url)}" title="${escapeAttribute(t("Ver a ficha"))}"><i class="fa-regular fa-id-card me-1" aria-hidden="true"></i>${escapeHtml(r.pessoa.nome)}</a>`
          : r.nome
            ? `<span class="fw-semibold">${escapeHtml(r.nome)}</span>`
            : contato
              ? ""
              : `<span class="text-body-secondary">${escapeHtml(t("Anônima"))}</span>`;
        const itens = r.itens
          .map(
            (item) =>
              `<dt class="col-sm-5 fw-normal text-body-secondary">${escapeHtml(item.pergunta)}</dt><dd class="col-sm-7">${escapeHtml(item.resposta)}</dd>`,
          )
          .join("");
        return `<article class="list-group-item py-3">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            ${quem}${contato ? `<span class="small text-body-secondary">${contato}</span>` : ""}
            <span class="small text-body-secondary ms-auto">${escapeHtml(r.em)}</span>
            <button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-apagar="${r.id}" aria-label="${escapeAttribute(t("Apagar a resposta de {{em}}", { em: r.em }))}" title="${escapeAttribute(t("Apagar resposta"))}"><i class="fa-solid fa-trash-can"></i></button>
          </div>
          <dl class="row mb-0 small sara-resposta">${itens}</dl>
        </article>`;
      })
      .join("")}</div>`;
  }

  private async carregarSugestoes(): Promise<void> {
    let lista: Sugestao[];
    try {
      ({ sugestoes: lista } = await pedir<{ sugestoes: Sugestao[] }>(`/${this.id}/sugestoes`));
    } catch (erro) {
      this.sugestoes.innerHTML = `<div class="card-body text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    this.sugestoesCarregadas = true;
    const explicacao = `<div class="card-body border-bottom small text-body-secondary">${escapeHtml(
      t(
        "Quem marcou uma opção ligada a um ministério. Inclua na equipe de voluntários quem você conhece e conversou; a pessoa passa a aparecer nas escalas desse ministério.",
      ),
    )}</div>`;
    if (lista.length === 0) {
      this.sugestoes.innerHTML = `${explicacao}<div class="card-body text-body-secondary">${escapeHtml(
        t("Ainda ninguém identificado marcou uma opção ligada a um ministério."),
      )}</div>`;
      return;
    }
    this.sugestoes.innerHTML = `${explicacao}<div class="list-group list-group-flush">${lista.map((s) => this.sugestao(s)).join("")}</div>`;
  }

  private sugestao(s: Sugestao): string {
    let quem: string;
    let acoes: string;
    if (s.pessoa) {
      quem = `<a class="fw-semibold" href="${escapeAttribute(s.pessoa.url)}"><i class="fa-regular fa-id-card me-1" aria-hidden="true"></i>${escapeHtml(s.pessoa.nome)}</a>`;
      acoes = s.ministerios
        .map((m) => {
          if (m.jaServe) {
            return `<span class="badge bg-success-lt"><i class="fa-solid fa-check me-1" aria-hidden="true"></i>${escapeHtml(t("Já serve em {{m}}", { m: m.nome }))}</span>`;
          }
          if (m.semEquipe) {
            return `<span class="badge bg-secondary-lt" title="${escapeAttribute(t("Este ministério ainda não tem equipe de voluntários. Abra o ministério no painel para criá-la."))}">${escapeHtml(t("{{m}}: sem equipe", { m: m.nome }))}</span>`;
          }
          if (!m.podeIncluir) {
            return `<span class="badge bg-secondary-lt" title="${escapeAttribute(t("Só quem cuida deste ministério pode incluir voluntários nele."))}">${escapeHtml(m.nome)}</span>`;
          }
          return `<button type="button" class="btn btn-sm" data-resposta="${s.resposta}" data-ministerio="${m.id}"><i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>${escapeHtml(t("Incluir em {{m}}", { m: m.nome }))}</button>`;
        })
        .join("");
    } else {
      const nome = s.nome || s.email;
      quem = `<span class="fw-semibold">${escapeHtml(nome)}</span> <span class="small text-body-secondary">${escapeHtml(t("sem ficha ligada"))}</span>`;
      const sugeridos = escapeHtml(t("Sugere: {{lista}}", { lista: s.ministerios.map((m) => m.nome).join(", ") }));
      acoes = s.provavel
        ? `<span class="small">${escapeHtml(t("Mesmo e-mail de"))} <a href="${escapeAttribute(s.provavel.url)}">${escapeHtml(s.provavel.nome)}</a></span>
           <button type="button" class="btn btn-sm" data-resposta="${s.resposta}" data-ligar="${s.provavel.id}"><i class="fa-solid fa-link me-1" aria-hidden="true"></i>${escapeHtml(t("Ligar à ficha"))}</button>
           <span class="small text-body-secondary">${sugeridos}</span>`
        : `<span class="small text-body-secondary">${sugeridos}. ${escapeHtml(
            t("Sem ficha com este contato: cadastre a pessoa ou peça que responda pelo portal do membro."),
          )}</span>`;
    }

    return `<div class="list-group-item py-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        ${quem}
        <span class="small text-body-secondary ms-auto">${escapeHtml(s.em)}</span>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 mt-2">${acoes}</div>
    </div>`;
  }

  private async agirNaSugestao(botao: HTMLButtonElement): Promise<void> {
    botao.disabled = true;
    try {
      if (botao.dataset.ligar) {
        await pedir(`/${this.id}/respostas/${botao.dataset.resposta}/pessoa`, "PUT", {
          pessoa: Number(botao.dataset.ligar),
        });
        notifySuccess(t("Resposta ligada à ficha."));
        this.respostasCarregadas = false;
      } else {
        const { incluida } = await pedir<{ incluida: boolean }>(
          `/${this.id}/respostas/${botao.dataset.resposta}/ministerio`,
          "POST",
          { ministerio: Number(botao.dataset.ministerio) },
        );
        notifySuccess(incluida ? t("Pessoa incluída na equipe de voluntários.") : t("A pessoa já estava na equipe."));
      }
      await this.carregarSugestoes();
    } catch (erro) {
      notifyError(mensagemDe(erro));
      botao.disabled = false;
    }
  }

  private apagar(respostaId: number): void {
    confirmAction(
      t("Apagar esta resposta?"),
      escapeHtml(t("Ela some do resumo e da planilha. Não dá para desfazer.")),
      () => {
        void (async () => {
          try {
            await pedir(`/${this.id}/respostas/${respostaId}`, "DELETE");
            notifySuccess(t("Resposta apagada."));
            await Promise.all([this.carregarResumo(), this.carregarRespostas()]);
          } catch (erro) {
            notifyError(mensagemDe(erro));
          }
        })();
      },
      { tone: "danger", confirmLabel: t("Apagar"), cancelLabel: t("Cancelar") },
    );
  }
}

function iniciar(): void {
  const dados = (window.CRM as { questionario?: { id: number | null } } | undefined)?.questionario;
  if (document.getElementById("questionarioResultadosPagina") && dados?.id) {
    new Resultados(dados.id).iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
