// Entende horários de culto escritos à mão, como "Domingo" + "10h e 18h" ou "Segunda a sexta" + "6h30".

const DIAS: Record<string, number> = { dom: 0, seg: 1, ter: 2, qua: 3, qui: 4, sex: 5, sab: 6 };

/** Um culto que já começou continua "hoje" por este tempo. */
const TOLERANCIA_MINUTOS = 90;

function semAcento(texto: string): string {
  return texto.normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();
}

export function diasDaSemana(texto: string): number[] {
  const limpo = semAcento(texto);
  if (/todos os dias|diariamente/.test(limpo)) {
    return [0, 1, 2, 3, 4, 5, 6];
  }
  const intervalo = limpo.match(/\b(dom|seg|ter|qua|qui|sex|sab)\w*\s+(?:a|ate)\s+(dom|seg|ter|qua|qui|sex|sab)/);
  if (intervalo) {
    const inicio = DIAS[intervalo[1]];
    const fim = DIAS[intervalo[2]];
    const dias: number[] = [];
    for (let d = inicio; ; d = (d + 1) % 7) {
      dias.push(d);
      if (d === fim) {
        break;
      }
    }
    return dias;
  }
  const dias = [...limpo.matchAll(/\b(dom|seg|ter|qua|qui|sex|sab)/g)].map((m) => DIAS[m[1]]);
  return [...new Set(dias)];
}

/** Minutos desde a meia-noite de cada hora citada: "10h", "19h30", "9:00", "18 h". */
export function horas(texto: string): number[] {
  const resultado: number[] = [];
  for (const m of texto.matchAll(/\b(\d{1,2})\s*(?:h|:)\s*(\d{2})?/gi)) {
    const hora = Number(m[1]);
    const minuto = m[2] ? Number(m[2]) : 0;
    if (hora < 24 && minuto < 60) {
      resultado.push(hora * 60 + minuto);
    }
  }
  return resultado;
}

export function proximoHorario(
  linhas: { dia: string; hora: string }[],
  agora: Date,
): { indice: number; hoje: boolean } | null {
  const hoje = agora.getDay();
  const minutoAtual = agora.getHours() * 60 + agora.getMinutes();
  let melhor: { indice: number; hoje: boolean } | null = null;
  let menorDistancia = Number.POSITIVE_INFINITY;
  for (const [indice, linha] of linhas.entries()) {
    for (const dia of diasDaSemana(linha.dia)) {
      for (const minuto of horas(linha.hora)) {
        let diasAte = (dia - hoje + 7) % 7;
        if (diasAte === 0 && minuto + TOLERANCIA_MINUTOS <= minutoAtual) {
          diasAte = 7;
        }
        const distancia = diasAte * 1440 + minuto - minutoAtual;
        if (distancia < menorDistancia) {
          menorDistancia = distancia;
          melhor = { indice, hoje: diasAte === 0 };
        }
      }
    }
  }
  return melhor;
}
