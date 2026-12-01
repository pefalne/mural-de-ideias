import { describe, expect, it } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'
import BotaoVoto from '../src/components/BotaoVoto.vue'
import SeloStatus from '../src/components/SeloStatus.vue'
import EstadoTela from '../src/components/EstadoTela.vue'
import CartaoIdeia from '../src/components/CartaoIdeia.vue'
import type { Ideia } from '../src/lib/api'

describe('BotaoVoto', () => {
  it('mostra o número de votos e o estado pressionado', () => {
    const w = mount(BotaoVoto, { props: { votos: 12, votei: true } })
    expect(w.get('[data-teste="votos"]').text()).toBe('12')
    expect(w.get('button').attributes('aria-pressed')).toBe('true')
    expect(w.get('button').classes()).toContain('voto--ativo')
  })

  it('emite "alternar" ao clicar', async () => {
    const w = mount(BotaoVoto, { props: { votos: 0, votei: false } })
    await w.get('button').trigger('click')
    expect(w.emitted('alternar')).toHaveLength(1)
  })
})

describe('SeloStatus', () => {
  it('mostra o rótulo em português', () => {
    expect(mount(SeloStatus, { props: { status: 'em_andamento' } }).text()).toBe('Em andamento')
  })
})

describe('EstadoTela', () => {
  it('no erro mostra a mensagem e o botão de tentar de novo', async () => {
    const w = mount(EstadoTela, { props: { tipo: 'erro', mensagem: 'Servidor fora do ar' } })
    expect(w.text()).toContain('Servidor fora do ar')
    await w.get('button').trigger('click')
    expect(w.emitted('tentarDeNovo')).toHaveLength(1)
  })

  it('no carregando mostra os esqueletos', () => {
    const w = mount(EstadoTela, { props: { tipo: 'carregando' } })
    expect(w.findAll('.esqueleto')).toHaveLength(4)
  })
})

describe('CartaoIdeia', () => {
  const ideia: Ideia = {
    id: 3,
    titulo: '<b>Exportar CSV</b>',
    descricao: 'Baixar a lista',
    autor: '',
    status: 'planejada',
    votos: 8,
    comentarios: 2,
    votei: false,
    criadoEm: new Date().toISOString(),
    atualizadoEm: new Date().toISOString(),
    concluidaEm: null,
  }

  it('mostra título como texto (sem interpretar HTML) e autor anônimo', () => {
    const w = mount(CartaoIdeia, { props: { ideia }, global: { stubs: { RouterLink: RouterLinkStub } } })
    expect(w.find('b').exists()).toBe(false)
    expect(w.text()).toContain('<b>Exportar CSV</b>')
    expect(w.text()).toContain('Anônimo')
    expect(w.text()).toContain('Planejada')
  })
})
