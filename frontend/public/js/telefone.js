import { somenteDigitos } from './cpf.js';

/** Formata até 11 dígitos como (62) 9999-9999 ou (62) 99999-9999. */
export function formatarTelefone(valor) {
  const digitos = somenteDigitos(String(valor ?? '')).slice(0, 11);

  if (digitos.length === 0) {
    return '';
  }

  if (digitos.length <= 2) {
    return `(${digitos}`;
  }

  const ddd = digitos.slice(0, 2);
  const resto = digitos.slice(2);

  if (digitos.length <= 6) {
    return `(${ddd}) ${resto}`;
  }

  const corte = digitos.length === 11 ? 5 : 4;

  return `(${ddd}) ${resto.slice(0, corte)}-${resto.slice(corte)}`;
}