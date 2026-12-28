# Copias de seguridad

Este documento explica qué se respalda, cómo se hacen las copias, cómo se
prueban y cómo se restaura el sistema si algo se pierde.

## Qué se respalda

Cada respaldo es un archivo `.zip` con:

| Archivo | Contenido |
|---|---|
| `db.sql.gz` | Volcado completo de la base de datos (`mysqldump` comprimido con gzip) |
| `env.txt` | El archivo `.env` (tiene `APP_KEY`, credenciales de base de datos y correo) |
| `storage/app/...` | Los archivos subidos (hoy está vacío, pero se incluye por si crece) |
| `manifiesto.json` | Fecha, commit de git, nombre de la base, tablas, filas clave y SHA-256 del SQL |

**No se respaldan:** `vendor/`, `node_modules/`, caché de vistas, logs ni las
tablas efímeras (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`, `password_reset_tokens`). Al no venir las sesiones, una
restauración no revive sesiones de nadie.

El código se respalda en GitHub; el manifiesto anota el commit exacto del respaldo.

## Cómo se crea

```
php artisan respaldo:crear
```

- Se guarda en `storage/app/respaldos/` (fuera de `public/`), con nombre
  `respaldo_AAAA-MM-DD_HHMMSS.zip`.
- Usa `mysqldump --single-transaction` (no bloquea el trabajo del día) y mete la
  contraseña en un archivo temporal de credenciales, no en la línea de comandos.
- Verifica el volcado (que tenga tablas y la marca final de `mysqldump`) y que el
  zip abra antes de darlo por bueno. Si algo falla, no deja archivo a medias,
  escribe el error en el log y devuelve código distinto de cero.
- Aplica la retención: guarda las últimas **7 diarias, 4 semanales y 6
  mensuales**; la más reciente se guarda siempre. Los archivos que no cumplen el
  patrón no se tocan.
- Opcional: si defines `RESPALDO_CORREO_AVISO` y hay SMTP configurado, avisa por
  correo cuando falla.

### Cuándo corre

En `routes/console.php`:

- `respaldo:crear` — todos los días a las **02:00**.
- `respaldo:estado` — a las **02:30** (control de que el de las 02:00 quedó).

Necesitan el cron de Laravel en el servidor:

```
* * * * * cd /ruta/de/la/app && php artisan schedule:run >> /dev/null 2>&1
```

En desarrollo no hace falta cron: se ejecuta a mano o con `php artisan schedule:work`.

### Configuración (`.env`, todo opcional)

| Variable | Para qué |
|---|---|
| `RESPALDO_DIRECTORIO` | Carpeta de destino (por defecto `storage/app/respaldos`) |
| `RESPALDO_MYSQLDUMP` | Ruta del binario `mysqldump` (si no se detecta solo) |
| `RESPALDO_MYSQL` | Ruta del binario `mysql` (para el ensayo de restauración) |
| `RESPALDO_DIARIOS` / `RESPALDO_SEMANALES` / `RESPALDO_MENSUALES` | Retención (7 / 4 / 6) |
| `RESPALDO_CORREO_AVISO` | Correo para avisar de un fallo o de un respaldo viejo |
| `RESPALDO_MAX_HORAS` | Antigüedad máxima aceptable antes de avisar (26 h) |

Si no se configuran las rutas de los binarios, se buscan en las ubicaciones
conocidas: `C:\xampp\mysql\bin\` y Laragon en Windows; `/usr/bin/`,
`/usr/local/bin/`, `/usr/local/mysql/bin/` y `/usr/local/mariadb/bin/` en Linux.

## Control de estado

```
php artisan respaldo:estado
```

Muestra el último respaldo y su antigüedad. Devuelve código 1 si no hay ninguno
o si el último tiene más de `RESPALDO_MAX_HORAS` (26 por defecto). Así un cron
o un monitor pueden avisar cuando un día el respaldo no se hizo.

## Ensayo de restauración (sin tocar la base real)

```
php artisan respaldo:probar
```

1. Toma el último respaldo (o el que indiques con `--archivo=`).
2. Crea una base temporal `<base-de-la-app>_restauracion`.
3. Importa el SQL con el cliente `mysql`.
4. Comprueba que existan las tablas base (`users`, `migrations`, `animales`) y
   cuenta sus filas.
5. **Borra la base temporal al terminar** (salvo que pases `--conservar`).

Por seguridad el nombre de la base temporal tiene que terminar en
`_restauracion`, para que nadie sobrescriba por error la base de producción.
Se recomienda correrlo una vez al mes y antes de cada despliegue importante.

> Resultado medido en desarrollo (27/12/2026): respaldo de 1,14 MB; restauración
> de **38 tablas**; `users` 6 filas, `animales` 17 filas, `migrations` 39; base
> temporal borrada al final.

## Restauración total (servidor nuevo o base perdida)

1. **Tener el código**: clonar el repositorio o desplegar el commit que diga el
   `manifiesto.json`, y ejecutar `composer install --no-dev --optimize-autoloader`.
2. **Descomprimir el respaldo** en una carpeta temporal.
3. **Crear la base** (misma configuración que producción) e importar:
   ```
   gzip -dc db.sql.gz | mysql -u usuario -p nombre_base
   ```
   En Windows con XAMPP:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root -p nombre_base < db.sql
   ```
   (Primero se descomprime `db.sql.gz` a `db.sql`.)
4. **Recuperar `.env`**: copiar `env.txt` del respaldo a `.env` (ya trae el
   `APP_KEY` original; si se restaura en otro servidor, ajustar `DB_*`,
   `APP_URL` y `MAIL_*`). Luego `php artisan config:clear`.
5. **Recuperar archivos**: copiar el contenido de `storage/app/` del respaldo.
6. **Migraciones**: si el código es más nuevo que la copia, `php artisan migrate --force`.
7. **Permisos y caché**: `php artisan storage:link` (si se usa), asegurar escritura
   en `storage/` y `bootstrap/cache`, `php artisan optimize:clear`.
8. **Comprobar**: iniciar sesión, abrir `/dashboard`, `/compras`, `/auditoria`,
   y correr `php artisan respaldo:estado`.

### Restaurar sobre la misma base (reemplazarla)

1. `php artisan down` para poner mantenimiento.
2. **Hacer un respaldo fresco antes** (por si acaso): `php artisan respaldo:crear`.
3. Descomprimir e importar el SQL sobre la base actual.
4. `php artisan up`.

## Seguridad de las copias

- La carpeta por defecto está fuera de `public/` y no es servible por la web;
  además está en `.gitignore`.
- El `.zip` contiene el `.env` (con `APP_KEY` y contraseñas): **trátalo como
  material sensible**. Restringe permisos de la carpeta (`chmod 700` en Linux) y
  no lo dejes en el escritorio ni en repositorios.
- Copia externa (pendiente de definir destino): se recomienda `rclone` hacia un
  servicio en la nube, con cifrado antes de salir del servidor, y comprobar con
  `rclone check`. Una copia en el mismo disco **no** es un respaldo completo.
- La contraseña de `APP_KEY`/cifrado no se guarda dentro de la carpeta de
  respaldos.

## Problemas comunes

| Síntoma | Causa y solución |
|---|---|
| `No se encontro mysqldump` / `mysql` | Define `RESPALDO_MYSQLDUMP` / `RESPALDO_MYSQL` en `.env` con la ruta completa |
| `mysqldump fallo: Access denied` | Revisa `DB_USERNAME`/`DB_PASSWORD` del `.env`; el usuario necesita `SELECT` y `LOCK TABLES`/`SHOW VIEW` según permisos |
| `El volcado esta incompleto` | `mysqldump` se cortó (disco lleno, proceso terminado) |
| `La base de prueba no puede ser la misma` | Usa `--base` con un nombre terminado en `_restauracion` |
| `mysql fallo: Access denied ... CREATE DATABASE` | El usuario no tiene permiso de crear bases; usa un usuario con `CREATE`/`DROP` para el ensayo o restaura a mano |
| El respaldo no aparece | Revisa `RESPALDO_DIRECTORIO` y que el cron lo esté ejecutando (`respaldo:estado`) |

## Pruebas automáticas

`tests/Feature/RespaldoTest.php` cubre:

- Retención: conserva recientes, borra viejas y no toca archivos ajenos.
- Estado: falla sin respaldo, falla si es viejo, pasa si está al día.
- Creación: zip con `db.sql.gz`, `manifiesto.json` y `env.txt`; SQL completo con
  la marca de `mysqldump`; SHA-256 cuadrado; tablas correctas; las efímeras
  excluidas.
- Ensayo de restauración real en una base temporal y borrado de la temporal.
- Rechazo de un nombre de base que no termine en `_restauracion`.

Si `mysqldump`/`mysql` no están instalados en el entorno, las pruebas que los
necesitan se saltan solas.
