/// <reference types="cypress" />

const codigos = () => cy.get("#painelCartoes .sara-painel-cartao").then((c) => [...c].map((e) => e.dataset.codigo));

describe("Início: painel por papel", () => {
    afterEach(() => {
        ["pastor", "tesouraria"].forEach((papel) => {
            cy.makePrivateAdminAPICall("DELETE", `/api/painel/${papel}/layout`, null, 200);
        });
    });

    it("shows an administrator all four roles, Pastor first, with the church overview", () => {
        cy.setupAdminSession();
        cy.visit("v2/painel");
        cy.get("#painelPapeis [data-papel]").then((papeis) => {
            expect([...papeis].map((p) => p.dataset.papel)).to.deep.eq(["pastor", "lider", "secretaria", "tesouraria"]);
        });
        cy.get("#painelPapeis .active").should("have.attr", "data-papel", "pastor");
        ["#painelPessoasAtivas", "#painelFrequencia", "#painelNovosConvertidos", "#painelCelulasAtivas", "#painelFrequenciaPorSemana", "#painelFunil", "#painelAniversarios"].forEach(
            (cartao) => cy.get(cartao).should("be.visible"),
        );
        cy.get("#painelRestaurar").should("not.be.visible");
    });

    it("switches to each role and shows its cards", () => {
        cy.setupAdminSession();
        const cartoes = {
            lider: ["#painelTamanhoDaEquipe", "#painelTotalDeTarefas", "#painelTarefas", "#painelEquipe", "#painelProximosEventos", "#painelVagas"],
            secretaria: ["#painelTotalARevisar", "#painelSemLgpd", "#painelRevisar"],
            tesouraria: ["#painelEntradas", "#painelSaidas", "#painelSaldo", "#painelDizimos", "#painelConciliacao", "#painelContas", "#painelExtratos", "#painelDepositos"],
        };
        Object.entries(cartoes).forEach(([papel, ids]) => {
            cy.visit(`v2/painel?papel=${papel}`);
            cy.get("#painelPapeis .active").should("have.attr", "data-papel", papel);
            ids.forEach((id) => cy.get(id).should("exist"));
        });
    });

    it("lets each user reorder, hide and restore the cards of a role", () => {
        cy.setupAdminSession();
        cy.visit("v2/painel?papel=tesouraria");
        codigos().then((antes) => {
            cy.get("#painelPersonalizar").click().should("have.attr", "aria-pressed", "true");
            cy.get("#painelAjuda").should("be.visible");
            cy.intercept("PUT", "**/api/painel/tesouraria/layout").as("salvar");
            cy.get(`[data-codigo=${antes[0]}] [data-mover="1"]`).click();
            cy.wait("@salvar").its("response.statusCode").should("eq", 200);

            cy.reload();
            codigos().should("deep.eq", [antes[1], antes[0], ...antes.slice(2)]);
            cy.get("#painelRestaurar").should("be.visible");

            cy.get("#painelPersonalizar").click();
            cy.get("[data-codigo=dz] [data-ocultar]").click();
            cy.wait("@salvar");
            cy.get("#painelDizimos").should("not.exist");
            cy.reload();
            cy.get("#painelDizimos").should("not.exist");

            cy.get("#painelPersonalizar").click();
            cy.get("#painelOcultos [data-mostrar=dz]").click();
            cy.get("#painelDizimos").should("exist");
            cy.get("#painelPersonalizar").should("have.attr", "aria-pressed", "true");

            cy.get("#painelRestaurar").click();
            cy.get(".bootbox .btn-primary").click();
            codigos().should("deep.eq", antes);
        });
    });

    it("keeps one role's order apart from the others", () => {
        cy.setupAdminSession();
        cy.makePrivateAdminAPICall("PUT", "/api/painel/tesouraria/layout", { ordem: ["dz", "en"], ocultos: ["sd"] }, 200);
        cy.visit("v2/painel?papel=tesouraria");
        codigos().then((lista) => {
            expect(lista.slice(0, 2)).to.deep.eq(["dz", "en"]);
            expect(lista).not.to.include("sd");
        });
        cy.visit("v2/painel?papel=pastor");
        codigos().its(0).should("eq", "pa");
    });

    it("refuses a role the user cannot open and ignores unknown cards", () => {
        cy.setupFinanceOnlySession();
        cy.visit("v2/painel");
        cy.get("#painelPapeis .active").should("have.attr", "data-papel", "tesouraria");
        cy.get("#painelDepositos").should("exist");

        cy.visit("v2/painel?papel=lider");
        cy.get("#painelPapeis [data-papel=lider]").should("not.exist");
        cy.get("#painelVagas").should("not.exist");

        cy.request({ method: "PUT", url: "/api/painel/lider/layout", body: { ordem: ["eq"] }, failOnStatusCode: false })
            .its("status")
            .should("eq", 404);
        cy.request({ method: "PUT", url: "/api/painel/tesouraria/layout", body: { ordem: ["zz", "es", "dz"], ocultos: ["<b>"] } })
            .its("body.visiveis.0")
            .should("eq", "dz");
        cy.request({ method: "DELETE", url: "/api/painel/tesouraria/layout" });
    });

    it("gives staff with no role permissions the Pastor overview only", () => {
        cy.setupNoFinanceSession();
        cy.visit("v2/painel?papel=tesouraria");
        cy.get("#painelDepositos").should("not.exist");
        cy.get("#painelPessoasAtivas").should("exist");
    });
});
