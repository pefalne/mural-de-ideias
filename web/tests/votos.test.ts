import { describe, expect, it, vi } from 'vitest'
import { alternarVoto } from '../src/lib/votos'
import { idVisitante } from '../src/lib/api'

describe('alternarVoto', () => {
  it('vota de forma otimista e confirma com a resposta da API', async () => {
    const item = { id: 7, votos: 3, votei: false }
    const chamadas = { votar: vi.fn().mockResolvedValue({ votos: 4, votei: true }), desvotar: vi.fn() }

    const promessa = alternarVoto(item, chamadas)
    expect(item).toEqual({ id: 7, votos: 4, votei: true }) // já mudou antes da resposta
    await promessa

    expect(chamadas.votar).toHaveBeenCalledWith(7)
    expect(chamadas.desvotar).not.toHaveBeenCalled()
  })

  it('remove o voto quando já tinha votado', async () => {
    const item = { id: 2, votos: 5, votei: true }
    const chamadas = { votar: vi.fn(), desvotar: vi.fn().mockResolvedValue({ votos: 4, votei: false }) }
    await alternarVoto(item, chamadas)
    expect(item).toEqual({ id: 2, votos: 4, votei: false })
  })

  it('desfaz a mudança se a API falhar', async () => {
    const item = { id: 1, votos: 10, votei: false }
    const chamadas = { votar: vi.fn().mockRejectedValue(new Error('fora do ar')), desvotar: vi.fn() }
    await expect(alternarVoto(item, chamadas)).rejects.toThrow('fora do ar')
    expect(item).toEqual({ id: 1, votos: 10, votei: false })
  })
})

describe('idVisitante', () => {
  it('gera um id e reaproveita o mesmo depois', () => {
    localStorage.clear()
    const primeiro = idVisitante(localStorage)
    expect(primeiro).toMatch(/^[a-f0-9]{32}$/)
    expect(idVisitante(localStorage)).toBe(primeiro)
  })

  it('troca um id inválido guardado no navegador', () => {
    localStorage.setItem('mural.visitante', '<script>')
    expect(idVisitante(localStorage)).toMatch(/^[a-f0-9]{32}$/)
  })
})
