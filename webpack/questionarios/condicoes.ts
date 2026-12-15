/**
 * Perguntas condicionais de um questionário, no site e no portal: cada pergunta com
 * data-depende aparece só quando a pergunta de que depende tem uma das respostas em
 * data-valores. A numeração acompanha o que está visível.
 */

export function iniciarCondicoes(form: HTMLFormElement): void {
  const perguntas = [...form.querySelectorAll<HTMLElement>("[data-pergunta]")];
  if (!perguntas.some((p) => p.dataset.depende)) {
    return;
  }
  for (const quando of form.querySelectorAll<HTMLElement>(".site-pergunta-quando")) {
    quando.hidden = true;
  }
  const atualizar = (): void => {
    const visiveis = new Set<string>();
    let numero = 0;
    for (const pergunta of perguntas) {
      const id = pergunta.dataset.pergunta ?? "";
      const depende = pergunta.dataset.depende;
      let mostrar = true;
      if (depende) {
        const valores = JSON.parse(pergunta.dataset.valores ?? "[]") as string[];
        const marcadas = [
          ...form.querySelectorAll<HTMLInputElement>(
            `[name="r[${depende}]"]:checked, [name="r[${depende}][]"]:checked`,
          ),
          ...form.querySelectorAll<HTMLSelectElement>(`select[name="r[${depende}]"]`),
        ]
          .map((campo) => campo.value)
          .filter((valor) => valor !== "");
        mostrar = visiveis.has(depende) && marcadas.some((valor) => valores.includes(valor));
      }
      pergunta.hidden = !mostrar;
      for (const campo of pergunta.querySelectorAll<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>(
        "input, textarea, select",
      )) {
        campo.disabled = !mostrar;
        if (depende && "type" in campo && campo.type !== "checkbox") {
          campo.required = mostrar && pergunta.hasAttribute("data-obrigatoria");
        }
      }
      if (mostrar) {
        visiveis.add(id);
        numero++;
        const marcador = pergunta.querySelector(".site-pergunta-numero");
        if (marcador) {
          marcador.textContent = String(numero);
        }
      }
    }
  };
  form.addEventListener("change", atualizar);
  atualizar();
}
