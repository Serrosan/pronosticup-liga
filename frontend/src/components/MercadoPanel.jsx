import { useState } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import client from '../api/client'
import { useToast } from '../context/ToastContext'
import CartaJuego from './CartaJuego'

const ETIQUETA_RAREZA = { Comun: 'Común', PocoComun: 'Poco común', Rara: 'Rara', Legendaria: 'Legendaria' }

// El Mercado: 3 cartas, las mismas para toda la liga; cada uno compra en el suyo.
function MercadoPanel() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [confirmando, setConfirmando] = useState(null)

  const { data, isLoading, error } = useQuery({
    queryKey: ['mercado'],
    queryFn: async () => (await client.get('/api/v1/mercado')).data.data,
  })

  const comprar = useMutation({
    mutationFn: (idOferta) => client.post(`/api/v1/mercado/ofertas/${idOferta}/comprar`),
    onSuccess: (respuesta) => {
      toast.exito(respuesta.data.message)
      setConfirmando(null)
      queryClient.invalidateQueries({ queryKey: ['mercado'] })
      queryClient.invalidateQueries({ queryKey: ['forja'] })
      queryClient.invalidateQueries({ queryKey: ['mis-cartas'] })
    },
    onError: (err) => toast.error(err.response?.data?.message ?? 'No se pudo comprar.'),
  })

  if (isLoading) return <p className="font-body text-sm text-borde text-center py-8">Abriendo el Mercado…</p>
  if (error || !data) return <p className="font-body text-sm text-red-500 text-center py-8">⚠️ No se ha podido cargar el Mercado.</p>
  if (data.activo === false && !data.ofertas) return <p className="font-body text-sm text-borde text-center py-8">El Mercado no está activo en esta liga.</p>

  const quedan = Math.max(0, data.max_compras - data.compradas)

  return (
    <div className="flex flex-col gap-5">
      <div className="bg-acento/5 border border-acento/20 rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="font-body text-xs uppercase tracking-widest text-borde">🛒 Mercado de esta tanda</p>
          <p className="font-body text-xs text-texto mt-1">
            Puedes comprar <strong>{quedan}</strong> de {data.ofertas.length} (como mucho {data.max_compras} por mercado).
            {data.proxima_renovacion_texto && <> Se renueva el <strong>{data.proxima_renovacion_texto}</strong>.</>}
          </p>
        </div>
        <div className="text-right">
          <p className="font-body text-[11px] text-borde">🔥 Tus puntos</p>
          <p className="font-marcador text-2xl font-bold text-premio">{data.saldo}</p>
        </div>
      </div>

      {data.mano_llena && (
        <p className="font-body text-xs text-red-500 font-semibold">⚠️ Tu mano está llena: juega o funde alguna carta antes de comprar.</p>
      )}

      {data.ofertas.length === 0 ? (
        <p className="font-body text-sm text-borde text-center py-6">
          Todavía no hay mercado abierto.{data.proxima_renovacion_texto && ` El primero abre el ${data.proxima_renovacion_texto}.`}
        </p>
      ) : (
        <div className="grid gap-5 grid-cols-1 sm:grid-cols-3">
          {data.ofertas.map((o) => {
            const alcanza = data.saldo >= o.precio
            const puede = !o.comprada && quedan > 0 && alcanza && !data.mano_llena
            const motivo = o.comprada ? '✅ Comprada'
              : quedan === 0 ? 'Ya compraste el máximo'
              : data.mano_llena ? 'Mano llena'
              : !alcanza ? `Te faltan ${o.precio - data.saldo}`
              : `🛒 Comprar por ${o.precio}`

            return (
              <div key={o.id} className="flex flex-col items-center gap-2">
                <CartaJuego carta={o.tipo_carta} categoriaNombre={o.tipo_carta.categoria?.nombre} categoriaIcono={o.tipo_carta.categoria?.icono} tamano="pequena" />
                <p className="font-body text-[11px] text-borde text-center">
                  {ETIQUETA_RAREZA[o.tipo_carta.rareza]} · <span className="font-marcador font-bold text-acento text-sm">{o.precio} pts</span>
                </p>

                {confirmando === o.id ? (
                  <div className="flex gap-2">
                    <button
                      onClick={() => comprar.mutate(o.id)}
                      disabled={comprar.isPending}
                      className="font-body text-xs font-semibold bg-acento text-fondo rounded-full px-3 py-1.5 hover:brightness-110 disabled:opacity-50"
                    >
                      {comprar.isPending ? '...' : `Sí, gastar ${o.precio}`}
                    </button>
                    <button onClick={() => setConfirmando(null)} className="font-body text-xs text-borde hover:text-texto px-2">Cancelar</button>
                  </div>
                ) : (
                  <button
                    onClick={() => setConfirmando(o.id)}
                    disabled={!puede}
                    className="font-body text-xs font-semibold bg-acento text-fondo rounded-full px-3 py-1.5 hover:brightness-110 disabled:opacity-40"
                  >
                    {motivo}
                  </button>
                )}
              </div>
            )
          })}
        </div>
      )}

      <p className="font-body text-[11px] text-borde leading-snug">
        Se paga con los puntos de la Forja. La carta llega ya abierta a tu mano. Comprar no se le quita a nadie: cada uno tiene su propio mercado. No se puede deshacer.
      </p>
    </div>
  )
}

export default MercadoPanel
