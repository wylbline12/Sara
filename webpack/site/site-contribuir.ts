// Contribuição online no site: botões de valor sugerido, copiar o PIX e acompanhar o pagamento.

const INTERVALO_AUTOMATICO = 5000;
const INTERVALO_MANUAL = 20000;
const ESPERA_MAXIMA = 30 * 60 * 1000;

function iniciarSugestoes(): void {
  const campo = document.querySelector<HTMLInputElement>("#c-valor");
  if (!campo) {
    return;
  }
  const botoes = [...document.querySelectorAll<HTMLButtonElement>("[data-valor]")];
  const marcar = () => {
    for (const botao of botoes) {
      const escolhido = campo.value.trim() === botao.dataset.valor;
      botao.setAttribute("aria-pressed", String(escolhido));
      botao.classList.toggle("active", escolhido);
    }
  };
  for (const botao of botoes) {
    botao.addEventListener("click", () => {
      campo.value = botao.dataset.valor ?? "";
      marcar();
    });
  }
  campo.addEventListener("input", marcar);
  marcar();
}

function iniciarCopiar(painel: HTMLElement): void {
  for (const botao of painel.querySelectorAll<HTMLButtonElement>("[data-copiar]")) {
    const campo = document.getElementById(botao.dataset.copiar ?? "") as HTMLInputElement | null;
    if (!campo) {
      continue;
    }
    const original = botao.textContent ?? "";
    botao.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(campo.value);
      } catch {
        campo.select();
        document.execCommand("copy");
      }
      botao.textContent = painel.dataset.copiado ?? original;
      window.setTimeout(() => {
        botao.textContent = original;
      }, 2500);
    });
  }
}

function acompanhar(painel: HTMLElement): void {
  const url = painel.dataset.situacao;
  if (!url) {
    return;
  }
  const intervalo = painel.dataset.manual === "1" ? INTERVALO_MANUAL : INTERVALO_AUTOMATICO;
  const inicio = Date.now();
  const consultar = async () => {
    if (Date.now() - inicio > ESPERA_MAXIMA) {
      return;
    }
    if (!document.hidden) {
      try {
        const resposta = await fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" });
        if (resposta.ok) {
          const dados = (await resposta.json()) as { status?: string };
          if (dados.status && dados.status !== "pendente") {
            window.location.reload();
            return;
          }
        }
      } catch {
        // Sem internet por um momento: tenta de novo na próxima volta.
      }
    }
    window.setTimeout(consultar, intervalo);
  };
  window.setTimeout(consultar, intervalo);
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarSugestoes();
  const painel = document.querySelector<HTMLElement>("[data-contribuir]");
  if (painel) {
    iniciarCopiar(painel);
    acompanhar(painel);
  }
});
