/**
 * Aparência do site (SARA): o estilo, com a página inicial pré-visualizada ao lado. Cores, logo e
 * nome vêm da identidade visual da igreja. Só "Salvar aparência" grava.
 */

import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import {
  type DadosDaAparencia,
  ErroDoSite,
  previaDaAparencia,
  type ResumoDoSite,
  resumoDoSite,
  salvarAparencia,
} from "./site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

function elemento<T extends HTMLElement>(id: string): T {
  return document.getElementById(id) as T;
}

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");
}

export class EditorDeAparencia {
  private dados: DadosDaAparencia = { tema: "contemporaneo" };
  private alterado = false;
  private espera: number | undefined;
  private readonly form = elemento<HTMLFormElement>("aparenciaForm");
  private readonly previa = elemento<HTMLIFrameElement>("aparenciaPrevia");
  private readonly salvar = elemento<HTMLButtonElement>("aparenciaSalvar");

  async iniciar(): Promise<void> {
    let resumo: ResumoDoSite;
    try {
      resumo = await resumoDoSite();
    } catch (erro) {
      notifyError(mensagemDe(erro));
      return;
    }
    if (!resumo.site.existe) {
      elemento("siteAparencia").innerHTML = `<div class="col-12"><div class="alert alert-info">${escapeHtml(
        t("Salve a configuração do site antes de mudar a aparência."),
      )} <a href="${escapeAttribute(`${window.CRM?.root ?? ""}/v2/site`)}">${escapeHtml(t("Ir para o site da igreja"))}</a></div></div>`;
      return;
    }
    this.dados = { tema: resumo.site.tema };
    this.montar(resumo);
    this.preencher();
    this.ligar();
    void this.atualizarPrevia();
  }

  private montar(resumo: ResumoDoSite): void {
    elemento("aparenciaTemas").innerHTML = Object.entries(resumo.aparencia.temas)
      .map(
        ([id, tema]) => `
        <label class="sara-site-tema">
          <input type="radio" class="form-check-input" name="aparenciaTema" value="${escapeAttribute(id)}">
          <span>
            <span class="d-block fw-medium">${escapeHtml(tema.nome)}</span>
            <span class="d-block text-body-secondary small">${escapeHtml(tema.descricao)}</span>
          </span>
        </label>`,
      )
      .join("");
  }

  private preencher(): void {
    for (const opcao of this.form.querySelectorAll<HTMLInputElement>("[name=aparenciaTema]")) {
      opcao.checked = opcao.value === this.dados.tema;
    }
    this.salvar.disabled = !this.alterado;
    elemento("aparenciaEstado").textContent = this.alterado ? t("Alterações não salvas") : "";
  }

  private ligar(): void {
    this.form.addEventListener("change", (evento) => {
      const alvo = evento.target as HTMLInputElement;
      if (alvo.name !== "aparenciaTema") {
        return;
      }
      this.dados.tema = alvo.value;
      this.mudou();
    });
    this.form.addEventListener("submit", (evento) => {
      evento.preventDefault();
      void this.gravar();
    });
    for (const botao of document.querySelectorAll<HTMLButtonElement>("#siteAparencia [data-largura]")) {
      botao.addEventListener("click", () => {
        for (const outro of document.querySelectorAll<HTMLButtonElement>("#siteAparencia [data-largura]")) {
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

  private mudou(): void {
    this.alterado = true;
    this.preencher();
    window.clearTimeout(this.espera);
    this.espera = window.setTimeout(() => void this.atualizarPrevia(), 250);
  }

  private async atualizarPrevia(): Promise<void> {
    try {
      const { html } = await previaDaAparencia(this.dados);
      this.previa.srcdoc = html;
    } catch (erro) {
      notifyError(mensagemDe(erro));
    }
  }

  private async gravar(): Promise<void> {
    this.salvar.disabled = true;
    try {
      const resumo = await salvarAparencia(this.dados);
      this.dados = { tema: resumo.site.tema };
      this.alterado = false;
      this.preencher();
      notifySuccess(t("Aparência salva."));
    } catch (erro) {
      this.salvar.disabled = false;
      notifyError(mensagemDe(erro));
    }
  }
}
