/**
 * Busca global do topo: resultados agrupados enquanto digita, setas para
 * navegar, Enter para abrir. Ctrl+K (Cmd+K no Mac) ou "?" põem o foco nela
 * de qualquer tela.
 */

const icones = {
  Persons: "fa-user",
  Families: "fa-house",
  Groups: "fa-users",
  Addresses: "fa-map-pin",
  "Finance Deposits": "fa-building",
  "Finance Payments": "fa-credit-card",
  "Calendar Events": "fa-calendar",
};

function estaDigitando() {
  const ativo = document.activeElement;
  const tag = ativo?.tagName ?? "";
  return tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || ativo?.isContentEditable === true;
}

function iniciarBuscaGlobal() {
  const input = document.getElementById("globalSearch");
  const dropdown = document.getElementById("globalSearchDropdown");
  if (!input || !dropdown) return;

  const escapar = window.CRM.escapeHtml;
  let espera = null;
  let itens = [];
  let destacado = -1;

  const mostrar = () => {
    dropdown.style.display = "block";
  };
  const esconder = () => {
    dropdown.style.display = "none";
    destacado = -1;
  };
  const urlTodos = () => `${window.CRM.root}/v2/search?q=${encodeURIComponent(input.value)}`;

  function destacar(indice) {
    const links = dropdown.querySelectorAll(".dropdown-item[data-idx]");
    links.forEach((el) => {
      el.classList.remove("active");
    });
    destacado = Math.max(-1, Math.min(indice, itens.length - 1));
    if (destacado >= 0 && links[destacado]) {
      links[destacado].classList.add("active");
      links[destacado].scrollIntoView({ block: "nearest" });
    }
  }

  function desenhar(grupos) {
    itens = [];
    if (!grupos || grupos.length === 0) {
      dropdown.innerHTML = `<div class="dropdown-item disabled text-secondary">${i18next.t("No results found")}</div>`;
      mostrar();
      return;
    }
    let html = "";
    for (const grupo of grupos) {
      // grupo.text vem como "Persons (5)": tira a contagem para achar o ícone
      const nomeBase = grupo.text.split("(")[0].trim();
      const icone = icones[nomeBase] || "fa-search";
      html += `<div class="dropdown-header d-flex align-items-center"><i class="fa-solid ${icone} me-1"></i> ${escapar(grupo.text)}</div>`;
      for (const item of grupo.children || []) {
        const indice = itens.length;
        itens.push(item);
        html += `<a href="${escapar(item.uri)}" class="dropdown-item" data-idx="${indice}">${escapar(item.text)}</a>`;
      }
    }
    html += `<div class="dropdown-divider"></div><a href="${escapar(urlTodos())}" class="dropdown-item"><i class="fa-solid fa-arrow-right me-1"></i>${i18next.t("View all results")}</a>`;
    dropdown.innerHTML = html;
    mostrar();
    destacado = -1;
  }

  function buscar(termo) {
    if (termo.length < 2) {
      esconder();
      return;
    }
    clearTimeout(espera);
    espera = setTimeout(() => {
      fetch(`${window.CRM.root}/api/search/${encodeURIComponent(termo)}`)
        .then((r) => r.json())
        .then(desenhar)
        .catch(esconder);
    }, 250);
  }

  input.addEventListener("input", () => buscar(input.value));
  input.addEventListener("focus", () => {
    if (input.value.length >= 2) buscar(input.value);
  });
  input.addEventListener("keydown", (e) => {
    if (e.key === "ArrowDown") {
      e.preventDefault();
      destacar(destacado + 1);
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      destacar(destacado - 1);
    } else if (e.key === "Enter") {
      e.preventDefault();
      if (destacado >= 0 && itens[destacado]) {
        window.location.href = itens[destacado].uri;
      } else if (input.value.length > 0) {
        window.location.href = urlTodos();
      }
    } else if (e.key === "Escape") {
      esconder();
      input.blur();
    }
  });

  document.addEventListener("click", (e) => {
    if (!input.contains(e.target) && !dropdown.contains(e.target)) esconder();
  });

  // keydown, para o "?" não ser digitado em lugar nenhum
  window.addEventListener("keydown", (e) => {
    const ctrlK = (e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === "k";
    const interrogacao = e.shiftKey && e.key === "?" && !estaDigitando();
    if (!ctrlK && !interrogacao) return;
    e.preventDefault();
    // No celular a busca fica recolhida no menu do topo: abre antes de focar
    const recolhida = document.getElementById("navbar-menu");
    if (recolhida && !recolhida.classList.contains("show") && getComputedStyle(recolhida).display === "none") {
      window.bootstrap.Collapse.getOrCreateInstance(recolhida).show();
    }
    input.focus();
    input.select();
  });
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => window.CRM.onLocalesReady(iniciarBuscaGlobal));
} else {
  window.CRM.onLocalesReady(iniciarBuscaGlobal);
}
