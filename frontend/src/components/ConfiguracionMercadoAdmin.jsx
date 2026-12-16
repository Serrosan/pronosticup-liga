import { useState, useEffect } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import client from '../api/client'
import { useToast } from '../context/ToastContext'

const RAREZAS = ['PocoComun', 'Rara', 'Legendaria']
const ETIQUETA_RAREZA = { Comun: 'Común', PocoComun: 'Poco común', Rara: 'Rara', Legendaria: 'Legendaria' }
const DIAS = [[1, 'L'], [2, 'M'], [3, 'X'], [4, 'J'], [5, 'V'], [6, 'S'], [7, 'D']]

// Parámetros del Mercado de una liga y botón para renovarlo ya.
function ConfiguracionMercadoAdmin({ idLiga }) {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [form, setForm] = useState(null)

  const { data } = useQuery({
    queryKey: ['admin', 'configuracion-mercado', idLiga],
    queryFn: async () => (await client.get(`/api/v1/admin/ligas/${idLiga}/configuracion-mercado`)).data.data,
    enabled: !!idLiga,
  })

  useEffect(() => {
    if (data) {
      setForm({
        activo: data.activo, precios: data.precios, prob_legendaria: data.prob_legendaria,
        max_compras: data.max_compras, dias: data.dias, hora: data.hora, aviso_legendaria: data.aviso_legendaria,
      })
    }
  }, [data])

  const alTerminar = (respuesta) => {
    toast.exito(respuesta.data.message)
    queryClient.invalidateQueries({ queryKey: ['admin', 'configuracion-mercado', idLiga] })
  }
  const alFallar = (err) => toast.error(err.response?.data?.message ?? 'No se pudo hacer.')

  const guardar = useMutation({
    mutationFn: () => client.put(`/api/v1/admin/ligas/${idLiga}/configuracion-mercado`, form),
    onSuccess: alTerminar,
    onError: alFallar,
  })
  const renovar = useMutation({
    mutationFn: () => client.post(`/api/v1/admin/ligas/${idLiga}/mercado/renovar`),
    onSuccess: alTerminar,
    onError: alFallar,
  })

  if (!data || !form) return null

  const claseInput = 'w-full font-body text-sm bg-fondo text-texto rounded border border-borde/40 px-3 py-2'
  const cambiar = (campo, valor) => setForm({ ...form, [campo]: valor })
  const alternarDia = (d) => cambiar('dias', form.dias.includes(d) ? form.dias.filter((x) => x !== d) : [...form.dias, d].sort())
  const actual = data.mercado_actual

  return (
    <div className="mt-6 bg-borde/5 border border-borde/20 rounded-lg p-4">
      <p className="font-body text-sm font-semibold text-texto mb-1">🛒 El Mercado</p>
      <p className="font-body text-xs text-borde mb-4">
        3 cartas (Poco común, Rara y Rara o Legendaria), las mismas para todos, que cada uno compra con puntos de Forja.
        Salen más las cartas que menos han salido en la liga. Cada precio tiene que ser mayor que lo que da fundir esa rareza.
      </p>

      <label className="flex items-center gap-2 font-body text-xs text-texto mb-4">
        <input type="checkbox" checked={form.activo} onChange={(e) => cambiar('activo', e.target.checked)} />
        Mercado activo (si lo apagas, deja de renovarse solo)
      </label>

      <p className="font-body text-xs uppercase tracking-widest text-borde mb-2">Precios</p>
      <div className="grid gap-3 sm:grid-cols-3 mb-4">
        {RAREZAS.map((r) => (
          <label key={r} className="font-body text-xs text-borde">
            {ETIQUETA_RAREZA[r]}
            <input type="number" min="1" max="999" value={form.precios[r]} onChange={(e) => cambiar('precios', { ...form.precios, [r]: Number(e.target.value) })} className={claseInput} />
            <span className={`block mt-1 text-[11px] ${form.precios[r] > data.valores_forja[r] ? 'text-borde' : 'text-red-500 font-semibold'}`}>
              {form.precios[r] > data.valores_forja[r] ? '✓' : '✗'} Fundirla da {data.valores_forja[r]}
            </span>
          </label>
        ))}
      </div>

      <div className="grid gap-3 sm:grid-cols-3 mb-4">
        <label className="font-body text-xs text-borde">
          % de que la 3ª sea Legendaria
          <input type="number" min="0" max="100" value={form.prob_legendaria} onChange={(e) => cambiar('prob_legendaria', Number(e.target.value))} className={claseInput} />
        </label>
        <label className="font-body text-xs text-borde">
          Compras máximas por mercado
          <input type="number" min="1" max="3" value={form.max_compras} onChange={(e) => cambiar('max_compras', Number(e.target.value))} className={claseInput} />
        </label>
        <label className="font-body text-xs text-borde">
          Hora de renovación
          <input type="number" min="0" max="23" value={form.hora} onChange={(e) => cambiar('hora', Number(e.target.value))} className={claseInput} />
        </label>
      </div>

      <p className="font-body text-xs uppercase tracking-widest text-borde mb-2">Días en que se renueva</p>
      <div className="flex gap-1.5 mb-4">
        {DIAS.map(([d, letra]) => (
          <button
            key={d}
            type="button"
            onClick={() => alternarDia(d)}
            aria-pressed={form.dias.includes(d)}
            className={`font-body text-xs font-semibold w-9 h-9 rounded-full border transition ${form.dias.includes(d) ? 'bg-acento text-fondo border-acento' : 'text-borde border-borde/40 hover:text-texto'}`}
          >
            {form.dias.includes(d) ? `✓${letra}` : letra}
          </button>
        ))}
      </div>

      <label className="flex items-center gap-2 font-body text-xs text-texto mb-4">
        <input type="checkbox" checked={form.aviso_legendaria} onChange={(e) => cambiar('aviso_legendaria', e.target.checked)} />
        Avisar en las novedades de la liga cuando alguien compre una Legendaria
      </label>

      <div className="flex flex-wrap gap-2 mb-4">
        <button
          onClick={() => guardar.mutate()}
          disabled={guardar.isPending || form.dias.length === 0}
          className="font-body text-sm font-semibold bg-acento text-fondo rounded px-4 py-2 hover:brightness-110 disabled:opacity-50"
        >
          {guardar.isPending ? 'Guardando...' : 'Guardar el Mercado'}
        </button>
        <button
          onClick={() => renovar.mutate()}
          disabled={renovar.isPending}
          className="font-body text-sm font-semibold bg-premio text-fondo rounded px-4 py-2 hover:brightness-110 disabled:opacity-50"
          title="Abre un mercado nuevo ahora y avisa a los jugadores"
        >
          {renovar.isPending ? 'Renovando...' : '🔄 Renovar ahora'}
        </button>
      </div>

      <p className="font-body text-xs uppercase tracking-widest text-borde mb-2">Mercado actual</p>
      {actual.ofertas.length === 0 ? (
        <p className="font-body text-xs text-borde">Todavía no se ha abierto ninguno.</p>
      ) : (
        <ul className="font-body text-xs text-texto space-y-1">
          {actual.ofertas.map((o) => (
            <li key={o.id}>{o.posicion}. {o.tipo_carta.nombre} · {ETIQUETA_RAREZA[o.tipo_carta.rareza]} · {o.precio} pts</li>
          ))}
        </ul>
      )}
      {actual.proxima_renovacion_texto && (
        <p className="font-body text-[11px] text-borde mt-2">Próxima renovación: {actual.proxima_renovacion_texto}.</p>
      )}
    </div>
  )
}

export default ConfiguracionMercadoAdmin
