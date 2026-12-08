/**
 * Aparência do site (SARA): estilo, cor e logo, com a página inicial pré-visualizada ao lado.
 * A pré-visualização monta o site com as escolhas da tela; só "Salvar aparência" grava.
 */

import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { escolherImagem } from "./midia";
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
  private dados: DadosDaAparencia = { tema: "contemporaneo", cor: "", logo: "" };
  private alterado = false;
  private espera: number | undefined;
  private readonly form = elemento<HTMLFormElement>("aparenciaForm");
  private readonly cor = elemento<HTMLSelectElement>("aparenciaCor");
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
    this.dados = { tema: resumo.site.tema, cor: resumo.site.cor, logo: resumo.site.logo };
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
    const daIgreja = resumo.aparencia.cores[resumo.aparencia.corDaIgreja];
    const padrao = daIgreja ? t("Cor da igreja ({{cor}})", { cor: daIgreja }) : t("Cor da igreja");
    this.cor.innerHTML =
      `<option value="">${escapeHtml(padrao)}</option>` +
      Object.entries(resumo.aparencia.cores)
        .map(([id, nome]) => `<option value="${escapeAttribute(id)}">${escapeHtml(nome)}</option>`)
        .join("");
  }

  private preencher(): void {
    for (const opcao of this.form.querySelectorAll<HTMLInputElement>("[name=aparenciaTema]")) {
      opcao.checked = opcao.value === this.dados.tema;
    }
    this.cor.value = this.dados.cor;
    const logo = elemento<HTMLImageElement>("aparenciaLogo");
    logo.classList.toggle("d-none", this.dados.logo === "");
    elemento("aparenciaSemLogo").classList.toggle("d-none", this.dados.logo !== "");
    elemento("aparenciaRemoverLogo").classList.toggle("d-none", this.dados.logo === "");
    if (this.dados.logo !== "") {
      logo.src = this.dados.logo;
    } else {
      logo.removeAttribute("src");
    }
    this.salvar.disabled = !this.alterado;
    elemento("aparenciaEstado").textContent = this.alterado ? t("Alterações não salvas") : "";
  }

  private ligar(): void {
    this.form.addEventListener("change", (evento) => {
      const alvo = evento.target as HTMLInputElement | HTMLSelectElement;
      if (alvo.name === "aparenciaTema") {
        this.dados.tema = alvo.value;
      } else if (alvo === this.cor) {
        this.dados.cor = this.cor.value;
      } else {
        return;
      }
      this.mudou();
    });
    elemento("aparenciaEscolherLogo").addEventListener("click", () => {
      void escolherImagem().then((midia) => {
        if (midia) {
          this.dados.logo = midia.url;
          this.mudou();
        }
      });
    });
    elemento("aparenciaRemoverLogo").addEventListener("click", () => {
      this.dados.logo = "";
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
      this.dados = { tema: resumo.site.tema, cor: resumo.site.cor, logo: resumo.site.logo };
      this.alterado = false;
      this.preencher();
      notifySuccess(t("Aparência salva."));
    } catch (erro) {
      this.salvar.disabled = false;
      notifyError(mensagemDe(erro));
    }
  }
}
