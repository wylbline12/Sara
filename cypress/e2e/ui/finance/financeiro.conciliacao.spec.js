/// <reference types="cypress" />

describe("Financeiro: conciliação bancária", () => {
    const marca = Date.now().toString(36).toUpperCase();
    const hoje = new Date();
    const doisDigitos = (n) => String(n).padStart(2, "0");
    const iso = `${hoje.getFullYear()}-${doisDigitos(hoje.getMonth() + 1)}-${doisDigitos(hoje.getDate())}`;
    const br = `${doisDigitos(hoje.getDate())}/${doisDigitos(hoje.getMonth() + 1)}/${hoje.getFullYear()}`;
    const extrato = [
        "Data;Histórico;Documento;Valor;Saldo",
        `${br};SALDO ANTERIOR;;;1.000,00`,
        `${br};PIX ENVIADO ENERGIA ${marca};;-123,45;876,55`,
        `${br};TARIFA PACOTE ${marca};;-7,77;868,78`,
    ].join("\n");

    beforeEach(() => {
        cy.setupAdminSession();
    });

    it("imports a CSV statement, confirms the suggestion, books a bank fee and reports the result", () => {
        cy.visit("v2/financeiro/nova");
        cy.get("#financeiroDescricao").type(`Energia ${marca}`);
        cy.get("#financeiroValor").type("123,45");
        cy.get("#financeiroVencimento").clear().type(iso);
        cy.get("[data-financeiro-ja-paga-caixa]").check();
        cy.get("#financeiroForma").select("pix");
        cy.get("#financeiroNova button[type=submit]").click();
        cy.get("#crm-global-message").should("have.attr", "data-message", "Conta lançada.");

        cy.visit("v2/financeiro/conciliacao");
        cy.get(".page-title").should("contain", "Conciliação bancária");
        cy.get("#conciliacaoArquivo").selectFile({
            contents: Cypress.Buffer.from(extrato),
            fileName: "extrato.csv",
            mimeType: "text/csv",
        });
        cy.get("#conciliacaoImportar button[type=submit]").click();
        cy.get("#crm-global-message").should("have.attr", "data-message", "2 transações importadas.");
        cy.url().should("match", /\/v2\/financeiro\/conciliacao\/\d+$/);

        cy.contains(".conciliacao-linha", `ENERGIA ${marca}`).within(() => {
            cy.get(".conciliacao-sugestao").should("contain", `Energia ${marca}`);
            cy.get("[data-conciliacao-confirmar]").click();
        });
        cy.get("#crm-global-message").should("have.attr", "data-message", "Linha conciliada.");

        cy.contains(".conciliacao-linha", `TARIFA PACOTE ${marca}`).within(() => {
            cy.contains("button", "Lançar despesa").click();
            cy.get("input[name=descricao]").should("be.visible").clear().type(`Tarifa ${marca}`);
            cy.contains("button", /^Lançar$/).click();
        });
        cy.get("#crm-global-message").should("have.attr", "data-message", "Lançado no financeiro e conciliado.");
        cy.get("#conciliacaoNada").should("be.visible");

        cy.get("#conciliacaoRelatorio").click();
        cy.get("#conciliacaoFechada").should("be.visible");
        cy.get("#conciliacaoConciliadas").should("contain", `Energia ${marca}`).and("contain", `Tarifa ${marca}`);

        cy.visit("v2/financeiro/conciliacao");
        cy.get("#conciliacaoArquivo").selectFile({
            contents: Cypress.Buffer.from(extrato),
            fileName: "extrato.csv",
            mimeType: "text/csv",
        });
        cy.get("#conciliacaoImportar button[type=submit]").click();
        cy.get("#conciliacaoErro").should("contain", "já foram importadas");
    });

    it("undoes a reconciliation and deletes the statement", () => {
        cy.visit("v2/financeiro/conciliacao");
        cy.contains("#conciliacaoExtratos a", br).first().click();
        cy.contains("a.nav-link", "Conciliadas").click();
        cy.contains(".conciliacao-linha", `ENERGIA ${marca}`).within(() => {
            cy.contains("button", "Desfazer").click();
        });
        cy.get("#crm-global-message").should("have.attr", "data-message", "Conciliação desfeita. A linha voltou para as pendentes.");
        cy.contains("a.nav-link", "Pendentes").click();
        cy.contains(".conciliacao-linha", `ENERGIA ${marca}`).find(".conciliacao-sugestao").should("exist");

        cy.get("#conciliacaoExcluir").click();
        cy.get(".bootbox-confirm").should("be.visible").find(".bootbox-accept").click();
        cy.get("#crm-global-message").should("have.attr", "data-message", "Extrato excluído. As conciliações feitas com ele foram desfeitas.");
        cy.url().should("match", /\/v2\/financeiro\/conciliacao$/);
    });

    it("rejects a file that is not a bank statement", () => {
        cy.visit("v2/financeiro/conciliacao");
        cy.get("#conciliacaoArquivo").selectFile({
            contents: Cypress.Buffer.from("nome;idade\nAna;30\n"),
            fileName: "pessoas.csv",
            mimeType: "text/csv",
        });
        cy.get("#conciliacaoImportar button[type=submit]").click();
        cy.get("#conciliacaoErro").should("contain", "Não encontrei as colunas de data e valor");
    });
});
