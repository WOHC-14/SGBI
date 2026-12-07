<?php


session_start();
require_once '../config/database.php';
require_once '../includes/security.php';

if (!isset($_SESSION['bibliotecario'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['bibliotecario']['es_administrador'])) {
    header('Location: nuevareserva.php');
    exit;
}


if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    set_flash_message('Token de seguridad inválido', 'danger');
    header('Location: administracion.php');
    exit;
}

$action = $_POST['action'] ?? '';
$backupDir = 'C:/BibliotecaBackups/';


if (!file_exists($backupDir)) {
    mkdir($backupDir, 0777, true);
}
if (!file_exists($backupDir . 'database/')) {
    mkdir($backupDir . 'database/', 0777, true);
}
if (!file_exists($backupDir . 'files/')) {
    mkdir($backupDir . 'files/', 0777, true);
}

switch ($action) {
    case 'backup_database':
        backupDatabase($backupDir);
        break;
    
    case 'backup_files':
        backupFiles($backupDir);
        break;
    
    case 'delete_backup':
        deleteBackup($backupDir);
        break;
    
    case 'download_backup':
        downloadBackup($backupDir);
        break;
    
    default:
        set_flash_message('Acción no válida', 'danger');
        header('Location: administracion.php');
        exit;
}


function backupDatabase($backupDir) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
     
        $dbName = $conn->query('SELECT DATABASE()')->fetchColumn();
        

        $timestamp = date('Y-m-d_H-i-s');
        $filename = "DB_backup_{$timestamp}.sql";
        $filepath = $backupDir . 'database/' . $filename;
        

        $tables = array();
        $result = $conn->query('SHOW TABLES');
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        $output = "-- Backup de Base de Datos\n";
        $output .= "-- Fecha: " . date('Y-m-d H:i:s') . "\n";
        $output .= "-- Base de datos: {$dbName}\n\n";
        $output .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
        

        foreach ($tables as $table) {

            $output .= "-- --------------------------------------------------------\n";
            $output .= "-- Estructura de tabla para `{$table}`\n";
            $output .= "-- --------------------------------------------------------\n\n";
            
            $output .= "DROP TABLE IF EXISTS `{$table}`;\n";
            
            $createTable = $conn->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            $output .= $createTable['Create Table'] . ";\n\n";

            $output .= "-- --------------------------------------------------------\n";
            $output .= "-- Volcado de datos para la tabla `{$table}`\n";
            $output .= "-- --------------------------------------------------------\n\n";
            
            $rows = $conn->query("SELECT * FROM `{$table}`");
            $rowCount = $rows->rowCount();
            
            if ($rowCount > 0) {
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $output .= "INSERT INTO `{$table}` VALUES(";
                    
                    $values = array();
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = "'" . addslashes($value) . "'";
                        }
                    }
                    
                    $output .= implode(',', $values);
                    $output .= ");\n";
                }
                $output .= "\n";
            }
        }
        
        $output .= "SET FOREIGN_KEY_CHECKS=1;\n";
        

        if (file_put_contents($filepath, $output) === false) {
            throw new Exception("No se pudo escribir el archivo de backup");
        }
        

        $logMessage = "Backup de BD creado por: " . $_SESSION['bibliotecario']['nombre_completo'];
        registrarLog($conn, $logMessage);
        
        set_flash_message("Backup de base de datos creado exitosamente: {$filename}", 'success');
        
    } catch (Exception $e) {
        set_flash_message("Error al crear backup de BD: " . $e->getMessage(), 'danger');
    }
    
    header('Location: administracion.php#backups');
    exit;
}


function backupFiles($backupDir) {
    try {

        if (!class_exists('ZipArchive')) {
            throw new Exception("La extensión ZIP de PHP no está habilitada. Por favor, habilítala en php.ini");
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "FILES_backup_{$timestamp}.zip";
        $filepath = $backupDir . 'files/' . $filename;
        

        $rootPath = realpath(dirname(__DIR__));
        

        $zip = new ZipArchive();
        if ($zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception("No se pudo crear el archivo ZIP");
        }
        

        $excludeDirs = array(
            'C:/BibliotecaBackups',
            $rootPath . '/vendor',
            $rootPath . '/.git',
            $rootPath . '/node_modules'
        );
        

        foreach ($excludeDirs as &$dir) {
            $dir = str_replace('\\', '/', $dir);
        }
        

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        $fileCount = 0;
        foreach ($files as $file) {
            $filePath = str_replace('\\', '/', $file->getRealPath());
            

            $skip = false;
            foreach ($excludeDirs as $excludeDir) {
                if (strpos($filePath, $excludeDir) === 0) {
                    $skip = true;
                    break;
                }
            }
            
            if ($skip) continue;
            

            $relativePath = substr($filePath, strlen($rootPath) + 1);
            
            if (is_dir($filePath)) {
                $zip->addEmptyDir($relativePath);
            } else if (is_file($filePath)) {
                $zip->addFile($filePath, $relativePath);
                $fileCount++;
            }
        }
        
        $zip->close();
        

        $database = new Database();
        $conn = $database->getConnection();
        $logMessage = "Backup de archivos creado por: " . $_SESSION['bibliotecario']['nombre_completo'] . " ({$fileCount} archivos)";
        registrarLog($conn, $logMessage);
        
        set_flash_message("Backup de archivos creado exitosamente: {$filename} ({$fileCount} archivos)", 'success');
        
    } catch (Exception $e) {
        set_flash_message("Error al crear backup de archivos: " . $e->getMessage(), 'danger');
    }
    
    header('Location: administracion.php#backups');
    exit;
}


function deleteBackup($backupDir) {
    $filename = $_POST['filename'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    
    if (empty($filename) || empty($tipo)) {
        set_flash_message('Datos incompletos para eliminar backup', 'danger');
        header('Location: administracion.php#backups');
        exit;
    }
    

    if (strpos($filename, '..') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
        set_flash_message('Nombre de archivo inválido', 'danger');
        header('Location: administracion.php#backups');
        exit;
    }
    
    $subdir = $tipo === 'database' ? 'database/' : 'files/';
    $filepath = $backupDir . $subdir . $filename;
    
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            set_flash_message("Backup eliminado exitosamente", 'success');
        } else {
            set_flash_message("Error al eliminar el backup", 'danger');
        }
    } else {
        set_flash_message("El archivo no existe", 'danger');
    }
    
    header('Location: administracion.php#backups');
    exit;
}


function downloadBackup($backupDir) {
    $filename = $_POST['filename'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    
    if (empty($filename) || empty($tipo)) {
        set_flash_message('Datos incompletos para descargar backup', 'danger');
        header('Location: administracion.php#backups');
        exit;
    }
    

    if (strpos($filename, '..') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
        set_flash_message('Nombre de archivo inválido', 'danger');
        header('Location: administracion.php#backups');
        exit;
    }
    
    $subdir = $tipo === 'database' ? 'database/' : 'files/';
    $filepath = $backupDir . $subdir . $filename;
    
    if (file_exists($filepath)) {
    
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        
        readfile($filepath);
        exit;
    } else {
        set_flash_message("El archivo no existe", 'danger');
        header('Location: administracion.php#backups');
        exit;
    }
}


function registrarLog($conn, $mensaje) {
    try {
        $query = "INSERT INTO log_sistema (mensaje, fecha, bibliotecario_id) 
                  VALUES (:mensaje, NOW(), :bibliotecario_id)";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':mensaje' => $mensaje,
            ':bibliotecario_id' => $_SESSION['bibliotecario']['id_bibliotecario']
        ]);
    } catch (Exception $e) {
        
    }
}
?>
