import { useState } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import client from '../api/client'
import { useToast } from '../context/ToastContext'

const ETIQUETA_RAREZA = { Comun: 'Común', PocoComun: 'Poco común', Rara: 'Rara', Legendaria: 'Legendaria' }
const ICONO_TIRADA = { PocoComun: '🔹', Rara: '💎', Legendaria: '👑' }

// La Forja: la barra de puntos (fundiendo cartas desde «Mano») y las tiradas con rareza asegurada.
function ForjaPanel() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [confirmando, setConfirmando] = useState(null)

  const { data, isLoading, error } = useQuery({
    queryKey: ['forja'],
    queryFn: async () => (await client.get('/api/v1/forja')).data.data,
  })

  const tirar = useMutation({
    mutationFn: (rarezaMinima) => client.post('/api/v1/forja/tirada', { rareza_minima: rarezaMinima }),
    onSuccess: (respuesta) => {
      toast.exito(respuesta.data.message)
      setConfirmando(null)
      queryClient.invalidateQueries({ queryKey: ['forja'] })
      queryClient.invalidateQueries({ queryKey: ['mis-cartas'] })
    },
    onError: (err) => toast.error(err.response?.data?.message ?? 'No se pudo hacer la tirada.'),
  })

  if (isLoading) return <p className="font-body text-sm text-borde text-center py-8">Encendiendo la Forja…</p>
  if (error || !data?.activo) return <p className="font-body text-sm text-red-500 text-center py-8">⚠️ No se ha podido cargar la Forja.</p>

  const precioMax = Math.max(...data.tiradas.map((t) => t.precio))
  const porcentajeBarra = Math.min(100, Math.round((data.saldo / precioMax) * 100))

  return (
    <div className="flex flex-col gap-5">
      <div className="bg-premio/5 border border-premio/20 rounded-lg p-4">
        <div className="flex items-baseline justify-between mb-2">
          <p className="font-body text-xs uppercase tracking-widest text-borde">🔥 Tus puntos de Forja</p>
          <p className="font-marcador text-2xl font-bold text-premio">{data.saldo}</p>
        </div>
        <div className="h-2.5 rounded-full bg-borde/20 overflow-hidden" role="progressbar" aria-valuenow={data.saldo} aria-valuemin={0} aria-valuemax={precioMax}>
          <div className="h-full bg-premio transition-all" style={{ width: `${porcentajeBarra}%` }} />
        </div>
        <p className="font-body text-[11px] text-borde mt-2 leading-snug">
          Funde cartas desde la pestaña «Mano» para ganar puntos:{' '}
          {Object.entries(data.valores).map(([r, v]) => `${ETIQUETA_RAREZA[r]} ${v}`).join(' · ')}.
          Los puntos son de esta temporada.
        </p>
      </div>

      {data.mano_llena && (
        <p className="font-body text-xs text-red-500 font-semibold">⚠️ Tu mano está llena: juega o funde alguna carta antes de tirar.</p>
      )}

      <div className="grid gap-3 sm:grid-cols-3">
        {data.tiradas.map((t) => {
          const puede = t.alcanza && !data.mano_llena
          const faltan = t.precio - data.saldo

          return (
            <div key={t.rareza_minima} className="bg-fondo border border-borde/30 rounded-lg p-4 flex flex-col">
              <p className="font-display text-sm text-texto">{ICONO_TIRADA[t.rareza_minima]} {t.nombre}</p>
              <p className="font-marcador text-xl font-bold text-acento mt-1">{t.precio} pts</p>
              <ul className="font-body text-[11px] text-borde mt-2 mb-3 flex-1">
                {Object.entries(t.probabilidades).filter(([, p]) => p > 0).map(([r, p]) => (
                  <li key={r}>{ETIQUETA_RAREZA[r]}: {String(p).replace('.', ',')}%</li>
                ))}
              </ul>

              {confirmando === t.rareza_minima ? (
                <div className="flex gap-2">
                  <button
                    onClick={() => tirar.mutate(t.rareza_minima)}
                    disabled={tirar.isPending}
                    className="flex-1 font-body text-xs font-semibold bg-acento text-fondo rounded-full px-3 py-1.5 hover:brightness-110 disabled:opacity-50"
                  >
                    {tirar.isPending ? '...' : `Sí, gastar ${t.precio}`}
                  </button>
                  <button onClick={() => setConfirmando(null)} className="font-body text-xs text-borde hover:text-texto px-2">Cancelar</button>
                </div>
              ) : (
                <button
                  onClick={() => setConfirmando(t.rareza_minima)}
                  disabled={!puede}
                  className="font-body text-xs font-semibold bg-acento text-fondo rounded-full px-3 py-1.5 hover:brightness-110 disabled:opacity-40"
                >
                  {data.mano_llena ? 'Mano llena' : t.alcanza ? '🔨 Tirar' : `Te faltan ${faltan}`}
                </button>
              )}
            </div>
          )
        })}
      </div>

      <p className="font-body text-[11px] text-borde leading-snug">
        La carta llega como sobre: ábrelo desde «Mano». Fundir y comprar no se puede deshacer.
      </p>
    </div>
  )
}

export default ForjaPanel
