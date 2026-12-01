import { describe, expect, it } from 'vitest'
import { agruparPorMes, plural, rotuloStatus, tempoRelativo } from '../src/lib/formatos'

describe('tempoRelativo', () => {
  const agora = new Date('2026-03-10T12:00:00Z')

  it('mostra "agora mesmo" para menos de um minuto', () => {
    expect(tempoRelativo('2026-03-10T11:59:30Z', agora)).toBe('agora mesmo')
  })

  it('usa singular e plural corretos', () => {
    expect(tempoRelativo('2026-03-10T11:59:00Z', agora)).toBe('há 1 minuto')
    expect(tempoRelativo('2026-03-10T09:00:00Z', agora)).toBe('há 3 horas')
    expect(tempoRelativo('2026-03-07T12:00:00Z', agora)).toBe('há 3 dias')
    expect(tempoRelativo('2025-12-01T12:00:00Z', agora)).toBe('há 3 meses')
  })

  it('devolve texto vazio para data inválida', () => {
    expect(tempoRelativo('isso não é data', agora)).toBe('')
  })
})

describe('rotuloStatus e plural', () => {
  it('traduz o status', () => {
    expect(rotuloStatus('em_andamento')).toBe('Em andamento')
    expect(rotuloStatus('desconhecido')).toBe('desconhecido')
  })

  it('escolhe singular ou plural', () => {
    expect(plural(1, 'voto', 'votos')).toBe('1 voto')
    expect(plural(0, 'voto', 'votos')).toBe('0 votos')
  })
})

describe('agruparPorMes', () => {
  it('agrupa itens consecutivos do mesmo mês', () => {
    const itens = [
      { id: 1, data: '2026-03-20T00:00:00Z' },
      { id: 2, data: '2026-03-02T00:00:00Z' },
      { id: 3, data: '2026-02-11T00:00:00Z' },
    ]
    const grupos = agruparPorMes(itens, (i) => i.data)
    expect(grupos).toHaveLength(2)
    expect(grupos[0].mes).toMatch(/março de 2026/)
    expect(grupos[0].itens.map((i) => i.id)).toEqual([1, 2])
    expect(grupos[1].itens.map((i) => i.id)).toEqual([3])
  })
})
