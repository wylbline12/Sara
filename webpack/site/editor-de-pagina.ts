/**
 * Editor de uma página ou de um post do site por blocos. Os blocos se arrastam pela alça (ou
 * pelas setas), abrem e fecham, podem ser duplicados e escondidos, e um clique na
 * pré-visualização abre o bloco correspondente. Nada é gravado sem "Salvar rascunho" ou "Publicar".
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { escolherImagem } from "./midia";
import {
  type Bloco,
  type Campo,
  type Catalogo,
  carregarModeloDoInicio,
  carregarPagina,
  carregarVersao,
  type DadosDaPagina,
  ErroDoSite,
  excluirPagina,
  type Item,
  listarVersoes,
  previaDaPagina,
  resumoDoSite,
  salvarPagina,
} from "./site-api";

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

/** Estilo que só a pré-visualização recebe: contorno e nome do bloco sob o mouse e do bloco aberto. */
const ESTILO_DA_PREVIA = `
  [data-bloco] { position: relative; cursor: pointer; }
  [data-bloco]:hover, [data-bloco].sara-editando { outline: 2px dashed #206bc4; outline-offset: -2px; }
  [data-bloco].sara-editando { outline-style: solid; }
  [data-bloco]:hover::before, [data-bloco].sara-editando::before {
    content: attr(data-bloco-nome); position: absolute; top: 0; left: 0; z-index: 20;
    padding: 2px 8px; font: 600 12px/1.6 system-ui, sans-serif; color: #fff; background: #206bc4;
  }
  .site-bloco-oculto { opacity: 0.45; }
`;

export class EditorDePagina {
  private id: number | null;
  private catalogo: Catalogo = {};
  private comuns: Record<string, Campo> = {};
  private blocos: Bloco[] = [];
  private status: "rascunho" | "publicada" = "rascunho";
  private url = "";
  private alterado = false;
  private espera: number | undefined;
  private rolagemDaPrevia = 0;
  private readonly abertos = new WeakSet<Bloco>();
  private selecionado: Bloco | null = null;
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
      this.comuns = resumo.comuns;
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
      } else if (!this.post && new URLSearchParams(window.location.search).get("modelo") === "inicio") {
        const modelo = await carregarModeloDoInicio();
        campoDeTexto("paginaTitulo").value = modelo.titulo;
        campoDeTexto("paginaSlug").value = "inicio";
        marcado("paginaInicial").checked = true;
        marcado("paginaNoMenu").checked = false;
        this.blocos = modelo.blocos;
        this.alterado = true;
      } else if (!this.post && resumo.paginas.length === 0) {
        marcado("paginaInicial").checked = true;
      }
    } catch (erro) {
      this.area.innerHTML = `<div class="text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
      return;
    }
    if (this.blocos.length <= 3) {
      for (const bloco of this.blocos) this.abertos.add(bloco);
    }
    this.montarMenuDeTipos();
    this.desenharCapa();
    this.desenharBlocos();
    this.atualizarAcoes();
    this.ligarEventos();
    this.ligarArraste();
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
      const novo = this.blocoVazio(tipo);
      const depois = this.selecionado ? this.blocos.indexOf(this.selecionado) : -1;
      this.blocos.splice(depois >= 0 ? depois + 1 : this.blocos.length, 0, novo);
      this.abertos.add(novo);
      this.selecionado = novo;
      this.mudou();
      this.desenharBlocos();
      const cartao = this.cartaoDo(novo);
      cartao?.scrollIntoView({ block: "nearest", behavior: "smooth" });
      cartao?.querySelector<HTMLElement>(".card-body input, .card-body textarea")?.focus();
    });
  }

  private blocoVazio(tipo: string): Bloco {
    const bloco: Bloco = { tipo };
    for (const [nome, campo] of Object.entries(this.catalogo[tipo]?.campos ?? {})) {
      bloco[nome] = this.valorVazio(campo);
    }
    bloco.menu = "";
    bloco.ancora = "";
    bloco.oculto = false;
    return bloco;
  }

  private valorVazio(campo: Campo): string | boolean | Item[] {
    switch (campo.tipo) {
      case "sim":
        return true;
      case "lista":
        return [this.itemVazio(campo)];
      case "opcao":
        return Object.keys(campo.opcoes ?? {})[0] ?? "";
      default:
        return "";
    }
  }

  private itemVazio(campo: Campo): Item {
    return Object.fromEntries(Object.keys(campo.itens ?? {}).map((nome) => [nome, ""]));
  }

  private cartaoDo(bloco: Bloco): HTMLElement | null {
    return this.area.querySelector<HTMLElement>(`.sara-site-bloco[data-indice="${this.blocos.indexOf(bloco)}"]`);
  }

  private desenharBlocos(): void {
    if (this.blocos.length === 0) {
      this.area.innerHTML = `<div class="text-body-secondary">${escapeHtml(t('Nenhum bloco ainda. Use "Adicionar bloco" para montar a página.'))}</div>`;
      return;
    }
    this.area.innerHTML = this.blocos.map((bloco, i) => this.htmlDoBloco(bloco, i)).join("");
    this.marcarNaPrevia();
  }

  /** O texto que identifica um bloco fechado: o título, ou o primeiro texto preenchido. */
  private resumoDo(bloco: Bloco): string {
    for (const chave of ["titulo", "menu", "texto", "subtitulo", "legenda", "alt"]) {
      const valor = bloco[chave];
      if (typeof valor === "string" && valor.trim() !== "") {
        return valor.trim().split("\n")[0];
      }
    }
    return "";
  }

  private htmlDoBloco(bloco: Bloco, i: number): string {
    const def = this.catalogo[bloco.tipo];
    const aberto = this.abertos.has(bloco);
    const ultimo = i === this.blocos.length - 1;
    const resumo = this.resumoDo(bloco);
    const oculto = bloco.oculto === true;
    const corpo = aberto
      ? `<div class="card-body">${def?.ajuda ? `<p class="form-text mt-0 mb-3">${escapeHtml(def.ajuda)}</p>` : ""}${Object.entries(
          def?.campos ?? {},
        )
          .map(([nome, campo]) => this.htmlDoCampo(i, nome, campo, bloco[nome]))
          .join("")}${this.htmlDasOpcoes(i, bloco)}</div>`
      : "";
    return `
      <div class="card sara-site-bloco${this.selecionado === bloco ? " sara-site-bloco-selecionado" : ""}${oculto ? " sara-site-bloco-oculto" : ""}" data-indice="${i}">
        <div class="card-header py-2">
          <span class="sara-site-bloco-alca" draggable="true" data-alca title="${escapeAttribute(t("Arraste para mudar a ordem"))}" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
          <button type="button" class="sara-site-bloco-titulo" data-acao="abrir" aria-expanded="${aberto}">
            <i class="fa-solid fa-chevron-${aberto ? "down" : "right"} fa-fw" aria-hidden="true"></i>
            <span class="fw-medium">${escapeHtml(def?.nome ?? bloco.tipo)}</span>
            ${resumo ? `<span class="text-body-secondary text-truncate">${escapeHtml(resumo)}</span>` : ""}
            ${oculto ? `<span class="badge bg-secondary-lt">${escapeHtml(t("Escondido"))}</span>` : ""}
          </button>
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-ghost-secondary" data-acao="subir" ${i === 0 ? "disabled" : ""} title="${escapeAttribute(t("Mover para cima"))}" aria-label="${escapeAttribute(t("Mover para cima"))}"><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="btn btn-ghost-secondary" data-acao="descer" ${ultimo ? "disabled" : ""} title="${escapeAttribute(t("Mover para baixo"))}" aria-label="${escapeAttribute(t("Mover para baixo"))}"><i class="fa-solid fa-arrow-down"></i></button>
            <button type="button" class="btn btn-ghost-secondary" data-acao="duplicar" title="${escapeAttribute(t("Duplicar bloco"))}" aria-label="${escapeAttribute(t("Duplicar bloco"))}"><i class="fa-regular fa-copy"></i></button>
            <button type="button" class="btn btn-ghost-secondary" data-acao="esconder" title="${escapeAttribute(oculto ? t("Mostrar no site") : t("Esconder do site"))}" aria-label="${escapeAttribute(oculto ? t("Mostrar no site") : t("Esconder do site"))}"><i class="fa-regular fa-eye${oculto ? "" : "-slash"}"></i></button>
            <button type="button" class="btn btn-ghost-danger" data-acao="remover" title="${escapeAttribute(t("Remover bloco"))}" aria-label="${escapeAttribute(t("Remover bloco"))}"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
        ${corpo}
      </div>`;
  }

  private htmlDasOpcoes(i: number, bloco: Bloco): string {
    const campos = Object.entries(this.comuns)
      .filter(([nome]) => nome !== "oculto")
      .map(([nome, campo]) => {
        const id = `bloco-${i}-${nome}`;
        const valor = typeof bloco[nome] === "string" ? (bloco[nome] as string) : "";
        return `<div class="mb-2"><label class="form-label" for="${id}">${escapeHtml(campo.rotulo)}</label><input type="text" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(valor)}" maxlength="${nome === "menu" ? 40 : 60}"${nome === "ancora" ? ' autocomplete="off" spellcheck="false"' : ""}>${campo.ajuda ? `<div class="form-text">${escapeHtml(campo.ajuda)}</div>` : ""}</div>`;
      })
      .join("");
    const aberto = bloco.menu || bloco.ancora ? " open" : "";
    return `<details class="mt-3"${aberto}><summary class="text-body-secondary">${escapeHtml(t("Menu e link para este bloco"))}</summary><div class="mt-2">${campos}</div></details>`;
  }

  private htmlDoCampo(i: number, nome: string, campo: Campo, valor: unknown): string {
    const id = `bloco-${i}-${nome}`;
    const rotulo = `<label class="form-label" for="${id}">${escapeHtml(campo.rotulo)}</label>`;
    const texto = typeof valor === "string" ? valor : "";
    const exemplo = campo.exemplo ? ` placeholder="${escapeAttribute(campo.exemplo)}"` : "";
    switch (campo.tipo) {
      case "area":
      case "longo":
        return `<div class="mb-2">${rotulo}<textarea class="form-control" id="${id}" data-campo="${nome}" rows="${campo.tipo === "longo" ? 7 : 3}">${escapeHtml(texto)}</textarea>${campo.tipo === "longo" ? `<div class="form-text">${escapeHtml(t("Deixe uma linha em branco entre os parágrafos."))}</div>` : ""}</div>`;
      case "url":
        return `<div class="mb-2">${rotulo}<input type="text" inputmode="url" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(texto)}" placeholder="https://… ${escapeAttribute(t("ou"))} #contato"></div>`;
      case "imagem":
        return `<div class="mb-2">${rotulo}${this.htmlDaImagem(id, texto, `data-campo="${nome}"`, `data-campo-alvo="${nome}"`)}</div>`;
      case "sim":
        return `<label class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="${id}" data-campo="${nome}" ${valor ? "checked" : ""}><span class="form-check-label">${escapeHtml(campo.rotulo)}</span></label>`;
      case "opcao":
        return `<div class="mb-2">${rotulo}<select class="form-select" id="${id}" data-campo="${nome}">${Object.entries(
          campo.opcoes ?? {},
        )
          .map(
            ([chave, nomeDaOpcao]) =>
              `<option value="${escapeAttribute(chave)}" ${chave === texto ? "selected" : ""}>${escapeHtml(nomeDaOpcao)}</option>`,
          )
          .join("")}</select></div>`;
      case "lista":
        return `<div class="mb-2"><span class="form-label">${escapeHtml(campo.rotulo)}</span>${this.htmlDaLista(i, nome, campo, Array.isArray(valor) ? (valor as Item[]) : [])}</div>`;
      default:
        return `<div class="mb-2">${rotulo}<input type="text" class="form-control" id="${id}" data-campo="${nome}" value="${escapeAttribute(texto)}"${exemplo}></div>`;
    }
  }

  private htmlDaImagem(id: string, url: string, alvo: string, botao: string): string {
    return `<div class="sara-site-imagem">
        ${url ? `<img src="${escapeAttribute(url)}" alt="" class="sara-site-imagem-previa">` : ""}
        <div class="input-group">
          <input type="text" inputmode="url" class="form-control" id="${id}" ${alvo} value="${escapeAttribute(url)}" placeholder="${escapeAttribute(t("Escolha da biblioteca ou cole um endereço"))}">
          <button type="button" class="btn btn-outline-primary" data-acao="escolher-imagem" ${botao}><i class="fa-regular fa-image me-1"></i>${escapeHtml(t("Biblioteca"))}</button>
        </div>
      </div>`;
  }

  /** Uma lista de itens (horários, fotos, cartões, perguntas): cada item com os seus campos. */
  private htmlDaLista(i: number, nome: string, campo: Campo, itens: Item[]): string {
    const subcampos = Object.entries(campo.itens ?? {});
    const emLinha = subcampos.every(([, sub]) => sub.tipo === "texto");
    const linhas = itens
      .map((item, j) => {
        const ultimo = j === itens.length - 1;
        const acoes = `
          <div class="btn-group btn-group-sm flex-shrink-0">
            <button type="button" class="btn btn-ghost-secondary" data-acao="subir-item" ${j === 0 ? "disabled" : ""} aria-label="${escapeAttribute(t("Mover para cima"))}"><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="btn btn-ghost-secondary" data-acao="descer-item" ${ultimo ? "disabled" : ""} aria-label="${escapeAttribute(t("Mover para baixo"))}"><i class="fa-solid fa-arrow-down"></i></button>
            <button type="button" class="btn btn-ghost-danger" data-acao="remover-item" aria-label="${escapeAttribute(t("Remover"))}"><i class="fa-solid fa-xmark"></i></button>
          </div>`;
        const campos = subcampos
          .map(([sub, def]) => {
            const id = `bloco-${i}-${nome}-${j}-${sub}`;
            const valor = item[sub] ?? "";
            const alvo = `data-lista="${nome}" data-subcampo="${sub}"`;
            const exemplo = def.exemplo ? ` placeholder="${escapeAttribute(def.exemplo)}"` : "";
            if (emLinha) {
              return `<div class="col"><input type="text" class="form-control form-control-sm" id="${id}" ${alvo} value="${escapeAttribute(valor)}"${exemplo} aria-label="${escapeAttribute(def.rotulo)}"></div>`;
            }
            const rotulo = `<label class="form-label small mb-1" for="${id}">${escapeHtml(def.rotulo)}</label>`;
            switch (def.tipo) {
              case "imagem":
                return `<div class="mb-2">${rotulo}${this.htmlDaImagem(id, valor, alvo, `data-lista="${nome}" data-campo-alvo="${sub}"`)}</div>`;
              case "area":
                return `<div class="mb-2">${rotulo}<textarea class="form-control form-control-sm" id="${id}" ${alvo} rows="2">${escapeHtml(valor)}</textarea></div>`;
              case "url":
                return `<div class="mb-2">${rotulo}<input type="text" inputmode="url" class="form-control form-control-sm" id="${id}" ${alvo} value="${escapeAttribute(valor)}" placeholder="https://… ${escapeAttribute(t("ou"))} /visite"></div>`;
              default:
                return `<div class="mb-2">${rotulo}<input type="text" class="form-control form-control-sm" id="${id}" ${alvo} value="${escapeAttribute(valor)}"${exemplo}></div>`;
            }
          })
          .join("");
        return emLinha
          ? `<div class="row g-2 mb-2 align-items-center" data-item="${j}" data-lista-nome="${nome}">${campos}<div class="col-auto">${acoes}</div></div>`
          : `<div class="sara-site-item mb-2" data-item="${j}" data-lista-nome="${nome}"><div class="d-flex justify-content-between align-items-center mb-1"><span class="small text-body-secondary">${j + 1}</span>${acoes}</div>${campos}</div>`;
      })
      .join("");
    return `${linhas}<button type="button" class="btn btn-sm btn-outline-secondary" data-acao="adicionar-item" data-lista="${nome}"><i class="fa-solid fa-plus me-1"></i>${escapeHtml(campo.adicionar ?? t("Adicionar"))}</button>`;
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
    document.getElementById("paginaAbrirTodos")?.addEventListener("click", () => this.abrirTodos(true));
    document.getElementById("paginaFecharTodos")?.addEventListener("click", () => this.abrirTodos(false));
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
    this.previa.addEventListener("load", () => this.ligarPrevia());
    window.addEventListener("beforeunload", (evento) => {
      if (this.alterado) {
        evento.preventDefault();
      }
    });
  }

  private abrirTodos(abrir: boolean): void {
    for (const bloco of this.blocos) {
      if (abrir) {
        this.abertos.add(bloco);
      } else {
        this.abertos.delete(bloco);
      }
    }
    this.desenharBlocos();
  }

  /** Arrastar um bloco pela alça e soltar antes ou depois de outro. */
  private ligarArraste(): void {
    let origem: number | null = null;
    const limpar = (): void => {
      for (const cartao of this.area.querySelectorAll(".sara-arrastando, .sara-solte-antes, .sara-solte-depois")) {
        cartao.classList.remove("sara-arrastando", "sara-solte-antes", "sara-solte-depois");
      }
    };
    const cartaoDe = (alvo: EventTarget | null): HTMLElement | null =>
      (alvo as HTMLElement | null)?.closest<HTMLElement>(".sara-site-bloco") ?? null;
    const antes = (cartao: HTMLElement, y: number): boolean => {
      const caixa = cartao.getBoundingClientRect();
      return y < caixa.top + caixa.height / 2;
    };
    this.area.addEventListener("dragstart", (evento) => {
      const alca = (evento.target as HTMLElement).closest("[data-alca]");
      const cartao = cartaoDe(evento.target);
      if (!alca || !cartao || !evento.dataTransfer) {
        return;
      }
      origem = Number(cartao.dataset.indice);
      evento.dataTransfer.effectAllowed = "move";
      evento.dataTransfer.setData("text/plain", String(origem));
      evento.dataTransfer.setDragImage(cartao, 20, 20);
      cartao.classList.add("sara-arrastando");
    });
    this.area.addEventListener("dragover", (evento) => {
      const cartao = cartaoDe(evento.target);
      if (origem === null || !cartao) {
        return;
      }
      evento.preventDefault();
      for (const outro of this.area.querySelectorAll(".sara-solte-antes, .sara-solte-depois")) {
        outro.classList.remove("sara-solte-antes", "sara-solte-depois");
      }
      cartao.classList.add(antes(cartao, evento.clientY) ? "sara-solte-antes" : "sara-solte-depois");
    });
    this.area.addEventListener("drop", (evento) => {
      const cartao = cartaoDe(evento.target);
      if (origem === null || !cartao) {
        return;
      }
      evento.preventDefault();
      let destino = Number(cartao.dataset.indice) + (antes(cartao, evento.clientY) ? 0 : 1);
      if (origem < destino) {
        destino--;
      }
      const [movido] = this.blocos.splice(origem, 1);
      this.blocos.splice(destino, 0, movido);
      origem = null;
      limpar();
      this.mudou();
      this.desenharBlocos();
    });
    this.area.addEventListener("dragend", () => {
      origem = null;
      limpar();
    });
  }

  /** Liga a pré-visualização ao editor: clicar num bloco abre o bloco no editor. */
  private ligarPrevia(): void {
    const documento = this.previa.contentDocument;
    if (!documento) {
      return;
    }
    const estilo = documento.createElement("style");
    estilo.textContent = ESTILO_DA_PREVIA;
    documento.head.append(estilo);
    this.previa.contentWindow?.scrollTo(0, this.rolagemDaPrevia);
    documento.addEventListener("scroll", () => {
      this.rolagemDaPrevia = this.previa.contentWindow?.scrollY ?? 0;
    });
    documento.addEventListener("click", (evento) => {
      const alvo = evento.target as HTMLElement;
      const area = alvo.closest<HTMLElement>("[data-bloco]");
      if (alvo.closest("a")) {
        evento.preventDefault();
      }
      if (!area || alvo.closest("input, textarea, select, label, summary")) {
        return;
      }
      const bloco = this.blocos[Number(area.dataset.bloco)];
      if (!bloco) {
        return;
      }
      this.selecionado = bloco;
      this.abertos.add(bloco);
      this.desenharBlocos();
      const cartao = this.cartaoDo(bloco);
      cartao?.scrollIntoView({ block: "start", behavior: "smooth" });
      cartao?.querySelector<HTMLElement>(".card-body input, .card-body textarea")?.focus({ preventScroll: true });
    });
    this.marcarNaPrevia();
  }

  private marcarNaPrevia(rolar = false): void {
    const documento = this.previa.contentDocument;
    if (!documento) {
      return;
    }
    const indice = this.selecionado ? this.blocos.indexOf(this.selecionado) : -1;
    for (const area of documento.querySelectorAll<HTMLElement>("[data-bloco]")) {
      const este = Number(area.dataset.bloco) === indice;
      area.classList.toggle("sara-editando", este);
      if (este && rolar) {
        area.scrollIntoView({ block: "start", behavior: "smooth" });
      }
    }
  }

  private indiceDe(alvo: HTMLElement): number {
    return Number(alvo.closest<HTMLElement>(".sara-site-bloco")?.dataset.indice ?? -1);
  }

  private aoDigitar(alvo: HTMLElement): void {
    const bloco = this.blocos[this.indiceDe(alvo)];
    if (!bloco) {
      return;
    }
    const valor =
      alvo instanceof HTMLInputElement && alvo.type === "checkbox" ? alvo.checked : (alvo as HTMLInputElement).value;
    const campo = alvo.dataset.campo;
    const lista = alvo.dataset.lista;
    const sub = alvo.dataset.subcampo;
    if (campo) {
      bloco[campo] = valor;
    } else if (lista && sub) {
      const j = Number(alvo.closest<HTMLElement>("[data-item]")?.dataset.item ?? -1);
      const itens = bloco[lista] as Item[];
      if (itens[j]) {
        itens[j][sub] = String(valor);
      }
    } else {
      return;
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
    const lista = botao.dataset.lista ?? botao.closest<HTMLElement>("[data-lista-nome]")?.dataset.listaNome ?? "";
    const j = Number(botao.closest<HTMLElement>("[data-item]")?.dataset.item ?? -1);
    const itens = (bloco[lista] as Item[] | undefined) ?? [];
    switch (botao.dataset.acao) {
      case "abrir":
        if (this.abertos.has(bloco) && this.selecionado === bloco) {
          this.abertos.delete(bloco);
        } else {
          this.abertos.add(bloco);
        }
        this.selecionado = bloco;
        this.desenharBlocos();
        this.marcarNaPrevia(true);
        return;
      case "subir":
        [this.blocos[i - 1], this.blocos[i]] = [bloco, this.blocos[i - 1]];
        break;
      case "descer":
        [this.blocos[i + 1], this.blocos[i]] = [bloco, this.blocos[i + 1]];
        break;
      case "duplicar": {
        const copia = structuredClone(bloco);
        copia.ancora = "";
        copia.menu = "";
        this.blocos.splice(i + 1, 0, copia);
        this.abertos.add(copia);
        this.selecionado = copia;
        break;
      }
      case "esconder":
        bloco.oculto = bloco.oculto !== true;
        break;
      case "remover":
        this.blocos.splice(i, 1);
        if (this.selecionado === bloco) {
          this.selecionado = null;
        }
        break;
      case "adicionar-item": {
        const campo = this.catalogo[bloco.tipo]?.campos[lista];
        if (!campo) {
          return;
        }
        bloco[lista] = [...itens, this.itemVazio(campo)];
        break;
      }
      case "subir-item":
        [itens[j - 1], itens[j]] = [itens[j], itens[j - 1]];
        break;
      case "descer-item":
        [itens[j + 1], itens[j]] = [itens[j], itens[j + 1]];
        break;
      case "remover-item":
        itens.splice(j, 1);
        break;
      case "escolher-imagem": {
        const campo = botao.dataset.campoAlvo ?? "";
        void escolherImagem().then((midia) => {
          if (!midia) {
            return;
          }
          if (botao.dataset.lista) {
            const item = itens[j];
            if (item) {
              item[campo] = midia.url;
              if ("alt" in item && !item.alt && midia.alt) {
                item.alt = midia.alt;
              }
            }
          } else {
            bloco[campo] = midia.url;
            if ("alt" in bloco && !bloco.alt && midia.alt) {
              bloco.alt = midia.alt;
            }
          }
          this.mudou();
          this.desenharBlocos();
        });
        return;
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
        this.rolagemDaPrevia = this.previa.contentWindow?.scrollY ?? this.rolagemDaPrevia;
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
      this.manterAbertos(pagina.blocos);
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

  /** Troca os blocos pelos que o servidor devolveu sem fechar os que estavam abertos. */
  private manterAbertos(novos: Bloco[]): void {
    const abertos = this.blocos.map((bloco) => this.abertos.has(bloco));
    const selecionado = this.selecionado ? this.blocos.indexOf(this.selecionado) : -1;
    this.blocos = novos;
    this.selecionado = this.blocos[selecionado] ?? null;
    this.blocos.forEach((bloco, i) => {
      if (abertos[i]) {
        this.abertos.add(bloco);
      }
    });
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
      this.selecionado = null;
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
