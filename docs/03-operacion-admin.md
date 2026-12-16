# Operación del admin

El día a día de la app: qué hacer cada jornada y para qué sirve cada herramienta del panel
de administración (`/admin`, solo superadmin).

- [Cierre de jornada (cada semana)](#cierre-de-jornada)
- [Partidos aplazados](#partidos-aplazados)
- [Cuando algo no cuadra](#cuando-algo-no-cuadra)
- [Herramientas del panel](#herramientas-del-panel)

---

## Cierre de jornada

**Admin → Competición → Cierre de jornada** (`/admin/cierre-jornada`). La pantalla
enseña, para cada liga, los pasos con su estado (hecho / listo / aviso / bloqueado) y el
botón de cada uno. Se va **de arriba abajo**: el orden importa.

### Antes de empezar

- Si te ha llegado a la campana **«⏱️ Un partido no se ha actualizado»** (un partido que lleva
  más de **6 h** desde su hora sin terminar), no cierres hasta que llegue, o márcalo a mano
  en Admin → Calendario. El aviso dice si football-data lo ha revisado hace poco y aún no lo
  da por terminado (esperar) o si la sincronización lleva rato parada (mirar Sistema →
  Errores con «mostrar avisos», donde quedan las respuestas con error de football-data).
- **Espera unos minutos** desde el pitido final del último partido. El scraper descarga
  solo alineaciones, goles y tarjetas de cada partido **10 minutos después** de que pase
  a "Jugado".
- La propia pantalla avisa si a algún partido le faltan datos de LaLiga (eventos o
  alineación). Si pasa, lánzalo a mano en **Sistema → Tareas** (reimportar ese partido o
  la jornada).
- También avisa si **los goles de los eventos no cuadran con el marcador** (normales y en
  propia puerta). Suele ser un goleador sin emparejar, cuyo gol no se guardó, o datos de
  otro partido. Arréglalo y reimporta **antes** de calcular goleadores.

### Los pasos

| # | Paso | Qué hace | Notas |
|---|---|---|---|
| 1 | **Cerrar la jornada** | Puntos de pronósticos (signo / diferencia / exacto), bonus de pleno, cartas de resultado y faltas de esa jornada | Bloqueado mientras quede **algún** partido sin jugar. Es de un solo uso |
| 2 | **Calcular goleadores** | Puntos de goleadores y cartas que dependen de goles y tarjetas. **La primera vez manda a cada jugador su resumen de puntos** (correo + campana + móvil) | Se puede repetir si cambian los eventos de un partido; el resumen **no** se vuelve a mandar |
| 3 | **Repartir las cartas de la semana** | Solo en ligas con cartas: una tanda por jugador + bonus para el Top 3 de la jornada | **Después** de goleadores: el Top 3 se calcula con los puntos que haya en ese momento |
| — | **Auditar** | Recalcula los puntos en seco y los compara con lo guardado, sin cambiar nada | Úsalo si algo te huele raro |

Al terminar, la liga sale como **completa**.

### Cerrar todo de una vez

Encima de los pasos de cada liga está **⚡ Cerrar todo**: hace seguidos los pasos que
faltan (cerrar → goleadores → repartir), con las **mismas** acciones que los botones
sueltos. Solo se activa con todo en verde: todos los partidos jugados y con sus datos,
goles que cuadran, nadie sin emparejar y sin aviso en el cierre. Si no, dice por qué y se
va paso a paso.

Si un paso falla, se para ahí y el mensaje dice qué se hizo antes. Lo que falte se
termina con su botón suelto.

### Comprobación final, como jugador

1. **Jornada → La liga → Resumen** de la jornada cerrada: tiene que aparecer.
2. **Clasificación**: que cuadre.
3. En ligas con cartas, la **jornada siguiente debe estar abierta**: sus partidos ya no
   muestran "🔒 Se podrá pronosticar cuando termine la jornada N". Ha tenido que llegar
   el aviso "🔓 Ya puedes pronosticar la jornada N".
4. Te tiene que llegar el **correo de puntos** con el desglose.

### Qué se manda a los jugadores en el cierre

| Momento | Aviso |
|---|---|
| Cerrar | Novedad de "jornada cerrada" con lo más comentado; "tus cartas" (las ya resueltas) |
| Calcular goleadores (1ª vez) | **Resumen de puntos**: total, pronósticos, bonus, goleadores, cartas, posición y si sube o baja |
| Repartir cartas | "Te han llegado cartas" |

Todo lo que va a la campana llega también al móvil a quien tenga los avisos activados,
según sus preferencias.

---

## Partidos aplazados

- **No se cierra una jornada sin todos sus partidos jugados**, ni puntos ni cartas. No se
  cierra "con 9 y recalcular después".
- Mientras tanto, la pantalla de cierre lista la jornada en "jornadas sin cerrar" para que
  no se olvide.
- Si hace falta compensar a la gente mientras espera, se reparten **códigos de canje**
  (ver abajo).
- En ligas con cartas, un aplazado **no bloquea** la apertura de la jornada siguiente: la
  cuenta de "qué jornada está en juego" ignora los partidos descolgados.
- Las cartas **no son retroactivas**: una jornada anterior al inicio de las cartas (en
  BasiLiga, anterior a la 8) no tiene ni cartas que resolver ni reparto, aunque su aplazado
  se juegue más tarde.

---

## Cuando algo no cuadra

| Situación | Herramienta |
|---|---|
| Los puntos de alguien no cuadran | **Auditar** en Cierre de jornada |
| Una carta "no hizo nada" | **Rastro de cartas**: repartida, jugada, resuelta y por qué puntuó o no |
| Una carta parece muerta o desequilibrada | **📊 Estadísticas de cartas** |
| Hay que compensar a alguien | **Dar tirada** en Cartas de usuarios |
| Se cambió la configuración de puntos | Recalcular puntos de la jornada, **liga por liga** |
| Cambiaron los eventos de un partido (gol corregido…) | Repetir **Calcular goleadores** |
| «Los goles no cuadran con el marcador» | Abrir el partido, mirar Avisos del scraper y Cambios de plantilla, **reimportar** la jornada y, si ya estaba calculado, repetir **Calcular goleadores** |
| Hay que ver exactamente lo que ve un jugador | **Ver como** (solo lectura) |
| Hay que mirar datos a mano | [Chuletas → Base de datos](chuletas.md#base-de-datos-heidisql) |

Si toca corregir algo directamente con SQL (como el pronóstico de Jokin en la jornada 9),
primero el `SELECT` con el mismo `WHERE`, luego el `UPDATE`, y después **Auditar**.

---

## Herramientas del panel

Agrupadas como en el menú del admin (acordeón por grupos).

### Competición
- **Cierre de jornada**: ver arriba.
- **Calendario / Eventos de partido**: corregir partidos y eventos a mano. Pegar los
  eventos de un partido **sustituye** los anteriores, no los suma.
- **Configuración de puntos**: por liga; la fila sin liga es la global.
- **Quinielas**: las 3 quinielas de posiciones, con control manual.
- **Importar histórico**: pegar pronósticos desde Excel, **antes** de cerrar esa jornada,
  porque lo importado después de cerrar nunca recibe puntos.

### Cartas
- **Categorías / Tipos de carta**: el catálogo. `codigo_efecto` enlaza cada carta con su
  efecto en el motor.
- **Configuración de cartas**: reparto por liga y categoría, probabilidades de rareza y
  bonus del Top 3.
- **Cartas de usuarios**: dar o retirar cartas a mano, y **dar una tirada**: un sobre al
  azar con las probabilidades de la liga, o de la rareza o categoría que elijas. Le llega
  el aviso.
- **Retirar una carta** (desde Tipos de carta): enseña antes a quién afecta, la desactiva,
  retira las que haya en mano y, si se marca, compensa a cada dueño con un sobre y le avisa.
- **Reparto inicial**: una sola vez por liga.
- **Rastro de cartas**: la vida completa de una carta.
- **📊 Estadísticas de cartas**: por liga, rarezas configuradas frente a las que han salido
  (por origen), y carta a carta: cuántas salen, % que se juegan, % que se cumplen y puntos
  por carta, con señales de las que casi no se juegan o rara vez se cumplen. También las
  activas que nunca han salido y las jugadas por jornada. Para decidir balances y cartas
  nuevas.
- **Crear códigos / Historial de canjes**: códigos que dan una tirada aleatoria o una carta
  concreta. Un uso por persona, garantizado en la base de datos.

### La Forja y el Mercado

- **Configuración de cartas → 🔨 La Forja**: puntos por rareza al fundir, precio de las 3 tiradas
  y si se avisa en novedades de una Legendaria. Al lado de cada precio sale lo que vale de media lo
  que da: si un precio rompe la regla de oro, no deja guardar y dice el mínimo.
- **Configuración de cartas → 🛒 El Mercado**: activo o no, precios, % de Legendaria en el 3.er hueco,
  compras máximas, días y hora de renovación, aviso de Legendaria y **🔄 Renovar ahora** (avisa a
  todos los jugadores de la liga: úsalo cuando toque anunciarlo). Debajo, el mercado actual.
- **Tipos de carta → 🔥 Valor especial al fundir**: para que una carta concreta valga más o menos
  que su rareza. Vacío = el de su rareza.
- Si un lunes o jueves no sale el mercado: `php artisan schedule:list | grep mercado` en el
  contenedor, y a mano `php artisan cartas:renovar-mercado --liga=5 --forzar`.

### Datos maestros
- **Equipos, Jugadores, Entrenadores, Árbitros, Estadios, Trofeos**: fichas.
- **Calidad de datos**: jugadores sin dorsal, sin foto, sin nombre de camiseta, fechas que
  se pisan.
- **Cambios de plantilla**: cola de altas, fichajes, dorsales y bajas detectados por el
  scraper. Revisar antes de aplicar; dorsal 26 o más = canterano.

### Scraper
- **Avisos del scraper**: jugadores sin emparejar, colisiones, eventos desconocidos.

### Sistema
- **Tareas y reimportación**: las tareas programadas (última ejecución y botón para
  lanzarlas) y la reimportación de LaLiga por jornada o partido. También "Completar
  identificadores" y "Comparar plantillas".
- **Comparar plantillas**: diferencias entre tus plantillas y las de football-data.org,
  pensado para los fichajes de invierno.
- **Errores y versión**: últimos errores del registro y la versión desplegada.
- **Registro de actividad**: cambios en cartas y otros modelos, con el antes y el después.
- **📣 Enviar aviso**: mensaje a los jugadores (campana + móvil), **ahora** o
  **programado** para más tarde. Los programados se pueden cancelar.
- **Ver como**: la app tal como la ve otro jugador, en solo lectura.
- **Actualizaciones**: el historial de cambios que ven los jugadores. Borradores, vista
  previa y marca de NUEVO al publicar.
- **Copia para local**: descarga de la base de datos (con correos falsos y contraseña
  `password` por defecto) y de las imágenes, para cargar en local con HeidiSQL.
