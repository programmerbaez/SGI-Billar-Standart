# SGI Billar

Punto de venta local para un billar y bar. Usa Laravel 13, Blade, Tailwind, Alpine.js y SQLite. Trabaja en pesos colombianos y usa la hora de Colombia.

## Instalación en Laravel Herd

Con PHP 8.3 o posterior, Composer y Node 22.12 o posterior, ejecuta estos comandos desde la carpeta del proyecto en una instalación nueva.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
herd link sgi-billar
```

Abre [sgi-billar.test](http://sgi-billar.test). SQLite se guarda en `database/database.sqlite`. El seeder carga 8 mesas y 12 productos de demostración.

| Rol | Correo | Contraseña inicial |
| --- | --- | --- |
| Administrador | admin@billar.com | password |
| Mesero | mesero@billar.com | password |

Cambia las contraseñas de demostración desde **Gestión** antes de operar con datos reales.

## Identidad del establecimiento

Desde **Gestión → Identidad del establecimiento**, un administrador puede cambiar el nombre comercial, logo, tema predeterminado, color de acento y datos opcionales del comprobante. Los logos se guardan en el disco público local (`storage/app/public/branding`); `php artisan storage:link` habilita su publicación. Se aceptan imágenes JPG, PNG o WebP de hasta 2 MB. La preferencia de tema elegida en el navegador tiene prioridad sobre el valor predeterminado del establecimiento; al borrar `sgi-theme` del almacenamiento local vuelve a aplicarse el valor predeterminado.

La configuración se guarda en `configuraciones_comerciales` y su migración es aditiva. Para una instalación existente, haz primero una copia verificada de SQLite (ver **Planos**) y luego ejecuta `php artisan migrate`; no uses `migrate:fresh`. Los datos opcionales de dirección, teléfono y mensaje aparecen en la tirilla. La tirilla siempre se identifica como comprobante interno, no fiscal.

## Planos

Antes de actualizar una instalación existente, realiza copia: detén la aplicación y copia `database/database.sqlite` a una ubicación segura, o ejecuta `sqlite3 database/database.sqlite ".backup 'database/database.backup.sqlite'"`. Verifica que la copia existe antes de migrar. Ejecuta `php artisan migrate`; no uses `migrate:fresh` en una base operativa. La migración agrega tablas de planos y copia las mesas existentes, ordenadas por ID, al plano principal. Las posiciones se asignan por filas y se expanden en altura cuando se supera el ancho; no modifica ni elimina datos comerciales. Revertir esta migración elimina únicamente las tablas de planos.

La API de administración usa `GET /admin/planos/{plano}` y `PUT /admin/planos/{plano}` (solo admin). El PUT guarda una instantánea completa `{version, plan:{name,width,height,active}, zones:[...], elements:[...]}`; zonas nuevas usan `client_key` y elementos pueden apuntar con `zone_key`. Se persiste en transacción; responde `{data:{version}}` o HTTP 409 `{message,version}` sin cambios si la versión está desactualizada. `GET /planos/operativo` expone el plano activo a admin/mesero. La vista administrativa está en `planos.editor`; alta, activación y traslado usan `planos.create`, `planos.activate` y `planos.move-mesa`.

## Operación

1. El administrador abre un turno desde **Caja** y registra la base de efectivo.
2. El mesero abre una mesa, registra partidas o consumos y emite la pre-cuenta. Cada pedido descuenta existencias. Para el tiempo libre, se cobra por minuto iniciado con la tarifa vigente al iniciar y redondeo al peso.
3. En **Cobrar**, selecciona el saldo completo, partes iguales o ítems de la comanda. Cada abono queda registrado. Una vez recibido el primer abono, la comanda queda fija y todavía se puede cobrar todo el saldo en una sola operación.
4. Al completar el pago se libera la mesa. En la tirilla elige 58 u 80 mm y selecciona ese mismo papel en el diálogo de impresión. El administrador puede reimprimir desde **Finanzas**.
5. El administrador verifica lo recibido por cada medio de pago y cierra el turno. La base y los gastos marcados para ese turno forman parte del arqueo.

El panel financiero reconoce ventas y costo de mercancía en la fecha de la factura final. El gráfico de recaudo y el arqueo usan la fecha y el turno de cada abono. Las compras actualizan el costo unitario para las ventas siguientes. Los detalles anteriores conservan precio y costo. Los ingresos por juego se atribuyen a la mesa donde se registró la partida o se inició el cronómetro.

La factura final se imprime como comprobante interno del POS. El sistema funciona con registro manual de los medios de pago.

## Consultas y operación rápida

Finanzas permite consultar por periodo (`hoy`, `semana`, `mes` o rango de fechas); la tendencia diaria se agrupa por fecha de factura y excluye detalles anulados. Inventario admite filtros de categoría, estado, texto, producto, tipo de movimiento y fechas para el kardex. Gestión permite filtrar la auditoría por fechas y motivo. Los filtros viajan en la URL y se conservan al paginar. Los formularios rápidos del POS evitan envíos duplicados; ante una respuesta incierta de cobro, actualiza la cuenta y verifica el saldo antes de reintentar.

## Pruebas

```sh
npm run build
vendor/bin/phpunit
```

La suite usa SQLite en memoria.

Si el logo no se muestra después de configurarlo, verifica el enlace simbólico con `php artisan storage:link`. Las credenciales de demostración son solo para desarrollo; cámbialas antes de operar datos reales.
