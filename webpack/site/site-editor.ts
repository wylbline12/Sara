/**
 * Editor do site público (SARA): a página com a configuração do site e a lista de páginas, e o
 * editor de uma página por blocos com pré-visualização ao lado. Nada é gravado sem "Salvar
 * rascunho" ou "Publicar"; a pré-visualização monta a página com o que está no formulário.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { escolherImagem } from "./midia";
import { EditorDeAparencia } from "./site-aparencia";
import {
  type Bloco,
  type Campo,
  type Catalogo,
  carregarPagina,
  carregarVersao,
  type DadosDaPagina,
  ErroDoSite,
  excluirPagina,
  type Horario,
  listarPosts,
  listarVersoes,
  type PaginaResumo,
  previaDaPagina,
  resumoDoSite,
  salvarPagina,
  salvarSite,
} from "./site-api";
import { ListaDeMensagens } from "./site-mensagens";
import { EditorDeMenu } from "./site-menu";
import { EditorDePregacao, iniciarPregacoes } from "./site-pregacoes";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);
const raiz = (): string => window.CRM?.root ?? "";

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");
}

function campoDeTexto(id: string): HTMLInputElement | HTMLTextAreaElement {
  return document.getElementById(id) as HTMLInputElement | HTMLTextAreaElement;
}

function marcado(id: string): HTMLInputElement {
  return document.getElementById(id) as HTMLInputElement;
}

// ---------- Página "Site da igreja" ----------

function linhaDaPagina(p: PaginaResumo): string {
  const status =
    p.status === "publicada"
      ? `<span class="badge bg-success-lt">${escapeHtml(t("Publicada"))}</span>`
      : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
  const inicial = p.inicial ? `<span class="badge bg-primary-lt">${escapeHtml(t("Inicial"))}</span>` : "";
  return `
    <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="${escapeAttribute(`${raiz()}/v2/site/paginas/${p.id}`)}">
      <span class="flex-grow-1 text-truncate">
        <span class="d-block fw-medium text-truncate">${escapeHtml(p.titulo)}</span>
        <span class="d-block text-body-secondary small text-truncate">${escapeHtml(p.inicial ? "/" : `/${p.slug}`)}</span>
      </span>
      ${inicial}${status}
    </a>`;
}

async function iniciarSite(): Promise<void> {
  const lista = document.getElementById("sitePaginasLista");
  const form = document.getElementById("siteConfig") as HTMLFormElement | null;
  if (!lista || !form) {
    return;
  }
  const menu = new EditorDeMenu();
  const preencher = (resumo: Awaited<ReturnType<typeof resumoDoSite>>): void => {
    campoDeTexto("siteTitulo").value = resumo.site.titulo;
    campoDeTexto("siteDescricao").value = resumo.site.descricao;
    campoDeTexto("siteDominio").value = resumo.site.dominio;
    campoDeTexto("siteAoVivo").value = resumo.site.aoVivo;
    marcado("sitePublicado").checked = resumo.site.publicado;
    for (const campo of form.querySelectorAll<HTMLInputElement>("[data-rede]")) {
      campo.value = resumo.site.redes[campo.dataset.rede ?? ""] ?? "";
    }
    menu.carregar(resumo);
    lista.innerHTML =
      resumo.paginas.length === 0
        ? `<div class="list-group-item text-body-secondary">${escapeHtml(t("Nenhuma página ainda. Comece pela página inicial."))}</div>`
        : resumo.paginas.map(linhaDaPagina).join("");
  };
  try {
    preencher(await resumoDoSite());
  } catch (erro) {
    lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
    return;
  }
  form.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const botao = document.getElementById("siteSalvar") as HTMLButtonElement;
    botao.disabled = true;
    try {
      preencher(
        await salvarSite({
          titulo: campoDeTexto("siteTitulo").value,
          descricao: campoDeTexto("siteDescricao").value,
          dominio: campoDeTexto("siteDominio").value,
          aoVivo: campoDeTexto("siteAoVivo").value,
          publicado: marcado("sitePublicado").checked,
          redes: Object.fromEntries(
            [...form.querySelectorAll<HTMLInputElement>("[data-rede]")].map((c) => [c.dataset.rede ?? "", c.value]),
          ),
        }),
      );
      notifySuccess(t("Configuração do site salva."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    } finally {
      botao.disabled = false;
    }
  });
}

// ---------- Blog ----------

async function iniciarBlog(): Promise<void> {
  const lista = document.getElementById("siteBlogLista") as HTMLElement;
  try {
    const { posts, site } = await listarPosts();
    if (!site.existe) {
      lista.innerHTML = `<div class="list-group-item">${escapeHtml(t("Salve a configuração do site antes de escrever posts."))} <a href="${escapeAttribute(`${raiz()}/v2/site`)}">${escapeHtml(t("Ir para o site da igreja"))}</a></div>`;
      return;
    }
    lista.innerHTML =
      posts.length === 0
        ? `<div class="list-group-item text-body-secondary">${escapeHtml(t('Nenhum post ainda. Use "Novo post" para escrever o primeiro.'))}</div>`
        : posts
            .map((p) => {
              const status =
                p.status === "publicada"
                  ? `<span class="badge bg-success-lt">${escapeHtml(t("Publicado"))}</span>`
                  : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
              const data = p.publicadoEm
                ? new Date(`${p.publicadoEm}T12:00:00`).toLocaleDateString("pt-BR", {
                    day: "numeric",
                    month: "short",
                    year: "numeric",
                  })
                : t("Não publicado");
              return `
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="${escapeAttribute(`${raiz()}/v2/site/posts/${p.id}`)}">
                  ${p.capa ? `<img src="${escapeAttribute(p.capa)}" alt="" class="sara-site-blog-capa">` : `<span class="sara-site-blog-capa sara-site-blog-sem-capa"><i class="fa-regular fa-newspaper" aria-hidden="true"></i></span>`}
                  <span class="flex-grow-1 text-truncate">
                    <span class="d-block fw-medium text-truncate">${escapeHtml(p.titulo)}</span>
                    <span class="d-block text-body-secondary small text-truncate">${escapeHtml(data)} · /blog/${escapeHtml(p.slug)}</span>
                  </span>
                  ${status}
                </a>`;
            })
            .join("");
  } catch (erro) {
    lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
  }
}

// ---------- Editor de página ----------

class EditorDePagina {
  private id: number | null;
  private catalogo: Catalogo = {};
  private blocos: Bloco[] = [];
  private status: "rascunho" | "publicada" = "rascunho";
  private url = "";
  private alterado = false;
  private espera: number | undefined;
  private readonly area = document.getElementById("paginaBlocos") as HTMLElement;
  private readonly previa = document.getElementById("paginaPrevia") as HTMLIFrameElement;

  private readonly post: boolean;
  private capa = "";

  constructor(id: number | null, tipo: "pagina" | "post") {
    this.id = id;
    this.post = tipo === "post";
  }

  private get listagem(): string {
    return `${raiz()}/v2/site${this.post ? "/blog" : ""}`;
  }

  private desenharCapa(): void {
    const miniatura = document.getElementById("paginaCapaMiniatura") as HTMLImageElement | null;
    if (!miniatura) {
      return;
    }
    miniatura.classList.toggle("d-none", this.capa === "");
    document.getElementById("paginaRemoverCapa")?.classList.toggle("d-none", this.capa === "");
    if (this.capa !== "") {
      miniatura.src = this.capa;
    }
  }

  async iniciar(): Promise<void> {
    try {
      const resumo = await resumoDoSite();
      this.catalogo = resumo.blocos;
      if (this.id !== null) {
        const { pagina } = await carregarPagina(this.id);
        campoDeTexto("paginaTitulo").value = pagina.titulo;
        campoDeTexto("paginaSlug").value = pagina.slug;
        if (this.post) {
          campoDeTexto("paginaResumo").value = pagina.resumo;
          this.capa = pagina.capa;
        } else {
          marcado("paginaInicial").checked = pagina.inicial;
          marcado("paginaNoMenu").checked = pagina.noMenu;
        }
        campoDeTexto("paginaSeoTitulo").value = pagina.seoTitulo;
        campoDeTexto("paginaSeoDescricao").value = pagina.seoDescricao;
        this.blocos = pagina.blocos;
        this.status = pagina.status;
        this.url = pagina.url;
      } else if (!this.post && resumo.paginas.length === 0) {
        marcado("paginaInicial").checked = true;
      }
    } catch (erro) {
      this.area.innerHTML = `<div class="text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    this.montarMenuDeTipos();
    this.desenharCapa();
    this.desenharBlocos();
    this.atualizarAcoes();
    this.ligarEventos();
    this.agendarPrevia(0);
  }

  private montarMenuDeTipos(): void {
    const menu = document.getElementById("paginaTiposDeBloco") as HTMLElement;
    menu.innerHTML = Object.entries(this.catalogo)
      .map(
        ([tipo, def]) =>
          `<button type="button" class="dropdown-item" data-tipo="${escapeAttribute(tipo)}">${escapeHtml(def.nome)}</button>`,
      )
      .join("");
    menu.addEventListener("click", (evento) => {
      const tipo = (evento.target as HTMLElement).closest<HTMLElement>("[data-tipo]")?.dataset.tipo;
      if (!tipo) {
        return;
      }
      this.blocos.push(this.blocoVazio(tipo));
      this.mudou();
      this.desenharBlocos();
      this.area
        .querySelector<HTMLElement>(".sara-site-bloco:last-child input, .sara-site-bloco:last-child textarea")
        ?.focus();
    });
  }

  private blocoVazio(tipo: string): Bloco {
    const bloco: Bloco = { tipo };
    for (const [nome, campo] of Object.entries(this.catalogo[tipo]?.campos ?? {})) {
      bloco[nome] =
        campo.tipo === "sim" ? true : campo.tipo === "horarios" ? [{ dia: "", hora: "", descricao: "" }] : "";
    }
    return bloco;
  }

  private desenharBlocos(): void {
    if (this.blocos.length === 0) {
      this.area.innerHTML = `<div class="text-body-secondary">${escapeHtml(t('Nenhum bloco ainda. Use "Adicionar bloco" para montar a página.'))}</div>`;
      return;
    }
    this.area.innerHTML = this.blocos.map((bloco, i) => this.htmlDoBloco(bloco, i)).join("");
  }

  private htmlDoBloco(bloco: Bloco, i: number): string {
    const def = this.catalogo[bloco.tipo];
    const campos = Object.entries(def?.campos ?? {})
      .map(([nome, campo]) => this.htmlDoCampo(i, nome, campo, bloco[nome]))
      .join("");
    const ultimo = i === this.blocos.length - 1;
    return `
      <div class="card sara-site-bloco" data-indice="${i}">
        <div class="card-header py-2">
          <span class="fw-medium flex-grow-1">${escapeHtml(def?.nome ?? bloco.tipo)}</span>
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-ghost-secondary" data-acao="subir" ${i === 0 ? "disabled" : ""} title="${escapeAttribute(t("Mover para cima"))}" aria-label="${escapeAttribute(t("Mover para cima"))}"><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="btn btn-ghost-secondary" data-acao="descer" ${ultimo ? "disabled" : ""} title="${escapeAttribute(t("Mover para baixo"))}" aria-label="${escapeAttribute(t("Mover para baixo"))}"><i class="fa-solid fa-arrow-down"></i></button>
            <button type="button" class="btn btn-ghost-danger" data-acao="remover" title="${escapeAttribute(t("Remover bloco"))}" aria-label="${escapeAttribute(t("Remover bloco"))}"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
        <div class="card-body">${def?.ajuda ? `<p class="form-text mt-0 mb-3">${escapeHtml(def.ajuda)}</p>` : ""}${campos}</div>
      </div>`;
  }

  private htmlDoCampo(i: number, nome: string, campo: Campo, valor: unknown): string {
    const id = `bloco-${i}-${nome}`;
    const rotulo = `<label class="form-label" for="${id}">${escapeHtml(campo.rotulo)}</label>`;
    const texto = typeof valor === "string" ? valor : "";
    switch (campo.tipo) {
      case "area":
      case "longo":
        return `<div class="mb-2">${rotulo}<textarea class="form-control" id="${id}" data-campo="${nome}" rows="${campo.tipo === "longo" ? 7 : 3}">${escapeHtml(texto)}</textarea>${campo.tipo === "longo" ? `<div class="form-text">${escapeHtml(t("Deixe uma linha em branco entre os parágrafos."))}</div>` : ""}</div>`;
      case "url":
        return `<div class="mb-2">${rotulo}<input type="text" inputmode="url" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(texto)}" placeholder="https://… ${escapeAttribute(t("ou"))} /visite"></div>`;
      case "imagem":
        return `<div class="mb-2">${rotulo}
          <div class="sara-site-imagem">
            ${texto ? `<img src="${escapeAttribute(texto)}" alt="" class="sara-site-imagem-previa">` : ""}
            <div class="input-group">
              <input type="text" inputmode="url" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(texto)}" placeholder="${escapeAttribute(t("Escolha da biblioteca ou cole um endereço"))}">
              <button type="button" class="btn btn-outline-primary" data-acao="escolher-imagem" data-campo-alvo="${nome}"><i class="fa-regular fa-image me-1"></i>${escapeHtml(t("Biblioteca"))}</button>
            </div>
          </div>
        </div>`;
      case "sim":
        return `<label class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="${id}" data-campo="${nome}" ${valor ? "checked" : ""}><span class="form-check-label">${escapeHtml(campo.rotulo)}</span></label>`;
      case "horarios":
        return `<div class="mb-2"><span class="form-label">${escapeHtml(campo.rotulo)}</span>${this.htmlDosHorarios(nome, Array.isArray(valor) ? (valor as Horario[]) : [])}</div>`;
      default:
        return `<div class="mb-2">${rotulo}<input type="text" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(texto)}"></div>`;
    }
  }

  private htmlDosHorarios(nome: string, itens: Horario[]): string {
    const linhas = itens
      .map(
        (item, j) => `
        <div class="row g-2 mb-2 align-items-center" data-horario="${j}">
          <div class="col-4"><input type="text" class="form-control form-control-sm" data-lista="${nome}" data-item="dia" value="${escapeAttribute(item.dia)}" placeholder="${escapeAttribute(t("Domingo"))}" aria-label="${escapeAttribute(t("Dia"))}"></div>
          <div class="col-3"><input type="text" class="form-control form-control-sm" data-lista="${nome}" data-item="hora" value="${escapeAttribute(item.hora)}" placeholder="19h" aria-label="${escapeAttribute(t("Hora"))}"></div>
          <div class="col"><input type="text" class="form-control form-control-sm" data-lista="${nome}" data-item="descricao" value="${escapeAttribute(item.descricao)}" placeholder="${escapeAttribute(t("Culto"))}" aria-label="${escapeAttribute(t("Descrição"))}"></div>
          <div class="col-auto"><button type="button" class="btn btn-sm btn-ghost-danger" data-acao="remover-horario" aria-label="${escapeAttribute(t("Remover horário"))}"><i class="fa-solid fa-xmark"></i></button></div>
        </div>`,
      )
      .join("");
    return `${linhas}<button type="button" class="btn btn-sm btn-outline-secondary" data-acao="adicionar-horario" data-lista="${nome}"><i class="fa-solid fa-plus me-1"></i>${escapeHtml(t("Adicionar horário"))}</button>`;
  }

  private ligarEventos(): void {
    this.area.addEventListener("input", (evento) => this.aoDigitar(evento.target as HTMLElement));
    this.area.addEventListener("change", (evento) => this.aoDigitar(evento.target as HTMLElement));
    this.area.addEventListener("click", (evento) => this.aoClicar(evento.target as HTMLElement));
    document.getElementById("paginaDados")?.addEventListener("input", () => this.mudou());
    document.getElementById("paginaDados")?.addEventListener("submit", (evento) => evento.preventDefault());
    document.getElementById("paginaRascunho")?.addEventListener("click", () => void this.salvar("rascunho"));
    document.getElementById("paginaPublicar")?.addEventListener("click", () => void this.salvar("publicada"));
    document.getElementById("paginaExcluir")?.addEventListener("click", () => this.excluir());
    document.getElementById("paginaHistorico")?.addEventListener("click", () => void this.abrirHistorico());
    document.getElementById("paginaVersoesLista")?.addEventListener("click", (evento) => {
      const versao = Number((evento.target as HTMLElement).closest<HTMLElement>("[data-versao]")?.dataset.versao ?? 0);
      if (versao > 0) {
        void this.restaurar(versao);
      }
    });
    document.getElementById("paginaEscolherCapa")?.addEventListener("click", () => {
      void escolherImagem().then((midia) => {
        if (midia) {
          this.capa = midia.url;
          this.desenharCapa();
          this.mudou();
        }
      });
    });
    document.getElementById("paginaRemoverCapa")?.addEventListener("click", () => {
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

  private indiceDe(alvo: HTMLElement): number {
    return Number(alvo.closest<HTMLElement>(".sara-site-bloco")?.dataset.indice ?? -1);
  }

  private aoDigitar(alvo: HTMLElement): void {
    const i = this.indiceDe(alvo);
    const bloco = this.blocos[i];
    if (!bloco) {
      return;
    }
    const campo = alvo.dataset.campo;
    if (campo) {
      bloco[campo] =
        alvo instanceof HTMLInputElement && alvo.type === "checkbox" ? alvo.checked : (alvo as HTMLInputElement).value;
    }
    const lista = alvo.dataset.lista;
    const item = alvo.dataset.item as keyof Horario | undefined;
    if (lista && item) {
      const j = Number(alvo.closest<HTMLElement>("[data-horario]")?.dataset.horario ?? -1);
      const itens = bloco[lista] as Horario[];
      if (itens[j]) {
        itens[j][item] = (alvo as HTMLInputElement).value;
      }
    }
    this.mudou();
  }

  private aoClicar(alvo: HTMLElement): void {
    const botao = alvo.closest<HTMLButtonElement>("[data-acao]");
    if (!botao) {
      return;
    }
    const i = this.indiceDe(botao);
    const bloco = this.blocos[i];
    if (!bloco) {
      return;
    }
    switch (botao.dataset.acao) {
      case "subir":
        [this.blocos[i - 1], this.blocos[i]] = [bloco, this.blocos[i - 1]];
        break;
      case "descer":
        [this.blocos[i + 1], this.blocos[i]] = [bloco, this.blocos[i + 1]];
        break;
      case "remover":
        this.blocos.splice(i, 1);
        break;
      case "adicionar-horario":
        (bloco[botao.dataset.lista ?? ""] as Horario[]).push({ dia: "", hora: "", descricao: "" });
        break;
      case "escolher-imagem": {
        const campo = botao.dataset.campoAlvo ?? "";
        void escolherImagem().then((midia) => {
          if (!midia) {
            return;
          }
          bloco[campo] = midia.url;
          if ("alt" in bloco && !bloco.alt && midia.alt) {
            bloco.alt = midia.alt;
          }
          this.mudou();
          this.desenharBlocos();
        });
        return;
      }
      case "remover-horario": {
        const lista =
          botao.closest<HTMLElement>(".mb-2")?.querySelector<HTMLElement>("[data-lista]")?.dataset.lista ?? "";
        const j = Number(botao.closest<HTMLElement>("[data-horario]")?.dataset.horario ?? -1);
        (bloco[lista] as Horario[]).splice(j, 1);
        break;
      }
      default:
        return;
    }
    this.mudou();
    this.desenharBlocos();
  }

  private dados(status: "rascunho" | "publicada"): DadosDaPagina {
    return {
      tipo: this.post ? "post" : "pagina",
      id: this.id,
      resumo: this.post ? campoDeTexto("paginaResumo").value : "",
      capa: this.capa,
      titulo: campoDeTexto("paginaTitulo").value,
      slug: campoDeTexto("paginaSlug").value,
      status,
      inicial: !this.post && marcado("paginaInicial").checked,
      noMenu: !this.post && marcado("paginaNoMenu").checked,
      seoTitulo: campoDeTexto("paginaSeoTitulo").value,
      seoDescricao: campoDeTexto("paginaSeoDescricao").value,
      blocos: this.blocos,
    };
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
        const { html } = await previaDaPagina(this.dados(this.status));
        this.previa.srcdoc = html;
      } catch {
        // A pré-visualização é só apoio: um erro aqui não impede salvar.
      }
    }, atraso);
  }

  private atualizarAcoes(): void {
    const estado = document.getElementById("paginaEstado") as HTMLElement;
    const situacao = this.status === "publicada" ? (this.post ? t("Publicado") : t("Publicada")) : t("Rascunho");
    estado.textContent =
      this.id === null
        ? this.post
          ? t("Post novo, ainda não salvo")
          : t("Página nova, ainda não salva")
        : this.alterado
          ? `${situacao} · ${t("alterações não salvas")}`
          : situacao;
    document.getElementById("paginaExcluir")?.classList.toggle("d-none", this.id === null);
    document.getElementById("paginaHistorico")?.classList.toggle("d-none", this.id === null);
    const ver = document.getElementById("paginaVer") as HTMLAnchorElement;
    ver.classList.toggle("d-none", this.id === null || this.status !== "publicada");
    ver.href = this.url;
    const publicar = document.getElementById("paginaPublicar") as HTMLButtonElement;
    publicar.textContent = this.status === "publicada" ? t("Salvar e publicar") : t("Publicar");
    const rascunho = document.getElementById("paginaRascunho") as HTMLButtonElement;
    rascunho.textContent = this.status === "publicada" ? t("Voltar para rascunho") : t("Salvar rascunho");
  }

  private async salvar(status: "rascunho" | "publicada"): Promise<void> {
    const botoes = document.querySelectorAll<HTMLButtonElement>("#paginaAcoes button");
    for (const botao of botoes) botao.disabled = true;
    try {
      const { pagina } = await salvarPagina(this.id, this.dados(status));
      const nova = this.id === null;
      this.id = pagina.id;
      this.status = pagina.status;
      this.url = pagina.url;
      this.blocos = pagina.blocos;
      campoDeTexto("paginaSlug").value = pagina.slug;
      this.alterado = false;
      if (nova) {
        window.history.replaceState(null, "", `${raiz()}/v2/site/${this.post ? "posts" : "paginas"}/${pagina.id}`);
      }
      this.desenharBlocos();
      notifySuccess(
        status === "publicada" ? (this.post ? t("Post publicado.") : t("Página publicada.")) : t("Rascunho salvo."),
      );
    } catch (erro) {
      notifyError(mensagemDe(erro));
    } finally {
      for (const botao of botoes) botao.disabled = false;
      this.atualizarAcoes();
    }
  }

  private async abrirHistorico(): Promise<void> {
    const janela = document.getElementById("paginaVersoes");
    const lista = document.getElementById("paginaVersoesLista");
    if (this.id === null || !janela || !lista || !window.bootstrap?.Modal) {
      return;
    }
    lista.innerHTML = `<div class="list-group-item text-body-secondary">${escapeHtml(t("Carregando…"))}</div>`;
    window.bootstrap.Modal.getOrCreateInstance(janela).show();
    try {
      const { versoes } = await listarVersoes(this.id);
      lista.innerHTML =
        versoes.length === 0
          ? `<div class="list-group-item text-body-secondary">${escapeHtml(t("Nenhuma versão guardada ainda."))}</div>`
          : versoes
              .map((v, i) => {
                const quando = new Date(v.criadoEm).toLocaleString("pt-BR", {
                  day: "numeric",
                  month: "short",
                  year: "numeric",
                  hour: "2-digit",
                  minute: "2-digit",
                });
                const situacao = v.status === "publicada" ? t("Publicada") : t("Rascunho");
                const acao =
                  i === 0
                    ? `<span class="badge bg-primary-lt">${escapeHtml(t("Atual"))}</span>`
                    : `<button type="button" class="btn btn-sm btn-outline-primary" data-versao="${v.id}">${escapeHtml(t("Restaurar"))}</button>`;
                return `
                  <div class="list-group-item d-flex align-items-center gap-3">
                    <span class="flex-grow-1 text-truncate">
                      <span class="d-block fw-medium">${escapeHtml(quando)}</span>
                      <span class="d-block text-body-secondary small text-truncate">${escapeHtml([v.autor, situacao, v.titulo].filter((x) => x !== "").join(" · "))}</span>
                    </span>
                    ${acao}
                  </div>`;
              })
              .join("");
    } catch (erro) {
      lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
    }
  }

  private async restaurar(versao: number): Promise<void> {
    if (this.id === null) {
      return;
    }
    try {
      const { versao: dados } = await carregarVersao(this.id, versao);
      campoDeTexto("paginaTitulo").value = dados.titulo;
      campoDeTexto("paginaSlug").value = dados.slug;
      campoDeTexto("paginaSeoTitulo").value = dados.seoTitulo;
      campoDeTexto("paginaSeoDescricao").value = dados.seoDescricao;
      if (this.post) {
        campoDeTexto("paginaResumo").value = dados.resumo;
        this.capa = dados.capa;
        this.desenharCapa();
      }
      this.blocos = dados.blocos;
      this.desenharBlocos();
      this.mudou();
      const janela = document.getElementById("paginaVersoes");
      if (janela && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(janela).hide();
      }
      notifySuccess(t("Versão carregada no editor. Salve para que ela volte ao site."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    }
  }

  private excluir(): void {
    if (this.id === null) {
      return;
    }
    const id = this.id;
    confirmAction(
      t("Excluir página"),
      escapeHtml(t("A página sai do site e não pode ser recuperada.")),
      async () => {
        try {
          await excluirPagina(id);
          this.alterado = false;
          window.location.href = this.listagem;
        } catch (erro) {
          notifyError(mensagemDe(erro));
        }
      },
      { confirmLabel: t("Excluir") },
    );
  }
}

function iniciar(): void {
  if (document.getElementById("siteEditor")) {
    void iniciarSite();
  }
  if (document.getElementById("siteBlog")) {
    void iniciarBlog();
  }
  if (document.getElementById("siteMensagens")) {
    void new ListaDeMensagens().iniciar();
  }
  if (document.getElementById("sitePregacoes")) {
    void iniciarPregacoes();
  }
  if (document.getElementById("sermaoEditor")) {
    const dados = (window.CRM as { siteSermao?: { id: number | null } } | undefined)?.siteSermao;
    void new EditorDePregacao(dados?.id ?? null).iniciar();
  }
  if (document.getElementById("siteAparencia")) {
    void new EditorDeAparencia().iniciar();
  }
  if (document.getElementById("paginaEditor")) {
    const dados = (window.CRM as { sitePagina?: { id: number | null; tipo?: "pagina" | "post" } } | undefined)
      ?.sitePagina;
    void new EditorDePagina(dados?.id ?? null, dados?.tipo ?? "pagina").iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
