import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import client from '../api/client'
import { useToast } from '../context/ToastContext'

// Valor especial al fundir una carta concreta. Vacío = el de su rareza (Admin → Configuración de cartas → La Forja).
function ValoresForjaAdmin({ tipos }) {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [abierto, setAbierto] = useState(false)
  const [valores, setValores] = useState({})

  const guardar = useMutation({
    mutationFn: ({ id, valor }) => client.put(`/api/v1/admin/tipos-carta/${id}/valor-forja`, { valor_forja: valor === '' ? null : Number(valor) }),
    onSuccess: (respuesta) => {
      toast.exito(respuesta.data.message)
      queryClient.invalidateQueries({ queryKey: ['admin', 'tipos-carta'] })
    },
    onError: (err) => toast.error(err.response?.data?.message ?? 'No se pudo guardar.'),
  })

  if (!tipos || tipos.length === 0) return null

  return (
    <div className="mb-5 bg-borde/5 border border-borde/20 rounded-lg p-4">
      <button onClick={() => setAbierto(!abierto)} className="font-body text-sm font-semibold text-texto">
        🔥 Valor especial al fundir {abierto ? '▲' : '▼'}
      </button>
      {abierto && (
        <>
          <p className="font-body text-xs text-borde mt-2 mb-3">
            Déjalo vacío para que valga lo de su rareza. Úsalo para cartas que estén por encima o por debajo de su rareza.
          </p>
          <div className="grid gap-2 sm:grid-cols-2">
            {tipos.map((t) => {
              const valor = valores[t.id] ?? (t.valor_forja ?? '')
              return (
                <div key={t.id} className="flex items-center gap-2">
                  <span className="font-body text-xs text-texto flex-1 truncate">{t.nombre} <span className="text-borde">({t.rareza})</span></span>
                  <input
                    type="number" min="1" max="999" placeholder="—" value={valor}
                    onChange={(e) => setValores({ ...valores, [t.id]: e.target.value })}
                    className="w-20 font-body text-sm bg-fondo text-texto rounded border border-borde/40 px-2 py-1 text-center"
                  />
                  <button
                    onClick={() => guardar.mutate({ id: t.id, valor })}
                    disabled={guardar.isPending}
                    className="font-body text-xs text-acento hover:underline disabled:opacity-50"
                  >
                    Guardar
                  </button>
                </div>
              )
            })}
          </div>
        </>
      )}
    </div>
  )
}

export default ValoresForjaAdmin
