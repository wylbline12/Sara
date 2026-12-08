/**
 * Inscrições em eventos (SARA): linhas de lotes e cupons, copiar o link público, confirmar ações
 * nos inscritos e ler o QR Code do ingresso pela câmera, onde o navegador oferece leitor.
 */

import { initConfirmForms } from "../common/confirm-forms";

const t = (texto) => window.i18next?.t(texto) ?? texto;

function iniciarLinhas() {
  for (const botao of document.querySelectorAll("[data-adicionar]")) {
    const tabela = document.getElementById(botao.dataset.adicionar);
    const modelo = document.getElementById(`${botao.dataset.adicionar}Modelo`);
    if (!tabela || !modelo) continue;
    botao.addEventListener("click", () => {
      const linha = modelo.content.firstElementChild.cloneNode(true);
      tabela.tBodies[0].append(linha);
      linha.querySelector("input:not([type=hidden])")?.focus();
    });
  }
  document.addEventListener("click", (evento) => {
    const remover = evento.target.closest("[data-remover]");
    remover?.closest("[data-linha]")?.remove();
  });
}

function iniciarCopiar() {
  for (const botao of document.querySelectorAll("[data-copiar]")) {
    botao.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(botao.dataset.copiar);
        window.CRM?.notify?.(t("Copiado!"), { type: "success", delay: 2000 });
      } catch {
        window.CRM?.notify?.(`${t("Copie o link:")} ${botao.dataset.copiar}`, { type: "info", delay: 8000 });
      }
    });
  }
}

function destinoDoQr(texto) {
  const codigo = texto.trim().match(/(?:\/v2\/eventos\/checkin\/)?([A-Za-z0-9]{25})$/);
  if (!codigo) return null;
  return `${window.CRM?.root ?? ""}/v2/eventos/checkin/${codigo[1]}`;
}

function iniciarLeitor() {
  const botao = document.getElementById("lerQr");
  const area = document.getElementById("leitor");
  const video = document.getElementById("leitorVideo");
  if (!botao || !area || !video || !("BarcodeDetector" in window) || !navigator.mediaDevices?.getUserMedia) return;
  botao.classList.remove("d-none");
  let fluxo = null;
  const parar = () => {
    for (const trilha of fluxo?.getTracks() ?? []) trilha.stop();
    fluxo = null;
    area.classList.add("d-none");
  };
  botao.addEventListener("click", async () => {
    if (fluxo) {
      parar();
      return;
    }
    try {
      fluxo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
    } catch {
      window.CRM?.notify?.(t("Não foi possível abrir a câmera."), { type: "danger" });
      return;
    }
    area.classList.remove("d-none");
    video.srcObject = fluxo;
    await video.play();
    const detector = new window.BarcodeDetector({ formats: ["qr_code"] });
    const procurar = async () => {
      if (!fluxo) return;
      try {
        for (const achado of await detector.detect(video)) {
          const destino = destinoDoQr(achado.rawValue);
          if (destino) {
            parar();
            window.location.assign(destino);
            return;
          }
        }
      } catch {
        // quadro ainda sem imagem; tenta no próximo
      }
      window.setTimeout(procurar, 300);
    };
    procurar();
  });
}

initConfirmForms();
document.addEventListener("DOMContentLoaded", () => {
  iniciarLinhas();
  iniciarCopiar();
  iniciarLeitor();
});
