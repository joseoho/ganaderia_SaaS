# Guía de despliegue en producción

Aplicación: **Ganadería SaaS** (Laravel 12). Multi-tenant real: varias ganaderías
en la misma instalación, con datos aislados a nivel de framework.

Esta guía se ha redactado a partir del estado verificado del repositorio, no de
suposiciones. Cada requisito marcado como obligatorio se ha comprobado.

---

## 1. Requisitos del servidor

| Componente | Requisito | Por qué |
|---|---|---|
| **PHP** | **8.3 o superior** (verificado en 8.4.24) | `maennchen/zipstream-php` (dependencia de PhpSpreadsheet) exige `php-64bit ^8.3`. Con PHP 8.2 **la instalación de Composer falla** |
| Extensiones PHP | `mbstring`, `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `dom`, `xml`, `intl`, `bcmath` | Uso general del framework |
| **`gd`** | **Obligatoria** | Generación de códigos QR (`simplesoftwareio/simple-qrcode`) |
| **`zip`** | **Obligatoria** | Importación/exportación de Excel (`maatwebsite/excel`) |
| Composer | 2.x | |
| MySQL / MariaDB | **MariaDB 10.11 LTS** o MySQL 8.4 | Colación `utf8mb4_unicode_ci`. No se ha probado SQLite ni PostgreSQL |
| Node.js | 20+ (solo para compilar el frontend) | Vite 7 |

> `gd` y `zip` no son opcionales. En el entorno de desarrollo original estaban
> **desactivadas** en XAMPP, así que ni el QR ni la importación de Excel podían
> funcionar aunque la aplicación arrancara.

---

## 2. Base de datos

El esquema lo crean **las migraciones**. No se importa ningún volcado.

```sql
CREATE DATABASE ganaderia_saas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Usuario con permisos minimos sobre ESA base (no root)
CREATE USER 'ganaderia'@'localhost' IDENTIFIED BY '<clave-fuerte>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON ganaderia_saas.* TO 'ganaderia'@'localhost';
FLUSH PRIVILEGES;
```

Después:

```bash
php artisan migrate --force      # crea las 28 tablas
php artisan db:seed --force      # OPCIONAL: datos de demostración
```

**Nunca ejecutar `migrate:fresh` en producción**: elimina todas las tablas.

---

## 3. Variables de entorno de producción

Partir de `.env.example` y ajustar. Valores **obligatorios**:

```dotenv
APP_NAME="Ganaderia SaaS"
APP_ENV=production
APP_DEBUG=false                 # imprescindible: no exponer trazas
APP_URL=https://midominio.com
APP_KEY=                        # php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ganaderia_saas
DB_USERNAME=ganaderia
DB_PASSWORD=<clave-fuerte>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true      # solo enviar la cookie por HTTPS
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=true

LOG_LEVEL=warning               # no registrar debug en produccion
QUEUE_CONNECTION=database
CACHE_STORE=database
```

> El archivo `.env` **no se versiona** (está en `.gitignore`). Debe crearse en el
> servidor y no compartirse. `APP_DEBUG=true` en producción expone trazas con
> datos de la base y de la sesión.

---

## 4. Pasos de despliegue

```bash
git pull origin main

composer install --no-dev --optimize-autoloader
npm ci && npm run build          # genera public/build (las vistas usan @vite)

php artisan migrate --force
php artisan optimize             # config + rutas + vistas en caché
php artisan storage:link
```

Permisos de escritura para el usuario del servidor web:

```
storage/            (recursivo)
bootstrap/cache/    (recursivo)
```

Si se cambia cualquier valor de `.env`: `php artisan optimize:clear` y volver a
`php artisan optimize`.

---

## 5. Procesos en segundo plano

| Proceso | Comando | Necesario para |
|---|---|---|
| Cola de trabajos | `php artisan queue:work --tries=3 --timeout=120` | Envíos y tareas diferidas (`QUEUE_CONNECTION=database`) |
| Planificador | `* * * * * cd /ruta && php artisan schedule:run >> /dev/null 2>&1` | Tareas programadas |

La cola debe estar supervisada (systemd o Supervisor) para que se reinicie si
cae. **Actualmente la aplicación no define tareas programadas**: el planificador
queda preparado para cuando se añadan.

---

## 6. Copias de seguridad

```bash
# Diaria, con retencion de 14 dias
mysqldump --single-transaction --routines --triggers \
  -u ganaderia -p ganaderia_saas | gzip > /backups/ganaderia_$(date +%F).sql.gz
```

Respaldar también: `.env`, `storage/app/` (archivos subidos) y `public/build/`
(se puede regenerar).

**Verificar la restauración** de vez en cuando en una base de prueba: una copia
que nunca se ha restaurado no es una copia.

---

## 7. Reversión (rollback)

```bash
git checkout <commit-o-etiqueta-anterior>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate:rollback --force   # solo si el despliegue añadio migraciones
php artisan optimize
```

Antes de revertir migraciones, tener claro si se pierden datos de columnas
nuevas. Para cambios de esquema delicados, preferir restaurar la copia.

---

## 8. Verificación después de desplegar

```bash
curl -I https://midominio.com/up      # debe responder 200
```

Y en el navegador: `/login`, entrar con un usuario real y recorrer los listados.
Los 20 índices de módulo están verificados como correctos en el entorno de
desarrollo (`/animales`, `/potreros`, `/ventas`, `/reportes`, `/importar`…).

Pruebas funcionales concretas recomendadas:

1. **Aislamiento multi-tenant** (lo más importante): entrar con un usuario de la
   ganadería A y comprobar que no ve nada de la B. Además, intentar abrir por URL
   un registro de la otra ganadería: debe dar **404**.
2. **Edición**: modificar un potrero, una venta y un tratamiento. Deben guardar
   (hubo un fallo que devolvía 403 en 7 módulos; está corregido y cubierto por
   tests).
3. **QR**: abrir `/animales/etiquetas` y generar una etiqueta (requiere `gd`).
4. **Excel**: importar un CSV de animales de menos de 5000 filas (requiere `zip`).

---

## 9. Checklist de seguridad

- [ ] `APP_DEBUG=false` y `APP_ENV=production`
- [ ] HTTPS con certificado válido; `SESSION_SECURE_COOKIE=true`
- [ ] `APP_KEY` generada en el servidor y **no** compartida
- [ ] Usuario de base de datos con permisos mínimos (no root)
- [ ] `.env` fuera del repositorio y sin permisos de lectura para terceros
- [ ] Copias de seguridad automáticas y **restauración probada**
- [ ] Cola supervisada con reinicio automático
- [ ] `LOG_LEVEL=warning` o superior
- [ ] Rate limiting del login activo (Laravel UI lo aplica: 5 intentos/minuto)
- [ ] Acceso al servidor restringido por clave SSH, no por contraseña

---

## 10. Notas específicas de este proyecto

- **Multi-tenant**: el aislamiento lo aplica un `TenantScope` global sobre los 18
  modelos de negocio. Si se añade un modelo nuevo con `inquilino_id`, **debe**
  usar el trait `App\Models\Concerns\BelongsToTenant`; hay un test que lo exige.
- **Portal de clientes**: si se activa un portal público, recordar que las rutas
  protegidas llevan el middleware `tenant` **después** de `auth`.
- **Datos de demostración**: `--seed` crea dos ganaderías con usuarios
  `admin@ganaderia.test` y `admin@esperanza.test` (contraseña `password`). **No
  ejecutar el seeder en producción**, o cambiar esas credenciales de inmediato.
- **Pendientes conocidos**: ninguno de los documentados en
  `docs/auditoria_fase3.md`. El registro público funciona (crea la ganadería y
  su administrador) y la portada `/` redirige al panel o al login.

---

## Anexo: proxy inverso y HTTPS

Si la aplicación queda detrás de un proxy inverso (nginx, balanceador,
Cloudflare), definir en el `.env` del servidor:

```dotenv
TRUSTED_PROXIES=10.0.0.1,10.0.0.2     # o "*" si el proxy es de confianza plena
```

Sin esto, Laravel no ve las cabeceras `X-Forwarded-Proto` y puede generar URLs
`http://` y cookies no seguras aunque el usuario esté en `https://`. Está
desactivado por defecto a propósito: si la aplicación está expuesta
directamente, confiar en cualquier proxy permitiría falsear la IP y el esquema.
---

## Anexo: altas, roles y registro publico

### Quien puede hacer que

| Rol | Puede |
|---|---|
| **administrador** | Todo, incluido **borrar** registros y dar de alta al equipo |
| **operario** | El dia a dia: registrar, editar, importar, consultar. **No borra** |

El limite se aplica en un middleware por el nombre de la ruta
(`*.destroy` + verbo DELETE), asi que cualquier modulo que se anada en el futuro
queda protegido sin tocar su controlador. Ante un rol vacio o desconocido se
**deniega**.

### Alta de una ganaderia (via por defecto, registro cerrado)

```bash
php artisan ganaderia:ganaderia "Ganaderia La Esperanza" jefe@ejemplo.com
```

Crea la ganaderia y su administrador en una transaccion y muestra la contrasena
generada una sola vez. Opciones: `--persona="Nombre Apellido"`,
`--password=...`, `--sin-verificar`.

En Windows, para no pelearse con la version de PHP (el proyecto pide 8.4 y el
`php` del PATH suele ser el 8.2 de XAMPP), hay un envoltorio que ademas pide los
datos y comprueba que MariaDB este arriba:

```bat
scripts\crear-finca.bat
scripts\crear-finca.bat /q "Finca El Roble" dueno@correo.com   :: sin preguntas
scripts\crear-finca.bat /demo                                  :: con datos de ejemplo
```

### Finca nueva con datos de ejemplo (`--demo`)

Una finca vacia no se puede enseñar: el dueño abre el panel, ve ceros y no
entiende que compro. Con `--demo` (o `/demo` en el script) nace con potreros,
6 animales, produccion de leche y carne, sanidad, inventario y finanzas.

```bash
php artisan ganaderia:ganaderia "Finca El Roble" dueno@correo.com --demo
```

La finca queda marcada (`inquilinos.es_demo`) y el panel enseña un aviso con el
boton **Borrar datos de ejemplo**: al pulsarlo se borran los datos de negocio de
esa ganaderia (animales, potreros, produccion, finanzas) y se apaga el aviso. Las
cuentas de usuario no se tocan. Una finca que no es demo no muestra el aviso y no
se puede vaciar (responde 404), y solo el administrador puede hacerlo.

El correo del administrador queda verificado: la cuenta la aprovisiona el
operador de la plataforma y entrega la contrasena en mano. Si se prefiere que la
confirme el propio dueno, usar `--sin-verificar` en el comando de artisan.

### Alta de un trabajador dentro de una ganaderia

```bash
php artisan ganaderia:usuario trabajador@ejemplo.com "Nombre Apellido" --inquilino=3
php artisan ganaderia:rol trabajador@ejemplo.com administrador
php artisan ganaderia:usuarios          # listado con ganaderia y rol
```

### Registro publico (auto-servicio)

**Viene cerrado** (`REGISTRO_PUBLICO=false`): `/register` responde 404 y el
login no ofrece crear cuenta. Motivo: sin correo configurado, quien se registra
no puede verificar su cuenta y se queda fuera, y sin limite de altas la puerta
queda abierta al spam.

Para abrirlo, en el `.env` del servidor:

```dotenv
REGISTRO_PUBLICO=true
```

y **asegurate antes de que el correo funciona**. Con el registro abierto, cada
alta crea su propia ganaderia y queda como su administrador, y las peticiones van
limitadas a 10 por minuto.

### Verificacion de correo

Es **obligatoria para entrar al panel** (`User` implementa `MustVerifyEmail` y las
rutas del panel llevan el middleware `verified`). Quien se registra cae en
`/email/verify`, y desde ahi puede reenviarse el enlace.

Tres cosas que tienen que estar bien en el servidor o nadie podra entrar:

```dotenv
# 1. El correo tiene que salir de verdad (aqui un ejemplo con SMTP)
MAIL_MAILER=smtp
MAIL_HOST=smtp.tu-proveedor.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-responder@tudominio.com"

# 2. APP_URL tiene que ser la direccion REAL: el enlace de verificacion se
#    firma con ella. Si dice localhost, el enlace no abre desde el correo.
APP_URL=https://tudominio.com
```

3. El proveedor de correo debe aceptar el remitente y no marcarlo como spam.
   Si el correo cae en spam, el usuario se queda fuera y no lo sabra.

Para **probar en local sin servidor de correo**, deja `MAIL_MAILER=log`: el
mensaje completo (con el enlace) se escribe en `storage/logs/laravel.log` y se
puede abrir pegandolo en el navegador.
---

## Anexo: ensayo de despliegue (comprobado en local)

Los cuatro comandos que deja preparados el despliegue se han ejecutado y
funcionan:

```bash
php artisan config:cache     # OK
php artisan route:cache      # OK (Laravel 12 si serializa rutas con closure)
php artisan view:cache       # OK
php artisan event:cache      # OK
```

Con las cuatro cachés activadas —el estado real de producción— la aplicación
responde: `/login` 200, `/up` 200 y las rutas protegidas redirigen al login.

### Aviso importante: NO ejecutar las pruebas en el servidor

Con `config:cache` activo, Laravel deja de leer el `.env`: la configuración
queda congelada en `bootstrap/cache/config.php`. Si en ese estado se lanzara
`php artisan test`, la suite iría contra la base de datos de PRODUCCIÓN y
`RefreshDatabase` la vaciaría.

Hay una guarda que lo impide: las pruebas abortan con

```
BLOQUEADO: los tests solo pueden ejecutarse contra la base de pruebas
'ganaderia_saas_test'. Base detectada: 'ganaderia_saas_v2'
```

No es una molestia, es el seguro. Si alguna vez hay que ejecutar la suite en el
servidor, se hace `php artisan optimize:clear` antes y se vuelve a `optimize`
después.
---

## Anexo: importacion de datos

El formato que deben tener los archivos (columnas por modulo, fechas, decimales,
limites de tamano y filas) esta en `docs/FORMATO_IMPORTACION.md`, con plantillas
listas para usar en `docs/plantillas/`.

Aviso de despliegue: el limite real de tamano lo pone PHP
(`upload_max_filesize`, 2 MB de fabrica), no la validacion de la aplicacion. Si
se van a importar archivos mayores, hay que subir `upload_max_filesize` y
`post_max_size` en el `php.ini` del servidor.

### Cobro por comprobante

El cobro es manual y asistido, como en las apps de servicios publicos: el
cliente paga (Pago Movil, transferencia, Zelle o USDT) y sube el comprobante;
el operador lo revisa y da luz verde.

```bash
php artisan ganaderia:operador "pagos@tudominio.com" "Nombre Apellido"   # crea la cuenta que cobra
```

- El operador **no pertenece a ninguna ganaderia** y solo entra a
  `/plataforma/pagos`: ve el comprobante de cada pago y aprueba o rechaza con un
  motivo (que el cliente lee en su pantalla).
- Aprobar **extiende la suscripcion** desde el final del periodo actual (o desde
  hoy si ya vencio).
- Cada finca nace con **14 dias de prueba**; si vence, queda en **modo lectura**
  (consulta y exporta, no registra) hasta que se apruebe un pago.
- Los comprobantes se guardan en `storage/app/private/comprobantes/` y se sirven
  por una ruta autenticada: no hay URL publica.
- La **referencia del banco es unica**: el mismo comprobante no se puede subir
  dos veces.
- Planes y precios estan en la tabla `planes` (se siembran Basico 12 USD y
  Profesional 25 USD). Cambiarlos es un `UPDATE` hasta que exista pantalla de
  administracion.

### Limites del plan, planes y avisos (fase B)

- Cada plan tiene **precio, duracion y topes** de animales y usuarios. Al llegar
  al tope, la app avisa y no deja crear mas (los datos existentes no se tocan).
- El operador edita los planes en `/plataforma/planes`. Los cambios valen para las
  **proximas renovaciones**: un periodo ya pagado conserva su precio.
- La pantalla de suscripcion muestra el consumo: «9 de 300 animales · 2 de 6
  usuarios».
- Los avisos de vencimiento (7, 3, 1 y 0 dias) los crea el comando
  `php artisan suscripciones:avisar`, programado a las 08:00. **Necesita el cron
  de Laravel** en el servidor, o no se ejecuta nunca:

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

### Avisos del cobro

- **Al cliente**: cuando se aprueba o se rechaza un pago se le crea una
  notificación dentro de la app con el número de referencia y, si es rechazo, el
  motivo completo. Aparece en el contador de «Notificaciones» del panel y en la
  pantalla de suscripción.
- **Al operador**: cuando una finca sube un comprobante se le manda un correo con
  finca, plan, monto, referencia y el enlace al panel. Con `MAIL_MAILER=log` el
  mensaje queda en `storage/logs/laravel.log`; en producción necesita SMTP.
  Si el correo falla, el comprobante igual queda guardado y el pago sigue su
  curso: el aviso nunca bloquea la subida.

### Catalogo del animal, lotes e identificadores (fase 0, revision agronomica)

- Tres campos separados, que antes estaban mezclados en uno:
  **especie** (bovino, **bufalino**, ovino, caprino, porcino, equino, aves),
  **categoria** (madre, padre, maute, novillo, ternero, vaca de ordeno, escotero,
  descarte) y **proposito** (leche, carne, doble proposito, trabajo).
- **Lotes** de animales (/lotes): ordeno, escotero, vaquera, levante, descarte,
  engorde. El animal conserva su ficha y ademas pertenece a un lote.
- Identificadores: **hierro/marca** y **numero de arete**. El chip no se usa: el
  identificador es el **QR del arete** (ya existente); el codigo interno sigue
  siendo la clave unica de la finca.
- Fechas de **compra** y **salida** del animal.
- Pesajes con **tipo**: al nacer, al destete, control mensual y a la venta (peso
  al nacer y al destete sin tablas nuevas).
- **Modulos por finca** (/configuracion, solo administrador): genealogia, aves,
  pastoreo y arrime se encienden o apagan por finca. Apagado = 404 y no aparece
  en el menu; los datos no se borran. La genealogia viene encendida y las demas
  apagadas.
- La plantilla de importacion de animales cambio de columnas: ahora lleva
  especie, categoria, proposito, numero_arete y hierro.

### Reproduccion, potreros y sanidad (fase 1, revision agronomica)

- **Palpados** (/palpados): fecha, preñada o vacía, meses de preñez, veterinario y
  observaciones. La **fecha probable de parto se calcula** (283 días de gestación)
  y de ella sale la fecha de **dejar de ordeñar** (7 meses de preñez).
- **Partos y destete** (/partos): fecha, cría, sexo, peso al nacer. Si se escribe
  el código de la cría, el becerro se crea como animal del hato (categoría
  ternero). El **destete** se registra con fecha y peso.
- **Labores de potrero**: fumigación, arreglo, fertilización y siembra, con
  historial, insumo y costo. En /potreros se ve además la **carga animal**
  (animales dentro y aproximado por hectárea).
- **Síntomas, diagnóstico y temperatura** en los tratamientos, para el historial
  clínico del animal.
- **Ventas con cantidad, unidad y precio unitario**, además del total (precio por
  litro o por kilo).
- Comando `avisos:reproduccion` (07:30): avisa de dejar de ordeñar a los 7 meses
  de preñez, del destete pendiente y de los partos en los próximos 15 días.
  Entra en el mismo cron de `schedule:run`.

### Leche por tanque (fase 2A)

La finca mide el tanque a diario y pesa por vaca solo 2-4 veces al mes, asi que
el dato primario dejo de ser «produccion por animal»:

- **/leche/tanque** (menu «Ordeño (tanque)»): una fila por turno con litros,
  vacas ordeñadas y litros para terneros/queso (autoconsumo). Volver a guardar el
  mismo turno **corrige** el registro, no lo duplica.
- Indicadores del mes: litros totales, **litros por vaca**, turnos anotados hoy y
  litros del dia. Tabla de los ultimos 30 dias con L/vaca y litros para vender.
- Turno unico para las fincas que ordenan una sola vez al dia.
- La pantalla vieja de «Produccion Leche» queda como **Control por vaca** (fase 2B).

### Control lechero (fase 2B)

El registro por vaca pasa a ser el **control lechero**: se pesa el ordeño completo
de todas las vacas en ordeño, 2-4 veces al mes, no todos los dias.

- **/leche/control**: controles hechos (vacas, litros, litros por vaca) y
  **ranking** del ultimo control con el % del total.
- **Nuevo control**: se listan las vacas del **lote de ordeño** (si no hay lote,
  las marcadas como vaca de ordeño) y se anotan los litros. Dejar en blanco las
  que no se midieron. Si ese dia ya habia control, se **corrige**, no se duplica.
- **Detalle del control**: litros, % del total, y **variacion contra el control
  anterior**; las que caen mas del 15% salen en rojo.
- `produccion_leche.tipo_registro` distingue las filas del control (`control`) de
  los registros sueltos (`individual`), asi los informes viejos y la importacion
  siguen funcionando.

### Arrime de leche (fase 2C)

Lo que se entrega a la empresa que compra, con su cobro. Es dinero: solo lo ve
quien tiene el permiso `dinero.ver`.

- **/leche/arrime**: entregas con fecha, empresa, litros, precio por litro, monto,
  estado (pendiente/pagado) y fecha de pago.
- Indicadores: **pendiente de cobro**, cobrado del mes, litros entregados y
  **precio promedio por litro**.
- **Balance del mes**: compara lo que dejo el tanque (produccion menos
  autoconsumo) contra lo entregado, y dice cuanto falta por registrar o si se
  entrego mas de lo que se produjo.
- Boton «Cobrado»: marca la entrega como pagada y **crea su venta una sola vez**
  para que el ingreso aparezca en los informes de dinero. Si se elimina la
  entrega, se retira tambien su venta.
- Moneda por entrega (USD, VES, COP); la conversion a base USD llega con la
  multimoneda (fase 4).

### Reporte de leche (fase 2D)

- **/reportes/leche-tanque** (o Reportes > «Reporte de leche (mes)»): el mes
  completo en una pantalla, imprimible.
- Produccion: litros producidos, **litros para vender** (sin autoconsumo),
  litros por vaca y dias con ordeño anotado.
- Controles lecheros del mes: cuantos, vacas medidas y promedio por vaca.
- Arrime (solo con `dinero.ver`): litros entregados, **precio promedio por
  litro**, cobrado y **pendiente de cobro**, mas el balance contra lo producido.
- **Serie de los ultimos 6 meses** (producido, entregado, cobrado) y **detalle
  por dia** con mañana, tarde, total, vacas y litros por vaca.
- Selector de mes (?mes=2026-11) y boton **Imprimir** con estilos de impresion.

- **Filtros para el propietario**: rango de fechas (desde/hasta, por defecto el mes
  en curso), **empresa que compra** y **solo entregas pendientes de cobro**.
  Accesos rapidos «Este mes» y «Mes pasado», y boton **Imprimir**.
- En el **Dashboard de Reportes** solo hay una tarjeta («Reporte de leche del
  mes») que abre este reporte; el dia a dia del tanque vive en su propia pantalla.

### Produccion de carne consistente (fase 3.1)

- **Una sola regla de calculo**: la cadena de pesajes de cada animal se recalcula
  completa despues de crear, editar o borrar. Cada pesaje se compara contra el
  anterior **por fecha** (y por id si hay dos el mismo dia). Antes un pesaje
  atrasado o borrado dejaba los posteriores con el peso anterior equivocado.
- **Kilos ganados** = ultimo peso menos primero; **GDP** = kilos ganados dividido
  por los dias. El dashboard, el detalle del pesaje y el reporte ya no suman
  kg/dia (que no da kilos).
- Formulario con **tipo de pesaje** (al nacer, al destete, control mensual, a la
  venta), fecha no futura, peso mayor que cero y **un solo pesaje por animal y
  fecha**.
- La ficha del animal muestra el **peso del ultimo pesaje** como «Peso actual»
  (el de entrada ya no se pisa).
- Indice con filtros por animal, lote, tipo y rango de fechas.
- `ganancia_diaria` con tres decimales.
- Comando de reparacion **`php artisan pesajes:recalcular`** (opcional `--finca=`)
  para arreglar cadenas cargadas antes de esta fase. Es idempotente.

### Ganado por negocio / a partir pasto (fase 3)

Modulo **opcional por finca** (se enciende en Configuracion). Para cuando se
entrega ganado a un tercero que lo ceba y la ganancia se reparte.

- **/pastoreos**: negocios con tercero, fecha de entrega, modalidad, animales,
  kilos ganados y estado (abierto/cerrado).
- **Nuevo negocio**: se marcan los animales y se escribe el **peso de entrega**
  (y el valor si se quiere). Mientras dura el negocio el animal queda en estado
  **«en pastoreo»** y no se vende.
- **Salida por animal**: peso final, fecha y resultado (vuelve a la finca o se
  vendio). El animal vuelve a «activo» o queda «vendido».
- **Cierre del negocio**: se indica el **precio por kilo de venta** y el sistema
  liquida: kg ganados, ganancia valorizada y reparto.
- **Dos modalidades**:
  - **porcentaje**: la ganancia valorizada se parte segun el % del dueno
    (por defecto 50/50).
  - **precio por kilo**: el cuidador cobra un precio fijo por kilo ganado y el
    dueno se queda con el resto.
- La liquidacion es **sobre la ganancia**: el dueno conserva el animal o su valor
  de entrega. Los animales sin salida registrada no cuentan.
- Eliminar un negocio abierto devuelve sus animales a «activo».
- El dinero del reparto solo se muestra con el permiso `dinero.ver`.

### Multimoneda (fase 4)

- **Base USD**. Cada compra, venta, gasto y entrega de leche guarda **moneda,
  tasa y monto en USD**. Los informes suman siempre en dolares.
- **Tasas de cambio** (/tasas, en Configuracion): una tasa por moneda y fecha
  (bolivares y pesos colombianos). Un movimiento usa la tasa **de su fecha**; si
  no hay tasa ese dia se usa la ultima anterior. Sin tasa, el monto en USD queda
  vacio y el movimiento se marca «sin tasa» en vez de inventar un numero.
- Formularios de compras, ventas y gastos con selector de moneda.

### Libro unico de ingresos y egresos (fase 5)

- **/movimientos**: todo el dinero en un solo lugar. Las compras, ventas, gastos
  y el arrime de leche entran **solos** (observadores de los modelos, tambien por
  importacion); el administrador puede cargar movimientos a mano.
- Totales filtrables: ingresos, egresos y neto, siempre en USD.
- Los movimientos que vienen de otra pantalla no se borran desde el libro: se
  eliminan desde su origen y desaparecen solos.
- Comando de reparacion **`php artisan movimientos:sincronizar`** (opcional
  `--finca=`), idempotente, para llenar el libro con lo anterior a esta fase.

### Montos en las tres monedas (USD base, Bs y COP)

- Todo lo monetario se muestra en **dolares (base)** y su equivalente en
  **bolivares** y **pesos colombianos**, cada registro con **la tasa de su fecha**.
- Se aplica en: dashboard, reporte financiero, reportes de compras y ventas (fila
  por fila y totales), listas de compras/ventas/gastos, libro de ingresos y
  egresos, arrime de leche (pendiente y cobrado), reporte de leche y liquidacion
  de pastoreo.
- Un total con registros de fechas distintas no se convierte con una sola tasa:
  se acumula por registro (servicio `ResumenMonetario`).
- Si un registro no tiene tasa para su fecha se usa la ultima anterior o, si no
  hay ninguna, la primera cargada; el informe avisa cuantos quedaron «sin tasa».

### Correcciones monetarias (cierres de huecos)

- El **arrime de leche** guarda moneda, tasa y monto en USD: antes una entrega en
  bolivares se sumaba como si fuera dolar.
- **Editar** una compra, venta o gasto **recalcula** moneda, tasa y monto en USD
  con la fecha y la moneda nuevas (los formularios de edicion ya permiten cambiar
  la moneda). El libro unico se actualiza solo.
- Al **guardar una tasa**, el sistema completa los registros de esa moneda que
  habian quedado sin monto en USD (tasa cargada tarde) y lo avisa en pantalla.
- Comando **`php artisan montos:recalcular`** para reparar en bloque:
  `--finca=`, `--moneda=`, `--todo` (recalcula tambien los que ya tienen USD).

### Aves (fase 6)

Modulo **opcional por finca** (interruptor «aves» en Configuracion). Para fincas
con galpones de postura o de engorde.

- **/aves**: lotes con su galpon, tipo, aves vivas, mortalidad, huevos, postura y
  conversion.
- **Nuevo galpón y lote**: se crea el galpón y su primer lote (tipo postura o
  engorde, fecha de entrada y cantidad de aves).
- **Parte diario** (/aves/{lote}): huevos (o peso promedio en engorde), muertes,
  alimento y observaciones. Un parte por lote y dia: si se vuelve a guardar, se
  corrige.
- **Indicadores**: aves vivas (inicial menos muertes), mortalidad acumulada y %,
  huevos totales, **postura** (huevos promedio / aves vivas) y **conversion**
  (kg de alimento por docena de huevos o por kg vivo en engorde).
- Cerrar un lote lo deja de solo lectura y conserva su historial.

### Campo: Excel, resumen y app en el celular (fase 7)

- **Exportar a Excel** (`/exportar/{tipo}`): compras, ventas, gastos, ingresos y
  egresos, animales, produccion de leche y pesajes de carne. Boton «Descargar
  Excel» en las listas de dinero. Los montos salen con moneda, tasa y USD; los
  informes monetarios exigen `dinero.ver`.
- **Resumen del dia** (`/resumen`): produccion del tanque, litros por vaca, leche
  pendiente de cobro, animales activos y destetes pendientes. Boton **Compartir
  por WhatsApp** (abre WhatsApp con el texto listo) y **Copiar**.
- **`resumen:diario`** programado a las 19:00: manda ese resumen por correo a los
  administradores de cada finca (con `MAIL_MAILER=log` queda en el log).
- **PWA**: manifiesto, service worker y pagina `/offline.html`. La app se puede
  **instalar en el celular** y abre las pantallas ya visitadas sin conexion.
  Limitacion honesta: **no permite registrar datos nuevos sin senal**; para eso
  hace falta una cola de envio (fase posterior).
- PDF: los informes ya tienen boton **Imprimir** y desde el navegador se guardan
  como PDF (no se agrego una libreria de PDF).

### Importacion de dinero con moneda (correccion)

- Las importaciones de compras y ventas guardan **moneda, tasa y monto en USD**,
  igual que la carga manual. Antes entraban sin USD y no sumaban en el dashboard
  ni en los informes (que trabajan en dolares).
- La planilla puede traer una columna **moneda** (opcional). Se aceptan las formas
  normales de escribirla: `USD`, `US$`, `Bs`, `bolivares`, `VES`, `COP`, `pesos`.
- `php artisan montos:recalcular` completa lo que se haya importado antes de esta
  correccion.

### Interfaz base (U1 del plan de UI/UX)

- **Una sola hoja de estilos** (`public/css/app.css`) con los colores de la marca,
  el menú, el encabezado de página, las tablas y los ajustes de móvil e impresión.
- **Se quitaron las librerías que no se usaban** (jQuery, jQuery UI y
  SweetAlert2: ~300 KB y tres peticiones por pantalla). Solo queda Bootstrap 5 y
  Font Awesome.
- **Menú agrupado por lo que hace el usuario** (Animales, Producción,
  Reproducción y sanidad, Dinero, Informes, Administración) y con **estado
  activo** en la pantalla donde estés. El dinero solo aparece con `dinero.ver`.
- **Barra superior única**: marca, finca, notificaciones con contador y menú de
  usuario con la suscripción y cerrar sesión.
- **Un solo partial de mensajes** (`parciales.mensajes`): errores, éxito, aviso e
  información. Los avisos permanentes (datos de ejemplo, suscripción) no se
  cierran solos.
- **Componentes reutilizables**: `x-page-header`, `x-kpi`, `x-empty`,
  `x-badge-estado`.
- **Pantallas de acceso** (login, registro, contraseña) con la misma marca y el
  mismo estilo que el panel; ya no se ve como otra aplicación.

### Listados unificados (U2 del plan de UI/UX)

- **Animales, compras, ventas y gastos** usan el mismo patrón: encabezado de
  página con acciones (Excel y registrar), **barra de filtros** en tarjeta,
  **tabla responsive** con estilo comun, **estado vacio** con mensaje y
  paginacion que conserva los filtros.
- Fechas legibles en todas las listas (`05/12/2026`) y montos con su moneda,
  ademas del equivalente en dolares.
- La lista de animales muestra **categoria, lote y peso del ultimo pesaje**
  (antes mostraba una columna «Tipo» que ya no existe y el peso de entrada).
- Filtro por **lote** agregado a animales.

### Resto de listados (U2b del plan de UI/UX)

- **Tratamientos, vacunas e inventario** pasan de tarjetas a tabla con el patron
  comun (encabezado, filtros, tabla responsive, estado vacio).
- **Potreros**: listado en tabla con tamano, pasto, estado, **animales dentro** y
  **animales por hectarea**; las labores y el historial de rotaciones quedan en la
  ficha del potrero (boton Ver).
- **Usuarios**: encabezado comun y tabla con el estilo de la app.
- Prueba de patron extendida a nueve listados.

### Formularios unificados (U3 del plan de UI/UX)

- Patron unico en registrar y editar: **encabezado de pagina** con subtitulo,
  etiquetas arriba con obligatorio marcado (`*`), error bajo cada campo, y pie
  comun `parciales.form-acciones` (Cancelar a la izquierda, guardar en verde a la
  derecha).
- Formularios compartidos entre crear y editar: compras, ventas, gastos,
  animales, tratamientos, vacunas e inventario.
- Los campos traen el valor guardado (old) y el select de moneda conserva la
  moneda del registro; la categoria de gasto acepta valores viejos en minuscula o
  fuera de la lista sin perderlos al guardar.
- Prueba FormulariosUnificadosTest fija el patron.

### Fichas con encabezado comun (U4 del plan de UI/UX)

- Todas las fichas de detalle (animal, potrero, pastoreo, aves, control
  lechero, pesaje, compra, venta, gasto, tratamiento, inventario) arrancan con el
  mismo **encabezado de pagina**: titulo, subtitulo y botones de volver y editar.
- En las fichas de dinero (compra, venta, gasto) el monto se muestra con su
  moneda, el equivalente en dolares, bolivares y pesos, y la **tasa usada**.
- Las fichas de tratamiento muestran ahora sintomas, diagnostico y temperatura,
  que ya estaban en la base pero no se veian.
- FichasUnificadasTest fija el patron.

### Movil, impresion y acceso (U5 del plan de UI/UX)

- **Tablas que se vuelven fichas en pantalla angosta**: el guion del layout copia
  el texto de cada encabezado a su celda y el CSS, por debajo de 768 px, muestra
  cada fila como una tarjeta con su etiqueta. Ya no hay que arrastrar de lado
  para leer un animal o un gasto.
- **Botones y campos de 44 px** cuando se usa con el dedo (`pointer: coarse`).
- **Saltar al contenido** para teclado y lectores de pantalla; el enlace del menu
  donde estas se anuncia como pagina actual (`aria-current`).
- **Hoja de impresion comun**: oculta menu, barra superior y botones de accion
  al imprimir. Se respeta `prefers-reduced-motion`.
- MovilAccesibilidadTest fija el patron.

### Cierre del diseno en todo el sistema (U6)

- **Fichas y encabezados** de todos los modulos (reproduccion, produccion leche y
  carne, movilizaciones, genealogia, notificaciones, tasas, suscripcion,
  configuracion, resumen, etiquetas e importar) con el encabezado comun.
- **Listados** de reproduccion, produccion de leche, movilizaciones y genealogia
  pasan de tarjetas a tabla con filtros, estado vacio y paginacion.
- **Tableros** (panel, reporte de leche, arrime, control, aves, pastoreo, pesajes,
  financiero, tasas) con los indicadores en el componente `x-kpi`.
- Se conservan los textos que esperan las pruebas existentes (por ejemplo
  «Balance Neto», «Ordeño del dd/mm/aaaa», «Ficha del Animal» en el QR).

### Panel: bloques HOY y EL HATO

- **Hoy**: litros ordeñados con la variacion contra ayer, litros por vaca,
  leche por cobrar (entregas de arrime sin pagar, en las tres monedas) y destetes
  pendientes. Reutiliza las mismas reglas que el resumen diario.
- **El hato**: animales activos, vacas en ordeño, animales por hectarea (segun
  potreros y animales dentro) y preñez de los ultimos 90 dias (palpados).
- El bloque de dinero sigue oculto sin el permiso `dinero.ver`.
- Prueba DashboardHoyYHatoTest.

### Panel: bloque «Requiere tu atencion»

- Lista de lo que hay que resolver, con enlace a la pantalla donde se hace:
  vacas por dejar de ordeñar (7 meses de preñez), partos en los proximos 15 dias,
  vacunas por vencer o vencidas, insumos con stock bajo, ganado por pastoreo
  abierto y notificaciones pendientes.
- Usa las mismas reglas que el comando `avisos:reproduccion`.
- Sin pendientes muestra «Todo al dia».
- Prueba DashboardAtencionTest.

### Panel: dinero del mes y movimientos unificados

- **Dinero del mes**: compras, gastos operativos, ventas y balance ahora son del
  mes que corre, con **comparacion contra el mes anterior** (▲/▼ %). Cada monto
  con su equivalente en bolivares y pesos, usando la tasa de cada registro.
- **Ultimos movimientos**: una sola tabla con compras, ventas y gastos juntos
  (fecha, tipo, detalle, monto original y en dolares), con enlace a la ficha.
- **Produccion del mes** con el mismo estilo de indicador y los partos proximos
  en fecha legible.
- Todo el bloque de dinero sigue oculto sin el permiso `dinero.ver`.
- Prueba DashboardDineroDelMesTest.

### Tablero de reportes y reportes mensuales

- **Tablero de reportes** (`/dashboard-reportes`) rehecho como indice de informes:
  una tarjeta por reporte agrupadas en Produccion, Dinero (solo con `dinero.ver`)
  y La finca. Se elimino el ranking que mezclaba kilos con litros y los totales
  viejos (que sumaban `ganancia_diaria` en vez de kilos ganados). Se quito la
  tarjeta duplicada de "Reporte mensual" (era la misma pantalla que el general).
- **Reportes mensuales con rango por defecto**: compras, ventas, leche, carne y
  potreros (y el general) usan un formulario comun `parciales/rango-fechas` con
  el mes en curso precargado y botones rapidos **Este mes / Mes pasado / Ultimos
  30 dias**. Los generadores sin fechas tambien usan el mes en curso.
- **Reporte general**: filtro opcional de fechas (sin fechas = todo el historial)
  y **kilos ganados** reales en lugar de la suma de ganancias diarias.
- **Analisis financiero**: el grafico mes a mes suma en dolares (`monto_usd`) y
  ya no mezcla monedas; los totales siguen en las tres monedas.
- Montos y cantidades de los reportes en formato es-VE.
- Prueba ReportesMensualesTest.

### Cierre de reportes: gastos y alcance del general

- **Reporte de gastos** con ruta propia (`/reportes/gastos`, `/reportes/gastos/generar`),
  protegido por `dinero.ver` como compras y ventas: totales del periodo en USD,
  Bs y COP, tabla con categoria y monto equivalente, e impresion. Tarjeta nueva en
  el tablero de reportes (ahora 10 informes).
- **Reporte general** aclara que el hato es la foto **a hoy** (no depende del
  rango) y que la produccion y los gastos son **del periodo**; muestra el rango
  consultado o "todo el historial".
- Prueba del reporte de gastos (permiso incluido).

### Correccion: titulo del analisis financiero

El encabezado del informe llevaba una etiqueta `<i>` dentro del prop `titulo`, que
Blade escapa: se veia el texto `<i class="fas fa-chart-pie text-warning"></i>` en
la pagina. Ahora el titulo es texto limpio y el subtitulo explica el alcance.

### Limite de intentos en el inicio de sesion

- El login ya usaba el trait `AuthenticatesUsers` de Laravel UI, que trae
  `ThrottlesLogins`: **5 intentos fallidos por minuto por correo + IP**, con
  bloqueo temporal y reinicio al entrar bien. Se verifico con pruebas y en vivo.
- Ahora los valores estan declarados en `LoginController` (`$maxAttempts = 5`,
  `$decayMinutes = 1`) para que la politica sea visible, y el bloqueo responde
  en espanol (antes salia el mensaje en ingles de Laravel).
- `LoginThrottleTest` fija el comportamiento: bloqueo al sexto intento, liberacion
  al pasar el minuto, reinicio tras un ingreso correcto y aislamiento por correo.
- Se corrigio la nota de `SEGURIDAD_ACCESO.md`: el QR de edicion no es publico,
  las rutas estan dentro del grupo con sesion, tenant y suscripcion.

### Sesiones cerradas al desactivar un usuario

- Nuevo middleware `AsegurarUsuarioActivo` (alias `usuario-activo`), aplicado en
  las rutas protegidas justo despues de `auth`: si la cuenta esta inactiva, se
  hace logout, se invalida la sesion y se redirige al login con un aviso.
- Al desactivar desde el panel de usuarios se rota el token de "recordarme" y se
  borran las sesiones de esa persona en la base (cuando `SESSION_DRIVER=database`).
- Prueba `SesionesAlDesactivarTest` (5 casos).

### Cambio de contrasena cierra las sesiones

- `SesionesDeUsuario::cerrar()` (borra filas de `sessions` con driver database,
  rota el token de recordarme) se llama al cambiar la contrasena desde Usuarios y
  al recuperarla por correo (evento `PasswordReset`).
- Middleware `auth.session` (AuthenticateSession) en las rutas protegidas: una
  sesion con el hash viejo se cierra en la siguiente peticion.
- Prueba `SesionesAlCambiarContrasenaTest`.

### Auditoria de cambios

- Tabla `auditorias` (migracion `2026_12_27_100000_create_auditorias_table`),
  modelo `Auditoria`, trait `Auditable` aplicado a 33 modelos de negocio
  (crear, actualizar y eliminar con antes/despues).
- Permiso `auditoria.ver` y pantalla `/auditoria` con filtros; cada finca ve
  solo su historial. Los recalculados automaticos se silencian con
  `Auditoria::sinRegistrar()`.
- Prueba `AuditoriaTest`.

### Actualizacion de dependencias (composer update, 27/12/2026)

- Ejecutado con PHP 8.4: **65 paquetes actualizados**, entre ellos
  Laravel 12.70.0 -> **12.78.0**, Laravel UI 4.6.4, Larastan 3.16.0,
  PHPUnit 11.5.58, Pint 1.33.0, Carbon 3.17.0, Symfony 7.4.27 y
  maatwebsite/excel 3.1.70.
- `composer audit`: **sin avisos de seguridad** (antes habia 84 en 12 paquetes
  de produccion).
- Ajustes de codigo que pidio la version nueva de las herramientas:
  Pint reformateo 68 detalles de estilo y en `AvesController` se quito una
  comparacion redundante (`kilosVivos > 0`) que Larastan marcaba como siempre
  verdadera. `composer validate` OK.
- 604 pruebas y 2178 aserciones en verde; Pint PASS; PHPStan 0 errores;
  vistas compilan. Prueba en vivo: panel, auditoria, compras, reporte de leche,
  tablero de reportes y usuarios responden 200.
- Aviso no bloqueante: `simplesoftwareio/simple-qrcode` (4.2.0) esta marcado
  como abandonado por su autor; sigue funcionando. Si se quiere reemplazar, el
  sustituto natural es `bacon/bacon-qr-code` (ya instalado como su dependencia)
  o `defectivecode/qrcode`.

### Paquete de QR reemplazado (antes de produccion)

- Se retiro `simplesoftwareio/simple-qrcode` (abandonado por su autor) y se
  declara `bacon/bacon-qr-code` ^2.0 (2.0.8) como dependencia directa.
- Nuevo `App\Support\Qr::svg($contenido, $tamano)`: envuelve directo a
  bacon/bacon-qr-code y genera el SVG del codigo. Se usa en `animales/qr`,
  `animales/show` y `etiquetas/generar`.
- `composer audit`: sin avisos. 604 pruebas verdes; `/animales/1/qr` responde
  200 con SVG de 250x250.

### Validaciones en espanol

- Carpeta `lang/es`: `validation.php` (todas las reglas, con nombres legibles
  de los campos), `auth.php`, `passwords.php`, `pagination.php`; `lang/es.json`
  para los textos de las vistas de acceso.
- `APP_LOCALE=es` en `.env` y `.env.example`; `config/app.php` usa `es` por
  defecto (el respaldo sigue en `en`).
- Se corrigieron dos claves corruptas en `auth/passwords/email.blade.php`
  (`eeset Password` -> `Reset Password` y su enlace).
- Verificado en vivo: login vacio muestra «El campo correo electronico es
  obligatorio.».

### Copias de seguridad (pasos 1 a 4)

- Nuevo `php artisan respaldo:crear`: volcado con `mysqldump --single-transaction`
  (sin contraseña en la linea de comandos, via archivo temporal de credenciales),
  excluye tablas efimeras (`sessions`, `cache`, `jobs`...), comprime en gzip y
  empaqueta un .zip con `db.sql.gz`, `env.txt`, `storage/app` y `manifiesto.json`
  (fecha, commit, tablas, filas clave y SHA-256). Verifica el volcado y el zip
  antes de darlo por bueno.
- Guarda en `storage/app/respaldos/` (fuera de public y en .gitignore), con
  retencion automatica 7 diarias / 4 semanales / 6 mensuales.
- `php artisan respaldo:estado`: falla si no hay respaldo o si el ultimo tiene
  mas de 26 horas (configurable).
- `php artisan respaldo:probar`: ensaya la restauracion en una base temporal
  `_restauracion`, verifica tablas y filas clave, y la borra al terminar.
- Horario: `respaldo:crear` 02:00 y `respaldo:estado` 02:30 en `routes/console.php`.
- Documentado en `docs/COPIA_DE_SEGURIDAD.md` (que se respalda, configuracion,
  restauracion total, seguridad, problemas comunes y pruebas).
- Pruebas: `RespaldoTest` (6 casos). Probado en desarrollo: respaldo de 1,14 MB
  con 38 tablas; restauracion verificada (users 6, animales 17, migrations 39) y
  base temporal borrada.