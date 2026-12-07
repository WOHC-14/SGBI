<?php
session_start();
if (!isset($_SESSION['bibliotecario'])) {
    header('Location: index.php');
    exit;
}

require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$mensaje = '';
$error = '';

$esAdministrador = isset($_SESSION['bibliotecario']['es_administrador']) && $_SESSION['bibliotecario']['es_administrador'];

if (!$esAdministrador) {
    header('Location: nuevareserva.php');
    exit;
}

$query = "SELECT id_bibliotecario, nombre_completo, cedula, es_administrador 
          FROM bibliotecario 
          ORDER BY nombre_completo";
$stmt = $conn->prepare($query);
$stmt->execute();
$bibliotecarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

$queryFacultades = "SELECT f.*, COUNT(DISTINCT fc.id_carrera) as total_carreras 
                    FROM facultad f 
                    LEFT JOIN facultadcarrera fc ON f.id_facultad = fc.id_facultad 
                    GROUP BY f.id_facultad 
                    ORDER BY f.activa DESC, f.nombre_facultad";
$stmtFacultades = $conn->prepare($queryFacultades);
$stmtFacultades->execute();
$facultades = $stmtFacultades->fetchAll(PDO::FETCH_ASSOC);

$queryAllFacultades = "SELECT id_facultad, nombre_facultad FROM facultad WHERE activa = 1 ORDER BY nombre_facultad";
$stmtAllFacultades = $conn->prepare($queryAllFacultades);
$stmtAllFacultades->execute();
$todasFacultades = $stmtAllFacultades->fetchAll(PDO::FETCH_ASSOC);

$queryCarreras = "SELECT c.id_carrera, c.nombre_carrera, c.activa,
                  MIN(f.activa) as estado_facultad,
                  GROUP_CONCAT(f.nombre_facultad SEPARATOR ', ') as facultades,
                  GROUP_CONCAT(f.id_facultad) as facultades_ids
                  FROM carrera c
                  INNER JOIN facultadcarrera fc ON c.id_carrera = fc.id_carrera
                  INNER JOIN facultad f ON fc.id_facultad = f.id_facultad
                  GROUP BY c.id_carrera
                  ORDER BY c.activa DESC, c.nombre_carrera";
$stmtCarreras = $conn->prepare($queryCarreras);
$stmtCarreras->execute();
$carreras = $stmtCarreras->fetchAll(PDO::FETCH_ASSOC);

$backupDir = 'C:/BibliotecaBackups/';
$backupsDatabase = array();
$backupsFiles = array();

if (is_dir($backupDir . 'database/')) {
    $files = scandir($backupDir . 'database/', SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $filepath = $backupDir . 'database/' . $file;
            $backupsDatabase[] = array(
                'nombre' => $file,
                'tamano' => filesize($filepath),
                'fecha' => filemtime($filepath)
            );
        }
    }
}

if (is_dir($backupDir . 'files/')) {
    $files = scandir($backupDir . 'files/', SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'zip') {
            $filepath = $backupDir . 'files/' . $file;
            $backupsFiles[] = array(
                'nombre' => $file,
                'tamano' => filesize($filepath),
                'fecha' => filemtime($filepath)
            );
        }
    }
}

$pageTitle = 'Administración';
$activePage = 'administracion'; 
$pageStyles = '';

require_once 'templates/header.php';
?>

        <div class="header">
           <div class="container" style="margin-top: 20px;">
        <?php display_flash_message(); ?>
                <h1>Panel de Administración</h1>
                <p>Gestión completa del sistema</p>
            </div>
        </div>

        <div class="container">
            <?php if ($mensaje): ?>
                <div class="alert alert-success"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="tabs-container">
                <div class="tabs-header">
                    <button class="tab-button active" onclick="switchTab('bibliotecarios')">
                        <i class="fas fa-user-shield"></i> Bibliotecarios
                    </button>
                    <button class="tab-button" onclick="switchTab('facultades')">
                        <i class="fas fa-building"></i> Facultades
                    </button>
                    <button class="tab-button" onclick="switchTab('carreras')">
                        <i class="fas fa-graduation-cap"></i> Carreras
                    </button>
                    <button class="tab-button" onclick="switchTab('backups')">
        <i class="fas fa-database"></i> Backups
    </button>
                </div>

                <div id="tab-bibliotecarios" class="tab-content active">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>Bibliotecarios Registrados</h2>
                        <button onclick="toggleFormularioBibliotecario()" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Nuevo Bibliotecario
                        </button>
                    </div>
					
					<div class="card" id="formularioBibliotecario" style="display: none; margin-top: 20px;">
                        <h2>Crear Nuevo Bibliotecario</h2>
                        <form method="POST" action="form_handler.php" autocomplete="off">
                            <input type="hidden" name="action" value="crear_bibliotecario">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nombre_completo">Nombre Completo:</label>
                                    <input type="text" id="nombre_completo" name="nombre_completo" 
                                           class="form-control" required>
                                </div>
                                
                               <div class="form-group">
    <label for="cedula">Cédula:</label>
    <input type="text" id="cedula" name="cedula" 
           class="form-control" required
           pattern="[0-9\-]+" 
           minlength="8"
           maxlength="20"
           placeholder="Ej: 8-123-4567"
           title="Ingrese solo números y guiones">
</div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="contrasena">Contraseña:</label>
                                    <input type="password" id="contrasena" name="contrasena" 
                                           class="form-control" required minlength="8">
                                    
                                    <div id="password-rules-create" class="password-rules">
                                        <div id="rule-length-create" class="invalid">
                                            <i class="fas fa-times-circle"></i> Debe contener al menos 8 caracteres.
                                        </div>
                                        <div id="rule-case-num-create" class="invalid">
                                            <i class="fas fa-times-circle"></i> Debe contener mayúsculas, minúsculas y números.
                                        </div>
                                        <div id="rule-special-create" class="invalid">
                                            <i class="fas fa-times-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.
                                        </div>
                                    </div>
                                    </div>
                                
                                <div class="form-group">
                                    <label for="confirmar_contrasena">Confirmar Contraseña:</label>
                                    <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" 
                                           class="form-control" required minlength="8">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="es_administrador" value="1"> 
                                    Otorgar privilegios de administrador
                                </label>
                                <small style="display: block; color: #666; margin-top: 5px;">
                                    Los administradores pueden crear y gestionar otros bibliotecarios
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="crear_bibliotecario" class="btn btn-primary">
                                    <i class="fas fa-user-plus"></i> Crear Bibliotecario
                                </button>
                                <button type="button" onclick="toggleFormularioBibliotecario()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card" id="formularioEditarBibliotecario" style="display: none; margin-top: 20px;">
                        <h2>Editar Bibliotecario</h2>
                        <form method="POST" id="formEditar" autocomplete="off" action="form_handler.php">
                            <input type="hidden" name="action" value="editar_bibliotecario">
                            <input type="hidden" id="edit_id_bibliotecario" name="id_bibliotecario">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_nombre_completo">Nombre Completo:</label>
                                    <input type="text" id="edit_nombre_completo" name="nombre_completo" autocomplete="off"
                                           class="form-control" required>
                                </div>
                                
                                <div class="form-group">
    <label for="edit_cedula">Cédula:</label>
    <input type="text" id="edit_cedula" name="cedula" autocomplete="off"
           class="form-control" required
           pattern="[0-9\-]+" 
           minlength="8"
           maxlength="20"
           placeholder="Ej: 8-123-4567"
           title="Ingrese solo números y guiones">
</div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nueva_contrasena">Nueva Contraseña (opcional):</label>
                                    <input type="password" id="nueva_contrasena" name="nueva_contrasena" 
                                           class="form-control" minlength="8">
                                    <small style="color: #666;">Deja en blanco si no deseas cambiar la contraseña</small>
                                    
                                    <div id="password-rules-edit" class="password-rules" style="display: none;">
                                        <div id="rule-length-edit" class="invalid">
                                            <i class="fas fa-times-circle"></i> Debe contener al menos 8 caracteres.
                                        </div>
                                        <div id="rule-case-num-edit" class="invalid">
                                            <i class="fas fa-times-circle"></i> Debe contener mayúsculas, minúsculas y números.
                                        </div>
                                        <div id="rule-special-edit" class="invalid">
                                            <i class="fas fa-times-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.
                                        </div>
                                    </div>
                                    </div>
                                
                                <div class="form-group">
                                    <label for="edit_confirmar_contrasena">Confirmar Nueva Contraseña:</label>
                                    <input type="password" id="edit_confirmar_contrasena" name="confirmar_contrasena" 
                                           class="form-control" minlength="8">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="edit_es_administrador" name="es_administrador" value="1"> 
                                    Otorgar privilegios de administrador
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="editar_bibliotecario" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Actualizar Bibliotecario
                                </button>
                                <button type="button" onclick="cancelarEdicion()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nombre Completo</th>
                                    <th>Cédula</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bibliotecarios as $bib): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($bib['nombre_completo']); ?></td>
                                        <td><?php echo htmlspecialchars($bib['cedula']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $bib['es_administrador'] ? 'badge-primary' : 'badge-secondary'; ?>">
                                                <?php echo $bib['es_administrador'] ? 'Administrador' : 'Bibliotecario'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-success">Activo</span>
                                        </td>
                                        <td>
                                            <button onclick="editarBibliotecario(<?php echo htmlspecialchars(json_encode($bib)); ?>)" 
                                                    class="btn btn-sm btn-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($bib['id_bibliotecario'] != $_SESSION['bibliotecario']['id_bibliotecario']): ?>
                                            <button onclick="confirmarEliminarBibliotecario(<?php echo $bib['id_bibliotecario']; ?>, '<?php echo htmlspecialchars($bib['nombre_completo']); ?>')" 
                                                    class="btn btn-sm btn-danger" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="tab-facultades" class="tab-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>Facultades Registradas</h2>
                        <button onclick="toggleFormularioFacultad()" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Nueva Facultad
                        </button>
                    </div>
					
					<div class="card" id="formularioFacultad" style="display: none; margin-top: 20px;">
                        <h2>Crear Nueva Facultad</h2>
                        <form method="POST" autocomplete="off" action="form_handler.php">
                            <input type="hidden" name="action" value="crear_facultad">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-group">
                                <label for="nombre_facultad">Nombre de la Facultad:</label>
                                <input type="text" id="nombre_facultad" name="nombre_facultad" autocomplete="off"
                                       class="form-control" required 
                                       placeholder="Ej: Facultad de Informática, Electrónica y Comunicación">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="crear_facultad" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Crear Facultad
                                </button>
                                <button type="button" onclick="toggleFormularioFacultad()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card" id="formularioEditarFacultad" style="display: none; margin-top: 20px;">
                        <h2>Editar Facultad</h2>
                        <form method="POST" autocomplete="off" action="form_handler.php">
                            <input type="hidden" name="action" value="editar_facultad">
                            <input type="hidden" id="edit_id_facultad" name="id_facultad">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            
                            <div class="form-group">
                                <label for="edit_nombre_facultad">Nombre de la Facultad:</label>
                                <input type="text" id="edit_nombre_facultad" name="nombre_facultad" autocomplete="off"
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="editar_facultad" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Actualizar Facultad
                                </button>
                                <button type="button" onclick="cancelarEdicionFacultad()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nombre de Facultad</th>
                                    <th>Total de Carreras</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($facultades as $facultad): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($facultad['nombre_facultad']); ?></td>
                                        <td>
                                            <span class="badge badge-primary">
                                                <?php echo $facultad['total_carreras']; ?> carrera(s)
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($facultad['activa']): ?>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> Activa
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-power-off"></i> Desactivada
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button onclick="editarFacultad(<?php echo htmlspecialchars(json_encode($facultad)); ?>)" 
                                                    class="btn btn-sm btn-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <?php if ($facultad['activa']): ?>
                                                <button onclick="confirmarCambiarEstadoFacultad(<?php echo $facultad['id_facultad']; ?>, '<?php echo htmlspecialchars($facultad['nombre_facultad']); ?>', 0)" 
                                                        class="btn btn-sm btn-warning" title="Desactivar">
                                                    <i class="fas fa-toggle-off"></i>
                                                </button>
                                            <?php else: ?>
                                                <button onclick="confirmarCambiarEstadoFacultad(<?php echo $facultad['id_facultad']; ?>, '<?php echo htmlspecialchars($facultad['nombre_facultad']); ?>', 1)" 
                                                        class="btn btn-sm btn-success" title="Activar">
                                                    <i class="fas fa-toggle-on"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="tab-carreras" class="tab-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>Carreras Registradas</h2>
                        <button onclick="toggleFormularioCarrera()" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Nueva Carrera
                        </button>
                    </div>
					
					<div class="card" id="formularioCarrera" style="display: none; margin-top: 20px;">
                        <h2>Crear Nueva Carrera</h2>
                        <form method="POST" autocomplete="off" action="form_handler.php">
                            <input type="hidden" name="action" value="crear_carrera">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-group">
                                <label for="nombre_carrera">Nombre de la Carrera:</label>
                                <input type="text" id="nombre_carrera" name="nombre_carrera" autocomplete="off"
                                       class="form-control" required 
                                       placeholder="Ej: Licenciatura en Desarrollo de Software">
                            </div>
                            
                            <div class="form-group">
                                <label for="facultad_carrera">Facultad:</label>
                                <select id="facultad_carrera" name="facultades[]" class="form-control" required>
                                    <option value="">Seleccionar facultad...</option>
                                    <?php foreach ($todasFacultades as $fac): ?>
                                        <option value="<?php echo $fac['id_facultad']; ?>">
                                            <?php echo htmlspecialchars($fac['nombre_facultad']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="crear_carrera" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Crear Carrera
                                </button>
                                <button type="button" onclick="toggleFormularioCarrera()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card" id="formularioEditarCarrera" style="display: none; margin-top: 20px;">
                        <h2>Editar Carrera</h2>
                        <form method="POST" autocomplete="off" action="form_handler.php">
                            <input type="hidden" name="action" value="editar_carrera">
                            <input type="hidden" id="edit_id_carrera" name="id_carrera">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            
                            <div class="form-group">
                                <label for="edit_nombre_carrera">Nombre de la Carrera:</label>
                                <input type="text" id="edit_nombre_carrera" name="nombre_carrera" autocomplete="off"
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="edit_facultad_carrera">Facultad:</label>
                                <select id="edit_facultad_carrera" name="facultades[]" class="form-control" required>
                                    <option value="">Seleccionar facultad...</option>
                                    <?php foreach ($todasFacultades as $fac): ?>
                                        <option value="<?php echo $fac['id_facultad']; ?>">
                                            <?php echo htmlspecialchars($fac['nombre_facultad']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="editar_carrera" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Actualizar Carrera
                                </button>
                                <button type="button" onclick="cancelarEdicionCarrera()" class="btn btn-secondary">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nombre de Carrera</th>
                                    <th>Facultad</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($carreras as $carrera): ?>
                                    <?php
                                        $estado_efectivo = $carrera['activa'] && $carrera['estado_facultad'];
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($carrera['nombre_carrera']); ?></td>
                                        <td>
                                            <small><?php echo htmlspecialchars($carrera['facultades']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($estado_efectivo): ?>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> Activa
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-power-off"></i> Desactivada
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button onclick="editarCarrera(<?php echo htmlspecialchars(json_encode($carrera)); ?>)" 
                                                    class="btn btn-sm btn-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <?php if ($carrera['activa']): ?>
                                                <button onclick="confirmarCambiarEstadoCarrera(<?php echo $carrera['id_carrera']; ?>, '<?php echo htmlspecialchars($carrera['nombre_carrera']); ?>', 0)" 
                                                        class="btn btn-sm btn-warning" title="Desactivar">
                                                    <i class="fas fa-toggle-off"></i>
                                                </button>
                                            <?php else: ?>
                                                <button onclick="confirmarCambiarEstadoCarrera(<?php echo $carrera['id_carrera']; ?>, '<?php echo htmlspecialchars($carrera['nombre_carrera']); ?>', 1)" 
                                                        class="btn btn-sm btn-success" title="Activar">
                                                    <i class="fas fa-toggle-on"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="tab-backups" class="tab-content">
                    <div class="page-header">
                        <h1><i class="fas fa-database"></i> Sistema de Respaldo (Backup)</h1>
                        <p>Crea copias de seguridad de tu base de datos y archivos del sistema de forma manual. Los backups se almacenan en: <code>C:\BibliotecaBackups\</code></p>
                    </div>

                    <div class="dashboard-grid" style="margin-bottom: 30px;">
                        <div class="card" style="border-left: 4px solid var(--primary-color);">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                <div style="width: 50px; height: 50px; background-color: rgba(0, 86, 179, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-database" style="font-size: 1.5em; color: var(--primary-color);"></i>
                                </div>
                                <div style="flex: 1;">
                                    <h3 style="margin: 0; font-size: 1.1em; color: var(--text-primary);">Base de Datos</h3>
                                    <small style="color: var(--text-secondary);">Recomendado: Semanal</small>
                                </div>
                            </div>
                            <p style="color: var(--text-secondary); margin-bottom: 15px; font-size: 0.9em;">
                                Crea una copia de seguridad completa de todas las tablas y datos del sistema.
                            </p>
                            <form method="POST" action="backup_handler.php" onsubmit="return confirmarBackup('base de datos')">
                                <input type="hidden" name="action" value="backup_database">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    <i class="fas fa-download"></i> Crear Backup de BD
                                </button>
                            </form>
                            <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                                <small style="color: var(--text-secondary);">
                                    <i class="fas fa-clock"></i> Último backup: 
                                    <?php 
                                    if (!empty($backupsDatabase)) {
                                        echo '<strong>' . date('d/m/Y H:i', $backupsDatabase[0]['fecha']) . '</strong>';
                                    } else {
                                        echo '<strong style="color: var(--warning-color);">Nunca</strong>';
                                    }
                                    ?>
                                </small>
                            </div>
                        </div>

                        <div class="card" style="border-left: 4px solid var(--success-color);">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                <div style="width: 50px; height: 50px; background-color: rgba(40, 167, 69, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-folder-open" style="font-size: 1.5em; color: var(--success-color);"></i>
                                </div>
                                <div style="flex: 1;">
                                    <h3 style="margin: 0; font-size: 1.1em; color: var(--text-primary);">Archivos del Sistema</h3>
                                    <small style="color: var(--text-secondary);">Recomendado: Mensual</small>
                                </div>
                            </div>
                            <p style="color: var(--text-secondary); margin-bottom: 15px; font-size: 0.9em;">
                                Crea un archivo ZIP con todos los archivos del proyecto para resguardo.
                            </p>
                            <form method="POST" action="backup_handler.php" onsubmit="return confirmarBackup('archivos del sistema')">
                                <input type="hidden" name="action" value="backup_files">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <button type="submit" class="btn btn-success" style="width: 100%;">
                                    <i class="fas fa-file-archive"></i> Crear Backup de Archivos
                                </button>
                            </form>
                            <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                                <small style="color: var(--text-secondary);">
                                    <i class="fas fa-clock"></i> Último backup: 
                                    <?php 
                                    if (!empty($backupsFiles)) {
                                        echo '<strong>' . date('d/m/Y H:i', $backupsFiles[0]['fecha']) . '</strong>';
                                    } else {
                                        echo '<strong style="color: var(--warning-color);">Nunca</strong>';
                                    }
                                    ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h2><i class="fas fa-database"></i> Backups de Base de Datos</h2>
                        <?php if (empty($backupsDatabase)): ?>
                            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                                <i class="fas fa-info-circle" style="font-size: 3em; margin-bottom: 15px; opacity: 0.3;"></i>
                                <p style="margin: 0; font-size: 1.1em;">No hay backups de base de datos disponibles</p>
                                <small>Crea tu primer backup utilizando el botón de arriba</small>
                            </div>
                        <?php else: ?>
                            <div style="overflow-x: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-file-code"></i> Nombre del Archivo</th>
                                            <th><i class="fas fa-weight-hanging"></i> Tamaño</th>
                                            <th><i class="fas fa-calendar"></i> Fecha de Creación</th>
                                            <th style="text-align: center;"><i class="fas fa-cog"></i> Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($backupsDatabase as $backup): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-file-code" style="color: var(--primary-color); margin-right: 8px;"></i>
                                                    <strong><?php echo htmlspecialchars($backup['nombre']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary">
                                                        <?php echo formatBytes($backup['tamano']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i:s', $backup['fecha']); ?></td>
                                                <td style="text-align: center;">
                                                    <form method="POST" action="backup_handler.php" style="display: inline;">
                                                        <input type="hidden" name="action" value="download_backup">
                                                        <input type="hidden" name="tipo" value="database">
                                                        <input type="hidden" name="filename" value="<?php echo htmlspecialchars($backup['nombre']); ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary" title="Descargar">
                                                            <i class="fas fa-download"></i>
                                                        </button>
                                                    </form>
                                                    <button onclick="confirmarEliminarBackup('<?php echo htmlspecialchars($backup['nombre']); ?>', 'database')" 
                                                            class="btn btn-sm btn-danger" title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h2><i class="fas fa-folder-open"></i> Backups de Archivos</h2>
                        <?php if (empty($backupsFiles)): ?>
                            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                                <i class="fas fa-info-circle" style="font-size: 3em; margin-bottom: 15px; opacity: 0.3;"></i>
                                <p style="margin: 0; font-size: 1.1em;">No hay backups de archivos disponibles</p>
                                <small>Crea tu primer backup utilizando el botón de arriba</small>
                            </div>
                        <?php else: ?>
                            <div style="overflow-x: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-file-archive"></i> Nombre del Archivo</th>
                                            <th><i class="fas fa-weight-hanging"></i> Tamaño</th>
                                            <th><i class="fas fa-calendar"></i> Fecha de Creación</th>
                                            <th style="text-align: center;"><i class="fas fa-cog"></i> Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($backupsFiles as $backup): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-file-archive" style="color: var(--success-color); margin-right: 8px;"></i>
                                                    <strong><?php echo htmlspecialchars($backup['nombre']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary">
                                                        <?php echo formatBytes($backup['tamano']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i:s', $backup['fecha']); ?></td>
                                                <td style="text-align: center;">
                                                    <form method="POST" action="backup_handler.php" style="display: inline;">
                                                        <input type="hidden" name="action" value="download_backup">
                                                        <input type="hidden" name="tipo" value="files">
                                                        <input type="hidden" name="filename" value="<?php echo htmlspecialchars($backup['nombre']); ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary" title="Descargar">
                                                            <i class="fas fa-download"></i>
                                                        </button>
                                                    </form>
                                                    <button onclick="confirmarEliminarBackup('<?php echo htmlspecialchars($backup['nombre']); ?>', 'files')" 
                                                            class="btn btn-sm btn-danger" title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card" style="background: var(--light-gray); border-left: 4px solid var(--info-color);">
                        <h2><i class="fas fa-info-circle"></i> Información Importante</h2>
                        <ul style="margin: 0; padding-left: 20px; color: var(--text-secondary);">
                            <li style="margin: 10px 0;">Los backups se almacenan en <code style="background: white; padding: 2px 6px; border-radius: 3px; color: var(--text-primary);">C:\BibliotecaBackups\</code></li>
                            <li style="margin: 10px 0;"><strong style="color: var(--text-primary);">Base de Datos:</strong> Se recomienda crear backups semanalmente</li>
                            <li style="margin: 10px 0;"><strong style="color: var(--text-primary);">Archivos:</strong> Se recomienda crear backups mensualmente o después de cambios importantes</li>
                            <li style="margin: 10px 0;">Los backups de archivos NO incluyen: <code style="background: white; padding: 2px 6px; border-radius: 3px;">vendor</code>, <code style="background: white; padding: 2px 6px; border-radius: 3px;">node_modules</code>, <code style="background: white; padding: 2px 6px; border-radius: 3px;">.git</code></li>
                            <li style="margin: 10px 0;">Puedes descargar los backups para almacenarlos en otra ubicación segura (disco externo, nube, etc.)</li>
                        </ul>
                    </div>
                </div>

            </div>

            <div id="modalEliminarBackup" class="modal">
                <div class="modal-overlay" onclick="cerrarModal('modalEliminarBackup')"></div>
                <div class="modal-content">
                    <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
                    <p id="mensajeEliminarBackup"></p>
                    <div class="modal-actions">
                        <button type="button" onclick="cerrarModal('modalEliminarBackup')" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <form method="POST" action="backup_handler.php" id="formEliminarBackup" style="display: inline;">
                            <input type="hidden" name="action" value="delete_backup">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" id="eliminarBackupFilename" name="filename">
                            <input type="hidden" id="eliminarBackupTipo" name="tipo">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            </div>

            <div id="modalEliminarBibliotecario" class="modal">
                <div class="modal-overlay" onclick="cerrarModal('modalEliminarBibliotecario')"></div>
                <div class="modal-content">
                    <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
                    <p id="mensajeEliminarBibliotecario"></p>
                    <div class="modal-actions">
                        <button type="button" onclick="cerrarModal('modalEliminarBibliotecario')" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <form method="POST" style="display: inline;" action="form_handler.php">
                        <input type="hidden" name="action" value="eliminar_bibliotecario">
                        <input type="hidden" id="idEliminarBibliotecario" name="id_bibliotecario">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" name="eliminar_bibliotecario" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div id="modalCambiarEstadoFacultad" class="modal">
                <div class="modal-overlay" onclick="cerrarModal('modalCambiarEstadoFacultad')"></div>
                <div class="modal-content">
                    <h3><i class="fas fa-exclamation-circle"></i> Confirmar Acción</h3>
                    <p id="mensajeCambiarEstadoFacultad"></p>
                    <div class="modal-actions">
                        <button type="button" onclick="cerrarModal('modalCambiarEstadoFacultad')" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <form method="POST" style="display: inline;" action="form_handler.php">
                        <input type="hidden" name="action" value="cambiar_estado_facultad">
                        <input type="hidden" id="idCambiarEstadoFacultad" name="id_facultad">
                        <input type="hidden" id="nuevoEstadoFacultad" name="nuevo_estado">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" id="btnConfirmarEstadoFacultad" class="btn btn-warning">
                                <i class="fas fa-check"></i> Confirmar
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div id="modalCambiarEstadoCarrera" class="modal">
                <div class="modal-overlay" onclick="cerrarModal('modalCambiarEstadoCarrera')"></div>
                <div class="modal-content">
                    <h3><i class="fas fa-exclamation-circle"></i> Confirmar Acción</h3>
                    <p id="mensajeCambiarEstadoCarrera"></p>
                    <div class="modal-actions">
                        <button type="button" onclick="cerrarModal('modalCambiarEstadoCarrera')" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <form method="POST" style="display: inline;" action="form_handler.php">
                        <input type="hidden" name="action" value="cambiar_estado_carrera">
                        <input type="hidden" id="idCambiarEstadoCarrera" name="id_carrera">
                        <input type="hidden" id="nuevoEstadoCarrera" name="nuevo_estado">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" id="btnConfirmarEstadoCarrera" class="btn btn-warning">
                                <i class="fas fa-check"></i> Confirmar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            document.getElementById('tab-' + tabName).classList.add('active');
            event.target.closest('.tab-button').classList.add('active');
        }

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

        function toggleFormularioBibliotecario() {
            const formulario = document.getElementById('formularioBibliotecario');
            const formularioEditar = document.getElementById('formularioEditarBibliotecario');
            
            if (formulario.style.display === 'none' || formulario.style.display === '') {
                formulario.style.display = 'block';
                formularioEditar.style.display = 'none';
            } else {
                formulario.style.display = 'none';
            }
        }

        function editarBibliotecario(bibliotecario) {
            const formulario = document.getElementById('formularioBibliotecario');
            const formularioEditar = document.getElementById('formularioEditarBibliotecario');
            
            formularioEditar.style.display = 'block';
            formulario.style.display = 'none';
            
            document.getElementById('edit_id_bibliotecario').value = bibliotecario.id_bibliotecario;
            document.getElementById('edit_nombre_completo').value = bibliotecario.nombre_completo;
            document.getElementById('edit_cedula').value = bibliotecario.cedula;
            document.getElementById('edit_es_administrador').checked = bibliotecario.es_administrador == 1;
            
            document.getElementById('nueva_contrasena').value = '';
            document.getElementById('edit_confirmar_contrasena').value = '';
            document.getElementById('password-rules-edit').style.display = 'none';
            document.getElementById('edit_confirmar_contrasena').removeAttribute('required');
            
            formularioEditar.scrollIntoView({ behavior: 'smooth' });
        }

        function cancelarEdicion() {
            document.getElementById('formularioEditarBibliotecario').style.display = 'none';
        }

        function confirmarEliminarBibliotecario(id, nombre) {
            document.getElementById('idEliminarBibliotecario').value = id;
            document.getElementById('mensajeEliminarBibliotecario').textContent = `¿Estás seguro de que deseas eliminar al bibliotecario "${nombre}"? Esta acción no se puede deshacer.`;
            abrirModal('modalEliminarBibliotecario');
        }

        function toggleFormularioFacultad() {
            const formulario = document.getElementById('formularioFacultad');
            const formularioEditar = document.getElementById('formularioEditarFacultad');
            
            if (formulario.style.display === 'none' || formulario.style.display === '') {
                formulario.style.display = 'block';
                formularioEditar.style.display = 'none';
            } else {
                formulario.style.display = 'none';
            }
        }

        function editarFacultad(facultad) {
            const formulario = document.getElementById('formularioFacultad');
            const formularioEditar = document.getElementById('formularioEditarFacultad');
            
            formularioEditar.style.display = 'block';
            formulario.style.display = 'none';
            
            document.getElementById('edit_id_facultad').value = facultad.id_facultad;
            document.getElementById('edit_nombre_facultad').value = facultad.nombre_facultad;
            
            formularioEditar.scrollIntoView({ behavior: 'smooth' });
        }

        function cancelarEdicionFacultad() {
            document.getElementById('formularioEditarFacultad').style.display = 'none';
        }

        function confirmarCambiarEstadoFacultad(id, nombre, nuevoEstado) {
            document.getElementById('idCambiarEstadoFacultad').value = id;
            document.getElementById('nuevoEstadoFacultad').value = nuevoEstado;
            
            const accion = nuevoEstado === 0 ? 'desactivar' : 'activar';
            const btnConfirmar = document.getElementById('btnConfirmarEstadoFacultad');
            
            document.getElementById('mensajeCambiarEstadoFacultad').textContent = 
                `¿Estás seguro de que deseas ${accion} la facultad "${nombre}"?`;
            
            if (nuevoEstado === 0) {
                btnConfirmar.className = 'btn btn-warning';
                btnConfirmar.innerHTML = '<i class="fas fa-toggle-off"></i> Desactivar';
            } else {
                btnConfirmar.className = 'btn btn-success';
                btnConfirmar.innerHTML = '<i class="fas fa-toggle-on"></i> Activar';
            }
            
            abrirModal('modalCambiarEstadoFacultad');
        }

        function toggleFormularioCarrera() {
            const formulario = document.getElementById('formularioCarrera');
            const formularioEditar = document.getElementById('formularioEditarCarrera');
            
            if (formulario.style.display === 'none' || formulario.style.display === '') {
                formulario.style.display = 'block';
                formularioEditar.style.display = 'none';
            } else {
                formulario.style.display = 'none';
            }
        }

        function editarCarrera(carrera) {
            const formulario = document.getElementById('formularioCarrera');
            const formularioEditar = document.getElementById('formularioEditarCarrera');
            
            formularioEditar.style.display = 'block';
            formulario.style.display = 'none';
            
            document.getElementById('edit_id_carrera').value = carrera.id_carrera;
            document.getElementById('edit_nombre_carrera').value = carrera.nombre_carrera;
            
            const facultadId = carrera.facultades_ids ? carrera.facultades_ids.split(',')[0] : '';
            const selectFacultad = document.getElementById('edit_facultad_carrera');
            if (selectFacultad) {
                selectFacultad.value = facultadId;
            }
            
            formularioEditar.scrollIntoView({ behavior: 'smooth' });
        }

        function cancelarEdicionCarrera() {
            document.getElementById('formularioEditarCarrera').style.display = 'none';
        }

        function confirmarCambiarEstadoCarrera(id, nombre, nuevoEstado) {
            document.getElementById('idCambiarEstadoCarrera').value = id;
            document.getElementById('nuevoEstadoCarrera').value = nuevoEstado;
            
            const accion = nuevoEstado === 0 ? 'desactivar' : 'activar';
            const btnConfirmar = document.getElementById('btnConfirmarEstadoCarrera');
            
            document.getElementById('mensajeCambiarEstadoCarrera').textContent = 
                `¿Estás seguro de que deseas ${accion} la carrera "${nombre}"?`;
            
            if (nuevoEstado === 0) {
                btnConfirmar.className = 'btn btn-warning';
                btnConfirmar.innerHTML = '<i class="fas fa-toggle-off"></i> Desactivar';
            } else {
                btnConfirmar.className = 'btn btn-success';
                btnConfirmar.innerHTML = '<i class="fas fa-toggle-on"></i> Activar';
            }
            
            abrirModal('modalCambiarEstadoCarrera');
        }

        const hasUpper = /[A-Z]/;
        const hasLower = /[a-z]/;
        const hasNum = /[0-9]/;
        const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/; 

        const contrasenaInput = document.getElementById('contrasena');
        const ruleLengthCreate = document.getElementById('rule-length-create');
        const ruleCaseNumCreate = document.getElementById('rule-case-num-create');
        const ruleSpecialCreate = document.getElementById('rule-special-create');

        if (contrasenaInput) {
            function validarNuevaContrasena() {
                const pass = contrasenaInput.value;
                let allValid = true;

                if (pass.length >= 8) {
                    ruleLengthCreate.classList.add('valid');
                    ruleLengthCreate.classList.remove('invalid');
                    ruleLengthCreate.innerHTML = '<i class="fas fa-check-circle"></i> Debe contener al menos 8 caracteres.';
                } else {
                    ruleLengthCreate.classList.add('invalid');
                    ruleLengthCreate.classList.remove('valid');
                    ruleLengthCreate.innerHTML = '<i class="fas fa-times-circle"></i> Debe contener al menos 8 caracteres.';
                    allValid = false;
                }

                if (hasUpper.test(pass) && hasLower.test(pass) && hasNum.test(pass)) {
                    ruleCaseNumCreate.classList.add('valid');
                    ruleCaseNumCreate.classList.remove('invalid');
                    ruleCaseNumCreate.innerHTML = '<i class="fas fa-check-circle"></i> Debe contener mayúsculas, minúsculas y números.';
                } else {
                    ruleCaseNumCreate.classList.add('invalid');
                    ruleCaseNumCreate.classList.remove('valid');
                    ruleCaseNumCreate.innerHTML = '<i class="fas fa-times-circle"></i> Debe contener mayúsculas, minúsculas y números.';
                    allValid = false;
                }

                if (pass.length < 12) {
                    if (hasSpecial.test(pass)) {
                        ruleSpecialCreate.classList.add('valid');
                        ruleSpecialCreate.classList.remove('invalid');
                        ruleSpecialCreate.innerHTML = '<i class="fas fa-check-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                    } else {
                        ruleSpecialCreate.classList.add('invalid');
                        ruleSpecialCreate.classList.remove('valid');
                        ruleSpecialCreate.innerHTML = '<i class="fas fa-times-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                        allValid = false;
                    }
                } else {
                    ruleSpecialCreate.classList.add('valid');
                    ruleSpecialCreate.classList.remove('invalid');
                    ruleSpecialCreate.innerHTML = '<i class="fas fa-check-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                }
                
                if (allValid) {
                    contrasenaInput.setCustomValidity('');
                } else {
                    contrasenaInput.setCustomValidity('La contraseña no cumple con todos los requisitos.');
                }
            }
            contrasenaInput.addEventListener('input', validarNuevaContrasena);
        }

        const editContrasenaInput = document.getElementById('nueva_contrasena');
        const editRulesContainer = document.getElementById('password-rules-edit');
        const ruleLengthEdit = document.getElementById('rule-length-edit');
        const ruleCaseNumEdit = document.getElementById('rule-case-num-edit');
        const ruleSpecialEdit = document.getElementById('rule-special-edit');
        const editConfirmarContrasena = document.getElementById('edit_confirmar_contrasena');

        if (editContrasenaInput) {
            
            function validarEdicionContrasena() {
                const pass = editContrasenaInput.value;
                let allValid = true;

                if (pass.length >= 8) {
                    ruleLengthEdit.classList.add('valid');
                    ruleLengthEdit.classList.remove('invalid');
                    ruleLengthEdit.innerHTML = '<i class="fas fa-check-circle"></i> Debe contener al menos 8 caracteres.';
                } else {
                    ruleLengthEdit.classList.add('invalid');
                    ruleLengthEdit.classList.remove('valid');
                    ruleLengthEdit.innerHTML = '<i class="fas fa-times-circle"></i> Debe contener al menos 8 caracteres.';
                    allValid = false;
                }

                if (hasUpper.test(pass) && hasLower.test(pass) && hasNum.test(pass)) {
                    ruleCaseNumEdit.classList.add('valid');
                    ruleCaseNumEdit.classList.remove('invalid');
                    ruleCaseNumEdit.innerHTML = '<i class="fas fa-check-circle"></i> Debe contener mayúsculas, minúsculas y números.';
                } else {
                    ruleCaseNumEdit.classList.add('invalid');
                    ruleCaseNumEdit.classList.remove('valid');
                    ruleCaseNumEdit.innerHTML = '<i class="fas fa-times-circle"></i> Debe contener mayúsculas, minúsculas y números.';
                    allValid = false;
                }

                if (pass.length < 12) {
                    if (hasSpecial.test(pass)) {
                        ruleSpecialEdit.classList.add('valid');
                        ruleSpecialEdit.classList.remove('invalid');
                        ruleSpecialEdit.innerHTML = '<i class="fas fa-check-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                    } else {
                        ruleSpecialEdit.classList.add('invalid');
                        ruleSpecialEdit.classList.remove('valid');
                        ruleSpecialEdit.innerHTML = '<i class="fas fa-times-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                        allValid = false;
                    }
                } else {
                    ruleSpecialEdit.classList.add('valid');
                    ruleSpecialEdit.classList.remove('invalid');
                    ruleSpecialEdit.innerHTML = '<i class="fas fa-check-circle"></i> Si tiene menos de 12 caracteres, debe contener un carácter especial.';
                }

                if (allValid) {
                    editContrasenaInput.setCustomValidity('');
                } else {
                    editContrasenaInput.setCustomValidity('La contraseña no cumple con todos los requisitos.');
                }
            }

            editContrasenaInput.addEventListener('input', function() {
                if (this.value === '') {
                    editRulesContainer.style.display = 'none';
                    editConfirmarContrasena.value = '';
                    editConfirmarContrasena.removeAttribute('required');
                    editContrasenaInput.setCustomValidity(''); 
                    editConfirmarContrasena.setCustomValidity('');
                } else {
                    editRulesContainer.style.display = 'block';
                    editConfirmarContrasena.setAttribute('required', 'required');
                    validarEdicionContrasena(); 
                }
            });
        }

        document.getElementById('confirmar_contrasena').addEventListener('input', function() {
            const contrasena = document.getElementById('contrasena').value;
            const confirmar = this.value;
            
            if (contrasena !== confirmar) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });

        document.getElementById('edit_confirmar_contrasena').addEventListener('input', function() {
            const contrasena = document.getElementById('nueva_contrasena').value;
            const confirmar = this.value;
            
            if (contrasena !== confirmar) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });
        
        function validarCedula(input) {
            input.value = input.value.replace(/[^0-9\-]/g, '');
        }

        document.getElementById('cedula').addEventListener('input', function() {
            validarCedula(this);
        });

        document.getElementById('edit_cedula').addEventListener('input', function() {
            validarCedula(this);
        });

function confirmarBackup(tipo) {
    return confirm(`¿Estás seguro de que deseas crear un backup de ${tipo}?\n\nEsto puede tomar algunos minutos dependiendo del tamaño.`);
}

function confirmarEliminarBackup(filename, tipo) {
    document.getElementById('eliminarBackupFilename').value = filename;
    document.getElementById('eliminarBackupTipo').value = tipo;
    document.getElementById('mensajeEliminarBackup').textContent = 
        `¿Estás seguro de que deseas eliminar el backup "${filename}"? Esta acción no se puede deshacer.`;
    abrirModal('modalEliminarBackup');
}

window.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#backups') {
        switchTab('backups');
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('active');
            if (btn.textContent.includes('Backups')) {
                btn.classList.add('active');
            }
        });
    }
});
    </script>
<?php
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}
require_once 'templates/footer.php';
?>
