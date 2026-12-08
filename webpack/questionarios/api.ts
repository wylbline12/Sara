/** Pedidos à API de questionários e pequenos utilitários das telas de questionário. */

import { copyText } from "../common/copy-to-clipboard";
import { notifyError, notifySuccess } from "../common/notify";

export const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

class ErroDaApi extends Error {}

export async function pedir<T>(caminho: string, metodo = "GET", corpo?: unknown): Promise<T> {
  const resposta = await fetch(`${window.CRM?.root ?? ""}/api/questionarios${caminho}`, {
    method: metodo,
    credentials: "same-origin",
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: corpo === undefined ? undefined : JSON.stringify(corpo),
  });
  let dados: unknown = null;
  try {
    dados = await resposta.json();
  } catch {
    dados = null;
  }
  if (!resposta.ok) {
    throw new ErroDaApi(
      (dados as { message?: string } | null)?.message || t("Não foi possível salvar. Tente de novo."),
    );
  }
  return dados as T;
}

export const mensagemDe = (erro: unknown): string =>
  erro instanceof Error && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");

export const el = <T extends HTMLElement>(id: string): T => document.getElementById(id) as T;

export function respostasTexto(total: number): string {
  return total === 1 ? t("1 resposta") : t("{{n}} respostas", { n: total });
}

export async function copiarLink(link: string): Promise<void> {
  if (await copyText(link)) {
    notifySuccess(t("Link copiado."));
  } else {
    notifyError(t("Não deu para copiar. Selecione o link e copie à mão."));
  }
}
