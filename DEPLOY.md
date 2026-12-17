# Despliegue a Hostinger (hosting compartido)

Guía para subir AcopioLeche a Hostinger (plan Premium, con SSH y Composer) usando el paquete
que genera `scripts/empaquetar.sh`. No cubre lógica de negocio: solo los pasos de servidor.

## Antes de la primera subida (una sola vez)

En hPanel, antes de tocar nada del código:

- **Versión de PHP**: el proyecto exige `^8.3` (ver `composer.json`). En hPanel → PHP
  Configuration, elige **8.5** si está disponible (es la que se usa en desarrollo); si el plan
  no ofrece 8.5, usa la versión 8.3+ más alta disponible y avísame para confirmar que no hay
  ninguna diferencia relevante.
- **Extensiones PHP**: en la misma pantalla de PHP Configuration, confirma que estén
  **activas** `gd` y `zip` (las usan `phpoffice/phpspreadsheet` y `dompdf` para los reportes
  Excel/PDF). El resto (`mbstring`, `pdo_mysql`, `xml`, `curl`, `fileinfo`, etc.) suele venir
  activo por defecto, pero revísalas si algo falla más adelante con un error de extensión.
- **Base de datos MySQL**: crea la base y el usuario desde hPanel → Bases de datos, y anota
  host/nombre/usuario/contraseña — los vas a necesitar para el `.env`.
- **Dominio → carpeta de la app**: sube el código FUERA de `public_html` (por ejemplo en
  `~/acopio-web/`) y configura el **Document Root** del dominio para que apunte a
  `~/acopio-web/public` (hPanel → Dominios → tu dominio → Document Root personalizado). Esto
  evita el truco de reescribir `index.php` y es la forma recomendada para Laravel en hosting
  compartido. Si tu plan no permite elegir un Document Root personalizado, dímelo antes de
  continuar — hace falta un ajuste distinto.

## 1. Generar el paquete (en tu máquina)

```bash
scripts/empaquetar.sh
```

Corre los tests, compila los assets con `npm run build` y arma
`../deploy/acopio-web-AAAAMMDD-HHMM.zip` sin `vendor/`, `node_modules/`, `.env`, datos de
demostración ni backups de base de datos. Se detiene solo si algo falla. Al final imprime el
listado completo del zip para que lo revises antes de subirlo.

Sube ese `.zip` al servidor por SFTP/SCP a una carpeta temporal (no directamente sobre
`~/acopio-web/`), por ejemplo `~/uploads/`.

## 2. Primera subida

Por SSH, en el servidor:

```bash
mkdir -p ~/acopio-web
cd ~/acopio-web
unzip -q ~/uploads/acopio-web-AAAAMMDD-HHMM.zip -d .

cp .env.production.example .env
nano .env   # completa DB_*, APP_URL (https://tu-dominio), COMPROBANTE_* con los datos reales

php artisan key:generate --force

composer2 install --no-dev --optimize-autoloader

php artisan migrate --force

# --force es obligatorio: en producción, db:seed pide confirmación interactiva sin importar
# el seeder, y por SSH no hay quién responda esa pregunta.
php artisan db:seed --class=ProduccionSeeder --force

# Primera cuenta ADMINISTRADOR. Reutiliza el comando existente (no hay uno nuevo
# "acopio:crear-admin"): genera y muestra la contraseña temporal UNA sola vez — anótala ahí
# mismo, no se puede volver a mostrar.
php artisan usuarios:crear-admin tu_usuario "Nombre Completo"
```

**Iniciar sesión con la contraseña temporal y cambiarla de inmediato por una contraseña
fuerte. No reutilizar la temporal.** Hoy la aplicación no tiene ninguna pantalla para elegir tu
propia contraseña — ni de autoservicio ni desde "Restablecer contraseña" en Usuarios, que
también genera otra contraseña temporal aleatoria en vez de dejar escribir una — así que por
ahora esto queda como una advertencia operativa, no como un paso ejecutable en la app (ver
"Pendientes fuera de esta guía").

```bash
php artisan storage:link

# Permisos de escritura para el servidor web (ajusta el usuario/grupo según tu plan; en la
# mayoría de Hostinger no hace falta chown, solo confirmar que el propio usuario SSH sea dueño):
chmod -R 775 storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Nunca ejecutes `db:seed --class=RecetaDemoSeeder` ni `--class=DemoOperacionSeeder` en
producción: ambos se niegan a correr si `APP_ENV=production` (ver seeders), pero de todas
formas no tienen ningún motivo para correr ahí.

**Verifica antes de dar por cerrada la primera subida:**
- `https://tu-dominio/up` responde 200 (health check de Laravel).
- La página de login carga en `https://` sin avisos de contenido mixto (confirma que
  `trustProxies` está detectando bien el proxy HTTPS de Hostinger).
- Puedes iniciar sesión con la cuenta recién creada y llegar al dashboard.
- Provocar 3 intentos fallidos de login bloquea la cuenta temporalmente (confirma el límite de
  intentos, ya implementado en el dominio).

## 3. Actualizaciones

Repite el paso 1 para generar un `.zip` nuevo y súbelo a `~/uploads/`. Luego, en el servidor:

```bash
php artisan down --secret="una-frase-larga-que-solo-tu-conozcas"

mkdir -p ~/uploads/release-tmp
unzip -q ~/uploads/acopio-web-AAAAMMDD-HHMM.zip -d ~/uploads/release-tmp

# Sincroniza el código nuevo sobre la app en producción SIN tocar storage/, .env ni el enlace
# de storage público, y borrando del lado del servidor cualquier archivo que ya no exista en
# el paquete nuevo (evita que se acumulen archivos viejos/renombrados).
rsync -a --delete \
    --exclude='storage' \
    --exclude='.env' \
    --exclude='public/storage' \
    ~/uploads/release-tmp/ ~/acopio-web/

rm -rf ~/uploads/release-tmp

cd ~/acopio-web
# --no-scripts + package:discover a mano: el PHP del hosting tiene `proc_open` deshabilitado y el
# script automático de Composer falla con "The Process class relies on proc_open".
composer2 install --no-dev --optimize-autoloader --no-scripts
php artisan package:discover --ansi
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan up
```

Si tu plan no tiene `rsync` disponible por SSH (`which rsync` para confirmar), avísame y
armamos la variante con `unzip -o` + borrado manual de carpetas conocidas — es más frágil
porque hay que mantener a mano la lista de qué borrar antes de extraer.

El `.env` del servidor nunca se toca: el paquete nunca lo incluye (solo trae
`.env.production.example` de referencia), así que una actualización jamás lo sobrescribe.

## Revisar los logs

Con `LOG_STACK=daily` (ver `.env.production.example`), los logs quedan en
`storage/logs/laravel-AAAA-MM-DD.log` (uno por día, se purgan solos después de 14 días) en vez
de un único `laravel.log` que crece sin límite. Para ver el de hoy:

```bash
tail -f ~/acopio-web/storage/logs/laravel-$(date +%Y-%m-%d).log
```

`LOG_LEVEL=error` en producción, así que ahí solo vas a ver errores reales, no el detalle de
cada request como en local.

## Pendientes fuera de esta guía

- **Cambio de contraseña obligatorio en el primer login (decidido posponer).** Analizado (ver
  conversación) pero no implementado a propósito. Hoy no existe ninguna pantalla para que un
  usuario elija su propia contraseña: ni de autoservicio (perfil/mi cuenta) ni desde
  "Restablecer contraseña" en Usuarios, que también genera una contraseña temporal aleatoria
  en vez de dejar escribir una — ver `app/Application/Usuarios/{CrearUsuario,
  RestablecerContrasena}.php`. Mientras tanto, cualquier contraseña temporal queda utilizable
  indefinidamente si nadie la cambia a mano.
