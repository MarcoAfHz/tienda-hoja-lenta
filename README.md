# Hoja Lenta

Tienda online de té e infusiones hecha con Symfony 8.2, PHP 8.4, Doctrine ORM y MySQL. Incluye:
- catálogo con búsqueda y filtros;
- carrito;
- compra con control de stock;
- seguimiento de pedidos;
- correos en segundo plano;
- panel de administración.

La marca y los productos son inventados.

## Qué hace

**Tienda**
- **Portada:** destacados y categorías.
- **Catálogo:** filtros por categoría, búsqueda, orden y paginación.
- **Ficha de producto:** notas de cata, origen y cómo prepararlo (temperatura, tiempo y gramos).
- **Carrito:** guardado en la sesión, con un límite de unidades según el stock. Muestra lo que falta para el envío gratis (desde 35 €).
- **Compra:** pide registro o inicio de sesión y rellena la dirección del último pedido. Se paga por transferencia o al recibir.
- **Mi cuenta:** lista de pedidos con su seguimiento. Un pedido se puede cancelar mientras está pendiente de pago.

**Administración** (`/admin`)
- **Panel:**
  - ventas del mes;
  - pedidos por preparar y pedidos que esperan transferencia;
  - gráfica de los últimos 14 días;
  - productos con poco stock.
- **Pedidos:** filtro por estado y búsqueda. En cada pedido solo aparecen los cambios de estado permitidos en ese momento.
- **Productos:** alta y edición, con subida de foto. Si un producto no tiene foto, la tienda dibuja una ilustración en SVG con su color.

## Decisiones técnicas

- **Estados del pedido con Workflow.** Es una máquina de estados definida en `config/packages/workflow.yaml`:
  - Estados: `pendiente_pago → preparando → enviado → entregado`, y se puede cancelar desde los dos primeros.
  - Las reglas que no caben en el YAML van en `PedidoWorkflowSubscriber`. Por ejemplo, el cliente solo puede cancelar antes de que se prepare, y administración también después. El subscriber además guarda la fecha de cada cambio.
- **El stock no se puede vender dos veces.** `ProcesadorPedidos` crea el pedido en una transacción:
  - Relee cada producto con `SELECT ... FOR UPDATE`, descuenta el stock y guarda el pedido.
  - Si otro cliente se ha llevado las últimas unidades, no se guarda nada.
  - Los productos se bloquean siempre en el mismo orden para evitar interbloqueos.
  - Al cancelar, el stock se devuelve con un `UPDATE ... SET stock = stock + n`, que es atómico.
- **El pedido guarda lo que se cobró.** Cada línea copia el nombre, el precio y el IVA del producto en el momento de la compra. Los totales se guardan en el pedido.
- **Dinero en céntimos.** Todo se guarda como enteros. Los precios incluyen IVA y el desglose por tipo (10 % alimentación, 21 % accesorios) se calcula a partir de las líneas.
- **Correos con Messenger.** Al comprar y al enviar el pedido se manda un mensaje a la cola (`doctrine://`, en la propia base de datos) y un worker envía el correo:
  - El mensaje solo lleva el id del pedido y se envía después del commit.
  - Si el correo falla, Messenger lo reintenta tres veces y después lo deja en la cola `failed`.
- **Seguridad:**
  - Contraseñas con hash; formularios y acciones con CSRF; bloqueo tras 5 intentos fallidos de login.
  - `PedidoVoter` impide ver pedidos de otro cliente.
  - La vuelta tras añadir al carrito solo acepta rutas internas, para evitar redirecciones abiertas.
- **Dirección como Embeddable.** `DireccionEnvio` se guarda en columnas del pedido, pero en el código es un objeto propio. Lo reutilizan el pedido y el formulario de compra.
- **Fechas en UTC.** Se guardan en UTC y se muestran en hora peninsular.

## Estructura

```
src/
├── Controller/        Tienda, carrito, compra, cuenta, acceso y Admin/
├── Entity/            Producto, Categoria, Pedido, LineaPedido, DireccionEnvio, Usuario
├── EventSubscriber/   Reglas y fechas del workflow de pedidos
├── Form/              Formularios (compra, registro, producto)
├── Message/           Mensajes de la cola: PedidoRealizado, PedidoEnviado
├── MessageHandler/    Envío de correos
├── Repository/        Consultas del catálogo, pedidos y panel
├── Security/          PedidoVoter
└── Tienda/            Carrito, ProcesadorPedidos, GestorPedidos, GastosEnvio, SubidaImagenes
```

## Puesta en marcha

Requisitos: PHP 8.4 con `intl` y `pdo_mysql`, Composer y MySQL 8.4 (`compose.yaml` levanta MySQL con Docker).

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony serve                               # o: php -S 127.0.0.1:8000 -t public
php bin/console messenger:consume async     # worker de correos, en otra terminal
```

- Configuración: `DATABASE_URL` y `MAILER_DSN` en un `.env.local`. Sin `MAILER_DSN`, los correos se descartan (`null://null`).
- Datos de demostración: 20 productos y tres semanas de pedidos de 7 clientes. Las fotos de producto están en `fixtures/fotos` y las fixtures las copian a `public/uploads/productos`, igual que una subida desde el panel. Las fotos son de [Unsplash](https://unsplash.com) (licencia Unsplash).
- Usuarios de prueba, con la contraseña `demo1234`:

| Usuario | Rol |
|---------|-----|
| admin@hojalenta.test | Administración |
| cliente@hojalenta.test | Cliente con pedidos |

## Tests

```bash
php bin/phpunit
```

- **Unitarios:** totales, gastos de envío, desglose de IVA y reglas de stock.
- **Funcionales:**
  - el catálogo, el carrito y la compra completa;
  - una compra con el stock agotado entre medias;
  - los permisos y los cambios de estado;
  - que el correo queda en la cola y que el worker lo envía.
- **CI:** GitHub Actions los ejecuta contra MySQL 8.4 y comprueba que las migraciones se aplican.
