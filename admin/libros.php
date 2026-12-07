<?php
session_start();
if (!isset($_SESSION['bibliotecario'])) {
    header('Location: index.php');
    exit;
}

require_once '../config/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$esAdministrador = isset($_SESSION['bibliotecario']['es_administrador']) && $_SESSION['bibliotecario']['es_administrador'];

$mensaje = '';
$tipoMensaje = '';

$busqueda = $_GET['busqueda'] ?? '';
$categoria_filtro = $_GET['categoria_filtro'] ?? '';
$estado_filtro = $_GET['estado_filtro'] ?? '';
$anio_desde = $_GET['anio_desde'] ?? '';
$anio_hasta = $_GET['anio_hasta'] ?? '';
$pagina = max(1, intval($_GET['pagina'] ?? 1));
$registros_por_pagina = 10;
$offset = ($pagina - 1) * $registros_por_pagina;

$whereConditions = [];
$params = [];

if (!empty($busqueda)) {
    $whereConditions[] = "(l.titulo LIKE :busqueda_titulo OR l.autor LIKE :busqueda_autor OR l.codigo_unico LIKE :busqueda_codigo)";
    $busquedaParam = '%' . $busqueda . '%';
    $params[':busqueda_titulo'] = $busquedaParam;
    $params[':busqueda_autor'] = $busquedaParam;
    $params[':busqueda_codigo'] = $busquedaParam;
}

if (!empty($categoria_filtro)) {
    $whereConditions[] = "l.id_categoria = :categoria_filtro";
    $params[':categoria_filtro'] = $categoria_filtro;
}

if ($estado_filtro !== '') {
    $whereConditions[] = "l.disponible = :estado_filtro";
    $params[':estado_filtro'] = $estado_filtro;
}

if (!empty($anio_desde)) {
    $whereConditions[] = "l.anio_publicacion >= :anio_desde";
    $params[':anio_desde'] = $anio_desde;
}

if (!empty($anio_hasta)) {
    $whereConditions[] = "l.anio_publicacion <= :anio_hasta";
    $params[':anio_hasta'] = $anio_hasta;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$countQuery = "SELECT COUNT(*) as total FROM libro l LEFT JOIN categoria c ON l.id_categoria = c.id_categoria $whereClause";
$countStmt = $conn->prepare($countQuery);
$countStmt->execute($params);
$totalRegistros = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPaginas = ceil($totalRegistros / $registros_por_pagina);

$query = "SELECT l.*, c.nombre_categoria FROM libro l LEFT JOIN categoria c ON l.id_categoria = c.id_categoria $whereClause ORDER BY l.titulo LIMIT :offset, :limit";
$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
$stmt->execute();
$libros = $stmt->fetchAll(PDO::FETCH_ASSOC);

$queryCat = "SELECT * FROM categoria ORDER BY nombre_categoria";
$stmtCat = $conn->prepare($queryCat);
$stmtCat->execute();
$categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    ob_start();
?>
    <div class="results-info">
        Mostrando <?php echo min($offset + 1, $totalRegistros); ?> -
        <?php echo min($offset + $registros_por_pagina, $totalRegistros); ?>
        de <?php echo $totalRegistros; ?> libros
        <?php if ($busqueda || $categoria_filtro || $estado_filtro !== '' || $anio_desde || $anio_hasta): ?>
            <span style="color: var(--primary-color); font-weight: 600;">(filtrados)</span>
        <?php endif; ?>
    </div>

    <?php if (empty($libros)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-book" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
            <p>No se encontraron libros con los criterios de búsqueda especificados.</p>
            <?php if ($busqueda || $categoria_filtro || $estado_filtro !== '' || $anio_desde || $anio_hasta): ?>
                <a href="libros.php" class="btn btn-secondary">Ver todos los libros</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Año</th>
                        <th>Categoría</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($libros as $libro): ?>
                        <?php
                        $estadoTexto = '';
                        $estadoColor = '';
                        $estadoIcono = '';

                        switch ($libro['disponible']) {
                            case 1:
                                $estadoTexto = 'Disponible';
                                $estadoColor = 'green';
                                $estadoIcono = 'fa-check-circle';
                                break;
                            case 0:
                                $estadoTexto = 'Reservado';
                                $estadoColor = '#e67e22';
                                $estadoIcono = 'fa-bookmark';
                                break;
                            case 2:
                                $estadoTexto = 'Desactivado';
                                $estadoColor = 'red';
                                $estadoIcono = 'fa-power-off';
                                break;
                            default:
                                $estadoTexto = 'Desconocido';
                                $estadoColor = 'grey';
                                $estadoIcono = 'fa-question-circle';
                        }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($libro['codigo_unico']); ?></td>
                            <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                            <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                            <td><?php echo htmlspecialchars($libro['anio_publicacion'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($libro['nombre_categoria'] ?? 'Sin categoría'); ?></td>
                            <td>
                                <span style="color: <?php echo $estadoColor; ?>">
                                    <i class="fas <?php echo $estadoIcono; ?>" style="font-size: 0.9em;"></i>
                                    <?php echo ' ' . $estadoTexto; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-primary" onclick="editarLibro(<?php echo htmlspecialchars(json_encode($libro)); ?>)" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($libro['disponible'] == 1): ?>
                                        <button onclick="confirmarDesactivar(<?php echo $libro['id_libro']; ?>, '<?php echo htmlspecialchars($libro['titulo']); ?>')" 
                                                class="btn btn-warning" title="Desactivar libro">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button onclick="confirmarEliminar(<?php echo $libro['id_libro']; ?>, '<?php echo htmlspecialchars($libro['titulo']); ?>')" 
                                            class="btn btn-danger" title="Eliminar permanentemente">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPaginas > 1): ?>
            <div class="pagination">
                <?php
                $urlParams = [];
                if (!empty($busqueda)) $urlParams['busqueda'] = $busqueda;
                if (!empty($categoria_filtro)) $urlParams['categoria_filtro'] = $categoria_filtro;
                if ($estado_filtro !== '') $urlParams['estado_filtro'] = $estado_filtro;
                if (!empty($anio_desde)) $urlParams['anio_desde'] = $anio_desde;
                if (!empty($anio_hasta)) $urlParams['anio_hasta'] = $anio_hasta;
                $queryString = http_build_query($urlParams);
                $baseUrl = 'libros.php' . ($queryString ? '?' . $queryString : '');
                $separator = $queryString ? '&' : '?';
                ?>
                <?php if ($pagina > 1): ?>
                    <a href="<?php echo $baseUrl . $separator; ?>pagina=1">&laquo; Primera</a>
                    <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $pagina - 1; ?>">&lsaquo; Anterior</a>
                <?php endif; ?>
                <?php
                $inicio = max(1, $pagina - 2);
                $fin = min($totalPaginas, $pagina + 2);
                for ($i = $inicio; $i <= $fin; $i++): ?>
                    <?php if ($i == $pagina): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($pagina < $totalPaginas): ?>
                    <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $pagina + 1; ?>">Siguiente &rsaquo;</a>
                    <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $totalPaginas; ?>">Última &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php
    $content = ob_get_clean();
    echo json_encode(['html' => $content]);
    exit;
}

$pageTitle = 'Gestión de Libros';
$activePage = 'libros';
$pageStyles = '';

require_once 'templates/header.php';
?>

<div class="header">
    <div class="container" style="margin-top: 20px;">
        <?php display_flash_message(); ?>
        <h1>Gestión de Libros</h1>
        <p>Administrar el catálogo de libros de la biblioteca</p>
    </div>
</div>

<div class="container">
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?>"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="card form-card" id="formularioLibro">
        <h2 id="tituloFormulario">Agregar Nuevo Libro</h2>
        <form method="POST" id="libroForm" action="form_handler.php" autocomplete="off">
            <input type="hidden" name="action" value="crear_libro" id="formAction">
            <input type="hidden" name="id_libro" id="idLibro">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="titulo">Título</label>
                    <input type="text" class="form-control" id="titulo" name="titulo" required>
                </div>
                <div class="form-group">
                    <label for="autor">Autor</label>
                    <input type="text" class="form-control" id="autor" name="autor" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="codigo_unico">Código Único</label>
                    <input type="text" class="form-control" id="codigo_unico" name="codigo_unico" required>
                </div>
                <div class="form-group">
                    <label for="anio_publicacion">Año de Publicación</label>
                    <input type="number" class="form-control" id="anio_publicacion" name="anio_publicacion" min="1000" max="<?php echo date('Y'); ?>" placeholder="Ej: 2020">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="categoria">Categoría</label>
                    <select class="form-control" id="categoria" name="categoria">
                        <option value="">Seleccionar categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria['id_categoria']; ?>"><?php echo htmlspecialchars($categoria['nombre_categoria']); ?></option>
                        <?php endforeach; ?>
                        <option value="nueva" style="font-weight: bold; color: var(--primary-color);">-- Agregar Nueva Categoría --</option>
                    </select>
                    <div id="nuevaCategoriaContainer" style="display:none; margin-top: 10px;">
                        <input type="text" class="form-control" id="nueva_categoria_nombre" name="nueva_categoria_nombre" placeholder="Escribe el nombre de la nueva categoría">
                        <button type="button" class="btn btn-secondary btn-sm" style="margin-top: 5px;" onclick="cancelarNuevaCategoria()">Cancelar</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="disponible">Estado</label>
                    <select class="form-control" id="disponible" name="disponible">
                        <option value="1">Disponible</option>
                        <option value="0">Reservado</option>
                        <option value="2">Desactivado</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" id="btnSubmit"><i class="fas fa-save"></i> Guardar Libro</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()"><i class="fas fa-times"></i> Cancelar</button>
        </form>
    </div>

    <div class="search-section">
        <form method="GET" id="searchForm">
            <div class="search-row">
                <div class="form-group" style="flex: 2;">
                    <label for="busqueda"><i class="fas fa-search"></i> Buscar libros</label>
                    <input type="text" class="form-control" id="busqueda" name="busqueda" value="<?php echo htmlspecialchars($busqueda); ?>" placeholder="Buscar por título, autor o código...">
                </div>
            </div>
            
            <div class="search-row">
                <div class="form-group">
                    <label for="categoria_filtro"><i class="fas fa-tag"></i> Categoría</label>
                    <select class="form-control" id="categoria_filtro" name="categoria_filtro">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria['id_categoria']; ?>" <?php echo $categoria_filtro == $categoria['id_categoria'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($categoria['nombre_categoria']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="estado_filtro"><i class="fas fa-info-circle"></i> Estado</label>
                    <select class="form-control" id="estado_filtro" name="estado_filtro">
                        <option value="">Todos los estados</option>
                        <option value="1" <?php echo $estado_filtro === '1' ? 'selected' : ''; ?>>Disponible</option>
                        <option value="0" <?php echo $estado_filtro === '0' ? 'selected' : ''; ?>>Reservado</option>
                        <option value="2" <?php echo $estado_filtro === '2' ? 'selected' : ''; ?>>Desactivado</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="anio_desde"><i class="fas fa-calendar-alt"></i> Año desde</label>
                    <input type="number" class="form-control" id="anio_desde" name="anio_desde" value="<?php echo htmlspecialchars($anio_desde); ?>" placeholder="Ej: 2000" min="1000" max="<?php echo date('Y'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="anio_hasta"><i class="fas fa-calendar-check"></i> Año hasta</label>
                    <input type="number" class="form-control" id="anio_hasta" name="anio_hasta" value="<?php echo htmlspecialchars($anio_hasta); ?>" placeholder="Ej: <?php echo date('Y'); ?>" min="1000" max="<?php echo date('Y'); ?>">
                </div>
            </div>
            
            <div class="search-row" style="align-items: center; justify-content: flex-start; gap: 10px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Buscar
                </button>
                <?php if ($busqueda || $categoria_filtro || $estado_filtro !== '' || $anio_desde || $anio_hasta): ?>
                    <a href="libros.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Limpiar filtros
                    </a>
                    <div style="color: #666; font-size: 0.9em; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-filter"></i>
                        <span>Filtros activos: 
                            <?php 
                            $filtrosActivos = [];
                            if ($busqueda) $filtrosActivos[] = 'búsqueda';
                            if ($categoria_filtro) $filtrosActivos[] = 'categoría';
                            if ($estado_filtro !== '') $filtrosActivos[] = 'estado';
                            if ($anio_desde || $anio_hasta) $filtrosActivos[] = 'año';
                            echo implode(', ', $filtrosActivos);
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Catálogo de Libros</h2>
        <div id="contenedorResultados">
            <div class="results-info">
                Mostrando <?php echo min($offset + 1, $totalRegistros); ?> -
                <?php echo min($offset + $registros_por_pagina, $totalRegistros); ?>
                de <?php echo $totalRegistros; ?> libros
                <?php if ($busqueda || $categoria_filtro || $estado_filtro !== '' || $anio_desde || $anio_hasta): ?>
                    <span style="color: var(--primary-color); font-weight: 600;">(filtrados)</span>
                <?php endif; ?>
            </div>

            <?php if (empty($libros)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-book" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p>No se encontraron libros con los criterios de búsqueda especificados.</p>
                    <?php if ($busqueda || $categoria_filtro || $estado_filtro !== '' || $anio_desde || $anio_hasta): ?>
                        <a href="libros.php" class="btn btn-secondary">Ver todos los libros</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Año</th>
                                <th>Categoría</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($libros as $libro): ?>
                                <?php
                                $estadoTexto = '';
                                $estadoColor = '';
                                $estadoIcono = '';

                                switch ($libro['disponible']) {
                                    case 1:
                                        $estadoTexto = 'Disponible';
                                        $estadoColor = 'green';
                                        $estadoIcono = 'fa-check-circle';
                                        break;
                                    case 0:
                                        $estadoTexto = 'Reservado';
                                        $estadoColor = '#e67e22';
                                        $estadoIcono = 'fa-bookmark';
                                        break;
                                    case 2:
                                        $estadoTexto = 'Desactivado';
                                        $estadoColor = 'red';
                                        $estadoIcono = 'fa-power-off';
                                        break;
                                    default:
                                        $estadoTexto = 'Desconocido';
                                        $estadoColor = 'grey';
                                        $estadoIcono = 'fa-question-circle';
                                }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($libro['codigo_unico']); ?></td>
                                    <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                                    <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                                    <td><?php echo htmlspecialchars($libro['anio_publicacion'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($libro['nombre_categoria'] ?? 'Sin categoría'); ?></td>
                                    <td>
                                        <span style="color: <?php echo $estadoColor; ?>">
                                            <i class="fas <?php echo $estadoIcono; ?>" style="font-size: 0.9em;"></i>
                                            <?php echo ' ' . $estadoTexto; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-primary" onclick="editarLibro(<?php echo htmlspecialchars(json_encode($libro)); ?>)" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($libro['disponible'] == 1): ?>
                                                <button onclick="confirmarDesactivar(<?php echo $libro['id_libro']; ?>, '<?php echo htmlspecialchars($libro['titulo']); ?>')" 
                                                        class="btn btn-warning" title="Desactivar libro">
                                                    <i class="fas fa-power-off"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="confirmarEliminar(<?php echo $libro['id_libro']; ?>, '<?php echo htmlspecialchars($libro['titulo']); ?>')" 
                                                    class="btn btn-danger" title="Eliminar permanentemente">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <div class="pagination">
                        <?php
                        $urlParams = [];
                        if (!empty($busqueda)) $urlParams['busqueda'] = $busqueda;
                        if (!empty($categoria_filtro)) $urlParams['categoria_filtro'] = $categoria_filtro;
                        if ($estado_filtro !== '') $urlParams['estado_filtro'] = $estado_filtro;
                        if (!empty($anio_desde)) $urlParams['anio_desde'] = $anio_desde;
                        if (!empty($anio_hasta)) $urlParams['anio_hasta'] = $anio_hasta;
                        $queryString = http_build_query($urlParams);
                        $baseUrl = 'libros.php' . ($queryString ? '?' . $queryString : '');
                        $separator = $queryString ? '&' : '?';
                        ?>
                        <?php if ($pagina > 1): ?>
                            <a href="<?php echo $baseUrl . $separator; ?>pagina=1">&laquo; Primera</a>
                            <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $pagina - 1; ?>">&lsaquo; Anterior</a>
                        <?php endif; ?>
                        <?php
                        $inicio = max(1, $pagina - 2);
                        $fin = min($totalPaginas, $pagina + 2);
                        for ($i = $inicio; $i <= $fin; $i++): ?>
                            <?php if ($i == $pagina): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina < $totalPaginas): ?>
                            <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $pagina + 1; ?>">Siguiente &rsaquo;</a>
                            <a href="<?php echo $baseUrl . $separator; ?>pagina=<?php echo $totalPaginas; ?>">Última &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalDesactivar" class="modal">
    <div class="modal-overlay" onclick="cerrarModal('modalDesactivar')"></div>
    <div class="modal-content">
        <h3><i class="fas fa-exclamation-circle"></i> Confirmar Desactivación</h3>
        <p id="mensajeDesactivar"></p>
        <div class="modal-actions">
            <button type="button" onclick="cerrarModal('modalDesactivar')" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <form method="POST" style="display: inline;" action="form_handler.php">
                <input type="hidden" name="action" value="desactivar_libro">
                <input type="hidden" id="idDesactivar" name="id_libro">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-power-off"></i> Desactivar
                </button>
            </form>
        </div>
    </div>
</div>

<div id="modalEliminar" class="modal">
    <div class="modal-overlay" onclick="cerrarModal('modalEliminar')"></div>
    <div class="modal-content">
        <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
        <p id="mensajeEliminar"></p>
        <div class="modal-actions">
            <button type="button" onclick="cerrarModal('modalEliminar')" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <form method="POST" style="display: inline;" action="form_handler.php">
                <input type="hidden" name="action" value="eliminar_libro">
                <input type="hidden" id="idEliminar" name="id_libro">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Eliminar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function abrirModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function cerrarModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.show').forEach(modal => {
                cerrarModal(modal.id);
            });
        }
    });

    function confirmarDesactivar(id, titulo) {
        document.getElementById('idDesactivar').value = id;
        document.getElementById('mensajeDesactivar').textContent = `¿Estás seguro de que quieres DESACTIVAR el libro "${titulo}"?`;
        abrirModal('modalDesactivar');
    }

    function confirmarEliminar(id, titulo) {
        document.getElementById('idEliminar').value = id;
        document.getElementById('mensajeEliminar').textContent = `¿Seguro que quieres ELIMINAR PERMANENTEMENTE el libro "${titulo}"? Esta acción no se puede deshacer.`;
        abrirModal('modalEliminar');
    }

    function scrollToForm() { 
        document.getElementById('formularioLibro').scrollIntoView({ behavior: 'smooth', block: 'start' }); 
    }
    
    function editarLibro(libro) {
        document.getElementById('formAction').value = 'editar_libro';
        document.getElementById('idLibro').value = libro.id_libro;
        document.getElementById('titulo').value = libro.titulo;
        document.getElementById('autor').value = libro.autor;
        document.getElementById('codigo_unico').value = libro.codigo_unico;
        document.getElementById('anio_publicacion').value = libro.anio_publicacion || '';
        document.getElementById('categoria').value = libro.id_categoria || '';
        document.getElementById('disponible').value = libro.disponible;
        document.getElementById('tituloFormulario').textContent = 'Editar Libro';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Actualizar Libro';
        scrollToForm();
    }
    
    function resetForm() {
        document.getElementById('libroForm').reset();
        document.getElementById('formAction').value = 'crear_libro';
        document.getElementById('idLibro').value = '';
        document.getElementById('tituloFormulario').textContent = 'Agregar Nuevo Libro';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Guardar Libro';
        cancelarNuevaCategoria();
    }
    
    const categoriaSelect = document.getElementById('categoria');
    const nuevaCategoriaContainer = document.getElementById('nuevaCategoriaContainer');
    const nuevaCategoriaInput = document.getElementById('nueva_categoria_nombre');
    
    categoriaSelect.addEventListener('change', function() {
        if (this.value === 'nueva') {
            categoriaSelect.style.display = 'none';
            nuevaCategoriaContainer.style.display = 'block';
            nuevaCategoriaInput.focus();
        }
    });
    
    function cancelarNuevaCategoria() {
        nuevaCategoriaContainer.style.display = 'none';
        nuevaCategoriaInput.value = '';
        categoriaSelect.style.display = 'block';
        categoriaSelect.value = '';
    }

    async function actualizarResultados(url) {
        const spinner = '<div style="text-align:center; padding: 50px;"><i class="fas fa-spinner fa-spin fa-3x" style="color: var(--primary-color);"></i><p style="margin-top: 15px; color: #666;">Cargando resultados...</p></div>';
        document.getElementById('contenedorResultados').innerHTML = spinner;
        try {
            const response = await fetch(url, { 
                headers: { 'X-Requested-With': 'XMLHttpRequest' } 
            });
            const data = await response.json();
            document.getElementById('contenedorResultados').innerHTML = data.html;
            window.history.pushState({}, '', url);
        } catch (error) {
            console.error('Error al actualizar los resultados:', error);
            document.getElementById('contenedorResultados').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 15px;"></i><p style="color: #e74c3c; font-weight: 600;">Error al cargar los resultados.</p><p style="color: #666;">Por favor, intenta nuevamente.</p></div>';
        }
    }
    
    document.getElementById('searchForm').addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams(formData).toString();
        actualizarResultados(`libros.php?${params}`);
    });
    
    document.getElementById('contenedorResultados').addEventListener('click', function(event) {
        if (event.target.tagName === 'A' && event.target.closest('.pagination')) {
            event.preventDefault();
            actualizarResultados(event.target.href);
        }
    });
</script>

<?php
require_once 'templates/footer.php';
?>