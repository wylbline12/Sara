/**
 * Biblioteca de mídia do site (SARA). A mesma grade serve a tela "Biblioteca de mídia", onde se
 * envia, descreve e exclui, e o seletor do editor de página, onde um clique escolhe a imagem.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { descreverMidia, ErroDoSite, enviarMidia, excluirMidia, listarMidias, type Midia } from "./site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

const TIPOS = ["image/jpeg", "image/png", "image/webp", "image/gif"];

export function tamanhoLegivel(bytes: number): string {
  if (bytes >= 1024 * 1024) {
    return `${(bytes / 1024 / 1024).toLocaleString("pt-BR", { maximumFractionDigits: 1 })} MB`;
  }
  return `${Math.max(1, Math.round(bytes / 1024)).toLocaleString("pt-BR")} KB`;
}

function mensagemDe(erro: unknown, padrao: string): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : padrao;
}

interface Opcoes {
  /** Com esta função a grade vira seletor: clicar numa imagem a escolhe. */
  aoEscolher?: (midia: Midia) => void;
}

export class Biblioteca {
  private midias: Midia[] = [];
  private limite = 15 * 1024 * 1024;
  private readonly prefixo: string;

  constructor(
    private readonly raiz: HTMLElement,
    private readonly opcoes: Opcoes = {},
  ) {
    this.prefixo = raiz.id || "midia";
  }

  async iniciar(): Promise<void> {
    this.raiz.innerHTML = this.esqueleto();
    this.ligarEnvio();
    this.grade.addEventListener("click", (evento) => this.aoClicar(evento.target as HTMLElement));
    this.grade.addEventListener("change", (evento) => void this.aoMudarDescricao(evento.target as HTMLElement));
    await this.recarregar();
  }

  async recarregar(): Promise<void> {
    try {
      const { midias, limite } = await listarMidias();
      this.midias = midias;
      this.limite = limite;
      this.atualizarDica();
      this.desenhar();
    } catch (erro) {
      this.grade.innerHTML = `<div class="text-danger">${escapeHtml(mensagemDe(erro, t("Não foi possível carregar as imagens.")))}</div>`;
    }
  }

  private get grade(): HTMLElement {
    return this.raiz.querySelector(".sara-midia-grade") as HTMLElement;
  }

  private esqueleto(): string {
    const entrada = `${this.prefixo}-arquivos`;
    return `
      <div class="sara-midia-envio" data-envio>
        <i class="fa-solid fa-cloud-arrow-up sara-midia-envio-icone" aria-hidden="true"></i>
        <div>
          <div class="fw-medium">${escapeHtml(t("Arraste fotos para cá"))}</div>
          <div class="text-body-secondary small" data-dica></div>
        </div>
        <label class="btn btn-primary ms-sm-auto" for="${entrada}"><i class="fa-solid fa-upload me-1"></i>${escapeHtml(t("Escolher arquivos"))}</label>
        <input type="file" class="visually-hidden" id="${entrada}" accept="${TIPOS.join(",")}" multiple>
      </div>
      <ul class="sara-midia-fila list-unstyled" data-fila aria-live="polite"></ul>
      <div class="sara-midia-grade"></div>`;
  }

  private atualizarDica(): void {
    const dica = this.raiz.querySelector("[data-dica]");
    if (dica) {
      dica.textContent = t("JPG, PNG, WebP ou GIF, até {{tamanho}}. O SARA gera versões leves para cada tela.", {
        tamanho: tamanhoLegivel(this.limite),
      });
    }
  }

  private ligarEnvio(): void {
    const zona = this.raiz.querySelector("[data-envio]") as HTMLElement;
    const entrada = this.raiz.querySelector('input[type="file"]') as HTMLInputElement;
    entrada.addEventListener("change", () => {
      void this.enviarTodos([...(entrada.files ?? [])]);
      entrada.value = "";
    });
    zona.addEventListener("dragover", (evento) => {
      evento.preventDefault();
      zona.classList.add("arrastando");
    });
    zona.addEventListener("dragleave", () => zona.classList.remove("arrastando"));
    zona.addEventListener("drop", (evento) => {
      evento.preventDefault();
      zona.classList.remove("arrastando");
      void this.enviarTodos([...(evento.dataTransfer?.files ?? [])]);
    });
  }

  private async enviarTodos(arquivos: File[]): Promise<void> {
    const fila = this.raiz.querySelector("[data-fila]") as HTMLElement;
    for (const arquivo of arquivos) {
      const item = document.createElement("li");
      item.className = "sara-midia-fila-item";
      item.innerHTML = `<span class="text-truncate">${escapeHtml(arquivo.name)}</span><div class="progress progress-sm"><div class="progress-bar sara-midia-barra" role="progressbar" aria-label="${escapeAttribute(t("Enviando {{nome}}", { nome: arquivo.name }))}"></div></div>`;
      fila.append(item);
      const barra = item.querySelector(".progress-bar") as HTMLElement;
      const falhou = (mensagem: string): void => {
        item.classList.add("text-danger");
        item.innerHTML = `<span class="text-truncate">${escapeHtml(arquivo.name)}</span><span>${escapeHtml(mensagem)}</span>`;
        window.setTimeout(() => item.remove(), 8000);
      };
      if (!TIPOS.includes(arquivo.type)) {
        falhou(t("Envie uma imagem JPG, PNG, WebP ou GIF."));
        continue;
      }
      if (arquivo.size > this.limite) {
        falhou(t("Passa do limite de {{tamanho}}.", { tamanho: tamanhoLegivel(this.limite) }));
        continue;
      }
      try {
        const { midia } = await enviarMidia(arquivo, (fracao) => {
          barra.style.width = `${Math.round(fracao * 100)}%`;
        });
        this.midias.unshift(midia);
        this.desenhar();
        item.remove();
      } catch (erro) {
        falhou(mensagemDe(erro, t("O envio falhou. Tente de novo.")));
      }
    }
  }

  private desenhar(): void {
    if (this.midias.length === 0) {
      this.grade.innerHTML = `<p class="text-body-secondary mb-0">${escapeHtml(t("Nenhuma imagem ainda. As fotos enviadas aparecem aqui para usar nas páginas."))}</p>`;
      return;
    }
    this.grade.innerHTML = this.midias.map((m) => (this.opcoes.aoEscolher ? this.botao(m) : this.cartao(m))).join("");
  }

  private botao(m: Midia): string {
    return `
      <button type="button" class="sara-midia-item sara-midia-escolher" data-id="${m.id}" title="${escapeAttribute(m.nome)}">
        <img src="${escapeAttribute(m.miniatura)}" alt="${escapeAttribute(m.alt || m.nome)}" loading="lazy" width="240" height="${Math.round((240 * m.altura) / Math.max(1, m.largura))}">
        <span class="sara-midia-nome">${escapeHtml(m.nome)}</span>
      </button>`;
  }

  private cartao(m: Midia): string {
    const campo = `${this.prefixo}-alt-${m.id}`;
    return `
      <div class="sara-midia-item card" data-id="${m.id}">
        <a href="${escapeAttribute(m.url)}" target="_blank" rel="noopener" class="sara-midia-imagem">
          <img src="${escapeAttribute(m.miniatura)}" alt="${escapeAttribute(m.alt)}" loading="lazy" width="240" height="${Math.round((240 * m.altura) / Math.max(1, m.largura))}">
        </a>
        <div class="card-body p-2">
          <div class="d-flex align-items-start gap-1">
            <div class="flex-grow-1 sara-midia-info">
              <div class="small fw-medium text-truncate" title="${escapeAttribute(m.nome)}">${escapeHtml(m.nome)}</div>
              <div class="small text-body-secondary">${m.largura} × ${m.altura} · ${escapeHtml(tamanhoLegivel(m.bytes))}</div>
            </div>
            <button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-acao="excluir" title="${escapeAttribute(t("Excluir imagem"))}" aria-label="${escapeAttribute(t("Excluir {{nome}}", { nome: m.nome }))}"><i class="fa-solid fa-trash"></i></button>
          </div>
          <label class="form-label small mt-2 mb-1" for="${campo}">${escapeHtml(t("Descrição"))}</label>
          <input type="text" class="form-control form-control-sm" id="${campo}" data-alt maxlength="150" value="${escapeAttribute(m.alt)}" placeholder="${escapeAttribute(t("O que aparece na foto"))}">
        </div>
      </div>`;
  }

  private midiaDe(alvo: HTMLElement): Midia | undefined {
    const id = Number(alvo.closest<HTMLElement>("[data-id]")?.dataset.id ?? 0);
    return this.midias.find((m) => m.id === id);
  }

  private aoClicar(alvo: HTMLElement): void {
    const midia = this.midiaDe(alvo);
    if (!midia) {
      return;
    }
    if (this.opcoes.aoEscolher && alvo.closest(".sara-midia-escolher")) {
      this.opcoes.aoEscolher(midia);
      return;
    }
    if (alvo.closest('[data-acao="excluir"]')) {
      confirmAction(
        t("Excluir imagem"),
        escapeHtml(t("A imagem sai da biblioteca e do servidor. Isso não pode ser desfeito.")),
        async () => {
          try {
            await excluirMidia(midia.id);
            this.midias = this.midias.filter((m) => m.id !== midia.id);
            this.desenhar();
            notifySuccess(t("Imagem excluída."));
          } catch (erro) {
            notifyError(mensagemDe(erro, t("Não foi possível excluir a imagem.")));
          }
        },
        { confirmLabel: t("Excluir") },
      );
    }
  }

  private async aoMudarDescricao(alvo: HTMLElement): Promise<void> {
    const midia = this.midiaDe(alvo);
    if (!midia || !(alvo instanceof HTMLInputElement) || !alvo.hasAttribute("data-alt")) {
      return;
    }
    try {
      const resposta = await descreverMidia(midia.id, alvo.value);
      Object.assign(midia, resposta.midia);
      notifySuccess(t("Descrição salva."));
    } catch (erro) {
      notifyError(mensagemDe(erro, t("Não foi possível salvar a descrição.")));
    }
  }
}

/** Abre o seletor de imagem e devolve a escolhida, ou null se a janela for fechada. */
export function escolherImagem(): Promise<Midia | null> {
  const elemento = document.getElementById("siteMidiaSeletor");
  const corpo = document.getElementById("siteMidiaSeletorCorpo");
  if (!elemento || !corpo || !window.bootstrap?.Modal) {
    return Promise.resolve(null);
  }
  const janela = window.bootstrap.Modal.getOrCreateInstance(elemento);
  return new Promise((resolver) => {
    let escolhida: Midia | null = null;
    const biblioteca = new Biblioteca(corpo, {
      aoEscolher: (midia) => {
        escolhida = midia;
        janela.hide();
      },
    });
    elemento.addEventListener("hidden.bs.modal", () => resolver(escolhida), { once: true });
    void biblioteca.iniciar();
    janela.show();
  });
}

function iniciar(): void {
  const raiz = document.getElementById("siteMidia");
  if (raiz) {
    void new Biblioteca(raiz).iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
