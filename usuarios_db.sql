-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 19-09-2025 a las 03:12:36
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
-- Base de datos: `usuarios_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `departamentos`
--

CREATE TABLE `departamentos` (
  `id` int(11) NOT NULL,
  `nombre_departamento` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `departamentos`
--

INSERT INTO `departamentos` (`id`, `nombre_departamento`, `descripcion`, `activo`) VALUES
(1, 'Soporte Técnico', 'Problemas con software, hardware y configuraciones técnicas', 1),
(2, 'Sistemas y Desarrollo', 'Desarrollo de aplicaciones, mantenimiento de sistemas y bases de datos', 1),
(3, 'Recursos Humanos', 'Gestión de personal, nóminas y políticas de empresa', 1),
(4, 'Administración', 'Procesos administrativos, documentación y gestión general', 1),
(5, 'Logística', 'Manejo de inventario, envíos y cadena de suministro', 1),
(6, 'Atención al Cliente', 'Soporte y atención a clientes externos', 1),
(7, 'Mantenimiento', 'Problemas físicos, infraestructura y mantenimiento de equipos', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre_rol`) VALUES
(1, 'Administrador'),
(2, 'Cliente'),
(3, 'Técnico');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL,
  `numero_ticket` varchar(20) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `departamento_id` int(11) NOT NULL,
  `asunto` varchar(200) NOT NULL,
  `descripcion` text NOT NULL,
  `prioridad` enum('Baja','Media','Alta','Crítica') DEFAULT 'Media',
  `estado` enum('Abierto','En Progreso','Resuelto','Cerrado') DEFAULT 'Abierto',
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_resolucion` datetime DEFAULT NULL,
  `tecnico_asignado_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tickets`
--

INSERT INTO `tickets` (`id`, `numero_ticket`, `usuario_id`, `departamento_id`, `asunto`, `descripcion`, `prioridad`, `estado`, `fecha_creacion`, `fecha_actualizacion`, `fecha_resolucion`, `tecnico_asignado_id`) VALUES
(1, 'TK-2025-4315', 5, 5, 'problemas en la estrdiuctiranjfdb', 'asgvzbdcccc', 'Alta', 'En Progreso', '2025-08-28 17:54:48', '2025-09-11 15:50:16', NULL, NULL),
(2, 'TK-2025-1282', 5, 2, 'aswjk,kcbfawk<jvgukWA', 'GA<VD.QWJFHLFVBGQVMLAMSFGKÑJHGFCDXZXCVBHJMNBFDFYU', 'Crítica', 'Resuelto', '2025-09-02 16:46:19', '2025-09-11 15:46:24', NULL, 6),
(3, 'TK-2025-8072', 8, 5, 'ayuds ksmnafjoazdvn', 'dfghjmk,mn bvcxsdrftgyhjk,m', 'Alta', 'Abierto', '2025-09-11 15:26:44', '2025-09-11 15:44:36', NULL, 10);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ticket_comentarios`
--

CREATE TABLE `ticket_comentarios` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `comentario` text NOT NULL,
  `es_interno` tinyint(1) DEFAULT 0,
  `fecha_comentario` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(100) NOT NULL,
  `correo_usuario` varchar(100) NOT NULL,
  `celular_usuario` varchar(20) NOT NULL,
  `contrasena_usuario` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT 2,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre_usuario`, `correo_usuario`, `celular_usuario`, `contrasena_usuario`, `rol_id`, `fecha_registro`, `activo`) VALUES
(1, 'Administrador', 'admin@admin.com', '1234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2025-08-18 00:06:12', 1),
(2, 'paula', 'pauladotor21@hotmail.com', '3152325951', '$2y$10$IFfdybyBjiVZkpOyhTY38u5rVRkRhKAbBr2qTWtiRkqwTQZ.V5Xcy', 1, '2025-08-18 00:21:51', 1),
(3, 'juan', 'juanda@gmail.com', '3152325951', '$2y$10$SDq0YWKtiA5N8mDIi/A1AukDJhc6FY4z58g0f1XpWTzdnDSs6Z4Fy', 2, '2025-08-18 00:24:11', 1),
(4, 'marta', 'ariastrillos21@hotmail.com', '3152325951', '$2y$10$nR1Dx2IIJofv3gEig8sdP.bUDzdwsB/668qctc1UI6siT03m6eFza', 2, '2025-08-18 00:24:58', 1),
(5, 'marta2', 'ariastrillos2221@hotmail.com', '3152325951', '$2y$10$JTDKpKGVvjAwhbtiuFz1luH/phAORQaWOx1nCcoxFViGDFaWojR0m', 2, '2025-08-18 00:25:37', 1),
(6, 'julian', 'pauladotor67@gmail.com', '8888888888', '$2y$10$CETj2ru2NlB/AuYcZO8xEOzBZCba6GgLR4U5Q9bBpROmg3KdGCxr6', 3, '2025-08-21 20:35:59', 1),
(7, 'caseina', 'juanedrda@gmail.com', '1234567894', '$2y$10$DiWpdflvTiQ0P/3HnqYrLe7HkcHCPbgBOiQZv8lDGZxycWGLt7iy6', 3, '2025-09-11 20:23:26', 1),
(8, 'caseinadd', 'juanedddrda@gmail.com', '3135455645', '$2y$10$oMrproXUItU6rxe7jWR4beZht2FgMJQYzbzo.LvL1XtLNi2rTn1y.', 2, '2025-09-11 20:25:46', 1),
(9, 'dbashbf', 'juandaww@gmail.com', '3135455645', '$2y$10$MOk5Mj9hgcgABsFBCvxB0uc2XrAkMMMHqnZ01XFomVqKpBjUHbvaW', 3, '2025-09-11 20:27:46', 1),
(10, 'paulaf', 'pauladotor2221@hotmail.com', '3135455645', '$2y$10$O875m7KdLGTMJbrCQ.Z7suuDbi3IxUjMSz7sjTfP4ny1kC7zKpY6q', 3, '2025-09-11 20:36:17', 1),
(11, 'paulaf', 'pauladotorhh2221@hotmail.com', '3135455645', '$2y$10$0RJdm6tyPY1yFH50GhuKkexcHq58lPqTQJut85ymzHGhMJA.QGse6', 2, '2025-09-11 20:38:35', 1),
(12, 'paulaf', 'pauladotorhh22gg21@hotmail.com', '3135455645', '$2y$10$YDF7318JLrT0GFFkmN7lrO4O9.rEDPoUiLbdV4BQlpu8ZZezh2mFO', 2, '2025-09-11 20:43:53', 1),
(13, 'paulaf', 'pauladotdxdorhh22gg21@hotmail.com', '3135455645', '$2y$10$LCNmvoDB2QPx0F4hnCHUyeJkXnzI9KiX/6LPdNT0stz/ENO47mlJu', 3, '2025-09-11 20:44:14', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `departamentos`
--
ALTER TABLE `departamentos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_ticket` (`numero_ticket`),
  ADD KEY `tecnico_asignado_id` (`tecnico_asignado_id`),
  ADD KEY `idx_tickets_usuario` (`usuario_id`),
  ADD KEY `idx_tickets_departamento` (`departamento_id`),
  ADD KEY `idx_tickets_estado` (`estado`),
  ADD KEY `idx_tickets_fecha` (`fecha_creacion`);

--
-- Indices de la tabla `ticket_comentarios`
--
ALTER TABLE `ticket_comentarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `idx_comentarios_ticket` (`ticket_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo_usuario` (`correo_usuario`),
  ADD KEY `rol_id` (`rol_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `departamentos`
--
ALTER TABLE `departamentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `ticket_comentarios`
--
ALTER TABLE `ticket_comentarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`),
  ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`tecnico_asignado_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `ticket_comentarios`
--
ALTER TABLE `ticket_comentarios`
  ADD CONSTRAINT `ticket_comentarios_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_comentarios_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
