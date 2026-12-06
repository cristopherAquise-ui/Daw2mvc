-- datos de demostración para una base local vacía recién instalada
-- las cuentas están desactivadas y no tienen contraseña utilizable

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `usuarios` VALUES (1,'Administrador','StarBites','admin@starbites.gal','','+34 900 113 800','Sector Corellia, Bloque 4','Coruscant','00000','1990-01-01','admin',0,1,NULL,'2026-11-01 10:00:00'),(2,'Cliente','Prueba','cliente@starbites.gal','','+34 600 000 000','Calle Mayor 1','Madrid','28001','1995-05-05','usuario',0,1,'2026-11-06 20:55:00','2026-11-01 10:05:00');

INSERT INTO `pedidos` VALUES (1,2,'entregado','2026-11-02 20:15:00',61.0,0.0,54.55,6.45,61.0,'simulado','pagado','Calle Mayor 1, 28001 Madrid','+34 600 000 000','Sin cebolla en la guarnición.','2026-11-02 20:15:00'),(2,2,'pendiente','2026-11-06 21:00:00',41.0,4.1,33.55,3.35,36.9,'simulado','pendiente','Calle Mayor 1, 28001 Madrid','+34 600 000 000','Entregar a partir de las 21:00.','2026-11-06 21:00:00');

INSERT INTO `pedido_detalle` VALUES (1,1,1,NULL,'Nebulosa de Atún Rojo y Yuzu',18.5,2,0.0,50.0,10.0),(2,1,31,NULL,'Órbita Azul de Ginebra y Flor de Mariposa',11.0,1,0.0,11.0,21.0),(3,2,13,NULL,'Carré de Cordero en Eclipse de Ajo Negro y Remolacha',26.0,1,0.0,26.0,10.0),(4,2,19,NULL,'Órbita Dorada de Patata Anna y Azafrán',7.5,2,0.0,15.0,10.0);

INSERT INTO `pedido_detalle_ingrediente` VALUES (1,1,2,'Caviar Oscietra',6.5,2,'añadido'),(2,1,40,'Atún rojo',0.0,2,'incluido'),(3,1,41,'Yuzu',0.0,2,'incluido'),(4,2,125,'Ginebra',0.0,1,'incluido'),(5,3,82,'Cordero',0.0,1,'incluido'),(6,3,83,'Ajo negro',0.0,1,'incluido'),(7,4,92,'Patata',0.0,2,'incluido'),(8,4,63,'Azafrán',0.0,2,'incluido');

COMMIT;
