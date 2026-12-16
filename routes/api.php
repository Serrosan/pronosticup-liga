<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\LigaController;
use App\Http\Controllers\Api\V1\PartidoController;
use App\Http\Controllers\Api\V1\PronosticoController;
use App\Http\Controllers\Api\V1\JornadaController;
use App\Http\Controllers\Api\V1\ClasificacionController;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:5,1', \App\Http\Middleware\RenovarRecordarSesion::class]);

    Route::middleware(['auth:sanctum', \App\Http\Middleware\VerComoUsuario::class, \App\Http\Middleware\AvisarPeticionLenta::class, \App\Http\Middleware\RenovarRecordarSesion::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/ligas', [App\Http\Controllers\Api\V1\LigaController::class, 'index']);
    Route::post('/ligas', [App\Http\Controllers\Api\V1\LigaController::class, 'store']);
    Route::post('/ligas/unirse', [App\Http\Controllers\Api\V1\LigaController::class, 'join']);
    Route::get('/ligas/{liga}', [App\Http\Controllers\Api\V1\LigaController::class, 'show']);
    Route::get('/jornadas/{jornada}/partidos', [PartidoController::class, 'porJornada']);
    Route::post('/pronosticos', [PronosticoController::class, 'store']);
    Route::get('/pronosticos', [PronosticoController::class, 'todos']);
    Route::get('/pronosticos/pendientes-cuenta', [\App\Http\Controllers\Api\V1\PronosticoController::class, 'pendientesCuenta']);
    Route::get('/jornadas/{jornada}/pronosticos', [PronosticoController::class, 'misPronosticos']);
    Route::get('/clasificacion', [\App\Http\Controllers\Api\V1\ClasificacionController::class, 'index']);
    Route::get('/dashboard', [\App\Http\Controllers\Api\V1\DashboardController::class, 'index']);
    Route::post('/jornadas/{jornada}/cerrar', [\App\Http\Controllers\Api\V1\JornadaController::class, 'cerrar']);
    Route::get('/jugadores-buscables', [\App\Http\Controllers\Api\V1\JugadorBuscableController::class, 'index']);
    Route::patch('/liga-activa', [\App\Http\Controllers\Api\V1\LigaActivaController::class, 'set']);
    Route::patch('/profile', [\App\Http\Controllers\Api\V1\ProfileController::class, 'update']);
    Route::post('/chat/subir-imagen', [\App\Http\Controllers\Api\V1\ChatAdjuntoController::class, 'subirImagen']);
    Route::post('/chat/subir-audio', [\App\Http\Controllers\Api\V1\ChatAdjuntoController::class, 'subirAudio']);
    Route::post('/profile/password', [\App\Http\Controllers\Api\V1\ProfileController::class, 'updatePassword']);
    Route::post('/profile/cerrar-otras-sesiones', [\App\Http\Controllers\Api\V1\ProfileController::class, 'cerrarOtrasSesiones'])->middleware('throttle:5,1');
    Route::post('/profile/avatar', [\App\Http\Controllers\Api\V1\ProfileController::class, 'uploadAvatar']);
    Route::get('/clasificacion-liga', [\App\Http\Controllers\Api\V1\LaLigaStandingsController::class, 'index']);
    Route::get('/chat', [\App\Http\Controllers\Api\V1\ChatController::class, 'index']);
    Route::post('/chat', [\App\Http\Controllers\Api\V1\ChatController::class, 'store']);
    Route::get('/quinielas/{tipo}', [\App\Http\Controllers\Api\V1\QuinielaController::class, 'show']);
    Route::post('/quinielas/{tipo}', [\App\Http\Controllers\Api\V1\QuinielaController::class, 'guardar']);
    Route::post('/chat/{mensajeChat}/reaccionar', [\App\Http\Controllers\Api\V1\ChatController::class, 'reaccionar']);
    Route::get('/estadios', [\App\Http\Controllers\Api\V1\EstadioController::class, 'index']);
    Route::get('/calendario', [\App\Http\Controllers\Api\V1\CalendarioController::class, 'mes']);
    Route::get('/jornadas/{jornada}/goleadores', [\App\Http\Controllers\Api\V1\GoleadoresController::class, 'show']);
    Route::get('/jornadas/{jornada}/goleadores-bloqueados', [\App\Http\Controllers\Api\V1\GoleadoresController::class, 'bloqueados']);
    Route::get('/jornadas/{jornada}/goleadores-ayuda', [\App\Http\Controllers\Api\V1\AyudaGoleadoresController::class, 'show'])->whereNumber('jornada');
    Route::post('/jornadas/{jornada}/goleadores', [\App\Http\Controllers\Api\V1\GoleadoresController::class, 'store']);
    Route::get('/equipos/{equipo}/partidos', [\App\Http\Controllers\Api\V1\EquipoPartidosController::class, 'index']);
    Route::post('/cuenta/desactivar', [\App\Http\Controllers\Api\V1\CuentaController::class, 'desactivar']);
    Route::get('/jugadores/{jugador}', [\App\Http\Controllers\Api\V1\JugadorController::class, 'show']);
    Route::get('/partidos/{partido}', [PartidoController::class, 'show']);
    Route::get('/partidos/{partido}/arbitro', [\App\Http\Controllers\Api\V1\ArbitroPartidoController::class, 'show']);
    Route::get('/notificaciones', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'index']);
    Route::get('/notificaciones/no-leidas', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'noLeidas']);
    Route::post('/notificaciones/{id}/leer', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'marcarLeida']);
    Route::post('/notificaciones/leer-todas', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'marcarTodasLeidas']);
    Route::delete('/notificaciones/leidas', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'borrarLeidas']);
    Route::delete('/notificaciones/{id}', [\App\Http\Controllers\Api\V1\NotificacionController::class, 'destroy']);
    Route::get('/clasificacion/usuarios/{usuario}/detalle', [\App\Http\Controllers\Api\V1\ClasificacionController::class, 'detalle']);
    Route::get('/jornadas/{jornada}/otros-pronosticos', [\App\Http\Controllers\Api\V1\PronosticoController::class, 'deOtros']);
    Route::get('/jornadas/{jornada}/la-jornada', [\App\Http\Controllers\Api\V1\LaJornadaController::class, 'show']);
    Route::get('/estadisticas-jugadores/goleadores', [\App\Http\Controllers\Api\V1\EstadisticasJugadoresController::class, 'goleadores']);
    Route::get('/jugadores-forma', [\App\Http\Controllers\Api\V1\FormaJugadoresController::class, 'index']);
    Route::get('/estadisticas-jugadores/asistencias', [\App\Http\Controllers\Api\V1\EstadisticasJugadoresController::class, 'asistencias']);
    Route::get('/estadisticas-jugadores/tarjetas', [\App\Http\Controllers\Api\V1\EstadisticasJugadoresController::class, 'tarjetas']);
    Route::get('/jornadas/{jornada}/momento-decisivo', [\App\Http\Controllers\Api\V1\MomentoDecisivoController::class, 'show']);
    Route::get('/configuracion-puntos', [\App\Http\Controllers\Api\V1\ConfiguracionPuntosPublicaController::class, 'show']);
    Route::get('/equipos-lista', [\App\Http\Controllers\Api\V1\EquipoListaController::class, 'index']);
    Route::get('/jornada-actual', [\App\Http\Controllers\Api\V1\JornadaController::class, 'actual']);
    Route::post('/jornadas/{jornada}/copiar-pronosticos', [\App\Http\Controllers\Api\V1\CopiarPronosticosController::class, 'copiar']);
    Route::get('/jornadas/{jornada}/progreso-liga', [\App\Http\Controllers\Api\V1\PronosticoController::class, 'progresoLiga']);
    Route::get('/jornadas-cerradas', [\App\Http\Controllers\Api\V1\ClasificacionController::class, 'jornadasCerradas']);
    Route::patch('/profile/preferencias-email', [\App\Http\Controllers\Api\V1\ProfileController::class, 'updatePreferenciasEmail']);
    // Avisos al móvil (push)
    Route::get('/push/config', [\App\Http\Controllers\Api\V1\PushController::class, 'config']);
    Route::post('/push/suscripciones', [\App\Http\Controllers\Api\V1\PushController::class, 'suscribir']);
    Route::delete('/push/suscripciones', [\App\Http\Controllers\Api\V1\PushController::class, 'desuscribir']);
    Route::post('/push/prueba', [\App\Http\Controllers\Api\V1\PushController::class, 'prueba'])->middleware('throttle:5,1');
    Route::patch('/push/preferencias', [\App\Http\Controllers\Api\V1\PushController::class, 'preferencias']);
    Route::get('/resumen-rendimiento', [\App\Http\Controllers\Api\V1\PronosticoController::class, 'resumenRendimiento']);
    Route::get('/estadisticas-liga', [\App\Http\Controllers\Api\V1\EstadisticasLigaController::class, 'index']);
    Route::get('/estadisticas-cartas', [\App\Http\Controllers\Api\V1\EstadisticasCartasController::class, 'index']);
    Route::post('/chat/{mensajeChat}/fijar', [\App\Http\Controllers\Api\V1\ChatController::class, 'fijar']);
    Route::get('/logros', [\App\Http\Controllers\Api\V1\LogrosController::class, 'index']);
    Route::get('/logros-secretos', [\App\Http\Controllers\Api\V1\LogrosSecretosController::class, 'index']);
    Route::post('/liga-activa/personalizar', [\App\Http\Controllers\Api\V1\LigaPersonalizacionController::class, 'actualizar']);
    Route::post('/jornadas/{jornada}/repartir-cartas', [\App\Http\Controllers\Api\V1\CartaRepartoController::class, 'repartirJornada']);
    Route::get('/actualizaciones', [\App\Http\Controllers\Api\V1\ActualizacionesController::class, 'index']);
    Route::get('/mis-cartas', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'index']);
    Route::post('/codigos/canjear', [\App\Http\Controllers\Api\V1\CanjeCodigoController::class, 'canjear']);
    Route::get('/mis-cartas/proxima-jornada-jugable', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'proximaJornadaJugable']);
    Route::get('/mis-cartas/rivales-bloqueados', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'rivalesBloqueados']);
    Route::get('/mis-cartas/historial', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'historial']);
    Route::post('/mis-cartas/abrir-siguiente', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'abrirSiguiente']);
    Route::get('/catalogo-cartas', [\App\Http\Controllers\Api\V1\CatalogoCartasController::class, 'index']);
    Route::post('/mis-cartas/{cartaUsuario}/descartar', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'descartar']);
    Route::post('/mis-cartas/{cartaUsuario}/fundir', [\App\Http\Controllers\Api\V1\ForjaController::class, 'fundir']);
    Route::get('/forja', [\App\Http\Controllers\Api\V1\ForjaController::class, 'estado']);
    Route::post('/forja/tirada', [\App\Http\Controllers\Api\V1\ForjaController::class, 'tirada']);
    Route::get('/mercado', [\App\Http\Controllers\Api\V1\MercadoController::class, 'estado']);
    Route::post('/mercado/ofertas/{oferta}/comprar', [\App\Http\Controllers\Api\V1\MercadoController::class, 'comprar'])->whereNumber('oferta');
    Route::post('/mis-cartas/{cartaUsuario}/jugar', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'jugar']);
    Route::post('/mis-cartas/{cartaUsuario}/jugar-falta', [\App\Http\Controllers\Api\V1\MisCartasController::class, 'jugarFalta']);
    Route::get('/liga-activa/miembros', [\App\Http\Controllers\Api\V1\LigaPersonalizacionController::class, 'miembros']);

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/avisos', [\App\Http\Controllers\Api\V1\Admin\AvisosAdminController::class, 'index']);
        Route::get('/estadisticas-cartas', [\App\Http\Controllers\Api\V1\Admin\EstadisticasCartasAdminController::class, 'index']);
        Route::post('/cartas-usuario/tirada', [\App\Http\Controllers\Api\V1\Admin\TiradaCartasAdminController::class, 'tirada']);
        Route::get('/tipos-carta/{tipoCarta}/retirada', [\App\Http\Controllers\Api\V1\Admin\TiradaCartasAdminController::class, 'previaRetirada'])->whereNumber('tipoCarta');
        Route::post('/tipos-carta/{tipoCarta}/retirar', [\App\Http\Controllers\Api\V1\Admin\TiradaCartasAdminController::class, 'retirar'])->whereNumber('tipoCarta');
        Route::put('/tipos-carta/{tipoCarta}/valor-forja', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionMercadoAdminController::class, 'valorForja'])->whereNumber('tipoCarta');
        Route::get('/actualizaciones', [\App\Http\Controllers\Api\V1\Admin\ActualizacionesAdminController::class, 'index']);
        Route::post('/actualizaciones', [\App\Http\Controllers\Api\V1\Admin\ActualizacionesAdminController::class, 'store']);
        Route::put('/actualizaciones/{actualizacion}', [\App\Http\Controllers\Api\V1\Admin\ActualizacionesAdminController::class, 'update']);
        Route::delete('/actualizaciones/{actualizacion}', [\App\Http\Controllers\Api\V1\Admin\ActualizacionesAdminController::class, 'destroy']);
        Route::post('/avisos', [\App\Http\Controllers\Api\V1\Admin\AvisosAdminController::class, 'enviar'])->middleware('throttle:10,1');
        Route::delete('/avisos/{aviso}', [\App\Http\Controllers\Api\V1\Admin\AvisosAdminController::class, 'cancelar']);
    Route::get('/avisos-scraper', [\App\Http\Controllers\Api\V1\Admin\AvisosScraperAdminController::class, 'index']);
        Route::get('/tareas', [\App\Http\Controllers\Api\V1\Admin\TareasAdminController::class, 'index']);
        Route::get('/tareas/jornadas/{jornada}/partidos', [\App\Http\Controllers\Api\V1\Admin\TareasAdminController::class, 'partidos'])->whereNumber('jornada');
        Route::post('/tareas/{clave}/lanzar', [\App\Http\Controllers\Api\V1\Admin\TareasAdminController::class, 'lanzar']);
        Route::get('/cambios-plantilla', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'index']);
        Route::get('/cambios-plantilla/resumen', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'resumen']);
        Route::post('/cambios-plantilla/dorsales', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'dorsales']);
        Route::get('/cambios-plantilla/{cambio}/candidatos', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'candidatos'])->whereNumber('cambio');
        Route::post('/cambios-plantilla/{cambio}/alta', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'alta'])->whereNumber('cambio');
        Route::post('/cambios-plantilla/{cambio}/asignar', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'asignar'])->whereNumber('cambio');
        Route::post('/cambios-plantilla/{cambio}/dorsal', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'dorsal'])->whereNumber('cambio');
        Route::post('/cambios-plantilla/{cambio}/ignorar', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'ignorar'])->whereNumber('cambio');
        Route::post('/cambios-plantilla/{cambio}/arreglado', [\App\Http\Controllers\Api\V1\Admin\CambiosPlantillaAdminController::class, 'arreglado'])->whereNumber('cambio');
        Route::get('/comparador-plantillas', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'index']);
        Route::post('/comparador-plantillas/equipos/{equipo}/consultar', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'consultar'])->whereNumber('equipo');
        Route::post('/comparador-plantillas/alta', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'alta']);
        Route::post('/comparador-plantillas/jugadores/{jugador}/vincular', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'vincular'])->whereNumber('jugador');
        Route::post('/comparador-plantillas/jugadores/{jugador}/quitar-identificador', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'quitarIdentificador'])->whereNumber('jugador');
        Route::post('/comparador-plantillas/jugadores/{jugador}/confirmar-identificador', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'confirmarIdentificador'])->whereNumber('jugador');
        Route::post('/comparador-plantillas/jugadores/{jugador}/sigue', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'sigue'])->whereNumber('jugador');
        Route::post('/comparador-plantillas/jugadores/{jugador}/traspaso', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'traspaso'])->whereNumber('jugador');
        Route::post('/comparador-plantillas/jugadores/{jugador}/salida', [\App\Http\Controllers\Api\V1\Admin\ComparadorPlantillasAdminController::class, 'salida'])->whereNumber('jugador');
        Route::get('/cierre-jornada', [\App\Http\Controllers\Api\V1\Admin\CierreJornadaAdminController::class, 'index']);
        Route::post('/cierre-jornada/{liga}/{jornada}/cerrar', [\App\Http\Controllers\Api\V1\Admin\CierreJornadaAdminController::class, 'cerrar'])->whereNumber(['liga', 'jornada']);
        Route::post('/cierre-jornada/{liga}/{jornada}/goleadores', [\App\Http\Controllers\Api\V1\Admin\CierreJornadaAdminController::class, 'goleadores'])->whereNumber(['liga', 'jornada']);
        Route::post('/cierre-jornada/{liga}/{jornada}/repartir', [\App\Http\Controllers\Api\V1\Admin\CierreJornadaAdminController::class, 'repartir'])->whereNumber(['liga', 'jornada']);
        Route::post('/cierre-jornada/{liga}/{jornada}/todo', [\App\Http\Controllers\Api\V1\Admin\CierreJornadaAdminController::class, 'todo'])->whereNumber(['liga', 'jornada']);
        Route::post('/cierre-jornada/{liga}/{jornada}/auditar', [\App\Http\Controllers\Api\V1\Admin\AuditoriaPuntosAdminController::class, 'auditar'])->whereNumber(['liga', 'jornada']);
        Route::get('/rastro-cartas', [\App\Http\Controllers\Api\V1\Admin\RastroCartasAdminController::class, 'index']);
        Route::get('/sistema', [\App\Http\Controllers\Api\V1\Admin\SistemaAdminController::class, 'index']);
        Route::get('/calidad-datos', [\App\Http\Controllers\Api\V1\Admin\CalidadDatosAdminController::class, 'index']);
        Route::get('/ver-como/usuarios', [\App\Http\Controllers\Api\V1\Admin\VerComoAdminController::class, 'usuarios']);
        Route::post('/copia-local', [\App\Http\Controllers\Api\V1\Admin\CopiaLocalAdminController::class, 'descargar']);
        Route::get('/copia-local/imagenes', [\App\Http\Controllers\Api\V1\Admin\CopiaImagenesAdminController::class, 'carpetas']);
        Route::post('/copia-local/imagenes', [\App\Http\Controllers\Api\V1\Admin\CopiaImagenesAdminController::class, 'descargar']);
        Route::get('/equipos/{equipo}', [\App\Http\Controllers\Api\V1\Admin\EquipoAdminController::class, 'show']);
        Route::apiResource('equipos', \App\Http\Controllers\Api\V1\Admin\EquipoAdminController::class)->except('show');
        Route::get('/jugadores/{jugador}', [\App\Http\Controllers\Api\V1\Admin\JugadorAdminController::class, 'show']);
        Route::apiResource('jugadores', \App\Http\Controllers\Api\V1\Admin\JugadorAdminController::class)
    ->except('show')
    ->parameters(['jugadores' => 'jugador']);
        Route::get('/entrenadores/{entrenador}', [\App\Http\Controllers\Api\V1\Admin\EntrenadorAdminController::class, 'show']);
        Route::apiResource('entrenadores', \App\Http\Controllers\Api\V1\Admin\EntrenadorAdminController::class)
            ->except('show')
            ->parameters(['entrenadores' => 'entrenador']);
        Route::get('/arbitros/{arbitro}', [\App\Http\Controllers\Api\V1\Admin\ArbitroAdminController::class, 'show']);
        Route::get('/novedades', [\App\Http\Controllers\Api\V1\Admin\NovedadAdminController::class, 'index']);
        Route::post('/novedades', [\App\Http\Controllers\Api\V1\Admin\NovedadAdminController::class, 'store']);
        Route::get('/novedades/{novedad}', [\App\Http\Controllers\Api\V1\Admin\NovedadAdminController::class, 'show']);
        Route::put('/novedades/{novedad}', [\App\Http\Controllers\Api\V1\Admin\NovedadAdminController::class, 'update']);
        Route::delete('/novedades/{novedad}', [\App\Http\Controllers\Api\V1\Admin\NovedadAdminController::class, 'destroy']);
        Route::get('/trofeos/{trofeo}', [\App\Http\Controllers\Api\V1\Admin\TrofeoAdminController::class, 'show']);
        Route::get('/registro-actividad', [\App\Http\Controllers\Api\V1\Admin\RegistroActividadController::class, 'index']);
        Route::get('/estadios/{estadio}', [\App\Http\Controllers\Api\V1\Admin\EstadioAdminController::class, 'show']);
        Route::post('/jugadores/{jugador}/fichar', [\App\Http\Controllers\Api\V1\Admin\FichajeAdminController::class, 'fichar']);
        Route::get('/jugadores/{jugador}/historial', [\App\Http\Controllers\Api\V1\Admin\FichajeAdminController::class, 'historial']);
        Route::post('/jugadores/{jugador}/dar-de-baja', [\App\Http\Controllers\Api\V1\Admin\FichajeAdminController::class, 'darDeBaja']);
        Route::post('/jugadores/{jugador}/reactivar', [\App\Http\Controllers\Api\V1\Admin\FichajeAdminController::class, 'reactivar']);
        Route::post('/jugadores/{jugador}/cambiar-dorsal', [\App\Http\Controllers\Api\V1\Admin\FichajeAdminController::class, 'cambiarDorsal']);
        Route::apiResource('estadios', \App\Http\Controllers\Api\V1\Admin\EstadioAdminController::class)->except('show');
        Route::apiResource('arbitros', \App\Http\Controllers\Api\V1\Admin\ArbitroAdminController::class)->except('show');
    Route::apiResource('codigos-canje', \App\Http\Controllers\Api\V1\Admin\CodigoCanjeAdminController::class)->parameters(['codigos-canje' => 'codigoCanje']);
    Route::get('/canjes-codigo', [\App\Http\Controllers\Api\V1\Admin\CanjeCodigoAdminController::class, 'index']);
        Route::post('/subir-imagen', [\App\Http\Controllers\Api\V1\Admin\ImagenAdminController::class, 'subir']);
        Route::apiResource('trofeos', \App\Http\Controllers\Api\V1\Admin\TrofeoAdminController::class)->except('show');
        Route::get('/usuarios', [\App\Http\Controllers\Api\V1\Admin\UsuarioAdminController::class, 'index']);
        Route::get('/quinielas', [\App\Http\Controllers\Api\V1\Admin\QuinielaAdminController::class, 'index']);
        Route::post('/quinielas/{quiniela}/abrir', [\App\Http\Controllers\Api\V1\Admin\QuinielaAdminController::class, 'abrir']);
        Route::post('/quinielas/{quiniela}/cerrar', [\App\Http\Controllers\Api\V1\Admin\QuinielaAdminController::class, 'cerrarSinResolver']);
        Route::post('/quinielas/{quiniela}/resolver', [\App\Http\Controllers\Api\V1\Admin\QuinielaAdminController::class, 'resolver']);
        Route::get('/configuracion-puntos/global', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionPuntosAdminController::class, 'global']);
        Route::put('/configuracion-puntos/global', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionPuntosAdminController::class, 'actualizarGlobal']);
        Route::get('/configuracion-puntos/liga/{liga}', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionPuntosAdminController::class, 'paraLiga']);
        Route::put('/configuracion-puntos/liga/{liga}', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionPuntosAdminController::class, 'actualizarParaLiga']);
        Route::delete('/configuracion-puntos/liga/{liga}', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionPuntosAdminController::class, 'restaurarGlobal']);
        Route::patch('/usuarios/{user}/rol', [\App\Http\Controllers\Api\V1\Admin\UsuarioAdminController::class, 'actualizarRol']);
        Route::get('/ligas', [\App\Http\Controllers\Api\V1\Admin\LigaAdminController::class, 'index']);
        Route::get('/ligas/{liga}', [\App\Http\Controllers\Api\V1\Admin\LigaAdminController::class, 'show']);
        Route::put('/ligas/{liga}', [\App\Http\Controllers\Api\V1\Admin\LigaAdminController::class, 'update']);
        Route::delete('/ligas/{liga}', [\App\Http\Controllers\Api\V1\Admin\LigaAdminController::class, 'destroy']);
        Route::post('/ligas', [\App\Http\Controllers\Api\V1\Admin\LigaAdminController::class, 'store']);
        Route::get('/eventos-calendario', [\App\Http\Controllers\Api\V1\Admin\EventoCalendarioAdminController::class, 'index']);
        Route::post('/eventos-calendario', [\App\Http\Controllers\Api\V1\Admin\EventoCalendarioAdminController::class, 'store']);
        Route::get('/eventos-calendario/{eventoCalendario}', [\App\Http\Controllers\Api\V1\Admin\EventoCalendarioAdminController::class, 'show']);
        Route::put('/eventos-calendario/{eventoCalendario}', [\App\Http\Controllers\Api\V1\Admin\EventoCalendarioAdminController::class, 'update']);
        Route::delete('/eventos-calendario/{eventoCalendario}', [\App\Http\Controllers\Api\V1\Admin\EventoCalendarioAdminController::class, 'destroy']);
        Route::post('/usuarios', [\App\Http\Controllers\Api\V1\Admin\UsuarioAdminController::class, 'store']);
        Route::put('/usuarios/{user}', [\App\Http\Controllers\Api\V1\Admin\UsuarioAdminController::class, 'update']);
        Route::post('/usuarios/{user}/activar', [\App\Http\Controllers\Api\V1\Admin\UsuarioAdminController::class, 'activar']);
        Route::get('/calendario', [\App\Http\Controllers\Api\V1\Admin\CalendarioAdminController::class, 'index']);
        Route::put('/calendario/{partido}', [\App\Http\Controllers\Api\V1\Admin\CalendarioAdminController::class, 'update']);
        Route::post('/eventos-partido/interpretar', [\App\Http\Controllers\Api\V1\Admin\EventoPartidoAdminController::class, 'interpretar']);
        Route::post('/eventos-partido/guardar', [\App\Http\Controllers\Api\V1\Admin\EventoPartidoAdminController::class, 'guardar']);
        Route::post('/jornadas/{jornada}/recalcular-eventos', [\App\Http\Controllers\Api\V1\JornadaController::class, 'recalcularEventos']);
        Route::post('/jornadas/{jornada}/recalcular-puntos', [\App\Http\Controllers\Api\V1\JornadaController::class, 'recalcularPuntos']);
        Route::post('/importar-historico/interpretar', [\App\Http\Controllers\Api\V1\Admin\HistoricoImportController::class, 'interpretar']);
        Route::post('/importar-historico/guardar', [\App\Http\Controllers\Api\V1\Admin\HistoricoImportController::class, 'guardar']);
        Route::post('/importar-historico', [\App\Http\Controllers\Api\V1\Admin\HistoricoImportController::class, 'importar']);
        Route::get('/ligas/{liga}/configuracion-cartas', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionCartasLigaAdminController::class, 'mostrar']);
        Route::put('/ligas/{liga}/configuracion-cartas', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionCartasLigaAdminController::class, 'actualizar']);
        Route::get('/ligas/{liga}/configuracion-forja', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionForjaAdminController::class, 'mostrar']);
        Route::put('/ligas/{liga}/configuracion-forja', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionForjaAdminController::class, 'actualizar']);
        Route::get('/ligas/{liga}/configuracion-mercado', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionMercadoAdminController::class, 'mostrar']);
        Route::put('/ligas/{liga}/configuracion-mercado', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionMercadoAdminController::class, 'actualizar']);
        Route::post('/ligas/{liga}/mercado/renovar', [\App\Http\Controllers\Api\V1\Admin\ConfiguracionMercadoAdminController::class, 'renovar']);
        Route::get('/cartas-usuario', [\App\Http\Controllers\Api\V1\Admin\CartaUsuarioAdminController::class, 'index']);
        Route::post('/cartas-usuario', [\App\Http\Controllers\Api\V1\Admin\CartaUsuarioAdminController::class, 'store']);
        Route::post('/ligas/{liga}/repartir-inicial', [\App\Http\Controllers\Api\V1\Admin\CartaRepartoInicialAdminController::class, 'repartir']);
        Route::delete('/cartas-usuario/{cartaUsuario}', [\App\Http\Controllers\Api\V1\Admin\CartaUsuarioAdminController::class, 'destroy']);
        Route::apiResource('categorias-carta', \App\Http\Controllers\Api\V1\Admin\CategoriaCartaAdminController::class)
        ->parameters(['categorias-carta' => 'categoriaCarta']);

        Route::apiResource('tipos-carta', \App\Http\Controllers\Api\V1\Admin\TipoCartaAdminController::class)
        ->parameters(['tipos-carta' => 'tipoCartum']);
    });
    });

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::get('/verify-email/{id}/{hash}', function (Request $request, $id, $hash) {
        $usuario = \App\Models\User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($usuario->getEmailForVerification()))) {
            return response()->json(['message' => 'El enlace de verificación no es válido.'], 403);
        }

        if (! $usuario->hasVerifiedEmail()) {
            $usuario->markEmailAsVerified();
        }

        $usuario->activado_en = now();
        $usuario->save();

        return response()->json(['message' => 'Email verificado y cuenta activada.']);
    })->middleware('signed')->name('verification.verify');
});