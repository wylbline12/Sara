/** Chamadas do SARA para as escalas: avisos de indisponibilidade e conflitos. */

import { request } from "./api";

export type TipoIndisponibilidade = "periodo" | "semanal" | "mensal";

export interface Indisponibilidade {
  id: number;
  tipo: TipoIndisponibilidade;
  dataInicio: string | null;
  dataFim: string | null;
  diaSemana: number | null;
  ordem: number | null;
  horaInicio: string | null;
  horaFim: string | null;
  motivo: string;
  /** Frase pronta, por exemplo "no 1º domingo do mês (Ceia em casa)". */
  descricao: string;
  /** Só na lista do coordenador. */
  personId?: number;
  nome?: string;
}

export interface NovaIndisponibilidade {
  tipo: TipoIndisponibilidade;
  dataInicio?: string;
  dataFim?: string;
  diaSemana?: number;
  ordem?: number;
  horaInicio?: string;
  horaFim?: string;
  motivo?: string;
  personId?: number;
}

export interface PessoaDoBanco {
  id: number;
  nome: string;
}

export interface Conflito {
  regra: string;
  severidade: "bloqueio" | "alerta";
  mensagem: string;
}

export function listarMinhasIndisponibilidades(): Promise<{ indisponibilidades: Indisponibilidade[] }> {
  return request("/me/indisponibilidades");
}

export function criarMinhaIndisponibilidade(
  dados: NovaIndisponibilidade,
): Promise<{ indisponibilidade: Indisponibilidade }> {
  return request("/me/indisponibilidades", { method: "POST", body: JSON.stringify(dados) });
}

export function removerMinhaIndisponibilidade(id: number): Promise<unknown> {
  return request(`/me/indisponibilidades/${id}`, { method: "DELETE" });
}

export function listarIndisponibilidadesDoMinisterio(
  ministerioId: number,
): Promise<{ pessoas: PessoaDoBanco[]; indisponibilidades: Indisponibilidade[] }> {
  return request(`/ministries/${ministerioId}/indisponibilidades`);
}

export function criarIndisponibilidadeNoMinisterio(
  ministerioId: number,
  dados: NovaIndisponibilidade,
): Promise<{ indisponibilidade: Indisponibilidade }> {
  return request(`/ministries/${ministerioId}/indisponibilidades`, { method: "POST", body: JSON.stringify(dados) });
}

export function removerIndisponibilidadeNoMinisterio(ministerioId: number, id: number): Promise<unknown> {
  return request(`/ministries/${ministerioId}/indisponibilidades/${id}`, { method: "DELETE" });
}

export function verificarConflitos(ocorrenciaId: number, pessoaId: number): Promise<{ conflitos: Conflito[] }> {
  return request(`/occurrences/${ocorrenciaId}/conflicts?personId=${pessoaId}`);
}
