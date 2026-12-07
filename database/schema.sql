-- ============================================================
-- SGBI - Sistema de Gestión Bibliotecaria Integral
-- Esquema de base de datos (estructura + catálogos)
--
-- Compatible con MariaDB 10.4+ / MySQL 5.7+
-- NO incluye datos personales, usuarios ni cuentas de administrador.
-- Después de importar, crea el primer administrador (ver README).
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sb_up_cruc`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sb_up_cruc`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sb_up_cruc`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `afiliacion`
--

CREATE TABLE `afiliacion` (
  `id_afiliacion` int(11) NOT NULL,
  `nombre_afiliacion` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `afiliacion`
--

INSERT INTO `afiliacion` (`id_afiliacion`, `nombre_afiliacion`) VALUES
(1, 'Universidad de Panamá'),
(2, 'Otra Universidad'),
(3, 'Particular');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bibliotecario`
--

CREATE TABLE `bibliotecario` (
  `id_bibliotecario` int(11) NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `cedula` varchar(12) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `es_administrador` tinyint(1) DEFAULT 0,
  `intentos_fallidos` int(11) NOT NULL DEFAULT 0,
  `ultimo_intento` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carrera`
--

CREATE TABLE `carrera` (
  `id_carrera` int(11) NOT NULL,
  `nombre_carrera` varchar(100) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Activa, 0: Desactivada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `carrera`
--

INSERT INTO `carrera` (`id_carrera`, `nombre_carrera`, `activa`) VALUES
(1, 'Licenciatura en Administración de Empresas', 1),
(2, 'Licenciatura en Administración de Mercadeo, Promoción y Venta', 1),
(3, 'Licenciatura en Administración de Recursos Humanos', 1),
(4, 'Licenciatura en Contabilidad', 1),
(5, 'Licenciatura en Ingeniería y Operaciones Logística Empresarial', 1),
(6, 'Licenciatura en Administración Pública', 1),
(7, 'Licenciatura en Administración Pública Aduanera', 1),
(8, 'Licenciatura en Trabajo Social', 1),
(9, 'Licenciatura en Educación Primaria', 1),
(10, 'Licenciatura en Educación Preescolar', 1),
(11, 'Licenciatura en Educación con Especialización en Orientación Educativa y Profesional', 1),
(12, 'Licenciatura en Psicopedagogía', 1),
(13, 'Profesorado en Educación', 1),
(14, 'Profesorado en Educación Media Diversificada', 1),
(15, 'Licenciatura en Matemáticas', 1),
(16, 'Docencia en Matemática', 1),
(17, 'Licenciatura en Ciencias y Tecnología de Alimentos', 1),
(18, 'Licenciatura en Recursos Naturales y Ambiente', 1),
(19, 'Licenciatura en Biología', 1),
(20, 'Licenciatura en Docencia de la Química', 1),
(21, 'Licenciatura en Registros Médicos y Estadísticas de Salud', 1),
(22, 'Licenciatura en Derecho y Ciencias Políticas', 1),
(23, 'Licenciatura en Farmacia', 1),
(24, 'Licenciatura en Enfermería', 1),
(25, 'Licenciatura en Finanzas y Banca', 1),
(26, 'Técnico en Asistencia Odontológica', 1),
(27, 'Licenciatura en Geografía e Historia', 1),
(28, 'Licenciatura en Turismo Alternativo', 1),
(29, 'Licenciatura en Español', 1),
(30, 'Licenciatura en Inglés', 1),
(31, 'Licenciatura en Educación Física', 1),
(32, 'Licenciatura en Informática para la Gestión Educativa y Empresarial', 1),
(33, 'Licenciatura en Ingeniería Informática', 1),
(34, 'Licenciatura en Gerencia en Comercio Electrónico', 1),
(35, 'Licenciatura en Bellas Artes con Especialización en Música', 1),
(36, 'Ingeniería Agroforestal', 1),
(37, 'Licenciatura en Gastronomía', 1),
(38, 'Técnico y Licenciatura en Ingeniería de Energías Renovables', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria`
--

CREATE TABLE `categoria` (
  `id_categoria` int(11) NOT NULL,
  `nombre_categoria` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nombre_categoria`) VALUES
(1, 'Matemáticas'),
(2, 'Física'),
(3, 'Química'),
(4, 'Biología'),
(5, 'Historia'),
(6, 'Literatura'),
(7, 'Ingeniería'),
(8, 'Medicina'),
(9, 'Derecho'),
(10, 'Economía');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `computadora`
--

CREATE TABLE `computadora` (
  `id_computadora` int(11) NOT NULL,
  `numero` int(11) NOT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Disponible, 0: Reservada, 2: Mantenimiento, 3: Desactivada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `computadora`
--

INSERT INTO `computadora` (`id_computadora`, `numero`, `disponible`) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 3, 1),
(4, 4, 1),
(5, 5, 1),
(6, 6, 1),
(7, 7, 1),
(8, 8, 1),
(9, 9, 1),
(10, 10, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultad`
--

CREATE TABLE `facultad` (
  `id_facultad` int(11) NOT NULL,
  `nombre_facultad` varchar(100) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Activa, 0: Desactivada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facultad`
--

INSERT INTO `facultad` (`id_facultad`, `nombre_facultad`, `activa`) VALUES
(1, 'Administración de Empresas y Contabilidad', 1),
(2, 'Administración Pública', 1),
(3, 'Ciencias de la Educación', 1),
(4, 'Ciencias Naturales, Exactas y Tecnología', 1),
(5, 'Derecho y Ciencias Políticas', 1),
(6, 'Farmacia', 1),
(7, 'Enfermería', 1),
(8, 'Economía', 1),
(9, 'Odontología', 1),
(10, 'Humanidades', 1),
(11, 'Informática, Electrónica y Comunicación', 1),
(12, 'Bellas Artes', 1),
(13, 'Ciencias Agropecuarias', 1),
(14, 'Ingeniería', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultadcarrera`
--

CREATE TABLE `facultadcarrera` (
  `id_facultad` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facultadcarrera`
--

INSERT INTO `facultadcarrera` (`id_facultad`, `id_carrera`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(2, 6),
(2, 7),
(2, 8),
(3, 9),
(3, 10),
(3, 11),
(3, 12),
(3, 13),
(3, 14),
(4, 15),
(4, 16),
(4, 17),
(4, 18),
(4, 19),
(4, 20),
(4, 21),
(5, 22),
(6, 23),
(7, 24),
(8, 25),
(9, 26),
(10, 27),
(10, 28),
(10, 29),
(10, 30),
(10, 31),
(11, 32),
(11, 33),
(11, 34),
(12, 35),
(13, 36),
(13, 37),
(14, 38);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `libro`
--

CREATE TABLE `libro` (
  `id_libro` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `autor` varchar(150) NOT NULL,
  `anio_publicacion` int(4) DEFAULT NULL,
  `codigo_unico` varchar(20) NOT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Disponible, 0: Reservado, 2: Desactivado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `libro`
--

INSERT INTO `libro` (`id_libro`, `titulo`, `autor`, `anio_publicacion`, `codigo_unico`, `id_categoria`, `disponible`) VALUES
(1, 'Cálculo', 'James Stewart', 2012, '1001', 1, 1),
(2, 'Álgebra Lineal', 'Gilbert Strang', 2003, '1002', 1, 1),
(3, 'Física Universitaria', 'Sears & Zemansky', 2006, '2001', 2, 1),
(4, 'Química General', 'Raymond Chang', 2010, '3001', 3, 1),
(5, 'Biología Molecular de la Célula', 'Bruce Alberts', 2019, '4001', 4, 1),
(6, 'Historia del Mundo', 'J.M. Roberts', 2020, '5001', 5, 1),
(7, 'Cien Años de Soledad', 'Gabriel García Márquez', 2015, '6001', 6, 1),
(8, 'Introducción a la Ingeniería', 'John Doe', 1998, '7001', 7, 1),
(9, 'Anatomía Humana', 'Henry Gray', 1986, '8001', 8, 1),
(10, 'Principios de Economía', 'Gregory Mankiw', 2012, '10001', 10, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservacomputadora`
--

CREATE TABLE `reservacomputadora` (
  `id_reserva_pc` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_computadora` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `id_turno` int(11) NOT NULL,
  `id_tipo_uso` int(11) NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `origen` varchar(20) NOT NULL DEFAULT 'cliente' COMMENT 'Origen de la reserva: cliente o admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservalibro`
--

CREATE TABLE `reservalibro` (
  `id_reserva_libro` int(11) NOT NULL,
  `id_libro` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `id_tipo_reserva` int(11) NOT NULL,
  `id_turno` int(11) NOT NULL,
  `hora_entrega` time DEFAULT NULL,
  `fecha_hora_devolucion` datetime DEFAULT NULL,
  `origen` varchar(20) NOT NULL DEFAULT 'cliente' COMMENT 'Origen de la reserva: cliente o admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tiporeserva`
--

CREATE TABLE `tiporeserva` (
  `id_tipo_reserva` int(11) NOT NULL,
  `nombre_tipo_reserva` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tiporeserva`
--

INSERT INTO `tiporeserva` (`id_tipo_reserva`, `nombre_tipo_reserva`) VALUES
(1, 'Consulta en Sala'),
(2, 'Préstamo Externo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipouso`
--

CREATE TABLE `tipouso` (
  `id_tipo_uso` int(11) NOT NULL,
  `nombre_tipo_uso` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipouso`
--

INSERT INTO `tipouso` (`id_tipo_uso`, `nombre_tipo_uso`) VALUES
(1, 'Internet'),
(2, 'Trabajo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipousuario`
--

CREATE TABLE `tipousuario` (
  `id_tipo_usuario` int(11) NOT NULL,
  `nombre_tipo_usuario` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipousuario`
--

INSERT INTO `tipousuario` (`id_tipo_usuario`, `nombre_tipo_usuario`) VALUES
(1, 'Estudiante'),
(2, 'Profesor'),
(3, 'Administrativo'),
(4, 'Visitante');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `turno`
--

CREATE TABLE `turno` (
  `id_turno` int(11) NOT NULL,
  `nombre_turno` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `turno`
--

INSERT INTO `turno` (`id_turno`, `nombre_turno`) VALUES
(1, 'Matutino'),
(2, 'Vespertino'),
(3, 'Nocturno');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `cedula` varchar(12) NOT NULL,
  `id_afiliacion` int(11) NOT NULL,
  `id_tipo_usuario` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_externo_detalle`
--

CREATE TABLE `usuario_externo_detalle` (
  `id_usuario` int(11) NOT NULL,
  `universidad_externa` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_interno_detalle`
--

CREATE TABLE `usuario_interno_detalle` (
  `id_usuario` int(11) NOT NULL,
  `id_facultad` int(11) NOT NULL,
  `id_carrera` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_particular_detalle`
--

CREATE TABLE `usuario_particular_detalle` (
  `id_usuario` int(11) NOT NULL,
  `celular` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `afiliacion`
--
ALTER TABLE `afiliacion`
  ADD PRIMARY KEY (`id_afiliacion`);

--
-- Indices de la tabla `bibliotecario`
--
ALTER TABLE `bibliotecario`
  ADD PRIMARY KEY (`id_bibliotecario`),
  ADD UNIQUE KEY `cedula` (`cedula`);

--
-- Indices de la tabla `carrera`
--
ALTER TABLE `carrera`
  ADD PRIMARY KEY (`id_carrera`);

--
-- Indices de la tabla `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`id_categoria`);

--
-- Indices de la tabla `computadora`
--
ALTER TABLE `computadora`
  ADD PRIMARY KEY (`id_computadora`),
  ADD UNIQUE KEY `numero` (`numero`);

--
-- Indices de la tabla `facultad`
--
ALTER TABLE `facultad`
  ADD PRIMARY KEY (`id_facultad`);

--
-- Indices de la tabla `facultadcarrera`
--
ALTER TABLE `facultadcarrera`
  ADD PRIMARY KEY (`id_facultad`,`id_carrera`),
  ADD KEY `id_carrera` (`id_carrera`);

--
-- Indices de la tabla `libro`
--
ALTER TABLE `libro`
  ADD PRIMARY KEY (`id_libro`),
  ADD UNIQUE KEY `codigo_unico` (`codigo_unico`),
  ADD KEY `id_categoria` (`id_categoria`),
  ADD KEY `idx_libro_titulo` (`titulo`),
  ADD KEY `idx_libro_autor` (`autor`),
  ADD KEY `idx_libro_codigo_unico` (`codigo_unico`),
  ADD KEY `idx_libro_categoria` (`id_categoria`),
  ADD KEY `idx_libro_disponible` (`disponible`),
  ADD KEY `idx_libro_busqueda` (`titulo`,`autor`,`codigo_unico`);

--
-- Indices de la tabla `reservacomputadora`
--
ALTER TABLE `reservacomputadora`
  ADD PRIMARY KEY (`id_reserva_pc`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_computadora` (`id_computadora`),
  ADD KEY `id_turno` (`id_turno`),
  ADD KEY `id_tipo_uso` (`id_tipo_uso`);

--
-- Indices de la tabla `reservalibro`
--
ALTER TABLE `reservalibro`
  ADD PRIMARY KEY (`id_reserva_libro`),
  ADD KEY `id_libro` (`id_libro`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_tipo_reserva` (`id_tipo_reserva`),
  ADD KEY `reservalibro_ibfk_5` (`id_turno`);

--
-- Indices de la tabla `tiporeserva`
--
ALTER TABLE `tiporeserva`
  ADD PRIMARY KEY (`id_tipo_reserva`);

--
-- Indices de la tabla `tipouso`
--
ALTER TABLE `tipouso`
  ADD PRIMARY KEY (`id_tipo_uso`);

--
-- Indices de la tabla `tipousuario`
--
ALTER TABLE `tipousuario`
  ADD PRIMARY KEY (`id_tipo_usuario`);

--
-- Indices de la tabla `turno`
--
ALTER TABLE `turno`
  ADD PRIMARY KEY (`id_turno`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `cedula` (`cedula`),
  ADD KEY `id_tipo_usuario` (`id_tipo_usuario`),
  ADD KEY `usuario_ibfk_4` (`id_afiliacion`);

--
-- Indices de la tabla `usuario_externo_detalle`
--
ALTER TABLE `usuario_externo_detalle`
  ADD PRIMARY KEY (`id_usuario`);

--
-- Indices de la tabla `usuario_interno_detalle`
--
ALTER TABLE `usuario_interno_detalle`
  ADD PRIMARY KEY (`id_usuario`),
  ADD KEY `fk_detalle_interno_facultad` (`id_facultad`),
  ADD KEY `fk_detalle_interno_carrera` (`id_carrera`);

--
-- Indices de la tabla `usuario_particular_detalle`
--
ALTER TABLE `usuario_particular_detalle`
  ADD PRIMARY KEY (`id_usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `afiliacion`
--
ALTER TABLE `afiliacion`
  MODIFY `id_afiliacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `bibliotecario`
--
ALTER TABLE `bibliotecario`
  MODIFY `id_bibliotecario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `carrera`
--
ALTER TABLE `carrera`
  MODIFY `id_carrera` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT de la tabla `categoria`
--
ALTER TABLE `categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `computadora`
--
ALTER TABLE `computadora`
  MODIFY `id_computadora` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `facultad`
--
ALTER TABLE `facultad`
  MODIFY `id_facultad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `libro`
--
ALTER TABLE `libro`
  MODIFY `id_libro` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `reservacomputadora`
--
ALTER TABLE `reservacomputadora`
  MODIFY `id_reserva_pc` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservalibro`
--
ALTER TABLE `reservalibro`
  MODIFY `id_reserva_libro` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tiporeserva`
--
ALTER TABLE `tiporeserva`
  MODIFY `id_tipo_reserva` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tipouso`
--
ALTER TABLE `tipouso`
  MODIFY `id_tipo_uso` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tipousuario`
--
ALTER TABLE `tipousuario`
  MODIFY `id_tipo_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `turno`
--
ALTER TABLE `turno`
  MODIFY `id_turno` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `facultadcarrera`
--
ALTER TABLE `facultadcarrera`
  ADD CONSTRAINT `facultadcarrera_ibfk_1` FOREIGN KEY (`id_facultad`) REFERENCES `facultad` (`id_facultad`),
  ADD CONSTRAINT `facultadcarrera_ibfk_2` FOREIGN KEY (`id_carrera`) REFERENCES `carrera` (`id_carrera`);

--
-- Filtros para la tabla `libro`
--
ALTER TABLE `libro`
  ADD CONSTRAINT `libro_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`);

--
-- Filtros para la tabla `reservacomputadora`
--
ALTER TABLE `reservacomputadora`
  ADD CONSTRAINT `reservacomputadora_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  ADD CONSTRAINT `reservacomputadora_ibfk_2` FOREIGN KEY (`id_computadora`) REFERENCES `computadora` (`id_computadora`),
  ADD CONSTRAINT `reservacomputadora_ibfk_3` FOREIGN KEY (`id_turno`) REFERENCES `turno` (`id_turno`),
  ADD CONSTRAINT `reservacomputadora_ibfk_4` FOREIGN KEY (`id_tipo_uso`) REFERENCES `tipouso` (`id_tipo_uso`);

--
-- Filtros para la tabla `reservalibro`
--
ALTER TABLE `reservalibro`
  ADD CONSTRAINT `reservalibro_ibfk_1` FOREIGN KEY (`id_libro`) REFERENCES `libro` (`id_libro`),
  ADD CONSTRAINT `reservalibro_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  ADD CONSTRAINT `reservalibro_ibfk_4` FOREIGN KEY (`id_tipo_reserva`) REFERENCES `tiporeserva` (`id_tipo_reserva`),
  ADD CONSTRAINT `reservalibro_ibfk_5` FOREIGN KEY (`id_turno`) REFERENCES `turno` (`id_turno`);

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `usuario_ibfk_1` FOREIGN KEY (`id_tipo_usuario`) REFERENCES `tipousuario` (`id_tipo_usuario`),
  ADD CONSTRAINT `usuario_ibfk_4` FOREIGN KEY (`id_afiliacion`) REFERENCES `afiliacion` (`id_afiliacion`);

--
-- Filtros para la tabla `usuario_externo_detalle`
--
ALTER TABLE `usuario_externo_detalle`
  ADD CONSTRAINT `fk_detalle_externo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuario_interno_detalle`
--
ALTER TABLE `usuario_interno_detalle`
  ADD CONSTRAINT `fk_detalle_interno_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carrera` (`id_carrera`),
  ADD CONSTRAINT `fk_detalle_interno_facultad` FOREIGN KEY (`id_facultad`) REFERENCES `facultad` (`id_facultad`),
  ADD CONSTRAINT `fk_detalle_interno_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuario_particular_detalle`
--
ALTER TABLE `usuario_particular_detalle`
  ADD CONSTRAINT `fk_detalle_particular_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
