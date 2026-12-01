import type { Status } from './formatos'

export interface Ideia {
  id: number
  titulo: string
  descricao: string
  autor: string
  status: Status
  votos: number
  comentarios: number
  votei: boolean
  criadoEm: string
  atualizadoEm: string
  concluidaEm: string | null
}

export interface Comentario {
  id: number
  autor: string
  texto: string
  doAdmin: boolean
  criadoEm: string
}

export class ErroApi extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly campos: Record<string, string> = {},
  ) {
    super(message)
  }
}

const BASE = (import.meta.env.VITE_API_URL ?? 'http://localhost:8080').replace(/\/$/, '')
const CHAVE_VISITANTE = 'mural.visitante'
const CHAVE_TOKEN = 'mural.token'

/** Id anônimo do visitante, guardado no navegador. A API só guarda o hash dele. */
export function idVisitante(armazenamento: Storage | null = seguro(() => localStorage)): string {
  let id = seguro(() => armazenamento?.getItem(CHAVE_VISITANTE)) ?? ''
  if (!/^[A-Za-z0-9_-]{8,64}$/.test(id)) {
    id = gerarId()
    seguro(() => armazenamento?.setItem(CHAVE_VISITANTE, id))
  }
  return id
}

export function gerarId(): string {
  const bytes = new Uint8Array(16)
  crypto.getRandomValues(bytes)
  return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('')
}

function seguro<T>(fn: () => T): T | null {
  try {
    return fn()
  } catch {
    return null
  }
}

export const sessao = {
  token: (): string | null => seguro(() => sessionStorage.getItem(CHAVE_TOKEN)),
  guardar: (token: string) => seguro(() => sessionStorage.setItem(CHAVE_TOKEN, token)),
  sair: () => seguro(() => sessionStorage.removeItem(CHAVE_TOKEN)),
}

async function pedir<T>(caminho: string, opcoes: RequestInit = {}): Promise<T> {
  const cabecalhos: Record<string, string> = { 'X-Visitante': idVisitante() }
  if (opcoes.body) cabecalhos['Content-Type'] = 'application/json'
  const token = sessao.token()
  if (token) cabecalhos.Authorization = `Bearer ${token}`

  let resposta: Response
  try {
    resposta = await fetch(`${BASE}/api${caminho}`, { ...opcoes, headers: { ...cabecalhos, ...(opcoes.headers ?? {}) } })
  } catch {
    throw new ErroApi('Não foi possível falar com o servidor. Confira sua conexão.', 0)
  }

  if (resposta.status === 204) return undefined as T
  const dados = await resposta.json().catch(() => ({}))
  if (!resposta.ok) {
    throw new ErroApi(dados.erro ?? 'Algo deu errado.', resposta.status, dados.campos ?? {})
  }
  return dados as T
}

export interface FiltrosLista {
  status?: Status | ''
  ordem?: 'votos' | 'recentes'
  busca?: string
}

export const api = {
  listar(filtros: FiltrosLista = {}) {
    const q = new URLSearchParams()
    if (filtros.status) q.set('status', filtros.status)
    if (filtros.ordem) q.set('ordem', filtros.ordem)
    if (filtros.busca) q.set('busca', filtros.busca)
    const sufixo = q.toString() ? `?${q}` : ''
    return pedir<{ ideias: Ideia[]; contagem: Record<Status, number> }>(`/ideias${sufixo}`)
  },
  buscar: (id: number) => pedir<{ ideia: Ideia; comentarios: Comentario[] }>(`/ideias/${id}`),
  criar: (dados: { titulo: string; descricao: string; autor: string }) =>
    pedir<{ ideia: Ideia }>('/ideias', { method: 'POST', body: JSON.stringify(dados) }),
  votar: (id: number) => pedir<{ votos: number; votei: boolean }>(`/ideias/${id}/votos`, { method: 'POST' }),
  desvotar: (id: number) => pedir<{ votos: number; votei: boolean }>(`/ideias/${id}/votos`, { method: 'DELETE' }),
  comentar: (id: number, dados: { texto: string; autor: string }) =>
    pedir<{ comentario: Comentario }>(`/ideias/${id}/comentarios`, { method: 'POST', body: JSON.stringify(dados) }),
  novidades: () => pedir<{ novidades: Ideia[] }>('/novidades'),
  async entrar(senha: string) {
    const { token } = await pedir<{ token: string }>('/admin/login', { method: 'POST', body: JSON.stringify({ senha }) })
    sessao.guardar(token)
  },
  mudarStatus: (id: number, status: Status) =>
    pedir<{ ideia: Ideia }>(`/admin/ideias/${id}`, { method: 'PATCH', body: JSON.stringify({ status }) }),
  excluir: (id: number) => pedir<void>(`/admin/ideias/${id}`, { method: 'DELETE' }),
}
