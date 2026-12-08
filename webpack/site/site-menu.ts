/**
 * Editor do menu do site (SARA): ordena páginas e links, inclui e retira itens. Arrastar serve no
 * computador; as setas servem no celular e no teclado. Nada é gravado sem "Salvar menu".
 */

import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { ErroDoSite, type ItemDoMenu, type PaginaResumo, type ResumoDoSite, salvarMenu } from "./site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

/** Seções do site que não são páginas: entram no menu como link para o endereço fixo. */
const SECOES: { caminho: string; titulo: () => string }[] = [
  { caminho: "blog", titulo: () => t("Blog") },
  { caminho: "pregacoes", titulo: () => t("Pregações") },
  { caminho: "ao-vivo", titulo: () => t("Ao vivo") },
];

function elemento<T extends HTMLElement>(id: string): T {
  return document.getElementById(id) as T;
}

export class EditorDeMenu {
  private itens: ItemDoMenu[] = [];
  private paginas: PaginaResumo[] = [];
  private alterado = false;
  private arrastado: number | null = null;
  private readonly lista = elemento<HTMLOListElement>("siteMenuLista");
  private readonly salvar = elemento<HTMLButtonElement>("siteMenuSalvar");
  private readonly estado = elemento<HTMLElement>("siteMenuEstado");
  private readonly novoLink = elemento<HTMLElement>("siteMenuNovoLink");

  constructor() {
    this.lista.addEventListener("click", (evento) => this.aoClicar(evento.target as HTMLElement));
    this.lista.addEventListener("dragstart", (evento) => {
      const linha = (evento.target as HTMLElement).closest<HTMLElement>("[data-indice]");
      if (!linha) {
        return;
      }
      this.arrastado = Number(linha.dataset.indice);
      linha.classList.add("sara-site-menu-arrastando");
      evento.dataTransfer?.setData("text/plain", linha.dataset.indice ?? "");
    });
    this.lista.addEventListener("dragover", (evento) => {
      const linha = (evento.target as HTMLElement).closest<HTMLElement>("[data-indice]");
      if (this.arrastado === null || !linha) {
        return;
      }
      evento.preventDefault();
      for (const outra of this.lista.querySelectorAll(".sara-site-menu-alvo")) {
        outra.classList.remove("sara-site-menu-alvo");
      }
      linha.classList.add("sara-site-menu-alvo");
    });
    this.lista.addEventListener("drop", (evento) => {
      const linha = (evento.target as HTMLElement).closest<HTMLElement>("[data-indice]");
      if (this.arrastado === null || !linha) {
        return;
      }
      evento.preventDefault();
      const [item] = this.itens.splice(this.arrastado, 1);
      this.itens.splice(Number(linha.dataset.indice), 0, item);
      this.arrastado = null;
      this.mudou();
    });
    this.lista.addEventListener("dragend", () => {
      this.arrastado = null;
      this.desenhar();
    });
    elemento("siteMenuPaginas").addEventListener("click", (evento) => {
      const secao = SECOES.find(
        (s) => s.caminho === (evento.target as HTMLElement).closest<HTMLElement>("[data-secao]")?.dataset.secao,
      );
      if (secao) {
        this.itens.push({
          tipo: "link",
          id: 0,
          titulo: secao.titulo(),
          url: this.enderecoDa(secao.caminho),
          slug: "",
          publicada: true,
        });
        this.mudou();
        return;
      }
      const opcao = (evento.target as HTMLElement).closest<HTMLElement>("[data-pagina]");
      const pagina = this.paginas.find((p) => p.id === Number(opcao?.dataset.pagina));
      if (pagina) {
        this.itens.push({
          tipo: "pagina",
          id: pagina.id,
          titulo: pagina.titulo,
          url: pagina.url,
          slug: pagina.slug,
          publicada: pagina.status === "publicada",
        });
        this.mudou();
      }
    });
    elemento("siteMenuAdicionarLink").addEventListener("click", () => {
      this.novoLink.classList.remove("d-none");
      elemento<HTMLInputElement>("siteMenuLinkTitulo").focus();
    });
    elemento("siteMenuLinkCancelar").addEventListener("click", () => this.fecharNovoLink());
    elemento("siteMenuLinkIncluir").addEventListener("click", () => this.incluirLink());
    this.novoLink.addEventListener("keydown", (evento) => {
      if (evento.key === "Enter") {
        evento.preventDefault();
        this.incluirLink();
      }
    });
    this.salvar.addEventListener("click", () => void this.gravar());
    window.addEventListener("beforeunload", (evento) => {
      if (this.alterado) {
        evento.preventDefault();
      }
    });
  }

  carregar(resumo: ResumoDoSite): void {
    this.itens = resumo.menu;
    this.paginas = resumo.paginas;
    this.alterado = false;
    elemento<HTMLElement>("siteMenu").classList.toggle("d-none", !resumo.site.existe);
    this.desenhar();
  }

  private enderecoDa(caminho: string): string {
    return `${window.CRM?.root ?? ""}/${caminho}`;
  }

  private incluirLink(): void {
    const titulo = elemento<HTMLInputElement>("siteMenuLinkTitulo").value.trim();
    const url = elemento<HTMLInputElement>("siteMenuLinkUrl").value.trim();
    if (titulo === "" || url === "") {
      notifyError(t("Preencha o nome e o endereço do link."));
      return;
    }
    this.itens.push({ tipo: "link", id: 0, titulo, url, slug: "", publicada: true });
    this.fecharNovoLink();
    this.mudou();
  }

  private fecharNovoLink(): void {
    elemento<HTMLInputElement>("siteMenuLinkTitulo").value = "";
    elemento<HTMLInputElement>("siteMenuLinkUrl").value = "";
    this.novoLink.classList.add("d-none");
  }

  private aoClicar(alvo: HTMLElement): void {
    const botao = alvo.closest<HTMLButtonElement>("[data-acao]");
    const i = Number(botao?.closest<HTMLElement>("[data-indice]")?.dataset.indice ?? -1);
    const item = this.itens[i];
    if (!botao || !item) {
      return;
    }
    const acao = botao.dataset.acao;
    if (acao === "subir" && i > 0) {
      [this.itens[i - 1], this.itens[i]] = [item, this.itens[i - 1]];
    } else if (acao === "descer" && i < this.itens.length - 1) {
      [this.itens[i + 1], this.itens[i]] = [item, this.itens[i + 1]];
    } else if (acao === "remover") {
      this.itens.splice(i, 1);
    } else {
      return;
    }
    this.mudou();
    const destino = acao === "subir" ? i - 1 : acao === "descer" ? i + 1 : -1;
    this.lista.querySelector<HTMLButtonElement>(`[data-indice="${destino}"] [data-acao="${acao}"]`)?.focus();
  }

  private mudou(): void {
    this.alterado = true;
    this.desenhar();
  }

  private desenhar(): void {
    const total = this.itens.length;
    this.lista.innerHTML =
      total === 0
        ? `<li class="list-group-item text-body-secondary">${escapeHtml(t("O menu está vazio. Inclua páginas ou links."))}</li>`
        : this.itens
            .map((item, i) => {
              const detalhe =
                item.tipo === "link"
                  ? `<span class="d-block text-body-secondary small text-truncate">${escapeHtml(item.url)}</span>`
                  : "";
              const selo =
                item.tipo === "link"
                  ? `<span class="badge bg-azure-lt">${escapeHtml(t("Link"))}</span>`
                  : item.publicada
                    ? ""
                    : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
              const nome = escapeAttribute(item.titulo);
              return `
                <li class="list-group-item" draggable="true" data-indice="${i}">
                  <i class="fa-solid fa-grip-vertical sara-site-menu-alca" aria-hidden="true"></i>
                  <span class="flex-grow-1 text-truncate">
                    <span class="d-block text-truncate">${escapeHtml(item.titulo)}</span>${detalhe}
                  </span>
                  ${selo}
                  <span class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-icon" data-acao="subir" ${i === 0 ? "disabled" : ""} aria-label="${escapeAttribute(t("Subir"))}: ${nome}"><i class="fa-solid fa-arrow-up"></i></button>
                    <button type="button" class="btn btn-icon" data-acao="descer" ${i === total - 1 ? "disabled" : ""} aria-label="${escapeAttribute(t("Descer"))}: ${nome}"><i class="fa-solid fa-arrow-down"></i></button>
                    <button type="button" class="btn btn-icon text-danger" data-acao="remover" aria-label="${escapeAttribute(t("Tirar do menu"))}: ${nome}"><i class="fa-solid fa-xmark"></i></button>
                  </span>
                </li>`;
            })
            .join("");
    const noMenu = new Set(this.itens.filter((i) => i.tipo === "pagina").map((i) => i.id));
    const fora = this.paginas.filter((p) => !noMenu.has(p.id));
    const secoes = SECOES.filter(
      (secao) => !this.itens.some((i) => i.tipo === "link" && i.url === this.enderecoDa(secao.caminho)),
    )
      .map(
        (secao) =>
          `<button type="button" class="dropdown-item" data-secao="${secao.caminho}">${escapeHtml(secao.titulo())} <span class="text-body-secondary small">/${secao.caminho}</span></button>`,
      )
      .join("");
    elemento("siteMenuPaginas").innerHTML =
      secoes +
      (secoes !== "" && fora.length > 0 ? '<div class="dropdown-divider"></div>' : "") +
      (fora.length === 0
        ? secoes === ""
          ? `<span class="dropdown-item-text text-body-secondary">${escapeHtml(t("Todas as páginas já estão no menu."))}</span>`
          : ""
        : fora
            .map(
              (p) =>
                `<button type="button" class="dropdown-item" data-pagina="${p.id}">${escapeHtml(p.titulo)}${p.status === "publicada" ? "" : ` <span class="text-body-secondary small">(${escapeHtml(t("Rascunho"))})</span>`}</button>`,
            )
            .join(""));
    this.salvar.disabled = !this.alterado;
    this.estado.textContent = this.alterado ? t("Alterações não salvas") : "";
  }

  private async gravar(): Promise<void> {
    this.salvar.disabled = true;
    try {
      const resumo = await salvarMenu(this.itens);
      this.carregar(resumo);
      notifySuccess(t("Menu salvo."));
    } catch (erro) {
      this.salvar.disabled = false;
      notifyError(
        erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo."),
      );
    }
  }
}
