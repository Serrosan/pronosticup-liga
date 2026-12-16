import { useState, useEffect } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import client from '../api/client'
import { useToast } from '../context/ToastContext'

const RAREZAS = ['Comun', 'PocoComun', 'Rara', 'Legendaria']
const TIRADAS = ['PocoComun', 'Rara', 'Legendaria']
const ETIQUETA_RAREZA = { Comun: 'Común', PocoComun: 'Poco común', Rara: 'Rara', Legendaria: 'Legendaria' }

// Parámetros de la Forja de una liga. El servidor no deja guardar un precio que rompa la
// regla de oro (cada tirada debe costar más de lo que vale, de media, lo que sale).
function ConfiguracionForjaAdmin({ idLiga }) {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [valores, setValores] = useState(null)
  const [precios, setPrecios] = useState(null)
  const [aviso, setAviso] = useState(true)

  const { data } = useQuery({
    queryKey: ['admin', 'configuracion-forja', idLiga],
    queryFn: async () => (await client.get(`/api/v1/admin/ligas/${idLiga}/configuracion-forja`)).data.data,
    enabled: !!idLiga,
  })

  useEffect(() => {
    if (data) {
      setValores(data.valores)
      setPrecios(data.precios_tirada)
      setAviso(data.aviso_legendaria)
    }
  }, [data])

  const guardar = useMutation({
    mutationFn: () => client.put(`/api/v1/admin/ligas/${idLiga}/configuracion-forja`, {
      valores, precios_tirada: precios, aviso_legendaria: aviso,
    }),
    onSuccess: (respuesta) => {
      toast.exito(respuesta.data.message)
      queryClient.invalidateQueries({ queryKey: ['admin', 'configuracion-forja', idLiga] })
    },
    onError: (err) => toast.error(err.response?.data?.message ?? 'No se pudo guardar.'),
  })

  if (!data || !valores || !precios) return null

  const claseInput = 'w-full font-body text-sm bg-fondo text-texto rounded border border-borde/40 px-3 py-2'

  return (
    <div className="mt-6 bg-borde/5 border border-borde/20 rounded-lg p-4">
      <p className="font-body text-sm font-semibold text-texto mb-1">🔨 La Forja</p>
      <p className="font-body text-xs text-borde mb-4">
        Puntos que da fundir cada rareza y precio de las tiradas con rareza asegurada. Regla de oro: cada tirada tiene
        que costar más de lo que vale de media lo que sale; si no, se podría fundir y comprar en bucle.
      </p>

      <p className="font-body text-xs uppercase tracking-widest text-borde mb-2">Puntos por fundir</p>
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        {RAREZAS.map((r) => (
          <label key={r} className="font-body text-xs text-borde">
            {ETIQUETA_RAREZA[r]}
            <input type="number" min="1" max="999" value={valores[r]} onChange={(e) => setValores({ ...valores, [r]: Number(e.target.value) })} className={claseInput} />
          </label>
        ))}
      </div>

      <p className="font-body text-xs uppercase tracking-widest text-borde mb-2">Precio de las tiradas</p>
      <div className="grid gap-3 sm:grid-cols-3 mb-4">
        {TIRADAS.map((r) => {
          const info = data.tiradas.find((t) => t.rareza_minima === r)
          return (
            <label key={r} className="font-body text-xs text-borde">
              {ETIQUETA_RAREZA[r]}{r === 'Legendaria' ? ' asegurada' : ' o mejor'}
              <input type="number" min="1" max="999" value={precios[r]} onChange={(e) => setPrecios({ ...precios, [r]: Number(e.target.value) })} className={claseInput} />
              <span className={`block mt-1 text-[11px] ${info.cumple ? 'text-borde' : 'text-red-500 font-semibold'}`}>
                {info.cumple ? '✓' : '✗'} Vale de media {String(info.valor_medio).replace('.', ',')} pts (con lo guardado)
              </span>
            </label>
          )
        })}
      </div>

      <label className="flex items-center gap-2 font-body text-xs text-texto mb-4">
        <input type="checkbox" checked={aviso} onChange={(e) => setAviso(e.target.checked)} />
        Avisar en las novedades de la liga cuando alguien saque una Legendaria en la Forja
      </label>

      <button
        onClick={() => guardar.mutate()}
        disabled={guardar.isPending}
        className="font-body text-sm font-semibold bg-acento text-fondo rounded px-4 py-2 hover:brightness-110 disabled:opacity-50"
      >
        {guardar.isPending ? 'Guardando...' : 'Guardar la Forja'}
      </button>
    </div>
  )
}

export default ConfiguracionForjaAdmin
