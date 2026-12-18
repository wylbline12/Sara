// Photo viewer click handlers are registered globally in avatar-loader.ts

function iniciar() {
  const jq = window.jQuery;
  const form = document.getElementById("family-filters");

  if (jq?.fn?.DataTable) {
    const config = {
      paging: true,
      pageLength: 10,
      lengthChange: true,
      searching: true,
      columnDefs: [
        { targets: 2, orderable: true, searchable: false },
        { targets: -1, orderable: false, searchable: false },
      ],
    };
    jq.extend(config, window.CRM.plugin.dataTable);
    const tabela = jq("#families").DataTable(config);
    const contagem = document.getElementById("families-count");
    tabela.on("draw", () => {
      if (contagem) {
        contagem.textContent = String(tabela.page.info().recordsDisplay);
      }
    });
  }

  for (const campo of document.querySelectorAll(".family-filter-field")) {
    campo.addEventListener("change", () => form?.submit());
  }

  document.getElementById("ClearFamilyFilter")?.addEventListener("click", (evento) => {
    evento.preventDefault();
    for (const id of ["filterCity", "filterState"]) {
      const campo = document.getElementById(id);
      if (campo) campo.value = "";
    }
    const geocoded = document.getElementById("filterGeocoded");
    if (geocoded) geocoded.value = "all";
    document.getElementById("filterProperty")?.remove();
    form?.submit();
  });
}

window.CRM.onLocalesReady(iniciar);
