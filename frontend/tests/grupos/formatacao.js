import { formatarData } from '../../public/js/data.js';
import { formatarTelefone } from '../../public/js/telefone.js';
import { afirmarIgual } from '../assertivas.js';

/** Formatadores puros: telefone com máscara e data ISO para DD/MM/AAAA. */
export function testeFormatacao() {
  let casos = 0;

  const telefones = [
    ['vazio', '', ''],
    ['um dígito', '6', '(6'],
    ['só o DDD', '62', '(62'],
    ['DDD e primeiro dígito', '629', '(62) 9'],
    ['seis dígitos', '629999', '(62) 9999'],
    ['sete dígitos', '6299991', '(62) 9999-1'],
    ['fixo completo', '6233334444', '(62) 3333-4444'],
    ['celular completo', '62999991234', '(62) 99999-1234'],
    ['já formatado', '(62) 99999-1234', '(62) 99999-1234'],
    ['dígitos demais', '629999912345678', '(62) 99999-1234'],
  ];

  telefones.forEach(([descricao, entrada, esperado]) => {
    afirmarIgual(esperado, formatarTelefone(entrada), `telefone: ${descricao}`);
    casos += 1;
  });

  afirmarIgual('', formatarTelefone(null), 'telefone: null vira texto vazio');
  casos += 1;

  const datas = [
    ['data ISO', '1990-05-20', '20/05/1990'],
    ['data com hora', '2000-01-01T00:00:00Z', '01/01/2000'],
    ['vazia', '', ''],
    ['texto qualquer', 'abc', ''],
    ['null', null, ''],
  ];

  datas.forEach(([descricao, entrada, esperado]) => {
    afirmarIgual(esperado, formatarData(entrada), `data: ${descricao}`);
    casos += 1;
  });

  return casos;
}