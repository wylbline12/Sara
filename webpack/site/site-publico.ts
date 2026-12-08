// Estilo do site público das igrejas: leve, sem Tabler nem jQuery.
import "@fontsource-variable/bricolage-grotesque/standard.css";
import "@fontsource-variable/inter/wght.css";
import "@fontsource-variable/source-serif-4/wght.css";
import "@fontsource-variable/space-grotesk/wght.css";
import "./site-publico.scss";
import { proximoHorario } from "./horarios";

function iniciarMenu(): void {
  const menu = document.querySelector<HTMLElement>(".site-menu");
  const botao = menu?.querySelector<HTMLButtonElement>(".site-menu-botao");
  if (!menu || !botao) {
    return;
  }
  const fechar = () => {
    menu.classList.remove("aberto");
    botao.setAttribute("aria-expanded", "false");
  };
  botao.addEventListener("click", () => {
    const aberto = menu.classList.toggle("aberto");
    botao.setAttribute("aria-expanded", String(aberto));
  });
  document.addEventListener("keydown", (evento) => {
    if (evento.key === "Escape" && menu.classList.contains("aberto")) {
      fechar();
      botao.focus();
    }
  });
}

// Os horários são texto livre ("Domingo", "10h"); quando dá para entender o dia e a hora,
// o próximo culto ganha um selo "Hoje" ou "Próximo".
function marcarProximoCulto(): void {
  for (const lista of document.querySelectorAll<HTMLElement>(".site-horarios-lista")) {
    const itens = [...lista.querySelectorAll<HTMLElement>(":scope > li")];
    const linhas = itens.map((li) => ({
      dia: li.querySelector(".site-horarios-dia")?.textContent ?? "",
      hora: li.querySelector(".site-horarios-hora")?.textContent ?? "",
    }));
    const proximo = proximoHorario(linhas, new Date());
    if (!proximo) {
      continue;
    }
    const li = itens[proximo.indice];
    const selo = document.createElement("span");
    selo.className = "site-horarios-marca";
    selo.textContent = (proximo.hoje ? lista.dataset.rotuloHoje : lista.dataset.rotuloProximo) ?? "";
    li.classList.add("site-horarios-proximo");
    li.append(selo);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarMenu();
  marcarProximoCulto();
});
