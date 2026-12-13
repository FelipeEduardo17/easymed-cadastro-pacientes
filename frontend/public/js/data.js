/** Converte AAAA-MM-DD em DD/MM/AAAA, sem passar por Date (evita erro de fuso). */
export function formatarData(iso) {
  const partes = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso ?? ''));

  return partes === null ? '' : `${partes[3]}/${partes[2]}/${partes[1]}`;
}