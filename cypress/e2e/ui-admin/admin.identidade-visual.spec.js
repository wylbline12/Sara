/// <reference types="cypress" />

describe("Admin Identidade visual", () => {
    beforeEach(() => {
        cy.setupAdminSession();
    });

    afterEach(() => {
        cy.visit("admin/identidade-visual");
        ["nomeExibicao", "primaria", "secundaria", "destaque"].forEach((campo) => {
            cy.get(`#${campo}`).clear();
        });
        cy.get("#identidadeForm button[type=submit]").click();
    });

    it("saves name and colors and applies them to the panel and the public site", () => {
        cy.visit("admin/identidade-visual");
        cy.get(".page-title").should("have.length", 1).and("contain", "Identidade visual");
        cy.get("#nomeExibicao").clear().type("Comunidade Teste");
        cy.get("#primaria").clear().type("#d63939");
        cy.get("#secundaria").clear().type("#1f2a44");
        cy.get("#destaque").clear().type("#f59f00");
        cy.get("#identidadePrevia").should("have.attr", "style").and("contain", "--iv-primaria: #d63939");
        cy.get("#identidadeForm button[type=submit]").click();

        cy.get("#crm-global-message").should("have.attr", "data-message", "Identidade visual salva.");
        cy.get("#primaria").should("have.value", "#d63939");
        cy.get("html").should("have.attr", "data-sara-identidade");
        cy.get(".navbar-brand").first().should("contain", "Comunidade Teste");

        cy.request("/").its("body").should((html) => {
            expect(html).to.contain("--site-cor: #d63939");
            expect(html).to.contain("--site-secundaria: #1f2a44");
            expect(html).to.contain("--site-destaque: #f59f00");
            expect(html).to.contain("Comunidade Teste");
        });
    });

    it("rejects a color that is not #RRGGBB", () => {
        cy.visit("admin/identidade-visual");
        cy.get("#primaria").clear().type("vermelho");
        cy.get("#identidadeForm button[type=submit]").click();
        cy.get(".alert-danger").should("contain", "Cor primária");
    });
});
