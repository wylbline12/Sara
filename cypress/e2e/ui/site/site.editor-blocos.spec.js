/// <reference types="cypress" />

describe("Editor de blocos do site da igreja", () => {
    beforeEach(() => {
        cy.setupAdminSession();
    });

    it("começa a página inicial com as seções que o site já mostra", () => {
        cy.visit("/v2/site");
        cy.get("#siteInicial").should("be.visible");
        cy.get("#siteInicialEditar").should("have.attr", "href").and("match", /\/v2\/site\/paginas\/(nova\?modelo=inicio|\d+)$/);

        cy.visit("/v2/site/paginas/nova?modelo=inicio");
        cy.get("#paginaInicial").should("be.checked");
        cy.get("#paginaBlocos .sara-site-bloco").should("have.length.greaterThan", 3);
        cy.get("#paginaBlocos .sara-site-bloco").first().should("contain", "Destaque");
        cy.get("#paginaBlocos").should("contain", "Contato e endereço");
    });

    it("muda a ordem, esconde e edita um bloco pela pré-visualização", () => {
        cy.visit("/v2/site/paginas/nova?modelo=inicio");
        cy.get("#paginaBlocos .sara-site-bloco").should("have.length.greaterThan", 3);

        cy.get("#paginaBlocos .sara-site-bloco").eq(1).find(".sara-site-bloco-titulo .fw-medium").invoke("text").then((segundo) => {
            cy.get("#paginaBlocos .sara-site-bloco").first().find('[data-acao="descer"]').click();
            cy.get("#paginaBlocos .sara-site-bloco").first().should("contain", segundo);
            cy.get("#paginaBlocos .sara-site-bloco").eq(1).should("contain", "Destaque");
        });

        cy.get("#paginaBlocos .sara-site-bloco").eq(1).find('[data-acao="esconder"]').click();
        cy.get("#paginaBlocos .sara-site-bloco").eq(1).should("have.class", "sara-site-bloco-oculto").and("contain", "Escondido");

        cy.get("#paginaPrevia").its("0.contentDocument.body").find('[data-bloco="0"]').should("exist").click();
        cy.get("#paginaBlocos .sara-site-bloco").first().should("have.class", "sara-site-bloco-selecionado");
        cy.get("#paginaBlocos .sara-site-bloco").first().find('input[data-campo="titulo"]').clear().type("Novo título");
        cy.get("#paginaPrevia").its("0.contentDocument.body").find('[data-bloco="0"]').should("contain", "Novo título");
    });

    it("adiciona uma galeria com fotos depois do bloco aberto", () => {
        cy.visit("/v2/site/paginas/nova");
        cy.get("#paginaAdicionar").click();
        cy.get('#paginaTiposDeBloco [data-tipo="texto"]').click();
        cy.get("#paginaAdicionar").click();
        cy.get('#paginaTiposDeBloco [data-tipo="galeria"]').click();
        cy.get("#paginaBlocos .sara-site-bloco").should("have.length", 2).last().should("contain", "Galeria de fotos");
        cy.get('#paginaBlocos .sara-site-bloco-selecionado [data-acao="adicionar-item"]').click();
        cy.get('#paginaBlocos .sara-site-bloco-selecionado [data-lista-nome="fotos"][data-item]').should("have.length", 2);
    });
});
