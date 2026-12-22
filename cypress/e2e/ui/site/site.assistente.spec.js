/// <reference types="cypress" />

const configurar = (nome, valor) =>
    cy.makePrivateAdminAPICall("POST", `admin/api/system/config/${nome}`, { value: valor }, 200);

describe("Assistente com IA", () => {
    beforeEach(() => {
        cy.setupAdminSession();
    });

    it("explica como ligar quando está desligado", () => {
        configurar("bAssistenteAtivo", "0");
        cy.visit("/v2/site/assistente");
        cy.get("#assistenteDesligado").should("be.visible");
        cy.get("#assistenteDesligado a").should("have.attr", "href").and("match", /\/admin\/settings#assistenteSettings$/);
        cy.visit("/admin/settings");
        cy.get("#assistenteSettings").should("contain", "Ligar o assistente");
    });

    describe("ligado", () => {
        beforeEach(() => {
            configurar("bAssistenteAtivo", "1");
            configurar("sAssistenteChaveApi", "sk-ant-teste");
        });

        afterEach(() => {
            configurar("bAssistenteAtivo", "0");
            configurar("sAssistenteChaveApi", "");
        });

        it("escreve o resumo e o post de uma pregação", () => {
            cy.intercept("POST", "**/api/assistente/pregacao", {
                resumo: "Resumo para o site.",
                post: { titulo: "Um amor que se entrega", resumo: "Chamada do post", texto: "Primeiro parágrafo.\n\nSegundo parágrafo." },
            }).as("pregacao");
            cy.visit("/v2/site/assistente");
            cy.get("#assistenteAnotacoes").type("Deus amou o mundo de tal maneira que deu o seu Filho. Quem crê tem a vida eterna.");
            cy.get("#assistentePregacaoEscrever").click();
            cy.wait("@pregacao").its("request.body.anotacoes").should("contain", "Deus amou o mundo");
            cy.get("#assistenteResumo").should("have.value", "Resumo para o site.");
            cy.get("#assistentePostTitulo").should("have.value", "Um amor que se entrega");
            cy.get("#assistenteSalvarResumo").should("be.disabled");
        });

        it("sugere legendas e mostra o erro do assistente", () => {
            cy.intercept("POST", "**/api/assistente/legendas", {
                opcoes: [
                    { texto: "Domingo é dia de família!", hashtags: ["culto", "família"] },
                    { texto: "Vem com a gente às 18h.", hashtags: [] },
                ],
            }).as("legendas");
            cy.visit("/v2/site/assistente");
            cy.get('a[href="#assistenteLegendasAba"]').click();
            cy.get("#assistenteAssunto").type("Culto da família domingo às 18h");
            cy.get("#assistenteRede").select("whatsapp");
            cy.get("#assistenteLegendasEscrever").click();
            cy.wait("@legendas").its("request.body.rede").should("eq", "whatsapp");
            cy.get("#assistenteLegendasResultado .card").should("have.length", 2).first().should("contain", "#culto #família");

            cy.intercept("POST", "**/api/assistente/legendas", { statusCode: 503, body: { message: "A chave da API da Anthropic foi recusada." } });
            cy.get("#assistenteLegendasEscrever").click();
            cy.contains("A chave da API da Anthropic foi recusada.").should("be.visible");
        });

        it("recusa anotações curtas sem chamar a IA", () => {
            cy.makePrivateAdminAPICall("POST", "/api/assistente/pregacao", { anotacoes: "curto" }, 400);
        });
    });
});
