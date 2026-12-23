-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 17-11-2026 a las 05:18:47
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `farmacia_cruce`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id_compra` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_compra` datetime NOT NULL DEFAULT current_timestamp(),
  `total_compra` decimal(10,2) NOT NULL CHECK (`total_compra` >= 0.00),
  `estado` enum('Pendiente','Recibido','Cancelado') DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id_compra`, `id_proveedor`, `id_usuario`, `fecha_compra`, `total_compra`, `estado`) VALUES
(1, 1, 1, '2026-10-10 10:30:00', 175000.00, 'Recibido'),
(2, 2, 2, '2026-10-12 14:15:00', 56000.00, 'Pendiente'),
(3, 3, 2, '2026-10-25 09:00:00', 210000.00, 'Pendiente'),
(4, 1, 1, '2026-11-03 22:44:27', 8400000.00, 'Pendiente'),
(5, 3, 1, '2026-11-04 00:06:45', 767000.00, 'Pendiente'),
(6, 1, 1, '2026-11-05 10:50:42', 795000.00, 'Pendiente'),
(7, 3, 1, '2026-11-05 11:02:17', 175000.00, 'Pendiente'),
(8, 2, 1, '2026-11-05 11:07:59', 200000.00, 'Pendiente'),
(9, 2, 1, '2026-11-05 11:17:46', 340000.00, 'Pendiente'),
(10, 1, 1, '2026-11-13 20:12:29', 1700000.00, 'Pendiente'),
(11, 3, 1, '2026-11-16 23:59:06', 350000.00, 'Pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id_configuracion` int(11) NOT NULL,
  `clave` varchar(50) NOT NULL,
  `valor` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`id_configuracion`, `clave`, `valor`) VALUES
(1, 'horarios', 'Lunes a Sábados de 08:30 a 21:00 hs. Atención de guardia por ventanilla nocturna.'),
(2, 'direccion', 'Av. Bustillo Km 5, San Carlos de Bariloche, Río Negro.'),
(3, 'medios_pago', 'Efectivo, Tarjetas de Débito y Crédito, BNA+, Mercado Pago y ePagos.'),
(4, 'obras_sociales_convenio', 'Aceptamos PAMI, OSDE, Swiss Medical, Galeno, IProSS, OSECAC, Medifé y Plan Materno Infantil.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_compras`
--

CREATE TABLE `detalle_compras` (
  `id_detalle_compra` int(11) NOT NULL,
  `id_compra` int(11) NOT NULL,
  `id_lote` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL CHECK (`cantidad` > 0),
  `precio_costo` decimal(10,2) NOT NULL CHECK (`precio_costo` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_compras`
--

INSERT INTO `detalle_compras` (`id_detalle_compra`, `id_compra`, `id_lote`, `cantidad`, `precio_costo`) VALUES
(1, 1, 1, 50, 3500.00),
(2, 2, 3, 20, 2800.00),
(3, 3, 6, 20, 10500.00),
(4, 4, 51, 1500, 5600.00),
(5, 5, 52, 118, 6500.00),
(6, 6, 53, 150, 5300.00),
(7, 7, 54, 125, 1400.00),
(8, 8, 55, 100, 2000.00),
(9, 9, 56, 50, 6800.00),
(10, 10, 57, 250, 6800.00),
(11, 11, 58, 100, 3500.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_ventas`
--

CREATE TABLE `detalle_ventas` (
  `id_detalle_venta` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_lote` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL CHECK (`cantidad` > 0),
  `precio_unitario` decimal(10,2) NOT NULL CHECK (`precio_unitario` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_ventas`
--

INSERT INTO `detalle_ventas` (`id_detalle_venta`, `id_venta`, `id_lote`, `cantidad`, `precio_unitario`) VALUES
(1, 1, 2, 1, 12005.62),
(2, 2, 1, 1, 6588.45),
(3, 3, 6, 1, 16837.15),
(4, 4, 1, 10, 6588.45),
(5, 5, 2, 2, 12005.62),
(6, 6, 45, 1, 1610.51),
(7, 7, 47, 1, 2049.74),
(8, 7, 49, 1, 9516.65),
(9, 8, 8, 1, 7466.91),
(10, 9, 22, 1, 4685.12),
(11, 9, 10, 1, 5709.99),
(12, 10, 47, 2, 2049.74),
(13, 11, 47, 1, 2049.74),
(14, 12, 46, 1, 7027.68),
(15, 13, 46, 1, 7027.68),
(16, 13, 8, 1, 7466.91),
(17, 14, 10, 2, 5709.99),
(18, 14, 11, 3, 6734.86),
(19, 15, 14, 1, 20790.22),
(20, 16, 2, 2, 12005.62),
(21, 16, 47, 1, 2049.74),
(22, 17, 2, 1, 12005.62),
(23, 17, 45, 1, 1610.51),
(24, 17, 44, 1, 3074.61),
(25, 18, 16, 1, 10980.75),
(26, 18, 44, 1, 3074.61),
(27, 18, 19, 1, 7906.14),
(28, 19, 12, 1, 3367.43),
(29, 19, 56, 1, 9516.65),
(30, 20, 10, 2, 5709.99),
(31, 21, 22, 1, 3872.00),
(32, 22, 41, 2, 10769.00),
(33, 23, 57, 2, 10769.00),
(34, 23, 44, 1, 2541.00),
(35, 24, 44, 2, 2541.00),
(36, 25, 26, 1, 7623.00),
(37, 25, 3, 1, 3751.00),
(38, 25, 56, 1, 7865.00),
(39, 26, 48, 1, 3146.00),
(40, 26, 8, 1, 6171.00),
(41, 26, 7, 1, 5082.00),
(42, 27, 11, 1, 5566.00),
(43, 28, 11, 1, 5566.00),
(44, 28, 8, 1, 6171.00),
(45, 28, 32, 1, 4719.00),
(46, 28, 56, 1, 7865.00),
(47, 29, 27, 1, 9559.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `lotes`
--

CREATE TABLE `lotes` (
  `id_lote` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `numero_lote` varchar(50) NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `cantidad_disponible` int(11) NOT NULL CHECK (`cantidad_disponible` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `lotes`
--

INSERT INTO `lotes` (`id_lote`, `id_producto`, `numero_lote`, `fecha_vencimiento`, `cantidad_disponible`) VALUES
(1, 1, 'L-2026-01', '2026-11-20', 82),
(2, 2, 'L-2026-08', '2027-04-15', 7),
(3, 3, 'L-2026-03', '2026-12-05', 39),
(4, 4, 'L-2026-05', '2027-01-10', 15),
(5, 5, 'L-2026-09', '2027-08-20', 50),
(6, 6, 'L-2026-10', '2027-05-12', 18),
(7, 7, 'L-2026-11', '2026-11-15', 29),
(8, 8, 'L-2026-12', '2027-09-01', 18),
(9, 9, 'L-2026-13', '2027-06-18', 14),
(10, 10, 'L-2026-14', '2027-07-30', 20),
(11, 11, 'L-GEN-11', '2027-12-31', 15),
(12, 12, 'L-GEN-12', '2027-12-31', 19),
(13, 13, 'L-GEN-13', '2027-12-31', 20),
(14, 14, 'L-GEN-14', '2027-12-31', 19),
(15, 15, 'L-GEN-15', '2027-12-31', 20),
(16, 16, 'L-GEN-16', '2027-12-31', 19),
(17, 17, 'L-GEN-17', '2027-12-31', 20),
(18, 18, 'L-GEN-18', '2027-12-31', 20),
(19, 19, 'L-GEN-19', '2027-12-31', 19),
(20, 20, 'L-GEN-20', '2027-12-31', 20),
(21, 21, 'L-GEN-21', '2027-12-31', 20),
(22, 22, 'L-GEN-22', '2027-12-31', 18),
(23, 23, 'L-GEN-23', '2027-12-31', 20),
(24, 24, 'L-GEN-24', '2027-12-31', 20),
(25, 25, 'L-GEN-25', '2027-12-31', 20),
(26, 26, 'L-GEN-26', '2027-12-31', 19),
(27, 27, 'L-GEN-27', '2027-12-31', 19),
(28, 28, 'L-GEN-28', '2027-12-31', 20),
(29, 29, 'L-GEN-29', '2027-12-31', 20),
(30, 30, 'L-GEN-30', '2027-12-31', 20),
(31, 31, 'L-GEN-31', '2027-12-31', 20),
(32, 32, 'L-GEN-32', '2027-12-31', 19),
(33, 33, 'L-GEN-33', '2027-12-31', 20),
(34, 34, 'L-GEN-34', '2027-12-31', 20),
(35, 35, 'L-GEN-35', '2027-12-31', 20),
(36, 36, 'L-GEN-36', '2027-12-31', 20),
(37, 37, 'L-GEN-37', '2027-12-31', 20),
(38, 38, 'L-GEN-38', '2027-12-31', 20),
(39, 39, 'L-GEN-39', '2027-12-31', 20),
(40, 40, 'L-GEN-40', '2027-12-31', 20),
(41, 41, 'L-GEN-41', '2027-12-31', 18),
(42, 42, 'L-GEN-42', '2027-12-31', 20),
(43, 43, 'L-GEN-43', '2027-12-31', 20),
(44, 44, 'L-GEN-44', '2027-12-31', 15),
(45, 45, 'L-GEN-45', '2027-12-31', 18),
(46, 46, 'L-GEN-46', '2027-12-31', 18),
(47, 47, 'L-GEN-47', '2027-12-31', 15),
(48, 48, 'L-GEN-48', '2027-12-31', 19),
(49, 49, 'L-GEN-49', '2027-12-31', 19),
(50, 50, 'L-GEN-50', '2027-12-31', 80),
(51, 3, 'L-2027-05', '2027-04-15', 1500),
(52, 2, 'L-2028-05', '2028-11-30', 118),
(53, 12, 'L-2028-12', '2028-12-30', 150),
(54, 44, 'L-2029-12', '2029-12-24', 125),
(55, 19, 'L-2029-12', '2029-12-03', 100),
(56, 49, 'L-GEN-05', '2027-05-10', 47),
(57, 41, 'L-2027-06', '2027-06-25', 248),
(58, 22, 'L-2027-10', '2026-10-10', 100);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `obras_sociales`
--

CREATE TABLE `obras_sociales` (
  `id_obra_social` int(11) NOT NULL,
  `nombre_obra_social` varchar(100) NOT NULL,
  `cuit_os` varchar(13) NOT NULL,
  `porcentaje_cobertura` decimal(5,2) NOT NULL CHECK (`porcentaje_cobertura` >= 0.00),
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `obras_sociales`
--

INSERT INTO `obras_sociales` (`id_obra_social`, `nombre_obra_social`, `cuit_os`, `porcentaje_cobertura`, `estado`) VALUES
(1, 'Particular / Sin Cobertura', '00-00000000-0', 0.00, 'Activo'),
(2, 'PAMI', '30-54666045-7', 70.00, 'Activo'),
(3, 'OSDE', '30-54683510-4', 40.00, 'Activo'),
(4, 'Swiss Medical', '30-67891234-9', 40.00, 'Activo'),
(5, 'Galeno', '30-65432198-2', 40.00, 'Activo'),
(6, 'IProSS (Río Negro)', '30-99900123-1', 50.00, 'Activo'),
(7, 'OSECAC', '30-53456789-5', 40.00, 'Activo'),
(8, 'Plan Materno Infantil', '30-99999999-9', 100.00, 'Activo'),
(9, 'Medifé', '30-70891234-3', 40.00, 'Activo'),
(10, 'UPCN Cobertura Salud', '30-58912345-6', 30.00, 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `codigo_barras` varchar(50) NOT NULL,
  `descripcion` varchar(150) NOT NULL,
  `precio_venta` decimal(10,2) NOT NULL CHECK (`precio_venta` >= 0.00),
  `stock_minimo` int(11) NOT NULL CHECK (`stock_minimo` >= 0),
  `requiere_receta` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `codigo_barras`, `descripcion`, `precio_venta`, `stock_minimo`, `requiere_receta`) VALUES
(1, '7791234567890', 'Ibuprofeno 600mg (Caja x 20 comp.)', 4500.00, 10, 1),
(2, '7799876543210', 'Amoxicilina 500mg (Caja x 16 cap.)', 8200.00, 8, 1),
(3, '7795555444433', 'Paracetamol 500mg (Caja x 10 comp.)', 3100.00, 15, 0),
(4, '7791111222233', 'Loratadina 10mg (Caja x 10 comp.)', 2900.00, 6, 0),
(5, '779000000001', 'Ibupirac 400mg (Caja x 10 comp.)', 3800.00, 10, 0),
(6, '779000000002', 'Amoxidal Duo 875mg (x 14 comp.)', 11500.00, 5, 1),
(7, '779000000003', 'Tafirol 1g (Caja x 20 comp.)', 4200.00, 12, 0),
(8, '779000000004', 'Actron 600mg Fastcaps (x 10)', 5100.00, 8, 0),
(9, '779000000005', 'Sertal Compuesto (Caja x 10)', 4900.00, 10, 1),
(10, '779000000006', 'Buscapina Fem (Caja x 10)', 3900.00, 8, 0),
(11, '779000000007', 'Reliveran Gotas 20ml', 4600.00, 5, 1),
(12, '779000000008', 'Aspirineta 100mg (Caja x 28)', 2300.00, 15, 0),
(13, '779000000009', 'Lotrial 10mg (Caja x 30)', 7200.00, 6, 1),
(14, '779000000010', 'Optamox Duo 1g (x 14 comp.)', 14200.00, 5, 1),
(15, '779000000011', 'Clonagin 0.5mg (Caja x 30)', 6800.00, 10, 1),
(16, '779000000012', 'Alplax 1mg (Caja x 30 comp.)', 7500.00, 10, 1),
(17, '779000000013', 'Sermion 30mg (Caja x 30)', 18900.00, 4, 1),
(18, '779000000014', 'Mopen Duo 875mg (x 14 comp.)', 10800.00, 5, 1),
(19, '779000000015', 'Omeprazol 20mg (Caja x 28 cap.)', 5400.00, 12, 1),
(20, '779000000016', 'Pantoprazol 40mg (Caja x 28)', 9100.00, 6, 1),
(21, '779000000017', 'Taural 150mg (Caja x 20 comp.)', 4800.00, 8, 0),
(22, '779000000018', 'Bayer Aspirina 500mg (x 20)', 3200.00, 15, 0),
(23, '779000000019', 'Cafiaspirina (Caja x 30 comp.)', 4100.00, 10, 0),
(24, '779000000020', 'Migral 500 (Caja x 10 comp.)', 5600.00, 8, 0),
(25, '779000000021', 'Tetralysal 300mg (Caja x 28)', 24500.00, 3, 1),
(26, '779000000022', 'Azitromicina 500mg (x 3 comp.)', 6300.00, 8, 1),
(27, '779000000023', 'Ciprofloxacina 500mg (x 10)', 7900.00, 6, 1),
(28, '779000000024', 'Bactrim Forte (Caja x 10 comp.)', 8400.00, 5, 1),
(29, '779000000025', 'Dexametasona 4mg (Caja x 10)', 3700.00, 10, 1),
(30, '779000000026', 'Betametasona 1mg (Gotas 20ml)', 4200.00, 6, 1),
(31, '779000000027', 'Voltaren 75mg Inj (x 5 ampollas)', 9800.00, 4, 1),
(32, '779000000028', 'Diclofenac 50mg (Caja x 15)', 3900.00, 12, 1),
(33, '779000000029', 'Doxium 500mg (Caja x 30 comp.)', 16700.00, 4, 1),
(34, '779000000030', 'Daflon 500mg (Caja x 30 comp.)', 21300.00, 5, 1),
(35, '779000000031', 'Losartan 50mg (Caja x 30 comp.)', 5800.00, 15, 1),
(36, '779000000032', 'Amlodipina 5mg (Caja x 30)', 4900.00, 10, 1),
(37, '779000000033', 'Atorvastatin 20mg (Caja x 30)', 11200.00, 8, 1),
(38, '779000000034', 'Rosuvastatina 10mg (x 30)', 13400.00, 6, 1),
(39, '779000000035', 'Metformina 850mg (Caja x 60)', 6900.00, 15, 1),
(40, '779000000036', 'Glibenclamida 5mg (Caja x 30)', 3400.00, 10, 1),
(41, '779000000037', 'Levotiroxina 100mcg (x 50)', 8900.00, 20, 1),
(42, '779000000038', 'Sertralina 50mg (Caja x 30)', 9700.00, 8, 1),
(43, '779000000039', 'Fluoxetina 20mg (Caja x 30)', 8100.00, 6, 1),
(44, '779000000040', 'Alcohol Sanitizante 70% 500ml', 2100.00, 25, 0),
(45, '779000000041', 'Gasa Estéril 10x10cm (Pack x 5)', 1100.00, 40, 0),
(46, '779000000042', 'Barbijos Triple Capa (Caja x 50)', 4800.00, 15, 0),
(47, '779000000043', 'Agua Oxigenada 10 vol. 250ml', 1400.00, 20, 0),
(48, '779000000044', 'Cinta Hipoalergénica 2.5cm', 2600.00, 15, 0),
(49, '779000000045', 'Termómetro Digital Corporal', 6500.00, 5, 0),
(50, '779000000046', 'Jeringa 5ml con Aguja (x 10)', 2800.00, 30, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id_proveedor` int(11) NOT NULL,
  `razon_social` varchar(100) NOT NULL,
  `cuit` varchar(13) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id_proveedor`, `razon_social`, `cuit`, `telefono`, `email`) VALUES
(1, 'Droguería Sur S.A.', '30-71112223-4', '0294-4422111', 'ventas@drogueriasur.com'),
(2, 'Droguería Monza', '30-72223334-5', '0294-4433222', 'pedidos@drogueriamonza.com'),
(3, 'Droguería Alemana', '30-73334445-6', '0294-4444555', 'contacto@drogueriaalemana.com'),
(4, 'Droguería del Sud', '30-74445556-7', '0294-4455666', 'atencion@drogueriadelsud.com');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  `nombre_completo` varchar(100) NOT NULL,
  `rol` enum('Dueño','Farmacéutico','Mostrador','Cajero') NOT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_usuario`, `contrasena_hash`, `nombre_completo`, `rol`, `estado`) VALUES
(1, 'marcos_aguilar', '1234', 'Marcos Aguilar', 'Dueño', 'Activo'),
(2, 'lucia_gomez', '1234', 'Dra. Lucía Gómez', 'Farmacéutico', 'Activo'),
(3, 'esteban_quito', '1234', 'Esteban Quito', 'Mostrador', 'Activo'),
(4, 'cajero_1', '1234', 'Carlos Pérez', 'Cajero', 'Activo'),
(5, 'cajero_2', '1234', 'Mariana Rossi', 'Cajero', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_obra_social` int(11) DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `total_bruto` decimal(10,2) NOT NULL CHECK (`total_bruto` >= 0.00),
  `descuento_os` decimal(10,2) NOT NULL DEFAULT 0.00 CHECK (`descuento_os` >= 0.00),
  `total_neto` decimal(10,2) NOT NULL CHECK (`total_neto` >= 0.00),
  `medio_pago` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_usuario`, `id_obra_social`, `fecha_hora`, `total_bruto`, `descuento_os`, `total_neto`, `medio_pago`) VALUES
(1, 4, 2, '2026-10-28 09:15:00', 12005.62, 5740.00, 6265.62, 'Efectivo'),
(2, 4, 1, '2026-10-29 11:00:00', 6588.45, 0.00, 6588.45, 'Mercado Pago'),
(3, 5, 3, '2026-10-30 16:45:00', 16837.15, 4600.00, 12237.15, 'Tarjeta Débito'),
(4, 1, 1, '2026-11-03 22:45:12', 65884.50, 0.00, 65884.50, 'Efectivo'),
(5, 1, 4, '2026-11-03 22:45:55', 24011.24, 6560.00, 17451.24, 'Efectivo'),
(6, 1, 1, '2026-11-03 22:47:25', 1610.51, 0.00, 1610.51, 'Efectivo'),
(7, 1, 4, '2026-11-03 23:00:39', 11566.39, 3160.00, 8406.39, 'Efectivo'),
(8, 1, 4, '2026-11-03 23:01:16', 7466.91, 2040.00, 5426.91, 'Efectivo'),
(9, 1, 1, '2026-11-03 23:45:38', 10395.11, 0.00, 10395.11, 'Efectivo'),
(10, 1, 1, '2026-11-03 23:52:49', 4099.48, 0.00, 4099.48, 'Efectivo'),
(11, 1, 1, '2026-11-04 23:11:14', 2049.74, 0.00, 2049.74, 'Efectivo'),
(12, 1, 1, '2026-11-04 23:15:05', 7027.68, 0.00, 7027.68, 'Efectivo'),
(13, 1, 1, '2026-11-04 23:23:03', 14494.59, 0.00, 14494.59, 'Efectivo'),
(14, 1, 9, '2026-11-04 23:31:33', 31624.56, 8640.00, 22984.56, 'Efectivo'),
(15, 1, 9, '2026-11-04 23:33:30', 20790.22, 5680.00, 15110.22, 'Efectivo'),
(16, 1, 1, '2026-11-05 10:20:13', 26060.98, 0.00, 26060.98, 'Efectivo'),
(17, 1, 4, '2026-11-05 10:22:11', 16690.74, 4560.00, 12130.74, 'Efectivo'),
(18, 1, 1, '2026-11-05 11:09:46', 21961.50, 0.00, 21961.50, 'Efectivo'),
(19, 1, 1, '2026-11-05 11:23:14', 12884.08, 0.00, 12884.08, 'Efectivo'),
(20, 1, 1, '2026-11-05 11:26:47', 11419.98, 0.00, 11419.98, 'Efectivo'),
(21, 4, 1, '2026-11-05 12:48:36', 3872.00, 0.00, 3872.00, 'Efectivo'),
(22, 5, 3, '2026-11-06 17:50:56', 21538.00, 8615.20, 12922.80, 'Efectivo'),
(23, 1, 7, '2026-11-13 20:14:24', 24079.00, 9631.60, 14447.40, 'Efectivo'),
(24, 1, 5, '2026-11-16 12:32:27', 5082.00, 2032.80, 3049.20, 'Efectivo'),
(25, 1, 5, '2026-11-16 23:57:14', 19239.00, 7695.60, 11543.40, 'Efectivo'),
(26, 1, 1, '2026-11-16 23:57:49', 14399.00, 0.00, 14399.00, 'Efectivo'),
(27, 1, 1, '2026-11-16 23:58:01', 5566.00, 0.00, 5566.00, 'Efectivo'),
(28, 1, 1, '2026-11-16 23:58:43', 24321.00, 0.00, 24321.00, 'Efectivo'),
(29, 1, 1, '2026-11-16 23:59:57', 9559.00, 0.00, 9559.00, 'Efectivo');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id_compra`),
  ADD KEY `id_proveedor` (`id_proveedor`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id_configuracion`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD PRIMARY KEY (`id_detalle_compra`),
  ADD KEY `id_compra` (`id_compra`),
  ADD KEY `id_lote` (`id_lote`);

--
-- Indices de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD PRIMARY KEY (`id_detalle_venta`),
  ADD KEY `id_venta` (`id_venta`),
  ADD KEY `id_lote` (`id_lote`);

--
-- Indices de la tabla `lotes`
--
ALTER TABLE `lotes`
  ADD PRIMARY KEY (`id_lote`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `obras_sociales`
--
ALTER TABLE `obras_sociales`
  ADD PRIMARY KEY (`id_obra_social`),
  ADD UNIQUE KEY `cuit_os` (`cuit_os`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `codigo_barras` (`codigo_barras`),
  ADD KEY `codigo_barras_2` (`codigo_barras`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id_proveedor`),
  ADD UNIQUE KEY `cuit` (`cuit`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_obra_social` (`id_obra_social`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id_compra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id_configuracion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id_detalle_compra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  MODIFY `id_detalle_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id_lote` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT de la tabla `obras_sociales`
--
ALTER TABLE `obras_sociales`
  MODIFY `id_obra_social` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`),
  ADD CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD CONSTRAINT `detalle_compras_ibfk_1` FOREIGN KEY (`id_compra`) REFERENCES `compras` (`id_compra`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_compras_ibfk_2` FOREIGN KEY (`id_lote`) REFERENCES `lotes` (`id_lote`);

--
-- Filtros para la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`id_lote`) REFERENCES `lotes` (`id_lote`);

--
-- Filtros para la tabla `lotes`
--
ALTER TABLE `lotes`
  ADD CONSTRAINT `lotes_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_obra_social`) REFERENCES `obras_sociales` (`id_obra_social`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
