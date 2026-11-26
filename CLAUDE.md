# Sales Target (www.objetivosbas.com)

Laravel 11 + Inertia/Vue. MariaDB; Redis para caché y cola; sesiones en MariaDB.
Responder siempre en español.

## Reglas del servidor de producción
Aplican solo cuando el proyecto está en `/home/objetivosbas/htdocs/sales-target`, en el servidor de producción. Ahí todo cambio impacta en el sitio real. En un entorno local, estas reglas no aplican.

- Hay 3,8 GB de RAM compartidos con otros sitios. Correr **un solo proceso pesado a la vez**, con `memory_limit` de 512M como máximo. Nunca correr en paralelo composer, npm o importaciones. Antes de algo pesado, mirar `free -m`.
- **Nunca correr `php artisan test` en producción**: apunta a la base real.
- PHP: la consola usa `/usr/bin/php` (8.2) y la web usa FPM 8.3. Las dos versiones las actualiza CloudPanel.
- Los archivos del repo pertenecen a root. `storage/app/temp` tiene que ser de `objetivosbas`, porque el cron corre con ese usuario.
- La configuración está cacheada: después de cambiar `.env` o `config/`, correr `php artisan optimize`.
- Worker de Supervisor (`laravel-worker`): después de cambios en PHP, correr `php artisan queue:restart`.

## Flujo de datos

1. **Drive → `commercial_raw`**: `php artisan commercial:sync-from-drive`. Lo programa `routes/console.php` el día 1 de cada mes a las 08:00 UTC.
   - Archivo `PUIG_Cantidades.csv` (ID en `GOOGLE_DRIVE_COMMERCIAL_FILE_ID`). Columnas: Año, Mes (`Ene`…`Dic`), Marca, Cliente, Sucursal, Unidades.
   - Unidades en formato mixto: `4`, `-2`, `4,000` (= 4), `1.098,00` (= 1098). Lo resuelve `CommercialRawImport::parseUnits`.
   - Reemplaza **solo los meses que trae el archivo** (desde enero 2025), dentro de una transacción. Los meses anteriores se conservan.
   - Usa unos 130 MB y tarda unos 100 segundos.
2. **Historial 2023–2024**: `php artisan commercial:backfill-from-sellouts` (acepta `--dry-run`). Ya se corrió. Solo carga meses que falten, tomando los datos de `sell_out_details`. Las filas con `imported_at` NULL son historial. Junio 2024 sale del Sell Out #51, que es el correcto.
3. **Crear un objetivo**: `ObjetiveController@store` → `validatePeriod` (exige que haya datos en `commercial_raw`) → `NormalizeSellOutService::normalizeSellOut`.
   - Suma los datos crudos por cliente a mostrar, sucursal en MAYÚSCULAS y marca en MAYÚSCULAS (más `brandName()`).
   - Mapea cada sucursal a su puerta con `equivalence_doors`, sin contar dos veces la misma sucursal.
   - Después `completeMissingPointOfSale` agrega en 0 las puertas que no tuvieron ventas.
   - **Los números se copian al crear el objetivo.** Si después cambian los datos o las equivalencias, hay que recrearlo.
4. **Equivalencias** (pantallas Puertas y Clientes, visibles solo para superadmin):
   - `equivalence_doors`: `client` (nombre comercial), `sucursal` (varios nombres separados por coma) y `sucursal_objetivo_ba` (la puerta).
   - `client_equivalences`: `cliente_comercial` → `cliente_display`. Se usa en `ClientNameTrait`.
   - El acceso se controla con `users.is_superadmin` y el middleware `superadmin`. El usuario superadmin es biwini@biwini.com.
   - No usar `EquivalenceDoorsSeeder`: si la tabla tiene datos, no hace nada.
5. **Facturación (`objetive_details.price`)** = `quantity_with_percentage` × precio ponderado. Se calcula en un solo lugar: `DetailPriceService`.
   - Precio ponderado: el de la puerta para esa marca (`door_weighted_prices`, sección "Precios especiales por puerta" en Precios ponderados); si no hay, el de la marca (`brands.weighted_price`).
   - Los precios por puerta están **apagados** (`FEATURE_DOOR_PRICES`, en `config/features.php`) hasta que se apruebe el presupuesto: la sección no se ve, sus rutas dan 404 y el cálculo usa solo el precio de la marca. Para habilitarlo: `FEATURE_DOOR_PRICES=true` en `.env` y `php artisan optimize`.
   - Se recalcula al aplicar el porcentaje de la marca, al editar unidades o con `php artisan objetives:recalculate-prices {id}`. Cambiar un precio no actualiza solo los objetivos ya creados.
   - La facturación de una fila se puede cargar a mano (click en Pesos): queda `price_manual = 1` y ningún recálculo la pisa hasta "Volver al cálculo automático".
6. Las pantallas "Reportes Sell Out" y "Reportes Sell Out Comercial" siguen visibles, pero **ya no afectan a los objetivos**.

## Diagnóstico rápido
- **Una puerta sale en 0**: comparar el nombre exacto de la sucursal en `commercial_raw` con el de `equivalence_doors`. Los nombres cambian con el tiempo; por ejemplo, `UNICENTER GOND` / `UNICENTER GONDOLA`. Se arregla agregando el nombre nuevo a la puerta desde la pantalla Puertas.
- **Una marca sale en 0**: mirar primero `commercial_raw`. Por ejemplo, Rabanne y Shakira de GRUPO ROUGE en septiembre 2026 ya vienen en 0 desde el origen.
- Las islas de Juleriaque (Alto Rosario, P. Olmos, Nvo. Centro, Paseo del Siglo) tienen filas propias en Puertas. ISLA JOCKEY (Free Shop) y las góndolas `* GOND` de Rouge sin puerta se dejaron afuera a propósito.
- MariaDB `mysqldump` escribe una fila por línea debajo de cada `INSERT`. Para contar filas, contar las líneas que empiezan con `(`.

## Infraestructura
- **Cron**: `/etc/cron.d/objetivosbas` (gestionado desde CloudPanel), corre `schedule:run` cada minuto con el usuario `objetivosbas`.
- **Google**: credenciales en `storage/app/puig2026-9ad1aa33047d.json` (permisos 600, dueño objetivosbas). La cuenta `laravel-drive-reader@puig2026.iam.gserviceaccount.com` tiene acceso de lectura al archivo.
- **Backups**: `/home/objetivosbas/backups/`.
- **Deploy**:
  1. `mysqldump` a la carpeta de backups.
  2. `php artisan down`.
  3. git (merge o pull).
  4. `composer install --optimize-autoloader`.
  5. `php artisan migrate --force`.
  6. `npm run build`.
  7. `php artisan optimize`.
  8. `php artisan queue:restart`.
  9. `php artisan up`.
- **Ramas**:
  - `master` es producción. Va adelante de `origin/master` porque todavía no se hizo push.
  - `upgrade/laravel-12` está en un worktree en `/home/objetivosbas/l12-upgrade`. Al juntarla con `master` va a haber conflicto en `composer.lock`; ahí hay que pasar `google/apiclient` de `2.15` a `^2.15`.
  - `feature/drive-sync` está en un worktree en `/home/objetivosbas/drive-sync`. Ya está mergeada y se puede borrar.

## Pendientes (al 27-10-2026)
- Hacer push de `master` a GitHub.
- Generar una clave nueva para la cuenta de servicio de Google.
- Actualizar CloudPanel de 2.4.2 a 2.5.4 con `clp-update` (afecta a todos los sitios).
- Instalar la actualización de seguridad de `libbrotli1`.
- Borrar el usuario "Test User" (`researcher@example.com`).
- Mover `.env.bak-20261021-172448` a la carpeta de backups y agregar `.env.bak*` al `.gitignore`.
- Rabanne de Rouge en septiembre 2026: confirmarlo con el origen y, cuando esté corregido, recrear el objetivo #141.
- Precios ponderados por puerta (26-11-2026): ya están desarrollados, pero quedan ocultos hasta que el cliente apruebe el presupuesto de la implementación. Cuando lo apruebe, habilitarlos con `FEATURE_DOOR_PRICES=true` en `.env` y `php artisan optimize`. Mientras tanto, la facturación de una puerta se corrige con la carga manual.
