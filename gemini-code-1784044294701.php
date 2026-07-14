<?php
session_start();

// Configuración de archivos y directorios
$archivo_datos = 'productos.json';
$carpeta_imagenes = 'uploads/';
$admin_usuario = 'admin';
$admin_clave = 'admin123'; // Cambia esto por tu contraseña segura

// Crear carpeta de imágenes si no existe
if (!is_dir($carpeta_imagenes)) {
    mkdir($carpeta_imagenes, 0755, true);
}

// Cargar productos desde el archivo JSON
$productos = [];
if (file_exists($archivo_datos)) {
    $productos = json_decode(file_get_contents($archivo_datos), true) ?: [];
}

// Determinar qué vista mostrar (?action=...)
$action = isset($_GET['action']) ? $_GET['action'] : 'catalogo';
$error = '';
$mensaje = '';

// --- PROCESAMIENTO DE ACCIONES (BACKEND) ---

// 1. Iniciar sesión
if (isset($_POST['login'])) {
    if ($_POST['username'] === $admin_usuario && $_POST['password'] === $admin_clave) {
        $_SESSION['admin'] = true;
        header("Location: index.php?action=admin");
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}

// 2. Cerrar sesión
if ($action === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// 3. Guardar producto (Nuevo o Editado)
if (isset($_POST['guardar_producto'])) {
    if (!isset($_SESSION['admin'])) { die("Acceso denegado"); }

    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $nombre = htmlspecialchars($_POST['nombre']);
    $descripcion = htmlspecialchars($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $imagen_nombre = isset($_POST['imagen_actual']) ? $_POST['imagen_actual'] : '';

    // Procesar la subida del archivo de imagen
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($ext, $extensiones_permitidas)) {
            $nuevo_nombre_archivo = uniqid('prod_') . '.' . $ext;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $carpeta_imagenes . $nuevo_nombre_archivo)) {
                // Eliminar la imagen anterior si existía
                if ($imagen_nombre && file_exists($carpeta_imagenes . $imagen_nombre)) {
                    unlink($carpeta_imagenes . $imagen_nombre);
                }
                $imagen_nombre = $nuevo_nombre_archivo;
            }
        }
    }

    if ($id !== null && $id > 0) {
        // Modo Edición
        foreach ($productos as &$p) {
            if ($p['id'] === $id) {
                $p['nombre'] = $nombre;
                $p['descripcion'] = $descripcion;
                $p['precio'] = $precio;
                $p['imagen'] = $imagen_nombre;
                break;
            }
        }
    } else {
        // Modo Creación
        $nuevo_id = count($productos) > 0 ? max(array_column($productos, 'id')) + 1 : 1;
        $productos[] = [
            'id' => $nuevo_id,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'imagen' => $imagen_nombre
        ];
    }

    file_put_contents($archivo_datos, json_encode($productos, JSON_PRETTY_PRINT));
    header("Location: index.php?action=admin");
    exit;
}

// 4. Eliminar producto
if ($action === 'eliminar' && isset($_GET['id'])) {
    if (!isset($_SESSION['admin'])) { die("Acceso denegado"); }
    $id_eliminar = intval($_GET['id']);

    foreach ($productos as $key => $p) {
        if ($p['id'] === $id_eliminar) {
            if ($p['imagen'] && file_exists($carpeta_imagenes . $p['imagen'])) {
                unlink($carpeta_imagenes . $p['imagen']);
            }
            unset($productos[$key]);
            break;
        }
    }

    file_put_contents($archivo_datos, json_encode(array_values($productos), JSON_PRETTY_PRINT));
    header("Location: index.php?action=admin");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos</title>
    <!-- Tailwind CSS para que sea totalmente responsivo y estético -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen font-sans">

    <!-- BARRA DE NAVEGACIÓN -->
    <nav class="bg-indigo-600 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <a href="index.php" class="text-xl font-bold tracking-wide">Mi Catálogo</a>
            <div class="space-x-4">
                <a href="index.php" class="hover:underline">Inicio</a>
                <?php if (isset($_SESSION['admin'])): ?>
                    <a href="index.php?action=admin" class="hover:underline font-semibold">Panel Admin</a>
                    <a href="index.php?action=logout" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm transition">Salir</a>
                <?php else: ?>
                    <a href="index.php?action=login" class="bg-indigo-800 hover:bg-indigo-900 px-3 py-1 rounded text-sm transition">Acceder</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 py-8">
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- VISTA: CATÁLOGO PÚBLICO -->
        <?php if ($action === 'catalogo'): ?>
            <h1 class="text-3xl font-extrabold text-gray-800 mb-8 text-center md:text-left">Nuestros Productos</h1>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php foreach ($productos as $p): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition flex flex-col h-full">
                        <div class="h-48 w-full bg-gray-100 flex items-center justify-center overflow-hidden">
                            <?php if ($p['imagen']): ?>
                                <img src="uploads/<?php echo $p['imagen']; ?>" alt="<?php echo $p['nombre']; ?>" class="object-cover h-full w-full">
                            <?php else: ?>
                                <span class="text-gray-400">Sin Imagen</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-5 flex flex-col flex-grow">
                            <h2 class="text-lg font-bold text-gray-800 mb-2"><?php echo $p['nombre']; ?></h2>
                            <p class="text-gray-600 text-sm mb-4 flex-grow"><?php echo $p['descripcion']; ?></p>
                            <div class="mt-auto">
                                <span class="text-indigo-600 font-bold text-xl">$<?php echo number_format($p['precio'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; if (empty($productos)): ?>
                    <div class="col-span-full text-center py-12 text-gray-500">No hay productos disponibles por ahora.</div>
                <?php endif; ?>
            </div>

        <!-- VISTA: INICIO DE SESIÓN -->
        <?php elseif ($action === 'login'): ?>
            <div class="max-w-md mx-auto bg-white p-8 rounded-lg shadow-md mt-10">
                <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Acceso de Administrador</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Usuario</label>
                        <input type="text" name="username" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Contraseña</label>
                        <input type="password" name="password" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <button type="submit" name="login" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition">Ingresar</button>
                </form>
            </div>

        <!-- VISTA: PANEL DE ADMINISTRACIÓN -->
        <?php elseif ($action === 'admin' && isset($_SESSION['admin'])): ?>
            <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
                <h1 class="text-3xl font-bold text-gray-800 font-mono">Panel de Control</h1>
                <a href="index.php?action=nuevo" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition shadow-md">+ Agregar Producto</a>
            </div>
            <div class="bg-white rounded-lg shadow-md overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 border-b">
                            <th class="p-4 font-bold text-gray-700 text-sm">Imagen</th>
                            <th class="p-4 font-bold text-gray-700 text-sm">Nombre</th>
                            <th class="p-4 font-bold text-gray-700 text-sm">Precio</th>
                            <th class="p-4 font-bold text-gray-700 text-sm text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($productos as $p): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="p-4">
                                    <?php if ($p['imagen']): ?>
                                        <img src="uploads/<?php echo $p['imagen']; ?>" class="w-12 h-12 object-cover rounded">
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">Sin Foto</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 font-semibold text-gray-800"><?php echo $p['nombre']; ?></td>
                                <td class="p-4 text-indigo-600 font-bold">$<?php echo number_format($p['precio'], 2); ?></td>
                                <td class="p-4 text-right space-x-2">
                                    <a href="index.php?action=editar&id=<?php echo $p['id']; ?>" class="text-indigo-600 hover:text-indigo-900 text-sm font-semibold">Editar</a>
                                    <a href="index.php?action=eliminar&id=<?php echo $p['id']; ?>" onclick="return confirm('¿Eliminar este producto?');" class="text-red-600 hover:text-red-900 text-sm font-semibold">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; if (empty($productos)): ?>
                            <tr>
                                <td colspan="4" class="p-4 text-center text-gray-500">Aún no has agregado productos.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- VISTA: AGREGAR / EDITAR PRODUCTO -->
        <?php elseif (($action === 'nuevo' || $action === 'editar') && isset($_SESSION['admin'])): 
            $prod_editar = null;
            if ($action === 'editar' && isset($_GET['id'])) {
                $id_editar = intval($_GET['id']);
                foreach ($productos as $p) {
                    if ($p['id'] === $id_editar) {
                        $prod_editar = $p;
                        break;
                    }
                }
            }
        ?>
            <div class="max-w-2xl mx-auto bg-white p-8 rounded-lg shadow-md">
                <h2 class="text-2xl font-bold text-gray-800 mb-6"><?php echo $prod_editar ? 'Editar' : 'Agregar'; ?> Producto</h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="id" value="<?php echo $prod_editar ? $prod_editar['id'] : ''; ?>">
                    <input type="hidden" name="imagen_actual" value="<?php echo $prod_editar ? $prod_editar['imagen'] : ''; ?>">

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Nombre del Producto</label>
                        <input type="text" name="nombre" value="<?php echo $prod_editar ? $prod_editar['nombre'] : ''; ?>" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Descripción</label>
                        <textarea name="descripcion" rows="4" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"><?php echo $prod_editar ? $prod_editar['descripcion'] : ''; ?></textarea>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Precio ($)</label>
                        <input type="number" step="0.01" name="precio" value="<?php echo $prod_editar ? $prod_editar['precio'] : ''; ?>" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Imagen del Producto</label>
                        <?php if ($prod_editar && $prod_editar['imagen']): ?>
                            <div class="mb-2">
                                <p class="text-xs text-gray-500">Imagen actual:</p>
                                <img src="uploads/<?php echo $prod_editar['imagen']; ?>" class="w-16 h-16 object-cover rounded mt-1">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="imagen" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                    <div class="flex justify-end space-x-4">
                        <a href="index.php?action=admin" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition">Cancelar</a>
                        <button type="submit" name="guardar_producto" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition">Guardar</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </main>

    <footer class="bg-gray-800 text-gray-400 py-6 text-center text-sm mt-12">
        <p>&copy; 2026 Mi Catálogo. Todos los derechos reservados.</p>
    </footer>

</body>
</html>