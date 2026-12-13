import { cpfValido, somenteDigitos } from './cpf.js';

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const EMAIL_MAXIMO = 120;
const CONVENIO_MAXIMO = 60;
const ANO_MINIMO = 1900;
const PADRAO_NOME = /^[\p{L}][\p{L} '.-]*$/u;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;
const PADRAO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PADRAO_CONVENIO = /^[\p{L}\p{N}][\p{L}\p{N} '.&-]*$/u;
const PADRAO_DATA = /^(\d{4})-(\d{2})-(\d{2})$/;

function aparar(valor) {
  return String(valor ?? '').trim();
}

function colapsarEspacos(valor) {
  return aparar(valor).replace(/\s+/g, ' ');
}

function regraNome(campo, rotulo) {
  return {
    campo,
    normalizar: colapsarEspacos,
    validar(valor) {
      if (valor === '') {
        return `O ${rotulo} é obrigatório.`;
      }

      if (valor.length < NOME_MINIMO) {
        return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
      }

      if (valor.length > NOME_MAXIMO) {
        return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
      }

      return PADRAO_NOME.test(valor) ? null : `O ${rotulo} contém caracteres inválidos.`;
    },
  };
}

const regraCpf = {
  campo: 'cpf',
  normalizar: (valor) => somenteDigitos(aparar(valor)),
  validar(valor) {
    if (valor === '') {
      return 'O CPF é obrigatório.';
    }

    if (valor.length !== 11) {
      return 'O CPF deve conter 11 dígitos.';
    }

    return cpfValido(valor) ? null : 'O CPF informado é inválido.';
  },
};

const regraRg = {
  campo: 'rg',
  normalizar: aparar,
  validar(valor) {
    if (valor === '') {
      return 'O RG é obrigatório.';
    }

    if (valor.length < RG_MINIMO || valor.length > RG_MAXIMO) {
      return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
    }

    return PADRAO_RG.test(valor) ? null : 'O RG contém caracteres inválidos.';
  },
};

function hojeEmIso(hoje = new Date()) {
  const dois = (numero) => String(numero).padStart(2, '0');

  return `${hoje.getFullYear()}-${dois(hoje.getMonth() + 1)}-${dois(hoje.getDate())}`;
}

function dataExiste(ano, mes, dia) {
  const data = new Date(ano, mes - 1, dia);

  return data.getFullYear() === ano && data.getMonth() === mes - 1 && data.getDate() === dia;
}

const regraDataNascimento = {
  campo: 'data_nascimento',
  normalizar: aparar,
  validar(valor) {
    if (valor === '') {
      return 'A data de nascimento é obrigatória.';
    }

    const partes = PADRAO_DATA.exec(valor);

    if (partes === null) {
      return 'A data de nascimento é inválida.';
    }

    const [ano, mes, dia] = partes.slice(1).map(Number);

    if (ano < ANO_MINIMO || !dataExiste(ano, mes, dia)) {
      return 'A data de nascimento é inválida.';
    }

    return valor > hojeEmIso() ? 'A data de nascimento não pode ser futura.' : null;
  },
};

const regraTelefone = {
  campo: 'telefone',
  normalizar: (valor) => somenteDigitos(aparar(valor)),
  validar(valor) {
    if (valor === '') {
      return 'O telefone é obrigatório.';
    }

    if (valor.length !== 10 && valor.length !== 11) {
      return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
    }

    if (Number(valor.slice(0, 2)) < 11) {
      return 'O DDD do telefone é inválido.';
    }

    return valor.length === 11 && valor[2] !== '9'
      ? 'O celular deve começar com 9 após o DDD.'
      : null;
  },
};

const regraEmail = {
  campo: 'email',
  normalizar: (valor) => aparar(valor).toLowerCase(),
  validar(valor) {
    if (valor === '') {
      return null;
    }

    if (valor.length > EMAIL_MAXIMO) {
      return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
    }

    return PADRAO_EMAIL.test(valor) ? null : 'O e-mail informado é inválido.';
  },
};

const regraConvenio = {
  campo: 'convenio',
  normalizar: colapsarEspacos,
  validar(valor) {
    if (valor === '') {
      return null;
    }

    if (valor.length > CONVENIO_MAXIMO) {
      return `O convênio deve ter no máximo ${CONVENIO_MAXIMO} caracteres.`;
    }

    return PADRAO_CONVENIO.test(valor) ? null : 'O convênio contém caracteres inválidos.';
  },
};

/** Lista das regras do cadastro. Campo novo = regra nova registrada aqui. */
export const REGRAS_PACIENTE = [
  regraNome('nome', 'nome'),
  regraCpf,
  regraRg,
  regraNome('nome_genitora', 'nome da genitora'),
  regraDataNascimento,
  regraTelefone,
  regraEmail,
  regraConvenio,
];

/**
 * Valida o formulário no navegador.
 * Devolve um objeto { campo: mensagem } — o mesmo formato usado pela API.
 */
export function validarPaciente(dados, regras = REGRAS_PACIENTE) {
  const erros = {};

  regras.forEach((regra) => {
    const valor = regra.normalizar(dados[regra.campo]);
    const mensagem = regra.validar(valor);

    if (mensagem !== null) {
      erros[regra.campo] = mensagem;
    }
  });

  return erros;
}