import { api } from './api'

interface Votavel {
  id: number
  votos: number
  votei: boolean
}

type Chamadas = Pick<typeof api, 'votar' | 'desvotar'>

/**
 * Alterna o voto de forma otimista: atualiza a tela na hora e,
 * se a API falhar, volta ao estado anterior e repassa o erro.
 */
export async function alternarVoto(item: Votavel, chamadas: Chamadas = api): Promise<void> {
  const antes = { votos: item.votos, votei: item.votei }
  item.votei = !antes.votei
  item.votos = antes.votos + (item.votei ? 1 : -1)

  try {
    const resultado = antes.votei ? await chamadas.desvotar(item.id) : await chamadas.votar(item.id)
    item.votos = resultado.votos
    item.votei = resultado.votei
  } catch (erro) {
    item.votos = antes.votos
    item.votei = antes.votei
    throw erro
  }
}
