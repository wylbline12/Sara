/**
 * Pregações do site público (SARA): a lista no painel e o formulário de uma pregação com
 * pré-visualização ao lado. Nada é gravado sem "Salvar rascunho" ou "Publicar".
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { escolherImagem } from "./midia";
import {
  carregarPregacao,
  type DadosDaPregacao,
  ErroDoSite,
  excluirPregacao,
  listarPregacoes,
  previaDaPregacao,
  salvarPregacao,
} from "./site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);
const raiz = (): string => window.CRM?.root ?? "";

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");
}

function campo(id: string): HTMLInputElement | HTMLTextAreaElement {
  return document.getElementById(id) as HTMLInputElement | HTMLTextAreaElement;
}

function dataCurta(iso: string): string {
  return new Date(`${iso}T12:00:00`).toLocaleDateString("pt-BR", { day: "numeric", month: "short", year: "numeric" });
}

export async function iniciarPregacoes(): Promise<void> {
  const lista = document.getElementById("sitePregacoesLista") as HTMLElement;
  try {
    const { pregacoes, site } = await listarPregacoes();
    if (!site.existe) {
      lista.innerHTML = `<div class="list-group-item">${escapeHtml(t("Salve a configuração do site antes de cadastrar pregações."))} <a href="${escapeAttribute(`${raiz()}/v2/site`)}">${escapeHtml(t("Ir para o site da igreja"))}</a></div>`;
      return;
    }
    lista.innerHTML =
      pregacoes.length === 0
        ? `<div class="list-group-item text-body-secondary">${escapeHtml(t('Nenhuma pregação ainda. Use "Nova pregação" para cadastrar a primeira.'))}</div>`
        : pregacoes
            .map((p) => {
              const status =
                p.status === "publicada"
                  ? `<span class="badge bg-success-lt">${escapeHtml(t("Publicada"))}</span>`
                  : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
              const detalhes = [dataCurta(p.data), p.pregador, p.serie].filter((d) => d !== "").join(" · ");
              return `
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="${escapeAttribute(`${raiz()}/v2/site/pregacoes/${p.id}`)}">
                  ${p.capa ? `<img src="${escapeAttribute(p.capa)}" alt="" class="sara-site-blog-capa">` : `<span class="sara-site-blog-capa sara-site-blog-sem-capa"><i class="fa-solid fa-microphone-lines" aria-hidden="true"></i></span>`}
                  <span class="flex-grow-1 text-truncate">
                    <span class="d-block fw-medium text-truncate">${escapeHtml(p.titulo)}</span>
                    <span class="d-block text-body-secondary small text-truncate">${escapeHtml(detalhes)}</span>
                  </span>
                  ${status}
                </a>`;
            })
            .join("");
  } catch (erro) {
    lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
  }
}

const CAMPOS = ["titulo", "slug", "data", "pregador", "serie", "passagem", "video", "audio", "resumo"] as const;

const idDoCampo = (nome: (typeof CAMPOS)[number]): string => `sermao${nome[0].toUpperCase()}${nome.slice(1)}`;

export class EditorDePregacao {
  private id: number | null;
  private status: "rascunho" | "publicada" = "rascunho";
  private url = "";
  private capa = "";
  private alterado = false;
  private espera: number | undefined;
  private readonly previa = document.getElementById("sermaoPrevia") as HTMLIFrameElement;

  constructor(id: number | null) {
    this.id = id;
  }

  async iniciar(): Promise<void> {
    try {
      const { series } = await listarPregacoes();
      (document.getElementById("sermaoSeries") as HTMLElement).innerHTML = series
        .map((s) => `<option value="${escapeAttribute(s)}"></option>`)
        .join("");
      if (this.id !== null) {
        const { pregacao } = await carregarPregacao(this.id);
        for (const nome of CAMPOS) {
          campo(idDoCampo(nome)).value = pregacao[nome];
        }
        this.capa = pregacao.capa;
        this.status = pregacao.status;
        this.url = pregacao.url;
      } else {
        campo("sermaoData").value = new Date().toLocaleDateString("en-CA");
      }
    } catch (erro) {
      notifyError(mensagemDe(erro));
      return;
    }
    this.desenharCapa();
    this.atualizarAcoes();
    this.ligarEventos();
    this.agendarPrevia(0);
  }

  private desenharCapa(): void {
    const miniatura = document.getElementById("sermaoCapaMiniatura") as HTMLImageElement;
    miniatura.classList.toggle("d-none", this.capa === "");
    document.getElementById("sermaoRemoverCapa")?.classList.toggle("d-none", this.capa === "");
    if (this.capa !== "") {
      miniatura.src = this.capa;
    }
  }

  private ligarEventos(): void {
    const form = document.getElementById("sermaoDados") as HTMLFormElement;
    form.addEventListener("input", () => this.mudou());
    form.addEventListener("submit", (evento) => evento.preventDefault());
    document.getElementById("sermaoRascunho")?.addEventListener("click", () => void this.salvar("rascunho"));
    document.getElementById("sermaoPublicar")?.addEventListener("click", () => void this.salvar("publicada"));
    document.getElementById("sermaoExcluir")?.addEventListener("click", () => this.excluir());
    document.getElementById("sermaoEscolherCapa")?.addEventListener("click", () => {
      void escolherImagem().then((midia) => {
        if (midia) {
          this.capa = midia.url;
          this.desenharCapa();
          this.mudou();
        }
      });
    });
    document.getElementById("sermaoRemoverCapa")?.addEventListener("click", () => {
      this.capa = "";
      this.desenharCapa();
      this.mudou();
    });
    for (const botao of document.querySelectorAll<HTMLButtonElement>("[data-largura]")) {
      botao.addEventListener("click", () => {
        for (const outro of document.querySelectorAll<HTMLButtonElement>("[data-largura]")) {
          outro.classList.toggle("active", outro === botao);
          outro.setAttribute("aria-pressed", String(outro === botao));
        }
        this.previa.style.width = botao.dataset.largura ?? "100%";
      });
    }
    window.addEventListener("beforeunload", (evento) => {
      if (this.alterado) {
        evento.preventDefault();
      }
    });
  }

  private dados(status: "rascunho" | "publicada"): DadosDaPregacao {
    const valores = Object.fromEntries(CAMPOS.map((nome) => [nome, campo(idDoCampo(nome)).value])) as Record<
      (typeof CAMPOS)[number],
      string
    >;
    return { ...valores, capa: this.capa, status };
  }

  private mudou(): void {
    this.alterado = true;
    this.atualizarAcoes();
    this.agendarPrevia();
  }

  private agendarPrevia(atraso = 400): void {
    window.clearTimeout(this.espera);
    this.espera = window.setTimeout(async () => {
      try {
        const { html } = await previaDaPregacao(this.dados(this.status));
        this.previa.srcdoc = html;
      } catch {
        // A pré-visualização é só apoio: um erro aqui não impede salvar.
      }
    }, atraso);
  }

  private atualizarAcoes(): void {
    const situacao = this.status === "publicada" ? t("Publicada") : t("Rascunho");
    (document.getElementById("sermaoEstado") as HTMLElement).textContent =
      this.id === null
        ? t("Pregação nova, ainda não salva")
        : this.alterado
          ? `${situacao} · ${t("alterações não salvas")}`
          : situacao;
    document.getElementById("sermaoExcluir")?.classList.toggle("d-none", this.id === null);
    const ver = document.getElementById("sermaoVer") as HTMLAnchorElement;
    ver.classList.toggle("d-none", this.id === null || this.status !== "publicada");
    ver.href = this.url;
    (document.getElementById("sermaoPublicar") as HTMLButtonElement).textContent =
      this.status === "publicada" ? t("Salvar e publicar") : t("Publicar");
    (document.getElementById("sermaoRascunho") as HTMLButtonElement).textContent =
      this.status === "publicada" ? t("Voltar para rascunho") : t("Salvar rascunho");
  }

  private async salvar(status: "rascunho" | "publicada"): Promise<void> {
    const botoes = document.querySelectorAll<HTMLButtonElement>("#sermaoAcoes button");
    for (const botao of botoes) botao.disabled = true;
    try {
      const { pregacao } = await salvarPregacao(this.id, this.dados(status));
      const nova = this.id === null;
      this.id = pregacao.id;
      this.status = pregacao.status;
      this.url = pregacao.url;
      campo("sermaoSlug").value = pregacao.slug;
      this.alterado = false;
      if (nova) {
        window.history.replaceState(null, "", `${raiz()}/v2/site/pregacoes/${pregacao.id}`);
      }
      notifySuccess(status === "publicada" ? t("Pregação publicada.") : t("Rascunho salvo."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    } finally {
      for (const botao of botoes) botao.disabled = false;
      this.atualizarAcoes();
    }
  }

  private excluir(): void {
    if (this.id === null) {
      return;
    }
    const id = this.id;
    confirmAction(
      t("Excluir pregação"),
      escapeHtml(t("A pregação sai do site e não pode ser recuperada.")),
      async () => {
        try {
          await excluirPregacao(id);
          this.alterado = false;
          window.location.href = `${raiz()}/v2/site/pregacoes`;
        } catch (erro) {
          notifyError(mensagemDe(erro));
        }
      },
      { confirmLabel: t("Excluir") },
    );
  }
}
