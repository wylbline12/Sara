/**
 * Mensagens que chegaram pelos formulários do site (SARA): filtrar por formulário e situação,
 * marcar como atendida, cadastrar quem escreveu e apagar.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import {
  cadastrarDaMensagem,
  ErroDoSite,
  excluirMensagem,
  listarMensagens,
  type MensagemDoSite,
  marcarMensagem,
} from "./site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");
}

function quando(iso: string): string {
  return new Date(iso).toLocaleString("pt-BR", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
}

function paragrafos(texto: string): string {
  return texto
    .split(/\n{2,}/)
    .map((p) => `<p class="mb-2">${escapeHtml(p).replace(/\n/g, "<br>")}</p>`)
    .join("");
}

export class ListaDeMensagens {
  private tipo = "";
  private mensagens: MensagemDoSite[] = [];
  private readonly lista = document.getElementById("siteMensagensLista") as HTMLElement;
  private readonly tipos = document.getElementById("siteMensagensTipos") as HTMLElement;
  private readonly status = document.getElementById("siteMensagensStatus") as HTMLSelectElement;

  async iniciar(): Promise<void> {
    this.status.addEventListener("change", () => void this.carregar());
    this.tipos.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("[data-tipo]");
      if (botao) {
        this.tipo = botao.dataset.tipo ?? "";
        void this.carregar();
      }
    });
    this.lista.addEventListener("click", (evento) => this.aoClicar(evento.target as HTMLElement));
    await this.carregar();
  }

  private async carregar(): Promise<void> {
    try {
      const { mensagens, novas, tipos } = await listarMensagens(this.tipo, this.status.value);
      this.mensagens = mensagens;
      const total = Object.values(novas).reduce((a, b) => a + b, 0);
      this.tipos.innerHTML = [{ id: "", nome: t("Todas") }, ...tipos]
        .map((tipo) => {
          const quantas = tipo.id === "" ? total : (novas[tipo.id] ?? 0);
          const ativo = tipo.id === this.tipo;
          return `<li class="nav-item"><button type="button" class="nav-link${ativo ? " active" : ""}" data-tipo="${escapeAttribute(tipo.id)}" aria-pressed="${ativo}">${escapeHtml(tipo.nome)}${quantas > 0 ? ` <span class="badge bg-primary-lt ms-1">${quantas}</span>` : ""}</button></li>`;
        })
        .join("");
      this.desenhar();
    } catch (erro) {
      this.lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
    }
  }

  private desenhar(): void {
    if (this.mensagens.length === 0) {
      this.lista.innerHTML = `<div class="list-group-item text-body-secondary py-4 text-center">${escapeHtml(
        this.status.value === "nova" ? t("Nenhuma mensagem para atender.") : t("Nenhuma mensagem aqui."),
      )}</div>`;
      return;
    }
    this.lista.innerHTML = this.mensagens.map((m) => this.htmlDa(m)).join("");
  }

  private htmlDa(m: MensagemDoSite): string {
    const contato = [
      m.telefone
        ? `<a href="${escapeAttribute(m.whatsapp)}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp me-1" aria-hidden="true"></i>${escapeHtml(m.telefone)}</a>`
        : "",
      m.email
        ? `<a href="mailto:${escapeAttribute(m.email)}"><i class="fa-regular fa-envelope me-1" aria-hidden="true"></i>${escapeHtml(m.email)}</a>`
        : "",
    ]
      .filter((c) => c !== "")
      .join("");
    const extras = [
      m.ministerio
        ? `<div><span class="text-body-secondary">${escapeHtml(t("Ministério"))}:</span> ${escapeHtml(m.ministerio)}</div>`
        : "",
      m.celula
        ? `<div><span class="text-body-secondary">${escapeHtml(t("Célula"))}:</span> ${escapeHtml(m.celula)}</div>`
        : "",
      m.bairro
        ? `<div><span class="text-body-secondary">${escapeHtml(t("Bairro"))}:</span> ${escapeHtml(m.bairro)}</div>`
        : "",
      m.comoConheceu
        ? `<div><span class="text-body-secondary">${escapeHtml(t("Como conheceu"))}:</span> ${escapeHtml(m.comoConheceu)}</div>`
        : "",
    ].join("");
    const atendida = m.status === "atendida";
    const cadastro = m.pessoaUrl
      ? `<a class="btn btn-sm btn-outline-secondary" href="${escapeAttribute(m.pessoaUrl)}"><i class="fa-regular fa-user me-1"></i>${escapeHtml(t("Ver cadastro"))}</a>`
      : m.nome
        ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-acao="cadastrar"><i class="fa-solid fa-user-plus me-1"></i>${escapeHtml(t("Cadastrar pessoa"))}</button>`
        : "";
    return `
      <div class="list-group-item" data-id="${m.id}">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span class="badge bg-secondary-lt">${escapeHtml(m.tipoNome)}</span>
          ${m.privado ? `<span class="badge bg-warning-lt"><i class="fa-solid fa-lock me-1" aria-hidden="true"></i>${escapeHtml(t("Só para o pastor"))}</span>` : ""}
          <strong class="me-auto">${escapeHtml(m.nome || t("Anônimo"))}</strong>
          <span class="text-body-secondary small">${escapeHtml(quando(m.criadoEm))}</span>
          ${atendida ? `<span class="badge bg-success-lt">${escapeHtml(t("Atendida"))}</span>` : ""}
        </div>
        ${contato ? `<div class="d-flex flex-wrap gap-3 mb-2 small">${contato}</div>` : ""}
        ${m.mensagem ? `<div class="sara-site-mensagem-texto">${paragrafos(m.mensagem)}</div>` : ""}
        ${extras ? `<div class="small mb-2">${extras}</div>` : ""}
        <div class="d-flex flex-wrap gap-2 mt-2">
          <button type="button" class="btn btn-sm ${atendida ? "btn-outline-secondary" : "btn-primary"}" data-acao="${atendida ? "reabrir" : "atender"}">${escapeHtml(atendida ? t("Voltar para atender") : t("Marcar como atendida"))}</button>
          ${cadastro}
          <button type="button" class="btn btn-sm btn-ghost-danger ms-auto" data-acao="apagar"><i class="fa-solid fa-trash me-1"></i>${escapeHtml(t("Apagar"))}</button>
        </div>
      </div>`;
  }

  private aoClicar(alvo: HTMLElement): void {
    const botao = alvo.closest<HTMLButtonElement>("[data-acao]");
    const id = Number(alvo.closest<HTMLElement>("[data-id]")?.dataset.id ?? 0);
    if (!botao || id === 0) {
      return;
    }
    switch (botao.dataset.acao) {
      case "atender":
      case "reabrir":
        void this.executar(botao, async () => {
          await marcarMensagem(id, botao.dataset.acao === "atender" ? "atendida" : "nova");
          await this.carregar();
        });
        break;
      case "cadastrar":
        void this.executar(botao, async () => {
          const { mensagem } = await cadastrarDaMensagem(id);
          notifySuccess(t("Pessoa cadastrada como visitante."));
          this.mensagens = this.mensagens.map((m) => (m.id === id ? mensagem : m));
          this.desenhar();
        });
        break;
      case "apagar":
        confirmAction(
          t("Apagar mensagem"),
          escapeHtml(t("A mensagem e os dados de contato dela são apagados de vez.")),
          () =>
            void this.executar(botao, async () => {
              await excluirMensagem(id);
              await this.carregar();
            }),
          { confirmLabel: t("Apagar") },
        );
        break;
    }
  }

  private async executar(botao: HTMLButtonElement, acao: () => Promise<void>): Promise<void> {
    botao.disabled = true;
    try {
      await acao();
    } catch (erro) {
      notifyError(mensagemDe(erro));
      botao.disabled = false;
    }
  }
}
