// Funções puras de apresentação (testadas em tests/formatos.test.ts).

export type Status = 'nova' | 'planejada' | 'em_andamento' | 'feita' | 'recusada'

export const STATUS: Status[] = ['nova', 'planejada', 'em_andamento', 'feita', 'recusada']

export const ROTULO_STATUS: Record<Status, string> = {
  nova: 'Nova',
  planejada: 'Planejada',
  em_andamento: 'Em andamento',
  feita: 'Feita',
  recusada: 'Recusada',
}

export function rotuloStatus(status: string): string {
  return ROTULO_STATUS[status as Status] ?? status
}

/** "há 3 dias", "há 2 horas", "agora mesmo"... */
export function tempoRelativo(iso: string, agora: Date = new Date()): string {
  const data = new Date(iso)
  if (Number.isNaN(data.getTime())) return ''
  const segundos = Math.round((agora.getTime() - data.getTime()) / 1000)
  if (segundos < 60) return 'agora mesmo'

  const passos: [number, string, string][] = [
    [60, 'minuto', 'minutos'],
    [24, 'hora', 'horas'],
    [30, 'dia', 'dias'],
    [12, 'mês', 'meses'],
    [Infinity, 'ano', 'anos'],
  ]
  let valor = segundos / 60
  for (const [limite, singular, plural] of passos) {
    if (valor < limite) {
      const n = Math.floor(valor)
      return `há ${n} ${n === 1 ? singular : plural}`
    }
    valor /= limite
  }
  return ''
}

/** Data por extenso curta: "12 de março de 2026". */
export function dataPorExtenso(iso: string): string {
  const data = new Date(iso)
  if (Number.isNaN(data.getTime())) return ''
  return data.toLocaleDateString('pt-BR', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' })
}

export function plural(n: number, singular: string, pluralTexto: string): string {
  return `${n} ${n === 1 ? singular : pluralTexto}`
}

/** Agrupa itens por "mês de ano" (para a página de Novidades), mantendo a ordem recebida. */
export function agruparPorMes<T>(itens: T[], dataDe: (item: T) => string | null): { mes: string; itens: T[] }[] {
  const grupos: { mes: string; itens: T[] }[] = []
  for (const item of itens) {
    const iso = dataDe(item)
    const data = iso ? new Date(iso) : null
    const mes = data && !Number.isNaN(data.getTime())
      ? data.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' })
      : 'Sem data'
    const ultimo = grupos[grupos.length - 1]
    if (ultimo && ultimo.mes === mes) ultimo.itens.push(item)
    else grupos.push({ mes, itens: [item] })
  }
  return grupos
}
