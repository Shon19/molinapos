<?php
// Reglas de validación compartidas por los endpoints de alta y de edición,
// para que crear y editar revisen exactamente lo mismo.

// ---------------------------------------------------------------------------
// Productos (Paso 6)
// ---------------------------------------------------------------------------

/** Número decimal válido (sin letras, sin notación científica). */
function esDecimalValido(string $valor): bool
{
    return (bool)preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valor);
}

/**
 * Valida los campos generales del producto.
 * Devuelve [errores[], datosLimpios[]].
 *
 * $codigoActual: en edición, el código que ya tenía el producto. Si no se
 * cambia, se acepta aunque sea un código viejo con guiones (p. ej. TEST-USB-001).
 */
function validarProducto(array $post, ?string $codigoActual = null): array
{
    $codigo = trim((string)($post['codigo'] ?? ''));
    $nombre = preg_replace('/\s+/u', ' ', trim((string)($post['nombre'] ?? '')));
    $categoriaId = (int)($post['categoria_id'] ?? 0);
    $proveedorId = (int)($post['proveedor_id'] ?? 0);
    $precioCompraRaw = trim((string)($post['precio_compra'] ?? ''));
    $precioRaw = trim((string)($post['precio'] ?? ''));
    $stockRaw = trim((string)($post['stock'] ?? ''));

    $errors = [];

    if ($codigo === '') {
        $errors[] = 'El código es obligatorio.';
    } elseif (mb_strlen($codigo) > 50) {
        $errors[] = 'El código no puede pasar de 50 caracteres.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $codigo) && $codigo !== $codigoActual) {
        $errors[] = 'El código solo puede llevar números y letras (sin espacios, guiones ni acentos).';
    }

    if ($nombre === '') {
        $errors[] = 'El nombre del artículo es obligatorio.';
    } elseif (mb_strlen($nombre) > 150) {
        $errors[] = 'El nombre no puede pasar de 150 caracteres.';
    }

    if ($categoriaId <= 0) {
        $errors[] = 'Selecciona una categoría.';
    }
    if ($proveedorId <= 0) {
        $errors[] = 'Selecciona un proveedor.';
    }

    $precioCompra = null;
    if ($precioCompraRaw !== '') {
        if (str_starts_with($precioCompraRaw, '-')) {
            $errors[] = 'El precio de compra no puede ser negativo.';
        } elseif (!esDecimalValido($precioCompraRaw)) {
            $errors[] = 'El precio de compra no es un número válido (máximo 2 decimales).';
        } else {
            $precioCompra = round((float)$precioCompraRaw, 2);
        }
    }

    $precio = null;
    if ($precioRaw === '') {
        $errors[] = 'El precio de venta es obligatorio.';
    } elseif (str_starts_with($precioRaw, '-')) {
        $errors[] = 'El precio de venta no puede ser negativo.';
    } elseif (!esDecimalValido($precioRaw)) {
        $errors[] = 'El precio de venta no es un número válido (máximo 2 decimales).';
    } else {
        $precio = round((float)$precioRaw, 2);
    }

    if ($precio !== null && $precioCompra !== null && $precio < $precioCompra) {
        $errors[] = 'El precio de venta debe ser mayor o igual al precio de compra.';
    }

    $stock = null;
    if ($stockRaw === '') {
        $errors[] = 'Las existencias son obligatorias.';
    } elseif (str_starts_with($stockRaw, '-')) {
        $errors[] = 'Las existencias no pueden ser negativas.';
    } elseif (!preg_match('/^\d{1,7}$/', $stockRaw)) {
        $errors[] = 'Las existencias deben ser un número entero (sin decimales).';
    } else {
        $stock = (int)$stockRaw;
    }

    return [$errors, [
        'codigo' => $codigo,
        'nombre' => $nombre,
        'categoria_id' => $categoriaId,
        'proveedor_id' => $proveedorId,
        'precio_compra' => $precioCompra,
        'precio' => $precio,
        'stock' => $stock,
    ]];
}

/**
 * Guarda la fila de la subtabla de detalle que corresponde al tipo de
 * categoría (papelería, electrónica, perfumería, joyería). Si el producto
 * ya tenía detalle (edición) se borra primero, por si cambió de categoría.
 * Lanza UserFacingException si un dato del detalle no es válido.
 */
function guardarDetalleProducto(PDO $pdo, int $productoId, string $tipo, array $post): void
{
    foreach (['detalle_papeleria', 'detalle_electronica', 'detalle_perfumeria', 'detalle_joyeria'] as $tabla) {
        $pdo->prepare("DELETE FROM $tabla WHERE producto_id = ?")->execute([$productoId]);
    }

    if ($tipo === 'papeleria') {
        $material = $post['material'] ?? null;
        if (!in_array($material, ['papel', 'plastico', 'carton', 'metal', 'otro'], true)) {
            $material = null;
        }
        $pdo->prepare('INSERT INTO detalle_papeleria (producto_id, material) VALUES (?, ?)')
            ->execute([$productoId, $material]);
    } elseif ($tipo === 'electronica') {
        $modelo = mb_substr(trim((string)($post['modelo'] ?? '')), 0, 100) ?: null;
        $numeroSerie = mb_substr(trim((string)($post['numero_serie'] ?? '')), 0, 100) ?: null;
        $garantiaRaw = trim((string)($post['garantia_meses'] ?? ''));
        $garantiaMeses = null;
        if ($garantiaRaw !== '') {
            if (!preg_match('/^\d{1,3}$/', $garantiaRaw)) {
                throw new UserFacingException('La garantía debe ser un número entero de meses (0 o más).');
            }
            $garantiaMeses = (int)$garantiaRaw;
        }
        $pdo->prepare('INSERT INTO detalle_electronica (producto_id, modelo, numero_serie, garantia_meses) VALUES (?, ?, ?, ?)')
            ->execute([$productoId, $modelo, $numeroSerie, $garantiaMeses]);
    } elseif ($tipo === 'perfumeria') {
        $marca = mb_substr(trim((string)($post['perf_marca'] ?? '')), 0, 80) ?: null;
        $contenidoRaw = trim((string)($post['contenido_ml'] ?? ''));
        $contenidoMl = null;
        if ($contenidoRaw !== '') {
            if (!preg_match('/^\d{1,5}$/', $contenidoRaw) || (int)$contenidoRaw <= 0) {
                throw new UserFacingException('El contenido en ml debe ser un número entero mayor a 0.');
            }
            $contenidoMl = (int)$contenidoRaw;
        }
        $concentracion = $post['concentracion'] ?? null;
        if (!in_array($concentracion, ['edt', 'edp', 'parfum', 'otro'], true)) {
            $concentracion = null;
        }
        $genero = $post['genero'] ?? null;
        if (!in_array($genero, ['dama', 'caballero', 'unisex'], true)) {
            $genero = null;
        }
        $pdo->prepare('INSERT INTO detalle_perfumeria (producto_id, marca, contenido_ml, concentracion, genero) VALUES (?, ?, ?, ?, ?)')
            ->execute([$productoId, $marca, $contenidoMl, $concentracion, $genero]);
    } elseif ($tipo === 'joyeria') {
        $material = $post['joya_material'] ?? null;
        if (!in_array($material, ['oro', 'plata', 'acero', 'fantasia', 'otro'], true)) {
            $material = null;
        }
        $quilataje = null;
        $quilatajeRaw = trim((string)($post['quilataje'] ?? ''));
        if ($material === 'oro' && $quilatajeRaw !== '') {
            if (!preg_match('/^\d{1,2}$/', $quilatajeRaw) || (int)$quilatajeRaw < 1 || (int)$quilatajeRaw > 24) {
                throw new UserFacingException('El quilataje debe estar entre 1 y 24.');
            }
            $quilataje = (int)$quilatajeRaw;
        }
        $pesoRaw = trim((string)($post['peso_gramos'] ?? ''));
        $pesoGramos = null;
        if ($pesoRaw !== '') {
            if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $pesoRaw)) {
                throw new UserFacingException('El peso debe estar entre 0 y 9999.99 gramos.');
            }
            $pesoGramos = round((float)$pesoRaw, 2);
        }
        $talla = mb_substr(trim((string)($post['talla'] ?? '')), 0, 10) ?: null;
        $pdo->prepare('INSERT INTO detalle_joyeria (producto_id, material, quilataje, peso_gramos, talla) VALUES (?, ?, ?, ?, ?)')
            ->execute([$productoId, $material, $quilataje, $pesoGramos, $talla]);
    }
}

// ---------------------------------------------------------------------------
// Proveedores
// ---------------------------------------------------------------------------

/** Valida un proveedor. Devuelve [mensajeError|null, datosLimpios[]]. */
function validarProveedor(array $post): array
{
    $empresa = preg_replace('/\s+/u', ' ', trim((string)($post['empresa'] ?? '')));
    $nombreContacto = trim((string)($post['nombre_contacto'] ?? '')) ?: null;
    $telefono = trim((string)($post['telefono'] ?? '')) ?: null;
    $correo = trim((string)($post['correo'] ?? '')) ?: null;
    if ($nombreContacto !== null) {
        $nombreContacto = preg_replace('/\s+/u', ' ', $nombreContacto);
    }
    $datos = compact('empresa', 'nombreContacto', 'telefono', 'correo');

    if ($empresa === '') {
        return ['El nombre de la empresa es obligatorio.', $datos];
    }
    if (!preg_match("/^[\p{L}0-9 .,&'-]+$/u", $empresa) || !preg_match('/\p{L}/u', $empresa)) {
        return ['La empresa solo puede llevar letras, números, espacios y . , & - (y al menos una letra).', $datos];
    }
    if (mb_strlen($empresa) < 2 || mb_strlen($empresa) > 100) {
        return ['La empresa debe tener entre 2 y 100 caracteres.', $datos];
    }
    if ($nombreContacto !== null) {
        if (!preg_match("/^[\p{L}][\p{L} .'-]*$/u", $nombreContacto)) {
            return ['El nombre de contacto solo puede llevar letras y espacios (sin números ni símbolos).', $datos];
        }
        if (mb_strlen($nombreContacto) < 3 || mb_strlen($nombreContacto) > 100) {
            return ['El nombre de contacto debe tener entre 3 y 100 caracteres.', $datos];
        }
    }
    if ($telefono !== null && !preg_match('/^\d{10}$/', $telefono)) {
        return ['El teléfono debe tener exactamente 10 números (sin letras, espacios ni guiones).', $datos];
    }
    if ($correo !== null && (mb_strlen($correo) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL))) {
        return ['El correo electrónico no es válido (ejemplo: ventas@empresa.com).', $datos];
    }
    return [null, $datos];
}

/**
 * La tabla `proveedores` originalmente no tenía columna `activo`. Si falta,
 * se agrega aquí (equivale a sql/migracion_004.sql), así la app funciona aunque
 * no se haya corrido la migración a mano. Solo revisa una vez por sesión.
 */
function asegurarColumnaActivoProveedores(PDO $pdo): void
{
    if (!empty($_SESSION['proveedores_activo_ok'])) {
        return;
    }
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'activo'"
    );
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE proveedores ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1');
    }
    $_SESSION['proveedores_activo_ok'] = true;
}

/**
 * Versión 2.0 del esquema (migración 005): referencia de pago por
 * transferencia en ventas y categorías Bebidas, Dulces y Productos de madera.
 * Se aplica sola la primera vez que se abre una página que la necesita, igual
 * que asegurarColumnaActivoProveedores(). Correr sql/migracion_005.sql a mano
 * es opcional.
 */
function asegurarEsquemaV2(PDO $pdo): void
{
    if (!empty($_SESSION['esquema_v2_ok'])) {
        return;
    }
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = 'referencia_pago'"
    );
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE ventas ADD COLUMN referencia_pago VARCHAR(40) NULL AFTER metodo_pago');
    }
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'apartado_pagos' AND COLUMN_NAME = 'referencia_pago'"
    );
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE apartado_pagos ADD COLUMN referencia_pago VARCHAR(40) NULL AFTER metodo_pago');
    }
    $pdo->exec(
        "INSERT IGNORE INTO categorias (nombre, tipo) VALUES
           ('Bebidas', 'general'), ('Dulces', 'general'), ('Productos de madera', 'general')"
    );
    $_SESSION['esquema_v2_ok'] = true;
}

/**
 * Limpia la referencia de una transferencia (folio, clave de rastreo o
 * últimos dígitos). Es opcional; solo se aceptan letras, números y guiones.
 */
function referenciaPagoValida(?string $texto): ?string
{
    $ref = strtoupper(trim((string)$texto));
    if ($ref === '') {
        return null;
    }
    if (!preg_match('/^[A-Z0-9\-]{1,40}$/', $ref)) {
        throw new UserFacingException('La referencia de la transferencia solo puede tener letras, números y guiones (máximo 40).');
    }
    return $ref;
}

