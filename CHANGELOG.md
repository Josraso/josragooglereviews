# Changelog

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
