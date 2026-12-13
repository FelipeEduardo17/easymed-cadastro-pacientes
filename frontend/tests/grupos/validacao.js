import { validarPaciente } from '../../public/js/validador.js';
import { afirmarIgual } from '../assertivas.js';

function dadosValidos(troca = {}) {
  return {
    nome: 'Maria da Silva',
    cpf: '111.444.777-35',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    data_nascimento: '1990-05-20',
    telefone: '62999991234',
    email: 'maria@email.com',
    convenio: 'Unimed',
    ...troca,
  };
}

/**
 * Validação do formulário: mesmas regras e mesmas mensagens do backend.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do POST.
 */
export function testeValidacao() {
  let casos = 0;

  afirmarIgual({}, validarPaciente(dadosValidos()), 'aceita os oito campos válidos');
  casos += 1;
  afirmarIgual({}, validarPaciente(dadosValidos({
    nome: '  Maria   da   Silva  ',
    nome_genitora: ' Ana\tLima ',
  })), 'colapsa espaços repetidos nos nomes');
  casos += 1;

  const recusas = [
    ['nome vazio', { nome: '' }, 'nome', 'O nome é obrigatório.'],
    ['nome curto', { nome: 'Jo' }, 'nome', 'O nome deve ter no mínimo 3 caracteres.'],
    ['nome com número', { nome: 'Maria 2' }, 'nome', 'O nome contém caracteres inválidos.'],
    ['nome longo demais', { nome: 'a'.repeat(121) }, 'nome', 'O nome deve ter no máximo 120 caracteres.'],
    ['cpf vazio', { cpf: '' }, 'cpf', 'O CPF é obrigatório.'],
    ['cpf curto', { cpf: '123' }, 'cpf', 'O CPF deve conter 11 dígitos.'],
    ['cpf com verificador errado', { cpf: '111.444.777-36' }, 'cpf', 'O CPF informado é inválido.'],
    ['rg vazio', { rg: '' }, 'rg', 'O RG é obrigatório.'],
    ['rg curto', { rg: '123' }, 'rg', 'O RG deve ter entre 4 e 20 caracteres.'],
    ['rg com símbolo', { rg: 'MG@1234' }, 'rg', 'O RG contém caracteres inválidos.'],
    ['genitora vazia', { nome_genitora: '' }, 'nome_genitora', 'O nome da genitora é obrigatório.'],
    ['genitora curta', { nome_genitora: 'Al' }, 'nome_genitora', 'O nome da genitora deve ter no mínimo 3 caracteres.'],
    ['data vazia', { data_nascimento: '' }, 'data_nascimento', 'A data de nascimento é obrigatória.'],
    ['data inexistente', { data_nascimento: '2023-02-30' }, 'data_nascimento', 'A data de nascimento é inválida.'],
    ['data futura', { data_nascimento: '2999-01-01' }, 'data_nascimento', 'A data de nascimento não pode ser futura.'],
    ['data antiga demais', { data_nascimento: '1800-01-01' }, 'data_nascimento', 'A data de nascimento é inválida.'],
    ['telefone vazio', { telefone: '' }, 'telefone', 'O telefone é obrigatório.'],
    ['telefone curto', { telefone: '123' }, 'telefone', 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
    ['telefone com DDD inválido', { telefone: '0199999999' }, 'telefone', 'O DDD do telefone é inválido.'],
    ['celular sem 9', { telefone: '62899991234' }, 'telefone', 'O celular deve começar com 9 após o DDD.'],
    ['email inválido', { email: 'maria@' }, 'email', 'O e-mail informado é inválido.'],
    ['convênio com símbolo', { convenio: 'Uni@med' }, 'convenio', 'O convênio contém caracteres inválidos.'],
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarPaciente(dadosValidos(troca)), `recusa ${descricao}`);
    casos += 1;
  });

  afirmarIgual(
    {},
    validarPaciente(dadosValidos({ telefone: '(62) 99999-1234', email: 'Maria@Email.com' })),
    'aceita telefone com máscara e e-mail com maiúsculas',
  );
  casos += 1;

  afirmarIgual(
    {},
    validarPaciente(dadosValidos({ email: '', convenio: '' })),
    'e-mail e convênio são opcionais',
  );
  casos += 1;

  const tudoErrado = validarPaciente({ nome: '', cpf: '', rg: '', nome_genitora: '' });

  afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'telefone'],
    Object.keys(tudoErrado),
    'devolve um erro por campo obrigatório, todos os seis',
  );
  casos += 1;

  return casos;
}