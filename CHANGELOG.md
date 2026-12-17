# Changelog

## 1.4.0 — 2026-12-17

- Nueva pestaña «Registro de la encuesta»: por cada pedido que llega a la página de confirmación se apunta si se puso la encuesta o por qué no (grupo no marcado, falta el email…) y qué pasó en el navegador del cliente: Google enseñó la ventana, la cargó pero la dejó oculta, o su script no llegó a cargar. Con el resumen de los últimos 30 días.

## 1.3.2 — 2026-12-15

- Arreglado: la configuración daba el error «Cannot access protected property Josragooglereviews::$identifier» al abrir las pestañas con formulario.

## 1.3.1 — 2026-12-15

- En «Google Maps: conexión», guía paso a paso para sacar el Place ID y la clave de Google, con los enlaces directos a cada pantalla y en qué casilla va cada dato.
- Arreglado: algunos textos de ayuda de la configuración salían con los símbolos escapados (por ejemplo «&lt;!DOCTYPE html&gt;»).

## 1.3.0 — 2026-12-15

- Nuevo: reseñas de la ficha de Google Maps (Perfil de Empresa), con el Place ID y una clave de Google propia, sin pasar por servidores de terceros. Se actualizan solas cada X horas y se van guardando, así que con el tiempo se juntan más de las 5 que da Google cada vez. Se puede elegir desde cuántas estrellas se muestran y si el texto va traducido o en el idioma original.
- Nuevo: insignia flotante con el logo de Google, la puntuación, las estrellas y el número de reseñas. Va abajo a la izquierda o a la derecha, con altura y separación del lateral para ordenador y para móvil, color a elegir, y al pulsarla abre un panel con las reseñas o la ficha de Google. Se puede ocultar en el móvil o en la compra, y el cliente la puede cerrar.
- Nuevo: bloque de reseñas con título, puntuación, botones «Escribir una reseña» y «Ver todas» y las reseñas en un carrusel. Se elige en qué sitios sale (portada, pie, ficha de producto, carrito…) y además se puede poner en cualquier plantilla con {hook h='displayJosraGoogleReviews'} o {widget name='josragooglereviews'}.
- La configuración pasa a ir por pestañas: General, Encuesta, Insignia de vendedor, Google Maps (conexión, insignia y bloque) y Comprobar. Cada pestaña guarda solo lo suyo.

## 1.2.1 — 2026-12-15

- Arreglado: al guardar, los grupos marcados en «Enviar a estos grupos» no se guardaban y avisaba de que no había ninguno marcado.

## 1.2.0 — 2026-12-15

- Nuevo «Enviar a estos grupos»: eliges a qué grupos de clientes se les pide opinión (según el grupo por defecto del cliente). Al actualizar siguen marcados todos, como hasta ahora.
- En «Datos que se envían a Google» se avisa si el último pedido no llevaría encuesta por el grupo del cliente.

## 1.1.0 — 2026-12-14

- La fecha estimada de entrega que se manda a Google sale ahora del módulo Fecha de entrega (dateofdelivery) si está instalado: la que calcula para cada pedido según transportista y zona (último día del plazo, o el primero si lo eliges). Si un pedido no la tiene, se usan los días configurados, como antes.
- En «Datos que se envían a Google» se ve de dónde sale la fecha de cada pedido.

## 1.0.0 — 2026-12-14

Primera versión:

- Encuesta de Reseñas de Clientes en Google en la página de confirmación del pedido, con los datos reales: número de pedido, email del cliente, país de entrega, fecha estimada de entrega y EAN13/UPC de los productos (solo los válidos; los productos sin EAN no impiden la encuesta).
- Fecha estimada de entrega = fecha del pedido + los días que pongas, contando solo laborables si quieres, con lista de festivos (cada año o de un año concreto).
- Posición del aviso de la encuesta a elegir entre las que admite Google, y en el idioma de la tienda.
- Insignia con la puntuación de la tienda, con interruptor, a la izquierda o a la derecha, y con la altura y la separación del lateral para ordenador y para móvil por separado. Se puede ocultar en el móvil y en el carrito y la compra (también con josracheckout).
- La configuración enseña lo que se mandaría a Google con el último pedido y comprueba si la portada cumple el DOCTYPE y el HTTPS que pide Google.
- Actualizaciones desde el servidor de josra.
