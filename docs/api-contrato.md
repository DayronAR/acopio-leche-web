# Contrato API de sincronización móvil — `/api/v1`

Esta API es la superficie **nueva y versionada** para la sincronización offline-first de la app
móvil (Kotlin Multiplatform, repo `acopio-repo`). **Coexiste** con `/api/proveedores` (sin
versión, piloto de sincronización unidireccional Proveedor/Entrega) — no lo reemplaza en esta
fase. Fases cubiertas por este documento: **autenticación** (Fase 2), **bajada incremental**
del acopiador (Fase 3), **subida** de entregas, paradas y cierre de ruta (Fase 4), **bajada del
productor** (Fase 5: sus propias entregas), **subida de análisis de calidad** (Fase 6) y **bajada
del administrador** (Fase 7).

## Convenciones generales

- Prefijo de todas las rutas: `/api/v1`.
- `Content-Type: application/json` y `Accept: application/json` en toda petición con body.
- JSON en `snake_case`, igual que el resto de la app (`ProveedorResource`, etc.).
- **Fechas y horas**: ISO-8601 **con offset de zona horaria**, siempre `America/Lima`
  (`-05:00`, Perú no observa horario de verano). Formato `Y-m-d\TH:i:sP`, ejemplo:
  `"2026-09-22T14:30:00-05:00"`. Esto es una decisión deliberada, distinta de
  `/api/proveedores` (que manda ISO-8601 **sin** offset) — ver nota en el diagnóstico previo.
- **Fechas sin hora** (columnas `date`, como `rutas_acopio.fecha` o
  `precios_temporada.fecha_inicio/fecha_fin`): `Y-m-d`, ejemplo `"2026-09-22"`.
- **Montos, cantidades y coordenadas** (toda columna `decimal` en BD): se serializan como
  **string decimal**, nunca como `number`/float — evita pérdida de precisión y parsing distinto
  entre plataformas. Aplica a `precio_por_litro`, `capacidad_litros_dia`,
  `capacidad_tanque_litros`, `volumen_descargado_litros`, `rango_min`, `rango_max`, `latitud`,
  `longitud`. Los enteros (`numero_vacas`, `orden`) sí van como `number` JSON normal.
- En las **peticiones** de subida (Fase 4) valen las mismas reglas: fechas con hora en ISO-8601
  con offset (el servidor acepta cualquier offset válido y lo convierte a `America/Lima`) y
  decimales como string (`"24.50"`; un `number` JSON también se acepta).
- Todos los endpoints de `/api/v1/sync/*` requieren `Authorization: Bearer <token>` (Sanctum).
  Sin token válido → `401`.
- Todas las respuestas de error usan el envelope estándar de Laravel:
  `{"message": "..."}` (aborts/excepciones) o `{"message": "...", "errors": {...}}`
  (`FormRequest`/`ValidationException`). Códigos extra específicos de un endpoint (como
  `minutos_restantes`) se documentan en cada caso.

## Catálogo de enums usados en las respuestas

| Enum | Valores |
|---|---|
| `rol` | `ACOPIADOR`, `ADMINISTRADOR`, `ENCARGADO_PAGOS`, `PRODUCTOR_LACTEOS`, `PRODUCTOR` |
| `sector` | `"Sector Norte"`, `"Sector Sur"`, `"Sector Este"`, `"Sector Oeste"` |
| `calificacion` (proveedor) | `A`, `B`, `C` |
| `tipo_centro` | `CENTRO_SECTOR`, `PLANTA_PRINCIPAL` |
| `estado` (ruta) | `EN_CURSO`, `FINALIZADA` |
| `estado_parada` | `PENDIENTE`, `VISITADO`, `OMITIDO` |
| `estado_tipo` (entrega), `turno`, `estado_motivo_rechazo` | Ver "Fase 4 — Subida" |
| `parametro` (rango de calidad) | `DENSIDAD`, `GRASA`, `PROTEINA`, `LACTOSA`, `TEMPERATURA`, `PH` |

---

## Fase 2 — Autenticación

### `POST /api/v1/auth/login`

Reutiliza el caso de uso `App\Application\Auth\IniciarSesion` (bloqueo por intentos incluido, RF-01)
tal cual lo usa `Livewire\Auth\Login`. **Sin restricción por rol**: los 5 roles de `RolUsuario`
pueden autenticarse (confirmado: la app móvil real ya tiene pantalla propia para cada uno de los
5 roles — `AcopioLecheNavHost.kt` — con login 100% local hoy; este endpoint es lo que le permitirá
pasar a login remoto sin cambiar esa lista). **Esto reemplaza el "Otros roles → 403" del encargo
original**, según lo confirmado.

Sujeto a throttle por IP (ver abajo) además del bloqueo por cuenta (3 intentos fallidos → 10 min).

**Headers**
```
Content-Type: application/json
Accept: application/json
```

**Body**
```json
{
  "usuario": "jacopiador1",
  "contrasena": "clave-secreta",
  "dispositivo": "Pixel 7 Pro - Android 14"
}
```

| Campo | Tipo | Notas |
|---|---|---|
| `usuario` | string, requerido | Coincide con `users.nombre_usuario`. |
| `contrasena` | string, requerido | Texto plano, viaja solo por HTTPS en producción. |
| `dispositivo` | string, requerido, max 255 | Nombre del token Sanctum (`personal_access_tokens.name`); permite identificar y revocar sesiones por dispositivo desde el panel admin a futuro. |

**Respuesta `200 OK`** (credenciales correctas)
```json
{
  "token": "1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs",
  "token_type": "Bearer",
  "usuario": {
    "id": "0f2a5e34-8c1b-4b7a-9e2d-1a3f5c7b9d0e",
    "nombre_usuario": "jacopiador1",
    "nombre_completo": "Juan Pérez Quispe",
    "rol": "ACOPIADOR",
    "acopiador_id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
    "centro_acopio_id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
    "proveedor_id": null
  }
}
```

`usuario.centro_acopio_id` se resuelve vía `acopiador_id → acopiadores.centro_acopio_id` (nulo si
`acopiador_id` es nulo). Se incluye porque el modelo Kotlin actual (`SesionActiva.centroAcopioId`)
todavía no se actualizó al esquema nuevo del backend (ficha `acopiadores` separada) — ver nota de
Fase 0. `acopiador_id` también viaja para cuando el cliente se actualice.

Para un usuario `PRODUCTOR`, `proveedor_id` viene con valor y `acopiador_id`/`centro_acopio_id`
son `null`; para `ADMINISTRADOR`, `ENCARGADO_PAGOS` y `PRODUCTOR_LACTEOS`, los tres campos
(`acopiador_id`, `centro_acopio_id`, `proveedor_id`) son `null`.

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Usuario no existe o contraseña incorrecta (`CredencialesInvalidas` — nunca se distingue cuál falló, por seguridad) | `{"message": "Usuario o contraseña incorrectos."}` |
| `423` | Cuenta bloqueada por 3+ intentos fallidos consecutivos (`CuentaBloqueada`) | `{"message": "Cuenta bloqueada por intentos fallidos. Intenta de nuevo en 8 minuto(s).", "minutos_restantes": 8}` |
| `422` | Falta `usuario`, `contrasena` o `dispositivo`, o exceden `max:255` | `{"message": "The usuario field is required. (and 1 more error)", "errors": {"usuario": ["The usuario field is required."], "contrasena": ["The contrasena field is required."]}}` |
| `429` | Se superó el límite de intentos por IP (ver throttle abajo) | `{"message": "Too Many Attempts."}` (header `Retry-After` en segundos) |

**Throttle por IP**: `RateLimiter::for('auth-login', ...)` — 10 peticiones/minuto por IP,
independiente del bloqueo por cuenta (que es 3 intentos/10 min por **usuario**, ya existente en
`PoliticaBloqueoLogin`). Middleware `throttle:auth-login` solo en esta ruta.

---

### `POST /api/v1/auth/logout`

Revoca **únicamente el token con el que se autenticó la petición** (no todos los dispositivos del
usuario — cerrar sesión en el celular no debe desconectar el panel admin en otra sesión).

**Headers**
```
Authorization: Bearer 1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs
Accept: application/json
```

**Body**: ninguno.

**Respuesta `200 OK`**
```json
{
  "message": "Sesión cerrada."
}
```

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin header `Authorization` o token inválido/revocado | `{"message": "Unauthenticated."}` |

---

## Fase 3 — Bajada incremental

### `GET /api/v1/sync/bajada`

**Solo rol `ACOPIADOR`** — los demás roles reciben `403` (el alcance de este endpoint es "rutas
asignadas al acopiador autenticado"). El rol `PRODUCTOR` tiene su propia bajada,
`GET /api/v1/sync/bajada/productor` (Fase 5) y el `ADMINISTRADOR` la suya,
`GET /api/v1/sync/bajada/administrador` (Fase 7); para los demás roles todavía no existe ninguna.

**Headers**
```
Authorization: Bearer 1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs
Accept: application/json
```

**Query params**

| Param | Tipo | Requerido | Notas |
|---|---|---|---|
| `desde` | string ISO-8601 con offset | No | Ausente → primera sincronización: se devuelve todo lo vigente. Presente → solo lo creado/modificado/dado de baja desde ese instante **inclusive** (ver nota de "mismo segundo" abajo). Formato inválido → `422`. |

**Aislamiento de datos (por diseño, ver Fase 0)**

- `rutas` y `proveedores`: **estrictamente scoped al `acopiador_id` del usuario autenticado**.
  Un acopiador nunca recibe rutas ni proveedores de otro. `proveedores` se limita al conjunto de
  proveedores que aparecen (o aparecieron) en alguna parada de alguna ruta de ese acopiador —
  nunca el padrón completo.
- `centros_acopio`, `precios_temporada`, `rangos_calidad`: **catálogos globales**, no atados a un
  acopiador (precio y rangos de calidad son política de toda la operación, no de una ruta
  particular; centros de acopio es una tabla pequeña de referencia — 3 centros de sector + 1
  planta principal). Se envían completos o incrementales por igual a cualquier acopiador
  autenticado, sin filtrar por su `acopiador_id`.

**Qué se considera "vigente" quiere decir esto en una primera sincronización (`desde` ausente)**

| Entidad | Regla de "vigente" |
|---|---|
| `rutas` | Todas las rutas del acopiador con `estado = EN_CURSO`. Las `FINALIZADA` de antes de este corte no se reenvían completas en frío — el histórico no es el propósito de esta bajada operativa. |
| `proveedores` | Todos los que aparecen en las paradas de las rutas devueltas arriba, **incluyendo los `activo:false`** (no se omiten — RN-11/12 los conserva en historial). |
| `centros_acopio`, `precios_temporada`, `rangos_calidad` | Catálogo completo. |

En sincronizaciones incrementales (`desde` presente), cada entidad se filtra por
`actualizado_en >= desde` dentro de su alcance (ver "mismo segundo" abajo) — así, una ruta que
sigue `EN_CURSO` sin cambios no se reenvía, pero si uno de sus proveedores cambió de teléfono sí
se detecta y se reenvía ese proveedor aunque la ruta en sí no haya cambiado.

**Detección de cambios en `rutas`**: por cómo `RutaAcopioRepositorioEloquent::guardar()` persiste
hoy (reemplaza todas las paradas en cada guardado, pero solo toca `rutas_acopio.updated_at` si
algún campo propio de la ruta cambió), una ruta se considera modificada si
`rutas_acopio.updated_at >= desde` **O** cualquiera de sus paradas tiene `updated_at >= desde`
(cubre el caso de que solo se hayan tocado las paradas). El caso límite de una ruta que pierde su
**última** parada sin que ningún campo propio cambie (ruta se queda con 0 paradas) no lo cubre
ninguna comparación de timestamps — se resuelve en la implementación forzando un `touch()` de la
ruta dentro de `RutaAcopioRepositorioEloquent::guardar()` en cada llamada, no solo cuando hay
campos dirty.

**"Mismo segundo" / sin pérdida de registros**: la comparación es `>= desde` (inclusive), no
`> desde`. `servidor_hasta` se captura **antes** de ejecutar cualquier consulta, así que un
registro modificado durante la ventana de esta misma petición simplemente calificará (con
`updated_at >= ese servidor_hasta`) en la **siguiente** sincronización — nunca se pierde. El costo
es que un registro puede llegar duplicado (mismo dato, sin cambios reales) en dos sincronizaciones
consecutivas cuando su cambio cayó justo en el segundo de corte; aplicarlo dos veces es inofensivo
(reemplazo idempotente por id).

**Rutas eliminadas o reasignadas** (`acopiador_id` + `rutas_en_curso_ids`): una ruta que el
administrador elimina, o que reasigna a otro acopiador, deja de calificar en `rutas` sin que
ningún `actualizado_en` lo delate. Por eso la respuesta trae siempre —también en incrementales—
el `acopiador_id` del usuario autenticado y `rutas_en_curso_ids`, la lista **completa** de ids de
sus rutas `EN_CURSO` (a lo sumo una, por el índice único de ruta vigente). El cliente aplica
primero `rutas` y luego elimina toda ruta local `EN_CURSO` de ese `acopiador_id` cuyo id no
figure en la lista. Una ruta que pasó a `FINALIZADA` en el servidor no se pierde: llega en
`rutas` por su `actualizado_en` y ya no es `EN_CURSO` localmente cuando se hace la limpieza. Un
cliente que no reciba estos dos campos (servidor anterior a este cambio) no debe eliminar nada.

**Baja lógica por entidad** (marcado como `activo: false`, nunca omitido):

| Entidad | Cómo se deriva `activo` |
|---|---|
| `proveedores` | `activo_negocio (RN-11/12) Y NO eliminado (soft delete de /api/proveedores)` — si cualquiera de los dos dice "de baja", `activo` sale `false`. Un cliente de la app móvil no necesita saber cuál de los dos motivos fue. |
| `centros_acopio` | La columna `activo` directamente. |
| `rutas` | **No aplica** — no existe concepto de baja para una ruta, solo `estado` (`EN_CURSO`/`FINALIZADA`), que ya viaja en el JSON. No se incluye un campo `activo` en `rutas`. |
| `precios_temporada`, `rangos_calidad` | **No aplica** — no existe baja lógica en el dominio actual (nunca se desactivan ni se borran, solo se editan in-place). No se incluye un campo `activo`. |

**Respuesta `200 OK`**

```json
{
  "servidor_hasta": "2026-09-22T14:30:00-05:00",
  "acopiador_id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
  "rutas_en_curso_ids": ["6f1a2b3c-4d5e-4f60-9a1b-2c3d4e5f6071"],
  "rutas": [
    {
      "id": "6f1a2b3c-4d5e-4f60-9a1b-2c3d4e5f6071",
      "nombre": "Ruta Huata Centro - Mañana",
      "acopiador_id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
      "centro_sector_id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
      "fecha": "2026-09-22",
      "estado": "EN_CURSO",
      "volumen_descargado_litros": null,
      "fecha_hora_cierre": null,
      "actualizado_en": "2026-09-22T06:15:00-05:00",
      "paradas": [
        {
          "id": "1c2d3e4f-5061-4728-99aa-bbccddeeff00",
          "orden": 1,
          "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
          "estado_parada": "PENDIENTE",
          "ubicacion": {
            "id": "e5f6a7b8-c9d0-4e1f-a2b3-c4d5e6f7a8b9",
            "nombre": "Establo principal",
            "latitud": "-15.842300",
            "longitud": "-70.021500",
            "referencia": "Frente a la escuela primaria"
          }
        }
      ]
    }
  ],
  "proveedores": [
    {
      "id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
      "nombre": "Rosa Quispe Mamani",
      "documento": "41028573",
      "telefono": "951034221",
      "sector": "Sector Norte",
      "entrega_directa_en_planta": false,
      "numero_vacas": 9,
      "calificacion": "A",
      "activo": true,
      "actualizado_en": "2026-09-10T08:30:00-05:00"
    }
  ],
  "centros_acopio": [
    {
      "id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
      "nombre": "Huata Centro",
      "ubicacion": "Plaza principal de Huata",
      "latitud": "-15.840000",
      "longitud": "-70.020000",
      "capacidad_litros_dia": "5000.00",
      "capacidad_tanque_litros": "2000.00",
      "tipo_centro": "CENTRO_SECTOR",
      "activo": true,
      "actualizado_en": "2026-09-14T08:00:00-05:00"
    }
  ],
  "precios_temporada": [
    {
      "id": "7b8c9d0e-1f2a-4b3c-8d9e-0f1a2b3c4d5e",
      "nombre_temporada": "Temporada seca 2026",
      "fecha_inicio": "2026-05-01",
      "fecha_fin": "2026-10-31",
      "precio_por_litro": "1.350",
      "actualizado_en": "2026-04-28T09:00:00-05:00"
    }
  ],
  "rangos_calidad": [
    {
      "id": "2c3d4e5f-6071-4839-9a0b-1c2d3e4f5061",
      "parametro": "DENSIDAD",
      "rango_min": "1.028",
      "rango_max": "1.034",
      "actualizado_en": "2026-01-15T10:00:00-05:00"
    }
  ]
}
```

Cuando una parada no tiene `ubicacion_proveedor_id` (rutas creadas antes de la Fase 3 del backend
original), `"ubicacion": null`.

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin token válido | `{"message": "Unauthenticated."}` |
| `403` | Usuario autenticado no tiene rol `ACOPIADOR` | `{"message": "Este endpoint solo está disponible para el rol ACOPIADOR."}` |
| `422` | `desde` presente pero no es un ISO-8601 válido | `{"message": "The desde field must be a valid date.", "errors": {"desde": ["The desde field must be a valid date."]}}` |

---

## Fase 4 — Subida

Lo que el acopiador captura en campo (entregas, paradas visitadas/omitidas y cierre de ruta) sube
al servidor por dos endpoints. **Solo rol `ACOPIADOR`** (los demás → `403`), con el mismo
`Authorization: Bearer <token>` que la bajada.

Principios comunes a los dos:

- **`PUT` con el id en la URL = upsert idempotente.** La app reintenta cuando no recibe respuesta
  (sin señal, app cerrada a mitad del envío); reenviar exactamente lo mismo no duplica ni cambia
  nada — tampoco los `updated_at`, así que no provoca bajadas de más.
- **Un envío por registro**, no un lote: cada entrega se acepta o se rechaza por separado, y una
  entrega con datos inválidos no bloquea a las demás de la cola.
- **Nunca `404` para un problema del dato.** La app trata `404`/`405`/`5xx`/sin red como
  "el servidor no está disponible o todavía no tiene este endpoint" y lo reintenta más tarde;
  solo un `422` marca ese registro con error visible en la Cola de envío. Por eso un id mal
  formado, una ruta eliminada o un proveedor ajeno responden `422` con `errors`, no `404`.
- **Reglas de negocio en casos de uso**, no en el controlador: `App\Application\Entregas\
  SubirEntregaDeCampo` y `App\Application\Rutas\RegistrarAvanceRuta` (que reutiliza
  `App\Application\Rutas\CerrarRuta`, el mismo que usa el panel web). `SyncSubidaController` solo
  comprueba lo que depende de quién hace la petición y traduce el JSON.
- **Orden recomendado en el cliente**: subir primero (entregas, luego avance de rutas) y bajar
  después, para que la bajada ya devuelva el avance recién subido.

### Catálogo `estado_tipo` (entrega)

| Valor en la API | Guardado en `entregas.estado_tipo` | ¿Lo puede mandar la app? |
|---|---|---|
| `PENDIENTE` | `Aceptada` (ver "Aceptación al recibir") | Sí |
| `ACEPTADA` | `Aceptada` | Sí |
| `RECHAZADA` | `Rechazada` | Sí (exige `estado_motivo_rechazo`) |
| `NO_RECOGIDA` | `NoRecogida` | Sí |
| `CANCELADA` | `Cancelada` | Sí (exige `estado_cancelacion_fecha_hora`) |
| `EN_TRANSITO` | `EnTransitoAPlanta` | No — solo lo decide oficina; puede venir en la respuesta |
| `LIQUIDADA` | `Liquidada` | No — solo lo decide oficina; puede venir en la respuesta |

`estado_motivo_rechazo`: `DENSIDAD_FUERA_DE_RANGO`, `ACIDEZ_FUERA_DE_RANGO`,
`GRASA_FUERA_DE_RANGO`, `ADULTERACION_DETECTADA`, `PROTEINA_FUERA_DE_RANGO`,
`LACTOSA_FUERA_DE_RANGO`, `TEMPERATURA_FUERA_DE_RANGO`, `PH_FUERA_DE_RANGO`.
`turno`: `MANANA`, `TARDE`.

---

### `PUT /api/v1/sync/entregas/{id}`

Crea la entrega si el `id` no existe; si existe, la actualiza (una entrega cambia después de
registrada: análisis de calidad → `ACEPTADA`/`RECHAZADA`, cancelación, volumen de planta).

**El `id` lo genera la app** y debe ser un **UUID** (`entregas.id` es `uuid`). Las entregas
antiguas de la app con id `E-<timestamp>` se renumeran a UUID en el propio celular antes de
subir (migración `9.sqm` de la app); el servidor nunca recibe un id que no sea UUID.

**Headers**
```
Authorization: Bearer 1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs
Content-Type: application/json
Accept: application/json
```

**Body**
```json
{
  "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
  "acopiador_id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
  "centro_acopio_id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
  "fecha": "2026-10-12",
  "turno": "MANANA",
  "volumen_litros": "24.50",
  "cantidad_porongos": 2,
  "volumen_planta_litros": null,
  "estado_tipo": "PENDIENTE",
  "estado_motivo_rechazo": null,
  "estado_motivo_no_recogida": null,
  "estado_cancelacion_motivo": null,
  "estado_cancelacion_fecha_hora": null
}
```

| Campo | Tipo | Notas |
|---|---|---|
| `{id}` (URL) | UUID, requerido | Id de la entrega, generado por la app. No UUID → `422` en `errors.id`. |
| `proveedor_id` | UUID, requerido | Debe ser (o haber sido) parada de **alguna ruta del acopiador autenticado**, el mismo alcance con el que la bajada le entrega proveedores. Si no → `422`. |
| `acopiador_id` | UUID, requerido | Debe ser **exactamente** el `acopiador_id` del usuario autenticado (el que devuelve el login). Si no → `422`. |
| `centro_acopio_id` | UUID, requerido | Debe existir en `centros_acopio`. |
| `fecha` | `Y-m-d`, requerido | Día calendario de la entrega (sin hora). |
| `turno` | enum, requerido | `MANANA` \| `TARDE`. |
| `volumen_litros` | string decimal, requerido | `>= 0` (una `NO_RECOGIDA` va con `"0"`). También se acepta `number`. |
| `cantidad_porongos` | entero, requerido | `>= 0`. |
| `volumen_planta_litros` | string decimal o `null` | RF-21, conciliación campo-planta. |
| `estado_tipo` | enum, requerido | Ver catálogo. `EN_TRANSITO`/`LIQUIDADA` → `422`. |
| `estado_motivo_rechazo` | enum | Requerido si `estado_tipo = RECHAZADA`. |
| `estado_motivo_no_recogida` | string, max 255 | Opcional; vacío o `null` se guarda como `"Visita sin acopio"`. |
| `estado_cancelacion_motivo` | string, max 255 | Opcional; vacío o `null` se guarda como `"Cancelada por error de registro"`. |
| `estado_cancelacion_fecha_hora` | ISO-8601 con offset | Requerido si `estado_tipo = CANCELADA`. Se guarda en hora de Lima. |

Quién canceló (`entregas.estado_cancelacion_por`) **no viaja**: es siempre el usuario
autenticado.

**Respuesta `200 OK`** (tanto al crear como al actualizar)
```json
{
  "id": "5a6b7c8d-9e0f-4a1b-8c2d-3e4f5a6b7c8d",
  "estado_tipo": "ACEPTADA",
  "aplicada": true,
  "actualizado_en": "2026-10-12T07:42:10-05:00"
}
```

**Aceptación al recibir**: una entrega que llega `PENDIENTE` se guarda `Aceptada` y así se
responde. El panel web no tiene dónde registrar un análisis de calidad, de modo que una entrega
`Pendiente` nunca pasaría a `Aceptada` ni entraría a una liquidación. El control de calidad ocurre
en campo: si la app registra después un análisis fuera de rango, reenvía la entrega como
`RECHAZADA` y ese cambio sí se aplica (mientras no esté `EN_TRANSITO`/`LIQUIDADA`).

`estado_tipo` es el estado **con el que quedó la entrega en el servidor**. `aplicada` dice si lo
enviado se guardó (`true`) o si el servidor conservó lo que ya tenía (`false`). `aplicada: false`
**no es un error** — la app da la entrega por sincronizada y deja de reenviarla. Ocurre en dos
casos:

| Caso | Por qué no se aplica |
|---|---|
| El servidor ya tiene la entrega en `EN_TRANSITO` o `LIQUIDADA` | Son estados que solo decide oficina; una liquidación ya generada no se deshace porque un celular reenvíe una copia vieja. |
| Llega `PENDIENTE` y el servidor ya la tiene en otro estado | Es un reintento atrasado (se perdió la respuesta del primer envío), nunca una corrección. |

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin token válido | `{"message": "Unauthenticated."}` |
| `403` | Usuario autenticado no tiene rol `ACOPIADOR` | `{"message": "Este endpoint solo está disponible para el rol ACOPIADOR."}` |
| `422` | Falta un campo, formato o catálogo inválido, `id` no es UUID | `{"message": "The turno field is required.", "errors": {"turno": ["The turno field is required."]}}` |
| `422` | `acopiador_id` no es el del usuario autenticado | `{"message": "La entrega está registrada a nombre de otro acopiador.", "errors": {"acopiador_id": ["La entrega está registrada a nombre de otro acopiador."]}}` |
| `422` | El proveedor no está en ninguna ruta del acopiador | `{"message": "El proveedor no pertenece a ninguna ruta de este acopiador.", "errors": {"proveedor_id": ["El proveedor no pertenece a ninguna ruta de este acopiador."]}}` |
| `422` | El `id` ya existe y es de otro acopiador | `{"message": "Ya existe una entrega con este id registrada por otro acopiador.", "errors": {"id": ["Ya existe una entrega con este id registrada por otro acopiador."]}}` |

---

### `PUT /api/v1/sync/rutas/{id}/avance`

Sube el estado de las paradas de una ruta y, cuando el acopiador ya la cerró, el cierre. La app
manda **la foto completa** de la ruta cada vez (todas sus paradas con el estado local actual),
no solo lo que cambió: así un reenvío siempre es correcto sin llevar la cuenta de qué se envió.

Las paradas se identifican por **`proveedor_id`** (un proveedor aparece una sola vez por ruta),
no por el `id` de la parada: ese id se regenera cada vez que el administrador edita la ruta en
el panel web, y la app no lo guarda.

**Headers**: los mismos que el endpoint anterior.

**Body**
```json
{
  "paradas": [
    { "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8", "estado_parada": "VISITADO" },
    { "proveedor_id": "a1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d", "estado_parada": "OMITIDO" },
    { "proveedor_id": "0f9e8d7c-6b5a-4c3d-9e2f-1a0b9c8d7e6f", "estado_parada": "PENDIENTE" }
  ],
  "cierre": {
    "volumen_descargado_litros": "182.50",
    "fecha_hora_cierre": "2026-10-12T11:40:00-05:00"
  }
}
```

| Campo | Tipo | Notas |
|---|---|---|
| `{id}` (URL) | UUID, requerido | Id de la ruta. Debe existir y estar asignada al acopiador autenticado; si no → `422` en `errors.ruta_id`. |
| `paradas` | array, requerido (puede ir vacío) | Sin repetir `proveedor_id`. |
| `paradas[].proveedor_id` | UUID, requerido | Un proveedor que ya no es parada de la ruta **se ignora** (no falla) y se informa en `proveedores_ignorados`. |
| `paradas[].estado_parada` | enum, requerido | `PENDIENTE` \| `VISITADO` \| `OMITIDO`. |
| `cierre` | objeto o `null` | `null`/ausente mientras la ruta siga en curso en el celular. |
| `cierre.volumen_descargado_litros` | string decimal, requerido si hay `cierre` | `>= 0`. RF-25/RN-18: una sola descarga consolidada. |
| `cierre.fecha_hora_cierre` | ISO-8601 con offset, requerido si hay `cierre` | Momento en que el acopiador cerró la ruta en el celular. Se guarda en hora de Lima. |

**Reglas**

- **Una parada nunca retrocede**: `PENDIENTE` no pisa un `VISITADO`/`OMITIDO` ya registrado.
  `VISITADO` ↔ `OMITIDO` sí se puede corregir.
- **El cierre se aplica una sola vez**: si la ruta sigue `EN_CURSO` pasa a `FINALIZADA` con ese
  volumen y esa fecha (caso de uso `CerrarRuta`); si ya estaba `FINALIZADA` (la cerró oficina, o
  es un reenvío) se conserva el primer cierre y la respuesta lo devuelve.
- Una ruta `FINALIZADA` sigue aceptando el estado de sus paradas (avance que llegó tarde).
- Al cerrarse, la ruta deja de figurar en `rutas_en_curso_ids` de la bajada y el acopiador queda
  libre para que le asignen otra.

**Respuesta `200 OK`**
```json
{
  "id": "6f1a2b3c-4d5e-4f60-9a1b-2c3d4e5f6071",
  "estado": "FINALIZADA",
  "volumen_descargado_litros": "182.50",
  "fecha_hora_cierre": "2026-10-12T11:40:00-05:00",
  "actualizado_en": "2026-10-12T11:40:03-05:00",
  "paradas": [
    { "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8", "estado_parada": "VISITADO" },
    { "proveedor_id": "a1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d", "estado_parada": "OMITIDO" },
    { "proveedor_id": "0f9e8d7c-6b5a-4c3d-9e2f-1a0b9c8d7e6f", "estado_parada": "PENDIENTE" }
  ],
  "proveedores_ignorados": []
}
```

Es el estado de la ruta **tal como quedó en el servidor** (todas sus paradas, se hayan mandado
o no). La ruta completa, con ubicaciones, vuelve por la bajada.

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin token válido | `{"message": "Unauthenticated."}` |
| `403` | Usuario autenticado no tiene rol `ACOPIADOR` | `{"message": "Este endpoint solo está disponible para el rol ACOPIADOR."}` |
| `422` | La ruta no existe, fue eliminada o está asignada a otro acopiador; o `{id}` no es UUID | `{"message": "La ruta no existe o ya no está asignada a este acopiador.", "errors": {"ruta_id": ["La ruta no existe o ya no está asignada a este acopiador."]}}` |
| `422` | Falta `paradas`, `estado_parada` fuera de catálogo, `cierre` incompleto o volumen negativo | `{"message": "The paradas field must be present.", "errors": {"paradas": ["The paradas field must be present."]}}` |

---

### Fuera del alcance de la Fase 4

- **Análisis de calidad**: la app sube el *estado resultante* de la entrega
  (`ACEPTADA`/`RECHAZADA` + motivo), no las lecturas del lactoescan (`analisis_calidad`).
- **Alta/edición de proveedores desde la app** (sigue en el piloto `/api/proveedores`, solo
  `ADMINISTRADOR`).
- **Bajada de entregas para el acopiador**: el acopiador no recibe entregas del servidor; la
  respuesta de la subida es la única vía por la que su app se entera del estado que tienen allí.
  (El productor sí recibe las suyas: Fase 5.)

---

## Fase 5 — Bajada del productor

### `GET /api/v1/sync/bajada/productor`

Para que un productor que inicia sesión en su propio teléfono vea sus entregas: la app lee siempre
de su base local, y hasta esta fase ninguna entrega bajaba del servidor.

**Solo rol `PRODUCTOR`** con un proveedor vinculado a la cuenta (`users.proveedor_id`, el mismo
`proveedor_id` que devuelve el login). Cualquier otro rol → `403`.

**Por qué un endpoint propio y no `GET /sync/bajada` según el rol**

- La respuesta no comparte casi nada con la del acopiador: aquí no hay `rutas`, `paradas`,
  `precios_temporada` ni `rangos_calidad`, y allá no hay `entregas`. Un solo endpoint con dos
  formas obligaría a documentar cada campo con un "solo si el rol es…".
- Las reglas de "primera sincronización" son distintas (rutas `EN_CURSO` allá, ventana de fechas
  aquí) y evolucionarán por separado (liquidaciones y pagos del productor son fases futuras).
- El aislamiento queda a la vista: cada endpoint acepta un único rol y tiene un único filtro
  (`acopiador_id` allá, `proveedor_id` aquí), cada uno con sus propios tests.
- Los celulares con una versión anterior de la app nunca llaman a esta ruta, así que desplegarla
  no cambia nada para ellos.

**Headers**
```
Authorization: Bearer 1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs
Accept: application/json
```

**Query params**

| Param | Tipo | Requerido | Notas |
|---|---|---|---|
| `desde` | string ISO-8601 con offset | No | Ausente → primera sincronización. Presente → solo lo creado/modificado desde ese instante **inclusive** (misma regla de "mismo segundo" que la Fase 3: el cliente manda el `servidor_hasta` de la respuesta anterior). Formato inválido → `422`. |

No existe ningún parámetro para elegir proveedor: uno que se mande (p. ej. `proveedor_id`) se
ignora.

**Aislamiento de datos (RN-29)**

- `entregas` y `proveedor`: **solo los del `proveedor_id` de la cuenta autenticada**. Un productor
  nunca recibe entregas ni datos de otro proveedor.
- `centros_acopio`: catálogo global (el mismo de la Fase 3), para mostrar el nombre del centro de
  cada entrega en vez de su id.
- No viajan datos de otras personas: ni el nombre del acopiador (solo su `acopiador_id`) ni quién
  canceló una entrega (`estado_cancelacion_por` no se incluye).

**Qué se devuelve**

| Entidad | Primera sincronización (`desde` ausente) | Incremental (`desde` presente) |
|---|---|---|
| `entregas` | Las del proveedor con `fecha` dentro de los **últimos 90 días** (`fecha >= hoy − 90 días`, en hora de Lima), en cualquier estado. El día de corte viaja en `entregas_desde_fecha`. | Las del proveedor con `actualizado_en >= desde`, **sin límite de fecha**: si oficina liquida o corrige una entrega antigua, llega igual. |
| `proveedor` | Siempre (es una sola fila). | Siempre, haya cambiado o no. |
| `centros_acopio` | Catálogo completo. | Solo los modificados desde `desde`. |

**Ventana de 90 días**: el panel del celular muestra el día, la semana de acopio en curso y un
historial reciente; 90 días cubren eso de sobra (unas 180 entregas con dos turnos diarios) sin
descargar años de historial en la primera conexión, que suele ser con datos móviles. El historial
completo sigue en el panel web. La constante es `SyncController::DIAS_VENTANA_INICIAL_PRODUCTOR`.

**Estados**: `estado_tipo` usa el catálogo de la Fase 4 (`PENDIENTE`, `ACEPTADA`, `RECHAZADA`,
`NO_RECOGIDA`, `EN_TRANSITO`, `LIQUIDADA`, `CANCELADA`), con los datos propios de cada estado en
las columnas `estado_*`; las que no corresponden al estado van en `null`. Las entregas `CANCELADA`
y `NO_RECOGIDA` **sí** se envían (el productor las ve en su historial); que no sumen litros es
decisión del cliente.

**Entregas eliminadas**: no aplica. El backend no borra entregas (se cancelan, y eso cambia
`actualizado_en`), así que no hace falta una lista de ids vigentes como `rutas_en_curso_ids`.

**En el cliente**: una entrega recibida se guarda como ya sincronizada (no entra a la cola de
envío). Si el celular tiene esa misma entrega con cambios locales sin enviar —un teléfono
compartido con el acopiador que la registró—, **se conserva la local** y la del servidor se
descarta. El cursor (`servidor_hasta`) se guarda **por proveedor**, separado del cursor de la
bajada del acopiador: si en el mismo teléfono inicia sesión otro productor, hace su propia
primera sincronización.

**Respuesta `200 OK`**

```json
{
  "servidor_hasta": "2026-10-12T14:30:00-05:00",
  "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
  "entregas_desde_fecha": "2026-07-14",
  "proveedor": {
    "id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
    "nombre": "Rosa Quispe Mamani",
    "documento": "41028573",
    "telefono": "951034221",
    "sector": "Sector Norte",
    "entrega_directa_en_planta": false,
    "numero_vacas": 9,
    "calificacion": "A",
    "activo": true,
    "actualizado_en": "2026-09-10T08:30:00-05:00"
  },
  "centros_acopio": [
    {
      "id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
      "nombre": "Huata Centro",
      "ubicacion": "Plaza principal de Huata",
      "latitud": "-15.840000",
      "longitud": "-70.020000",
      "capacidad_litros_dia": "5000.00",
      "capacidad_tanque_litros": "2000.00",
      "tipo_centro": "CENTRO_SECTOR",
      "activo": true,
      "actualizado_en": "2026-09-14T08:00:00-05:00"
    }
  ],
  "entregas": [
    {
      "id": "5a6b7c8d-9e0f-4a1b-8c2d-3e4f5a6b7c8d",
      "proveedor_id": "d4e5f6a7-b8c9-4d0e-91f2-a3b4c5d6e7f8",
      "acopiador_id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
      "centro_acopio_id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
      "fecha": "2026-10-12",
      "turno": "MANANA",
      "volumen_litros": "24.50",
      "cantidad_porongos": 2,
      "volumen_planta_litros": null,
      "estado_tipo": "ACEPTADA",
      "estado_motivo_rechazo": null,
      "estado_motivo_no_recogida": null,
      "estado_transportista_id": null,
      "estado_hora_salida": null,
      "estado_liquidacion_id": null,
      "estado_cancelacion_motivo": null,
      "estado_cancelacion_fecha_hora": null,
      "actualizado_en": "2026-10-12T07:42:10-05:00"
    }
  ]
}
```

| Campo | Tipo | Notas |
|---|---|---|
| `servidor_hasta` | ISO-8601 con offset | Capturado antes de consultar; es el `desde` de la próxima petición. |
| `proveedor_id` | UUID | El de la cuenta autenticada. El cliente lo compara con el de su sesión antes de guardar nada. |
| `entregas_desde_fecha` | `Y-m-d` o `null` | Día de corte de la ventana aplicada; `null` en incrementales. Informativo. |
| `proveedor` | objeto o `null` | Mismo formato que en la Fase 3. `activo: false` si está de baja (igual recibe su historial). `null` solo si la fila ya no existe. |
| `entregas[].acopiador_id` | UUID o `null` | `null` si la ficha del acopiador se eliminó. |
| `entregas[].volumen_litros`, `volumen_planta_litros` | string decimal | Dos decimales. `volumen_planta_litros` es `null` hasta la conciliación (RF-21). |
| `entregas[].estado_motivo_rechazo` | enum o `null` | Solo `RECHAZADA`. Catálogo de la Fase 4. |
| `entregas[].estado_motivo_no_recogida` | string o `null` | Solo `NO_RECOGIDA`. |
| `entregas[].estado_transportista_id`, `estado_hora_salida` | string / ISO-8601 con offset, o `null` | Solo `EN_TRANSITO`. |
| `entregas[].estado_liquidacion_id` | UUID o `null` | Solo `LIQUIDADA`. La liquidación en sí todavía no baja (ver "Fuera del alcance"). |
| `entregas[].estado_cancelacion_motivo`, `estado_cancelacion_fecha_hora` | string / ISO-8601 con offset, o `null` | Solo `CANCELADA`. |

`entregas` viene ordenado por `fecha` descendente.

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin token válido | `{"message": "Unauthenticated."}` |
| `403` | Usuario autenticado no tiene rol `PRODUCTOR` | `{"message": "Este endpoint solo está disponible para el rol PRODUCTOR."}` |
| `403` | La cuenta `PRODUCTOR` no tiene proveedor vinculado | `{"message": "La cuenta no tiene un proveedor vinculado."}` |
| `422` | `desde` presente pero no es un ISO-8601 válido | `{"message": "The desde field must be a valid date.", "errors": {"desde": ["The desde field must be a valid date."]}}` |

### Fuera del alcance de la Fase 5

El panel del productor en la app también tiene secciones que leen datos que **todavía no bajan**;
quedan vacías en un teléfono propio hasta que tengan su fase:

- **Liquidaciones y pagos** ("Mis Pagos y Liquidaciones", RF-35): una entrega puede llegar
  `LIQUIDADA` con su `estado_liquidacion_id`, pero el detalle de esa liquidación no viaja.
- **Resultados de calidad** (`analisis_calidad`): tampoco suben desde la app (ver Fase 4).
- **Notificaciones** del productor.

---

## Fase 6 — Subida de análisis de calidad

### `PUT /api/v1/sync/analisis/{id}`

**Solo rol `ADMINISTRADOR`**: en la app móvil el análisis de calidad se registra desde la pantalla
"Calidad" del administrador. Otros roles → `403`.

Viaja la **lectura cruda** del LactoScan, no el resultado. El servidor la clasifica con **sus**
rangos de calidad (`RegistrarAnalisisCalidad`, el mismo caso de uso que el formulario de la web),
cambia el estado de la entrega (normal → `Aceptada`, fuera de rango → `Rechazada`) y aplica las
sanciones por adulteración. Así un análisis da el mismo resultado se registre en la web o en la app.

**Body**
```json
{
  "entrega_id": "5a6b7c8d-9e0f-4a1b-8c2d-3e4f5a6b7c8d",
  "fecha": "2026-10-20T08:15:00-05:00",
  "lectura": {
    "densidad": 1.031, "grasa": 3.5, "proteina": 3.2, "lactosa": 4.6,
    "temperatura": 6.0, "ph": 6.7, "porcentaje_agua_anadida": 0.0
  },
  "criterio_seleccion": "ALEATORIO",
  "origen_dato": "INGRESO_MANUAL",
  "firma_productor_presente": true
}
```

**Respuesta `200 OK`**
```json
{
  "id": "9c8b7a6d-5e4f-4a3b-8c2d-1e0f9a8b7c6d",
  "entrega_id": "5a6b7c8d-9e0f-4a1b-8c2d-3e4f5a6b7c8d",
  "resultado_tipo": "NORMAL",
  "estado_entrega": "ACEPTADA",
  "aplicado": true
}
```

`resultado_tipo`: `NORMAL` | `FUERA_DE_RANGO` | `ADULTERADA`. `estado_entrega` usa el catálogo
`estado_tipo` de la Fase 4. `aplicado: false` cuando ese id ya estaba registrado: reenviar el mismo
análisis no lo duplica ni repite una sanción.

**Reglas**
- Una entrega admite **un solo análisis**. Otro id para la misma entrega → `422` (`errors.entrega_id`).
- La entrega tiene que estar ya en el servidor (subida por el acopiador). Si no → `422`, no `404`,
  para que la app no lo confunda con un servidor sin este endpoint.
- RN-20: si la entrega está `EN_TRANSITO` o `LIQUIDADA`, el análisis se guarda como evidencia pero
  no cambia su estado ni aplica sanción.

**Desde la web**: la pantalla Calidad lista todos los análisis (con filtro "solo alertas") y el
administrador puede registrar uno para cualquier entrega de los últimos 14 días que no tenga
análisis y esté `Pendiente`, `Aceptada` o `Rechazada`.

---

## Fase 7 — Bajada del administrador

### `GET /api/v1/sync/bajada/administrador`

Para que las pantallas del administrador en la app (Panel de control, Centros de acopio, Asignar
ruta, Conciliación, Calidad, Liquidaciones y Reportes) muestren lo que registran **todos** los
acopiadores, no solo lo que se hizo en ese mismo teléfono. Antes de esta fase el administrador solo
bajaba el padrón de proveedores (`/api/proveedores`).

**Solo rol `ADMINISTRADOR`**. Cualquier otro rol → `403`. El administrador sigue sin acceso a
`/sync/bajada` (acopiador) y `/sync/bajada/productor` (productor).

**Por qué un endpoint propio**: por la misma razón que la Fase 5 — la respuesta no se filtra por
una persona sino que trae datos de todos los acopiadores, y tiene su propia ventana de primera
sincronización. Un celular con una versión anterior de la app nunca llama a esta ruta.

**Headers**
```
Authorization: Bearer 1|k3jH9s7dQeYxN2pR8mVzT4wA6bC1eFgH0iJkLmNoPqRs
Accept: application/json
```

**Query params**

| Param | Tipo | Requerido | Notas |
|---|---|---|---|
| `desde` | string ISO-8601 con offset | No | Ausente → primera sincronización. Presente → solo lo creado/modificado desde ese instante **inclusive** (misma regla de "mismo segundo" que la Fase 3). Formato inválido → `422`. |

**Qué se devuelve**

| Entidad | Primera sincronización (`desde` ausente) | Incremental (`desde` presente) |
|---|---|---|
| `acopiadores` | Lista completa (fichas `acopiadores`, con su centro). | **Siempre la lista completa**, haya cambiado o no: la tabla es chica y no tiene baja lógica, así que es la única forma de que el celular se entere de una ficha eliminada (el cliente reemplaza su lista entera). |
| `centros_acopio`, `precios_temporada`, `rangos_calidad` | Catálogo completo (mismo formato de la Fase 3). | Solo los modificados desde `desde`. |
| `rutas` | Las de **todos** los acopiadores con `fecha` dentro de los **últimos 30 días**, en cualquier estado, con sus paradas (mismo formato de la Fase 3). | Las que cambiaron ellas o alguna de sus paradas desde `desde`, sin límite de fecha. |
| `entregas` | Las de todos los acopiadores con `fecha` dentro de los últimos 30 días, en cualquier estado (mismo formato de la Fase 5). | Las con `actualizado_en >= desde`, sin límite de fecha (una corrección o liquidación de una entrega antigua llega igual). |
| `analisis_calidad` | Los de las entregas de la ventana. | Los con `actualizado_en >= desde`. |

**Ventana de 30 días** (`SyncController::DIAS_VENTANA_INICIAL_ADMINISTRADOR`): el panel muestra
el día y la semana de acopio en curso, y Liquidaciones la semana anterior; 30 días cubren eso sin
bajar meses de historial de todo el distrito en la primera conexión. El día de corte viaja en
`ventana_desde_fecha` (`null` en incrementales). El historial completo sigue en el panel web.

**No viaja aquí**: el padrón de proveedores (el administrador ya lo baja por `/api/proveedores`),
cuentas de usuario ni contraseñas, liquidaciones, pagos ni notificaciones.

**Rutas eliminadas en la web**: no se detectan en esta fase; una ruta borrada en la web sigue en
el celular del administrador. Las entregas no se borran nunca (se cancelan, y eso cambia
`actualizado_en`).

**En el cliente**: todo se guarda como ya sincronizado (no entra a la cola de envío) y nada de lo
que el celular tenga sin enviar se pisa: una entrega o un análisis local pendiente de subir (o
rechazado y sin resolver) se conserva, y una ruta con avance o edición local sin enviar también.
El cursor (`servidor_hasta`) se guarda **por usuario administrador**, separado de los de las
bajadas del acopiador y del productor.

**Respuesta `200 OK`**

```json
{
  "servidor_hasta": "2026-10-12T14:30:00-05:00",
  "ventana_desde_fecha": "2026-09-12",
  "acopiadores": [
    {
      "id": "3b1e7f2a-6d4c-4a9b-8e1f-2c5d7a9b3e0f",
      "nombre": "Juan Mamani",
      "centro_acopio_id": "9a8b7c6d-5e4f-3a2b-1c0d-9e8f7a6b5c4d",
      "vehiculo": "Motocarga",
      "sectores_asignados": ["Sector Norte"],
      "actualizado_en": "2026-09-14T08:00:00-05:00"
    }
  ],
  "centros_acopio": [ { "...": "mismo formato que la Fase 3" } ],
  "precios_temporada": [ { "...": "mismo formato que la Fase 3" } ],
  "rangos_calidad": [ { "...": "mismo formato que la Fase 3" } ],
  "rutas": [ { "...": "mismo formato que la Fase 3, con paradas" } ],
  "entregas": [ { "...": "mismo formato que la Fase 5" } ],
  "analisis_calidad": [
    {
      "id": "9c8b7a6d-5e4f-4a3b-8c2d-1e0f9a8b7c6d",
      "entrega_id": "5a6b7c8d-9e0f-4a1b-8c2d-3e4f5a6b7c8d",
      "tecnico_id": "1f2e3d4c-5b6a-4789-8a0b-c1d2e3f4a5b6",
      "fecha": "2026-10-12T08:15:00-05:00",
      "criterio_seleccion": "ALEATORIO",
      "origen_dato": "INGRESO_MANUAL",
      "firma_productor_presente": true,
      "resultado_tipo": "NORMAL",
      "resultado_densidad": "1.031",
      "resultado_acidez": "0.000",
      "resultado_grasa": "3.500",
      "resultado_proteina": "3.200",
      "resultado_lactosa": "4.600",
      "resultado_temperatura": "6.000",
      "resultado_ph": "6.700",
      "resultado_motivo": null,
      "resultado_valor_medido": null,
      "resultado_rango_min": null,
      "resultado_rango_max": null,
      "resultado_indicio": null,
      "resultado_porcentaje_agua": null,
      "actualizado_en": "2026-10-12T08:15:02-05:00"
    }
  ]
}
```

| Campo | Tipo | Notas |
|---|---|---|
| `servidor_hasta` | ISO-8601 con offset | Capturado antes de consultar; es el `desde` de la próxima petición. |
| `ventana_desde_fecha` | `Y-m-d` o `null` | Día de corte de la ventana de 30 días; `null` en incrementales. Informativo. |
| `acopiadores[].id` | UUID | Id de la ficha: el mismo `acopiador_id` de rutas y entregas. |
| `acopiadores[].sectores_asignados` | lista de string | Catálogo `sector`. |
| `analisis_calidad[].resultado_tipo` | enum | `NORMAL` \| `FUERA_DE_RANGO` \| `ADULTERADA` (como la Fase 6). |
| `analisis_calidad[].resultado_densidad` … `resultado_ph` | string decimal (3) o `null` | Solo `NORMAL`. |
| `analisis_calidad[].resultado_motivo`, `resultado_valor_medido`, `resultado_rango_min`, `resultado_rango_max` | enum / string decimal (3), o `null` | Solo `FUERA_DE_RANGO`. `resultado_motivo` usa el catálogo `estado_motivo_rechazo`. |
| `analisis_calidad[].resultado_indicio`, `resultado_porcentaje_agua` | string / string decimal (2), o `null` | Solo `ADULTERADA`. |

`entregas` y `analisis_calidad` vienen ordenados por fecha descendente; `rutas` por fecha ascendente.

**Errores**

| Código | Cuándo | Body ejemplo |
|---|---|---|
| `401` | Sin token válido | `{"message": "Unauthenticated."}` |
| `403` | Usuario autenticado no tiene rol `ADMINISTRADOR` | `{"message": "Este endpoint solo está disponible para el rol ADMINISTRADOR."}` |
| `422` | `desde` presente pero no es un ISO-8601 válido | `{"message": "The desde field must be a valid date.", "errors": {"desde": ["The desde field must be a valid date."]}}` |

---

## Fase 8 — Ventas desde la app (administrador)

**Solo rol `ADMINISTRADOR`** (otros roles → `403`) y **solo con conexión**: la app no guarda
ventas para mandarlas después, porque el stock y el número de comprobante se deciden en el
servidor en el momento. Registrar y anular usan los mismos casos de uso que la pantalla web de
Ventas (`RegistrarVenta`, `AnularVenta`). Una venta nunca se edita: solo se anula.

### `GET /api/v1/ventas/productos`

Todos los productos de venta, también los que no se pueden vender (`vendible: false`), para que
la app los muestre deshabilitados con su motivo.

```json
{
  "productos": [
    {
      "id": "…", "nombre": "Queso fresco", "unidad_medida": "UNIDAD", "unidad_etiqueta": "Unidad",
      "vendible": true, "estado_etiqueta": "Configurado", "stock": 30,
      "precio_unitario": "10.00", "precio_mayorista": "8.00", "cantidad_minima_mayorista": 5
    }
  ],
  "umbral_cliente_varios": "700.00"
}
```

Precio: si la cantidad TOTAL de un producto en la venta es `>= cantidad_minima_mayorista`, se
aplica `precio_mayorista`; si no, `precio_unitario`. La app lo usa solo para la vista previa: el
total que vale es el que devuelve el registro.

### `GET /api/v1/ventas`

Las 100 ventas más recientes (incluidas las anuladas), cada una con el formato de `venta` de abajo.

### `PUT /api/v1/ventas/{id}`

Registra una venta. Idempotente por id (lo genera la app): reenviar el mismo id devuelve la venta
ya registrada con `aplicado: false`, sin vender dos veces.

**Body** — cliente varios: sin campos de cliente. Con documento: `tipo_documento_cliente`
(`DNI` | `RUC`), `numero_documento_cliente` y `nombre_cliente` obligatorios, `direccion_cliente`
opcional. RUC → `FACTURA`; cualquier otro caso → `BOLETA`.
```json
{
  "tipo_documento_cliente": "RUC",
  "numero_documento_cliente": "20123456789",
  "nombre_cliente": "Bodega Central SAC",
  "lineas": [{ "producto_venta_id": "…", "cantidad": 6 }]
}
```

**Respuesta `200 OK`**
```json
{
  "venta": {
    "id": "…", "fecha": "2026-10-25T10:30:00-05:00", "tipo_comprobante": "FACTURA",
    "comprobante": "F001-000012", "tipo_documento_cliente": "RUC",
    "numero_documento_cliente": "20123456789", "nombre_cliente": "Bodega Central SAC",
    "direccion_cliente": null, "total": "48.00", "anulada": false, "motivo_anulacion": null,
    "fecha_anulacion": null, "registrada_por": "Administrador General",
    "lineas": [{ "producto_venta_id": "…", "nombre_producto": "Queso fresco", "cantidad": 6,
                 "precio_aplicado": "8.00", "tipo_precio": "MAYORISTA", "subtotal": "48.00" }]
  },
  "aplicado": true
}
```

**Errores `422`** (nunca `404`)
- `errors.lineas`: stock insuficiente (un mensaje por producto, p. ej. `"Queso fresco: pides 5 y hay 3."`),
  producto no configurado o inexistente. No se descuenta stock ni se consume correlativo.
- `errors.cliente`: reglas del dominio (DNI de 8 dígitos, RUC de 11, cliente varios hasta S/ 700).
- Validación de campos (`errors.nombre_cliente`, `errors.lineas.0.cantidad`, …).

### `POST /api/v1/ventas/{id}/anular`

Body `{ "motivo": "…" }` (obligatorio). Repone el stock y devuelve la venta anulada con el mismo
formato. Venta inexistente o ya anulada → `422` (`errors.venta`).

---

## Fase 9 — Reclamos del productor y sus pagos

### Bajadas
- `GET /api/v1/sync/bajada/productor` agrega:
  - `liquidaciones`: las suyas, cada una con **todos** sus `pagos` (`id`, `monto`, `fecha_hora`,
    `metodo_pago`). En incrementales vuelve una liquidación si cambió **o** si recibió un pago desde `desde`.
  - `reclamos`: los suyos (formato abajo).
- `GET /api/v1/sync/bajada/administrador` agrega `reclamos` de todos los productores. Primera
  sincronización: los de la ventana **más todos los pendientes**; incremental: los que cambiaron.

Formato de un reclamo:
```json
{
  "id": "…", "proveedor_id": "…", "proveedor_nombre": "Rosa Quispe",
  "tipo": "LITROS", "entrega_id": "…", "entrega_fecha": "2026-10-26",
  "liquidacion_id": null, "liquidacion_semana_inicio": null,
  "litros_registrados": "20.00", "litros_reclamados": "30.00",
  "justificacion": "Entregué 30 L, anotaron 20.", "tiene_foto": true,
  "fecha": "2026-10-26T08:10:00-05:00", "estado": "PENDIENTE",
  "respuesta": null, "resuelto_en": null, "actualizado_en": "2026-10-26T08:10:02-05:00"
}
```
`tipo`: `LITROS` | `CALIDAD` | `OTRO` (sobre una entrega) o `PAGO` (sobre una liquidación).
`estado`: `PENDIENTE` | `ACEPTADO` | `RECHAZADO`.

### `POST /api/v1/sync/reclamos/{id}` — solo `PRODUCTOR`

`multipart/form-data` (por la foto; PHP no lee archivos de un PUT multipart). Idempotente por id:
reenviar devuelve el mismo reclamo con `aplicado: false`.

Campos: `tipo`, `entrega_id` (LITROS/CALIDAD/OTRO) o `liquidacion_id` (PAGO), `litros_reclamados`
(obligatorio en LITROS, distinto de lo registrado), `justificacion` (obligatoria, máx. 1000),
`fecha` (ISO con offset), `foto` (opcional, imagen hasta 6 MB).

Respuesta `200`: `{ "reclamo": {…}, "aplicado": true }`.
Errores `422`: entrega/liquidación ajena o inexistente, ya hay un reclamo **pendiente** sobre lo mismo,
faltan litros o justificación.

### `POST /api/v1/reclamos/{id}/resolver` — solo `ADMINISTRADOR`, en línea

Body `{ "decision": "ACEPTAR" | "RECHAZAR", "respuesta": "…" }` (respuesta obligatoria).
Respuesta `200`: `{ "reclamo": {…}, "resumen": "…" }`.

Aceptar un reclamo de `LITROS` corrige `volumen_litros` de la entrega (el valor anterior queda en
`litros_registrados`) y, si esa semana ya tiene liquidación **sin pagos**, la recalcula. Si ya se
pagó, no se toca y `resumen` lo dice para ajustarlo a mano. Ya resuelto → `422` (`errors.reclamo`).

### `GET /api/v1/reclamos/{id}/foto`

La imagen de evidencia. La ve el `ADMINISTRADOR` o el productor dueño del reclamo; otro → `403`.

**Desde la web**: menú Operación → Reclamos (solo administrador), con filtro de pendientes,
detalle con la foto y botones Aceptar/Rechazar.

---

## Fase 10 — Pagos desde la app (encargado de pagos)

### `GET /api/v1/sync/bajada/pagos` — solo `ENCARGADO_PAGOS`
Query `desde` opcional (incremental). Respuesta:
```json
{
  "servidor_hasta": "2026-10-26T11:00:00-05:00",
  "ventana_desde_fecha": "2026-08-31",
  "proveedores": [ /* mismo formato que la bajada del acopiador */ ],
  "liquidaciones": [ /* mismo formato que la bajada del productor (Fase 9), con pagos */ ]
}
```
Primera vez: liquidaciones de los últimos 56 días. Incremental: las que cambiaron o recibieron un
pago. Cada pago trae `encargado_id` y `notas` (el historial del encargado filtra por su id).

### `PUT /api/v1/sync/pagos/{id}` — solo `ENCARGADO_PAGOS`
Body: `liquidacion_id`, `monto` (> 0), `fecha_hora` (ISO con offset), `metodo_pago`
(`EFECTIVO` | `DEPOSITO`), `notas` (opcional). Usa `RegistrarPago`, el mismo caso de uso que la
web; el encargado es siempre el usuario del token. Idempotente por id (`aplicado: false` al
reenviar). Liquidación inexistente → `422` (`errors.liquidacion_id`).

### Consulta de DNI/RUC para ventas — `GET /api/v1/clientes/consulta?tipo=DNI|RUC&numero=…`
Solo `ADMINISTRADOR`. Usa Decolecta (RENIEC/SUNAT) con el token de `DECOLECTA_TOKEN` en el `.env`
del servidor (nunca en la app). Respuestas cacheadas 30 días. Siempre `200`:
- `{ "disponible": true, "encontrado": true, "nombre": "…", "direccion": "…"|null, "advertencia": "…"|null }`
  (`advertencia` si un RUC no está ACTIVO/HABIDO; no bloquea la venta).
- `{ "disponible": true, "encontrado": false, "mensaje": "No se encontró ese documento." }`
- `{ "disponible": false, "encontrado": false, "mensaje": "…" }` sin token o si el servicio falló.

---

## Fase 11 — Rutas y liquidaciones del administrador desde la app (en línea)

Solo `ADMINISTRADOR`. En línea (sin cola), porque las reglas las decide el servidor: un proveedor
en una sola ruta vigente, un acopiador con una sola ruta en curso, el precio vigente de cada día.

### `PUT /api/v1/admin/rutas/{id}`
Crea o reemplaza la ruta (`GuardarRutaAcopio`, igual que la web). Body: `nombre`, `acopiador_id`,
`centro_sector_id`, `fecha` (`Y-m-d`), `paradas` en orden `[{ "proveedor_id": "…", "ubicacion_id": null }]`.
`422` (`errors.ruta`) si viola una regla, si está FINALIZADA o si el acopiador ya avanzó en ella
(editarla recrearía las paradas y perdería ese avance).

### `DELETE /api/v1/admin/rutas/{id}`
Borra una ruta sin avance. Con avance o FINALIZADA → `422`. Si ya no existe → `200` (reintento seguro).

### `POST /api/v1/admin/liquidaciones/generar`
Body `{ "semana_inicio": "Y-m-d" }` (cualquier día; se corrige al jueves). Usa
`GenerarLiquidacionesSemana` y responde `{ semana_inicio, generadas, errores: ["Nombre: motivo"],
liquidaciones: [ /* formato de la Fase 9, con pagos */ ] }`.

### Bajada del administrador (Fase 7) agrega
- `liquidaciones`: generadas en el servidor, con pagos (ventana/incremental como el resto).
- `rutas_ids_desde_fecha` y `rutas_ids`: TODOS los ids de rutas desde esa fecha, también en
  incrementales, para que el teléfono borre las que ya no existen en el servidor.

---

## Fase 12 — Inventario del administrador en la app (solo lectura)

`GET /api/v1/inventario` — solo `ADMINISTRADOR` (otro rol: 403). Lo mismo que la sección
Inventario de la web; la app guarda la última respuesta para verla sin señal. Decimales como texto.

```json
{
  "insumos": [{"id": "uuid", "nombre": "Leche cruda", "unidad": "L", "origen": "Acopio",
               "stock": "35.0000", "stock_minimo": "10.0000", "stock_bajo": false, "costo_unitario": "1.7000"}],
  "productos": [{"id": "uuid", "nombre": "Queso fresco", "unidad": "u", "vendible": true,
                 "estado_etiqueta": "Configurado", "stock": 3, "precio_unitario": "30.00",
                 "precio_mayorista": "25.00", "cantidad_minima_mayorista": 5}],
  "producciones": [{"id": "uuid", "codigo_lote": "L-7", "fecha": "2026-10-26", "responsable": "Admin",
                    "observaciones": null,
                    "lineas": [{"producto": "Queso fresco", "unidades": 3, "costo_total": "25.50", "anulada": false}]}]
}
```

- `insumos`: solo los activos. `productos`: todos (los no vendibles con su `estado_etiqueta`).
- `producciones`: las de los últimos 60 días, la más reciente primero.
- Vender sigue siendo `PUT /api/v1/ventas/{id}` (Fase 8) con el mismo stock.

## Fase 13 — Cambiar contraseña y una entrega por día en el servidor

`PUT /api/v1/auth/contrasena` — cualquier usuario autenticado. Cuerpo `{"actual": "...", "nueva": "..."}`.
- 200 `{"cambiada": true}`: se guarda con bcrypt y se revocan los demás tokens del usuario (sus otros
  celulares deben volver a entrar); el token de esta petición sigue válido.
- 422 con `errors.actual` (la actual no coincide) o `errors.nueva` (menos de 8 caracteres, sin letras
  o sin números, o igual a la actual). Límite: 10 intentos por minuto.
- En la web, el mismo cambio está en `/cuenta/contrasena` (cierra también las otras sesiones web).

`PUT /api/v1/sync/entregas/{id}` (Fase 4) ahora rechaza con **422** (`errors.proveedor_id`) una entrega
**nueva** de un proveedor que ya tiene ese día otra entrega no cancelada (RN-04). Reenviar o corregir
una entrega que ya existe no se bloquea, y una cancelada no cuenta.

## Fase 16 — Rutas: una por día

Un proveedor va en una sola ruta **por fecha** y un acopiador tiene una sola ruta **por fecha**; en otra
fecha sí, aunque la ruta anterior siga en curso (antes la regla era "una ruta en curso a la vez"). Las
rutas de días pasados que quedaron en curso se cierran solas (volumen = lo recogido, cierre 23:59 de
ese día) al abrir Rutas en la web, al guardar una ruta desde la app y a las 00:05 si hay cron.

## Fase 15 — Acopiadores desde la app (administrador, en línea)

`PUT /api/v1/admin/acopiadores/{id}` — crea o edita la ficha (mismo caso de uso que la web): `nombre`,
`centro_acopio_id`, `vehiculo` (Turbón|Motocarga), `sectores_asignados[]`. Al **crear**, `nombre_usuario`
(opcional) también crea su cuenta ACOPIADOR; la respuesta trae `cuenta: {usuario, contrasena_temporal}`
(la única vez que se ve) o `null`. Usuario repetido → 422 `errors.nombre_usuario`.

`DELETE /api/v1/admin/acopiadores/{id}` — elimina la ficha junto con su cuenta y sus sesiones, solo si
no tiene rutas ni entregas. Con historial → 422 `errors.acopiador` con el motivo. Si ya no existe →
200 igual (`{id, eliminado: true}`).

## Fase 14 — Generación de los datos (limpieza automática de la app)

Toda respuesta de `/api/*` trae el header `X-Datos-Generacion` (un UUID guardado en `estado_sistema`).
`php artisan acopio:vaciar-datos` lo renueva. La app guarda el último que vio: si cambia, borra su copia
local y cierra la sesión (las cuentas pudieron borrarse); si nunca vio uno, o es la respuesta del login,
borra los datos locales pero conserva las cuentas y la sesión, y la bajada trae todo de nuevo.

## Decisiones confirmadas (aprobadas antes de programar)

1. Bloqueo por cuenta → `423 Locked` (distinto de `401`).
2. `rutas` en frío (sin `desde`) = solo `EN_CURSO`.
3. `touch()` forzado en `RutaAcopioRepositorioEloquent::guardar()` — implementado.
4. `centros_acopio`/`precios_temporada`/`rangos_calidad` son catálogos globales, no filtrados
   por acopiador.

Implementado: Fase 2 (autenticación), Fase 3 (bajada incremental), Fase 4 (subida), Fase 5
(bajada del productor), Fase 6 (subida de análisis) y Fase 7 (bajada del administrador). Tests:
`tests/Feature/Api/V1/AuthApiTest.php`, `tests/Feature/Api/V1/SyncBajadaApiTest.php`,
`tests/Feature/Api/V1/SyncSubidaApiTest.php` (22), `tests/Feature/Api/V1/SyncBajadaProductorApiTest.php`
(13) y `tests/Feature/Api/V1/SyncBajadaAdministradorApiTest.php` (9).

Decisiones de la Fase 4 (tomadas al implementar, **pendientes de confirmar con el interesado**):

5. `aplicada: false` en vez de un error cuando el servidor ya tiene la entrega en un estado que
   la app no puede pisar.
6. Avance de ruta por `proveedor_id` y con la foto completa de la ruta, no por id de parada.
7. Aceptación al recibir: una entrega subida como `PENDIENTE` queda `Aceptada` en el servidor,
   igual que la app la marca en el celular al confirmarse la subida. Así las entregas de campo
   entran a las liquidaciones del panel web sin un paso manual que hoy no existe.

Decisiones de la Fase 5 (tomadas al implementar, **pendientes de confirmar con el interesado**):

8. Endpoint propio para el productor (`/sync/bajada/productor`) en vez de variar la respuesta de
   `/sync/bajada` según el rol.
9. Ventana de 90 días en la primera sincronización; sin límite de fecha en las incrementales.
10. El productor ve todas sus entregas, en cualquier estado (también canceladas y no recogidas).

---

## Verificación manual (curl)

Requiere el servidor local corriendo:

```bash
php artisan serve
# escucha en http://127.0.0.1:8000 por defecto
```

Y al menos un usuario `ACOPIADOR` en la base para probar `/sync/bajada` (el comando
`usuarios:crear-admin-prueba` del repo solo crea un `ADMINISTRADOR`, que no sirve para ese
endpoint). Créalo con tinker:

```bash
php artisan tinker --execute '
$centro = App\Infrastructure\Persistence\Eloquent\CentroAcopio::factory()->create(["nombre" => "Huata Centro"]);
$acopiador = App\Infrastructure\Persistence\Eloquent\Acopiador::factory()->create(["centro_acopio_id" => $centro->id]);
App\Infrastructure\Persistence\Eloquent\Usuario::factory()->acopiador($acopiador)->create([
    "nombre_usuario" => "acopiador1",
    "password" => "clave-secreta",
    "nombre_completo" => "Acopiador de Prueba",
]);
echo "listo\n";
'
```

### 1. Login correcto

```bash
curl -i -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"usuario":"acopiador1","contrasena":"clave-secreta","dispositivo":"curl-test"}'
```
Esperado: `200`, body con `token`, `token_type`, `usuario.rol = "ACOPIADOR"`. Guarda el token:

```bash
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"usuario":"acopiador1","contrasena":"clave-secreta","dispositivo":"curl-test"}' \
  | grep -o '"token":"[^"]*"' | cut -d'"' -f4)
echo "$TOKEN"
```

### 2. Contraseña incorrecta → 401

```bash
curl -i -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"usuario":"acopiador1","contrasena":"incorrecta","dispositivo":"curl-test"}'
```

### 3. Campos faltantes → 422

```bash
curl -i -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"usuario":"acopiador1"}'
```

### 4. Bajada completa (primera sincronización, sin `desde`)

```bash
curl -i -X GET http://127.0.0.1:8000/api/v1/sync/bajada \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```
Esperado: `200`, body con `servidor_hasta` y las 5 listas (`rutas`, `proveedores`,
`centros_acopio`, `precios_temporada`, `rangos_calidad`). Copia el valor de `servidor_hasta`
de la respuesta para el siguiente paso.

### 5. Bajada incremental (con `desde`)

```bash
curl -i -G http://127.0.0.1:8000/api/v1/sync/bajada \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  --data-urlencode "desde=2026-09-22T08:00:00-05:00"
```

### 6. Sin token → 401

```bash
curl -i -X GET http://127.0.0.1:8000/api/v1/sync/bajada -H "Accept: application/json"
```

### 7. Rol no permitido en bajada → 403

Repite el login con un usuario `ADMINISTRADOR` (p. ej. el creado por
`usuarios:crear-admin-prueba`, usuario `admin` / contraseña `admin`), toma su token, y:

```bash
curl -i -X GET http://127.0.0.1:8000/api/v1/sync/bajada \
  -H "Authorization: Bearer $TOKEN_ADMIN" \
  -H "Accept: application/json"
```

### 8. `desde` con formato inválido → 422

```bash
curl -i -G http://127.0.0.1:8000/api/v1/sync/bajada \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  --data-urlencode "desde=no-es-una-fecha"
```

### 9. Logout

```bash
curl -i -X POST http://127.0.0.1:8000/api/v1/auth/logout \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```
Esperado: `200`. Repetir con el mismo `$TOKEN` después de esto debe dar `401` en cualquier
endpoint de `/sync/*`.

### 10. Subir una entrega (Fase 4)

Necesita una ruta `EN_CURSO` del acopiador con al menos un proveedor (créala desde el panel web,
menú Rutas). Toma de la bajada (paso 4) un `proveedor_id`, el `acopiador_id` y un
`centro_acopio_id`, y genera un UUID para la entrega:

```bash
ENTREGA_ID=$(uuidgen | tr 'A-Z' 'a-z')
curl -i -X PUT "http://127.0.0.1:8000/api/v1/sync/entregas/$ENTREGA_ID" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"proveedor_id":"<PROVEEDOR_ID>","acopiador_id":"<ACOPIADOR_ID>","centro_acopio_id":"<CENTRO_ID>","fecha":"2026-10-12","turno":"MANANA","volumen_litros":"24.50","cantidad_porongos":2,"estado_tipo":"PENDIENTE"}'
```
Esperado: `200` con `"aplicada": true`. Repetir el mismo comando: `200` otra vez y **una sola**
fila en `entregas`.

### 11. Subir el avance y el cierre de una ruta (Fase 4)

```bash
curl -i -X PUT "http://127.0.0.1:8000/api/v1/sync/rutas/<RUTA_ID>/avance" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"paradas":[{"proveedor_id":"<PROVEEDOR_ID>","estado_parada":"VISITADO"}],"cierre":null}'
```
Esperado: `200`, `"estado": "EN_CURSO"` y la parada en `VISITADO`. Con
`"cierre":{"volumen_descargado_litros":"182.50","fecha_hora_cierre":"2026-10-12T11:40:00-05:00"}`
la ruta pasa a `FINALIZADA`.

### 12. Bajada del productor (Fase 5)

Necesita un usuario `PRODUCTOR` vinculado a un proveedor (panel web → Usuarios) con al menos una
entrega. Inicia sesión con él como en el paso 1 y guarda su token en `$TOKEN_PRODUCTOR`:

```bash
curl -i -X GET http://127.0.0.1:8000/api/v1/sync/bajada/productor \
  -H "Authorization: Bearer $TOKEN_PRODUCTOR" \
  -H "Accept: application/json"
```
Esperado: `200` con `proveedor`, `centros_acopio` y solo las `entregas` de ese proveedor. Con el
token de un `ACOPIADOR` o `ADMINISTRADOR` → `403`.

### 13. Bajada del administrador (Fase 7)

Inicia sesión con un usuario `ADMINISTRADOR` como en el paso 1 y guarda su token en `$TOKEN_ADMIN`:

```bash
curl -i -X GET http://127.0.0.1:8000/api/v1/sync/bajada/administrador \
  -H "Authorization: Bearer $TOKEN_ADMIN" \
  -H "Accept: application/json"
```
Esperado: `200` con `acopiadores`, `centros_acopio`, `rutas`, `entregas` y `analisis_calidad` de
todos los acopiadores (últimos 30 días). Con el token de cualquier otro rol → `403`.
