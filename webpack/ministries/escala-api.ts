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

export interface EscalaNaMatriz {
  ocorrenciaId: number;
  descricao: string;
  posicao: string;
  status: string;
  doMinisterio: boolean;
  conflitos: Conflito[];
}

export interface MatrizDeEscala {
  de: string;
  ate: string;
  datas: Array<{ data: string; ocorrencias: Array<{ id: number; nome: string; inicio: string | null }> }>;
  pessoas: Array<{
    id: number;
    nome: string;
    total: number;
    dias: Record<string, { escalas?: EscalaNaMatriz[]; indisponivel?: string }>;
  }>;
  resumo: { bloqueios: number; alertas: number; indisponiveis: number };
}

export function carregarMatriz(ministerioId: number, de: string, semanas: number): Promise<MatrizDeEscala> {
  return request(`/ministries/${ministerioId}/matriz?de=${encodeURIComponent(de)}&semanas=${semanas}`);
}

export interface PropostaDeEscala {
  ocorrenciaId: number;
  data: string;
  posicaoId: number;
  posicao: string;
  pessoaId: number;
  nome: string;
  conflitos: Conflito[];
}

export interface SimulacaoDeEscala {
  de: string;
  ate: string;
  propostas: PropostaDeEscala[];
  lacunas: Array<{ ocorrenciaId: number; data: string; posicaoId: number; posicao: string; motivo: string }>;
  carga: Array<{ pessoaId: number; nome: string; historico: number; propostas: number }>;
  semanasDeHistorico: number;
  /** O assistente com IA está ligado nesta instalação. */
  assistente: boolean;
}

export function simularGerador(ministerioId: number, de: string, semanas: number): Promise<SimulacaoDeEscala> {
  return request(`/ministries/${ministerioId}/gerador?de=${encodeURIComponent(de)}&semanas=${semanas}`);
}

export interface RevisaoDaEscala {
  resumo: string;
  atencao: string[];
  mensagem: string;
}

export function revisarGerador(ministerioId: number, de: string, semanas: number): Promise<RevisaoDaEscala> {
  return request(`/ministries/${ministerioId}/gerador/revisao?de=${encodeURIComponent(de)}&semanas=${semanas}`);
}

export function publicarGerador(
  ministerioId: number,
  propostas: Array<Pick<PropostaDeEscala, "ocorrenciaId" | "posicaoId" | "pessoaId">>,
): Promise<{
  publicadas: number;
  falhas: Array<{ ocorrenciaId: number; posicaoId: number; pessoaId: number; mensagem: string }>;
}> {
  return request(`/ministries/${ministerioId}/gerador/publicar`, {
    method: "POST",
    body: JSON.stringify({ propostas }),
  });
}

export interface LadoDoConflito {
  ocorrenciaId: number;
  ministerioId: number;
  descricao: string;
  posicao: string;
  status: string;
  /** Quem pediu coordena esta ocorrência e pode abri-la. */
  podeAbrir: boolean;
}

/** Uma pessoa já escalada em dois ministérios no mesmo horário, ou no mesmo dia sem horário. */
export interface ConflitoEntreMinisterios {
  pessoaId: number;
  pessoa: string;
  data: string;
  severidade: "bloqueio" | "alerta";
  mesmoHorario: boolean;
  escalas: [LadoDoConflito, LadoDoConflito];
}

export function conflitosDaEquipe(ocorrenciaId: number): Promise<{ conflitos: ConflitoEntreMinisterios[] }> {
  return request(`/occurrences/${ocorrenciaId}/conflitos-da-equipe`);
}
