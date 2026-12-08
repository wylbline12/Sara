// Estilo do site público das igrejas: leve, sem Tabler nem jQuery.
import "@fontsource-variable/inter/wght.css";
import "@fontsource-variable/space-grotesk/wght.css";
import "./site-publico.scss";

// Menu do celular: o botão abre e fecha a lista de páginas.
document.addEventListener("DOMContentLoaded", () => {
  const menu = document.querySelector<HTMLElement>(".site-menu");
  const botao = menu?.querySelector<HTMLButtonElement>(".site-menu-botao");
  botao?.addEventListener("click", () => {
    const aberto = menu?.classList.toggle("aberto") ?? false;
    botao.setAttribute("aria-expanded", String(aberto));
  });
});
