/*
SQLyog Ultimate v8.61 
MySQL - 5.5.5-10.1.34-MariaDB : Database - turbodynamics_db
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`turbodynamics_db` /*!40100 DEFAULT CHARACTER SET latin1 */;

USE `turbodynamics_db`;

/*Table structure for table `categorias_repuestos` */

DROP TABLE IF EXISTS `categorias_repuestos`;

CREATE TABLE `categorias_repuestos` (
  `categoria_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_categoria` varchar(100) NOT NULL,
  PRIMARY KEY (`categoria_id`),
  UNIQUE KEY `nombre_categoria` (`nombre_categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=latin1;

/*Data for the table `categorias_repuestos` */

insert  into `categorias_repuestos`(`categoria_id`,`nombre_categoria`) values (8,'Accesorios de Interior'),(6,'Admisión y Filtros'),(7,'Electrónica y Tuning'),(9,'Exterior y Aerodinámica'),(10,'Instrumentación y Medidores'),(1,'Motor y Performance'),(4,'Rines y Neumáticos'),(5,'Sistema de Frenos'),(2,'Sistemas de Escape'),(3,'Suspensión y Chasis');

/*Table structure for table `clientes` */

DROP TABLE IF EXISTS `clientes`;

CREATE TABLE `clientes` (
  `cliente_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `telefono1` varchar(20) DEFAULT NULL,
  `telefono2` varchar(20) DEFAULT NULL,
  `telefono3` varchar(20) DEFAULT NULL,
  `correo` varchar(255) NOT NULL,
  `DNI` varchar(15) DEFAULT NULL,
  `RTN` varchar(20) DEFAULT NULL,
  `direccion` text,
  `membresia` varchar(50) DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `id_usuario_registro` int(11) DEFAULT NULL,
  PRIMARY KEY (`cliente_id`),
  UNIQUE KEY `correo` (`correo`),
  KEY `id_usuario_registro` (`id_usuario_registro`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`id_usuario_registro`) REFERENCES `t_usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

/*Data for the table `clientes` */

insert  into `clientes`(`cliente_id`,`nombre_completo`,`fecha_registro`,`telefono1`,`telefono2`,`telefono3`,`correo`,`DNI`,`RTN`,`direccion`,`membresia`,`ubicacion`,`id_usuario_registro`) values (1,'Jose Antonio Rodriguez','2025-08-13 14:40:13','9960-5804',NULL,NULL,'antoniojte17@gmail.com',NULL,NULL,NULL,NULL,NULL,8);

/*Table structure for table `detalle_factura` */

DROP TABLE IF EXISTS `detalle_factura`;

CREATE TABLE `detalle_factura` (
  `detalle_id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) NOT NULL,
  `repuesto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario_registrado` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`detalle_id`),
  KEY `factura_id` (`factura_id`),
  KEY `repuesto_id` (`repuesto_id`),
  CONSTRAINT `detalle_factura_ibfk_1` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`factura_id`) ON DELETE CASCADE,
  CONSTRAINT `detalle_factura_ibfk_2` FOREIGN KEY (`repuesto_id`) REFERENCES `repuestos` (`repuesto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `detalle_factura` */

/*Table structure for table `detalle_orden_servicios` */

DROP TABLE IF EXISTS `detalle_orden_servicios`;

CREATE TABLE `detalle_orden_servicios` (
  `detalle_id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `servicio_id` int(11) NOT NULL,
  PRIMARY KEY (`detalle_id`),
  KEY `orden_id` (`orden_id`),
  KEY `servicio_id` (`servicio_id`),
  CONSTRAINT `detalle_orden_servicios_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_trabajo` (`orden_id`) ON DELETE CASCADE,
  CONSTRAINT `detalle_orden_servicios_ibfk_2` FOREIGN KEY (`servicio_id`) REFERENCES `servicios` (`servicio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `detalle_orden_servicios` */

/*Table structure for table `facturas` */

DROP TABLE IF EXISTS `facturas`;

CREATE TABLE `facturas` (
  `factura_id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `orden_id` int(11) DEFAULT NULL,
  `fecha_factura` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_factura` decimal(10,2) NOT NULL,
  PRIMARY KEY (`factura_id`),
  UNIQUE KEY `orden_id` (`orden_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `facturas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `old_clientes` (`cliente_id`),
  CONSTRAINT `facturas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `old_usuarios` (`usuario_id`),
  CONSTRAINT `facturas_ibfk_3` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_trabajo` (`orden_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `facturas` */

/*Table structure for table `ordenes_trabajo` */

DROP TABLE IF EXISTS `ordenes_trabajo`;

CREATE TABLE `ordenes_trabajo` (
  `orden_id` int(11) NOT NULL AUTO_INCREMENT,
  `vehiculo_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_ingreso` datetime NOT NULL,
  `estado` enum('Recibido','En Proceso','Finalizado','Entregado') NOT NULL,
  `descripcion_problema` text,
  `costo_total_estimado` decimal(10,2) DEFAULT '0.00',
  PRIMARY KEY (`orden_id`),
  KEY `vehiculo_id` (`vehiculo_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `ordenes_trabajo_ibfk_1` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`vehiculo_id`),
  CONSTRAINT `ordenes_trabajo_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `old_usuarios` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `ordenes_trabajo` */

/*Table structure for table `repuestos` */

DROP TABLE IF EXISTS `repuestos`;

CREATE TABLE `repuestos` (
  `repuesto_id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) DEFAULT NULL,
  `codigo_sku` varchar(50) NOT NULL,
  `nombre_repuesto` varchar(150) NOT NULL,
  `descripcion` text,
  `stock` int(11) NOT NULL DEFAULT '0',
  `precio_venta` decimal(10,2) NOT NULL,
  PRIMARY KEY (`repuesto_id`),
  UNIQUE KEY `codigo_sku` (`codigo_sku`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `repuestos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_repuestos` (`categoria_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=latin1;

/*Data for the table `repuestos` */

insert  into `repuestos`(`repuesto_id`,`categoria_id`,`codigo_sku`,`nombre_repuesto`,`descripcion`,`stock`,`precio_venta`) values (1,8,'ASI-BRD-FG','Asiento de Cubo Bride Zeta IV','Asiento de competición con homologación FIA, fabricado en fibra de vidrio reforzada. No incluye rieles.',10,'21500.00'),(2,3,'SUS-EBC-SWY','Barras Estabilizadoras Eibach Anti-Roll','Kit de barras estabilizadoras delantera y trasera para reducir el balanceo de la carrocería en curvas.',18,'11500.00'),(3,9,'EXT-SBN-HCF','Capó de Fibra de Carbono Seibon','Capó con diseño OEM fabricado en fibra de carbono de alta calidad con protección UV. Reduce el peso.',8,'26500.00'),(4,3,'SUS-TEI-FLZ','Coilovers Tein Flex Z','Kit de suspensión roscada ajustable en altura y 16 niveles de dureza. Incluye copelas superiores.',7,'32000.00'),(5,7,'ECU-HND-KPRO4','ECU Programable Hondata K-Pro IV','Unidad de control de motor programable para Honda K-Series. Permite un ajuste completo de mapas de inyección y encendido.',9,'24000.00'),(6,2,'ESC-NVD-N1GM','Escape Cat-Back Invidia N1','Sistema de escape de 3 pulgadas (76mm) en acero inoxidable T304 con silenciador de titanio quemado. Sonido agresivo.',10,'22000.00'),(7,6,'FLT-AEM-DRY','Filtro de Aire AEM Dryflow','Filtro cónico universal de 3.5 pulgadas de diámetro. No requiere aceite, lavable y reutilizable.',40,'1900.00'),(8,2,'HDR-PLM-421','Headers PLM 4-2-1 Acero Inoxidable','Header de diseño Tri-Y para optimizar el torque en bajas y medias RPM. Para Honda Civic K-Series.',12,'9800.00'),(9,1,'INT-MSH-BMM','Intercooler Mishimoto Serie-M','Intercooler de barra y placa de alta eficiencia, construcción de aluminio T6061. Reduce la temperatura del aire de admisión.',15,'7500.00'),(10,5,'FRN-BRM-GT355','Kit de Frenos Brembo GT 355mm','Big Brake Kit delantero con calipers monobloque de 6 pistones y discos ranurados de 355mm.',6,'85000.00'),(11,5,'FRN-STP-SS','Líneas de Freno Acero Inoxidable StopTech','Kit de 4 líneas de freno recubiertas en acero para eliminar la expansión y mejorar la sensación del pedal.',25,'4100.00'),(12,10,'RLJ-AEM-UEGO','Medidor Wideband AEM UEGO X-Series','Reloj medidor de mezcla aire/combustible de banda ancha. Indispensable para tuning de motor. Incluye sensor Bosch 4.9 LSU.',22,'5500.00'),(13,8,'POM-SK2-CTR','Pomo de Cambios Skunk2 Contrapesado','Pomo de acero inoxidable de 440 gramos para cambios de marcha más suaves y precisos. Rosca M10x1.5.',30,'2100.00'),(14,4,'RIN-BBS-LM17','Rines BBS LM 17x8 4x100','Juego de rines forjados de 2 piezas, diseño clásico y atemporal. Color dorado con labio pulido.',4,'75000.00'),(15,4,'RIN-ENK-RPF118','Rines Enkei RPF1 18x9.5 5x114.3','Juego de rines ultra-ligeros con tecnología MAT. Color plateado. Peso: 8.5 kg por rin.',5,'42000.00'),(16,6,'ADM-K&N-69TY','Sistema de Admisión K&N Typhoon 69','Cold Air Intake con tubería de aluminio y filtro cónico lavable de alto flujo. Aumenta la potencia y el sonido del motor.',14,'11800.00'),(17,9,'EXT-APR-GTC300','Spoiler de Fibra de Carbono APR GTC-300','Alerón de 67 pulgadas de ancho con perfil aerodinámico ajustable para máxima carga aerodinámica (downforce).',5,'29000.00'),(18,1,'TRB-GRT-G25550','Turbo Garrett G-Series G25-550','Turbo de alto rendimiento con rodamiento de bolas cerámico. Ideal para motores de 1.4L a 3.0L, soporta hasta 550 HP.',8,'48500.00'),(19,1,'BOV-TIAL-Q50','Válvula de Alivio TiAL Q 50mm','Válvula Blow-Off de 50mm de diámetro para un alto flujo de aire. Previene el turbo flutter y mejora la respuesta.',20,'8200.00'),(20,8,'VOL-MOM-PRO','Volante MOMO Prototipo','Volante de 350mm de diámetro en cuero negro con costuras blancas. Diseño clásico de 3 radios.',15,'6800.00');

/*Table structure for table `servicios` */

DROP TABLE IF EXISTS `servicios`;

CREATE TABLE `servicios` (
  `servicio_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_servicio` varchar(150) NOT NULL,
  `descripcion` text,
  `precio_base` decimal(10,2) NOT NULL,
  PRIMARY KEY (`servicio_id`),
  UNIQUE KEY `nombre_servicio` (`nombre_servicio`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `servicios` */

/*Table structure for table `t_rol` */

DROP TABLE IF EXISTS `t_rol`;

CREATE TABLE `t_rol` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(100) NOT NULL,
  `privilegio` text,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

/*Data for the table `t_rol` */

insert  into `t_rol`(`id_rol`,`nombre_rol`,`privilegio`) values (1,'Administrador','Control total del sistema'),(2,'Gerente','Gestión de personal y reportes'),(3,'Vendedor','Gestión de clientes y ventas'),(4,'Mecánico','Servicios técnicos y tareas');

/*Table structure for table `t_us_departamento` */

DROP TABLE IF EXISTS `t_us_departamento`;

CREATE TABLE `t_us_departamento` (
  `id_departamento` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_departamento` varchar(100) NOT NULL,
  `descripcion` text,
  PRIMARY KEY (`id_departamento`),
  UNIQUE KEY `nombre_departamento` (`nombre_departamento`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

/*Data for the table `t_us_departamento` */

insert  into `t_us_departamento`(`id_departamento`,`nombre_departamento`,`descripcion`) values (1,'Administración','Departamento de gestión general'),(2,'Ventas','Departamento de atención al cliente y ventas'),(3,'Taller','Departamento de servicios mecánicos'),(4,'Contabilidad','Departamento financiero'),(5,'Limpieza','Departamento de mantenimiento de instalaciones');

/*Table structure for table `t_usuarios` */

DROP TABLE IF EXISTS `t_usuarios`;

CREATE TABLE `t_usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(255) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telefono1` varchar(20) DEFAULT NULL,
  `telefono2` varchar(20) DEFAULT NULL,
  `rol_id` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_nacimiento` date DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `id_departamento` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `rol_id` (`rol_id`),
  KEY `id_departamento` (`id_departamento`),
  CONSTRAINT `t_usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `t_rol` (`id_rol`),
  CONSTRAINT `t_usuarios_ibfk_2` FOREIGN KEY (`id_departamento`) REFERENCES `t_us_departamento` (`id_departamento`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;

/*Data for the table `t_usuarios` */

insert  into `t_usuarios`(`id_usuario`,`nombre_completo`,`nombre_usuario`,`password`,`email`,`telefono1`,`telefono2`,`rol_id`,`fecha_registro`,`fecha_nacimiento`,`foto`,`id_departamento`) values (6,'Usuario de Prueba','testuser','$2y$10$UTTl/TmntG1yDBdzPZA2vO2vQKUOTO4xJCgOXizh4cx4j8ynCI6Gm','prueba@gmail.com','+504 1111-2222','',1,'2025-07-06 20:37:20','0000-00-00','',3),(8,'Jose Antonio Rodriguez','josea33','$2y$10$p536sqZVoL1yB/JRkJBT5O2jkdu.xl3ekUQoiFaqwvsyeAWZVc9QK','antoniojte1@gmail.com','+504 9999900','',1,'2025-07-06 21:12:46','0000-00-00','',3),(9,'Senia Teruel','senia','$2y$10$kgHy6Jk46526WIHHE/OKreFqm7H3Mi5rQWAC3Bns0e9Lb4.rdl2gO','senia@gmail.com','+504 97402027','',1,'2025-08-13 14:40:56','0000-00-00','',4);

/*Table structure for table `vehiculos` */

DROP TABLE IF EXISTS `vehiculos`;

CREATE TABLE `vehiculos` (
  `vehiculo_id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `placa` varchar(10) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(50) NOT NULL,
  `anio` year(4) NOT NULL,
  PRIMARY KEY (`vehiculo_id`),
  UNIQUE KEY `placa` (`placa`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `vehiculos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `old_clientes` (`cliente_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

/*Data for the table `vehiculos` */

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
