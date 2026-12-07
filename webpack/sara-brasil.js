/**
 * Brazilian fields: CPF mask and check digits, CEP mask and address lookup (ViaCEP).
 * Opt in per field: data-sara-cpf, data-sara-cep (+ data-sara-endereco/bairro/cidade/uf/pais selectors).
 */

import Inputmask from "inputmask";

const somenteDigitos = (valor) => String(valor ?? "").replace(/\D/g, "");

export function cpfValido(valor) {
  const numeros = somenteDigitos(valor);
  if (numeros.length !== 11 || /^(\d)\1{10}$/.test(numeros)) {
    return false;
  }
  return [9, 10].every((posicao) => {
    let soma = 0;
    for (let i = 0; i < posicao; i++) {
      soma += Number(numeros[i]) * (posicao + 1 - i);
    }
    return ((soma * 10) % 11) % 10 === Number(numeros[posicao]);
  });
}

function prepararCpf(campo) {
  Inputmask("999.999.999-99", { showMaskOnHover: false, placeholder: "" }).mask(campo);
  const aviso = campo.parentElement?.querySelector(".invalid-feedback");
  campo.addEventListener("blur", () => {
    const numeros = somenteDigitos(campo.value);
    const invalido = numeros.length > 0 && !cpfValido(numeros);
    campo.classList.toggle("is-invalid", invalido);
    if (invalido && aviso) {
      aviso.textContent = campo.dataset.saraCpfInvalido ?? "";
    }
  });
}

function alvo(campo, nome) {
  const seletor = campo.dataset[nome];
  return seletor ? document.querySelector(seletor) : null;
}

function paisBrasil(campo) {
  const pais = alvo(campo, "saraPais");
  if (!pais) {
    return true;
  }
  const valor = String(pais.value ?? "");
  return valor === "" || valor === "BR" || valor.startsWith("Brazil");
}

function preencherSeVazio(campo, valor) {
  if (campo && valor && campo.value.trim() === "") {
    campo.value = valor;
    campo.dispatchEvent(new Event("input", { bubbles: true }));
  }
}

function escolherUf(campo, uf) {
  if (!campo || !uf) {
    return;
  }
  campo.dataset.userSelected = uf;
  if (campo.tomselect) {
    // The state list is rebuilt when the country changes; TomSelect keeps the old options until synced.
    if (!campo.tomselect.options[uf]) {
      campo.tomselect.sync();
    }
    campo.tomselect.setValue(uf);
    return;
  }
  if (campo instanceof HTMLSelectElement && ![...campo.options].some((opcao) => opcao.value === uf)) {
    return;
  }
  campo.value = uf;
  campo.dispatchEvent(new Event("change", { bubbles: true }));
}

async function buscarCep(campo) {
  const cep = somenteDigitos(campo.value);
  if (cep.length !== 8 || !paisBrasil(campo) || campo.dataset.saraCepBuscado === cep) {
    return;
  }
  campo.dataset.saraCepBuscado = cep;
  campo.value = `${cep.slice(0, 5)}-${cep.slice(5)}`;

  let endereco;
  try {
    const resposta = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
    if (!resposta.ok) {
      return;
    }
    endereco = await resposta.json();
  } catch {
    return;
  }
  if (!endereco || endereco.erro) {
    return;
  }

  preencherSeVazio(alvo(campo, "saraEndereco"), endereco.logradouro);
  preencherSeVazio(alvo(campo, "saraBairro"), endereco.bairro);
  const cidade = alvo(campo, "saraCidade");
  if (cidade && endereco.localidade) {
    cidade.value = endereco.localidade;
    cidade.dispatchEvent(new Event("input", { bubbles: true }));
  }
  escolherUf(alvo(campo, "saraUf"), endereco.uf);
}

function prepararCep(campo) {
  campo.addEventListener("blur", () => buscarCep(campo));
  campo.addEventListener("input", () => {
    if (somenteDigitos(campo.value).length === 8) {
      buscarCep(campo);
    }
  });
}

function iniciar() {
  document.querySelectorAll("input[data-sara-cpf]").forEach(prepararCpf);
  document.querySelectorAll("input[data-sara-cep]").forEach(prepararCep);
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", iniciar);
} else {
  iniciar();
}
