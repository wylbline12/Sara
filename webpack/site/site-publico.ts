// Estilo do site público das igrejas: leve, sem Tabler nem jQuery.
import "@fontsource-variable/bricolage-grotesque/standard.css";
import "@fontsource-variable/inter/wght.css";
import "@fontsource-variable/source-serif-4/wght.css";
import "@fontsource-variable/space-grotesk/wght.css";
import "./site-publico.scss";
import { iniciarCondicoes } from "../questionarios/condicoes";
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
  // Na página inicial o menu leva a seções da mesma página: a lista não pode ficar por cima delas.
  menu.addEventListener("click", (evento) => {
    if ((evento.target as HTMLElement).closest('a[href^="#"]')) {
      fechar();
    }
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

// Com JavaScript o formulário é enviado sem sair da página; sem ele, o envio comum mostra
// uma página com o resultado.
function iniciarFormularios(): void {
  for (const form of document.querySelectorAll<HTMLFormElement>("form[data-site-form]")) {
    if (form.hasAttribute("data-previa")) {
      continue;
    }
    const aviso = form.querySelector<HTMLElement>(".site-form-aviso");
    const botao = form.querySelector<HTMLButtonElement>("button[type=submit]");
    form.addEventListener("submit", async (evento) => {
      evento.preventDefault();
      if (!aviso || !botao) {
        return;
      }
      botao.disabled = true;
      aviso.classList.remove("erro");
      aviso.textContent = form.dataset.enviando ?? "";
      try {
        const resposta = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          headers: { Accept: "application/json" },
        });
        const dados = (await resposta.json()) as { ok: boolean; mensagem: string };
        aviso.textContent = dados.mensagem;
        if (dados.ok) {
          form.classList.add("enviado");
          form.reset();
          for (const campo of form.querySelectorAll<HTMLElement>(
            ".site-campo, .site-campo-par, .site-marcar, .site-form-dica, .site-pergunta, .site-questionario-erro",
          )) {
            campo.hidden = true;
          }
          botao.hidden = true;
          aviso.focus();
          return;
        }
        aviso.classList.add("erro");
      } catch {
        aviso.classList.add("erro");
        aviso.textContent = form.dataset.falha ?? "";
      }
      botao.disabled = false;
    });
  }
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarMenu();
  marcarProximoCulto();
  iniciarFormularios();
  for (const form of document.querySelectorAll<HTMLFormElement>(".site-questionario-form")) {
    iniciarCondicoes(form);
  }
});
