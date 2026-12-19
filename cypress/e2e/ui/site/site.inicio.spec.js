/// <reference types="cypress" />

describe("Página inicial do site da igreja", () => {
    it("mostra a página da igreja na raiz para quem não entrou, com o link de entrada", () => {
        cy.clearCookies();
        cy.request({ url: "/", followRedirect: false }).its("status").should("eq", 200);
        cy.visit("/");
        cy.location("pathname").should("match", /\/$/);
        cy.get(".site-topo-entrar").should("contain", "Entrar").and("have.attr", "href").and("match", /\/login$/);
        cy.get(".site-topo-entrar").click();
        cy.location("pathname").should("match", /\/(session\/(begin)?|portal\/login)$/);
    });

    it("mostra o site completo da igreja na raiz, com menu para cada seção", () => {
        cy.clearCookies();
        cy.visit("/");
        cy.get("main h1").should("have.length", 1);
        cy.get("#sobre").should("contain", "Quem somos");
        cy.get("#formulario-visitante form").should("exist");
        cy.get("#formulario-oracao form").should("exist");
        cy.get("#contato").should("contain", "Venha nos visitar");
        cy.get(".site-menu nav a").then((links) => {
            const destinos = [...links].map((a) => a.getAttribute("href"));
            expect(destinos).to.include.members(["#sobre", "#formulario-oracao", "#contato"]);
            for (const destino of destinos) {
                cy.get(destino).should("exist");
            }
        });
        const raiz = Cypress.config("baseUrl").replace(/\/$/, "");
        cy.get("head link[rel=canonical]").should("have.attr", "href").and("eq", `${raiz}/`);
    });

    it("mostra a mesma página para a equipe, com o link do painel", () => {
        cy.setupAdminSession();
        cy.visit("/");
        cy.location("pathname").should("match", /\/$/);
        cy.get(".site-topo-entrar").should("contain", "Painel").and("have.attr", "href").and("match", /\/painel$/);
        cy.get(".site-topo-entrar").click();
        cy.location("pathname").should("not.match", /\/$/);
        cy.get("#globalSearch").should("exist");
    });

    it("leva /login de quem já entrou direto ao painel", () => {
        cy.setupAdminSession();
        cy.request({ url: "/login", followRedirect: false }).then((response) => {
            expect(response.status).to.eq(302);
            expect(response.headers.location).not.to.match(/\/session/);
        });
    });
});
