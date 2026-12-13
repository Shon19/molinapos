# MolinaPOS — Punto de venta e inventario

Sistema de punto de venta (POS) e inventario hecho a la medida para **Novedades Molina**, un negocio familiar de papelería, electrónica, perfumería y joyería en Zacapoaxtla, Puebla.

Funciona **100 % local y sin internet** (XAMPP), pensado para el mostrador de una tienda pequeña.

> **Estado:** prototipo funcional en fase de pruebas (versión 2.0). Proyecto integrador de la materia *Desarrollo e Implementación de Sistemas de Información* (Ing. Informática, ITSZ).

![Panel de resumen](docs/capturas/dashboard.png)

## Funcionalidades

- **Ventas:** carrito, búsqueda por código o nombre, descuentos por línea, cobro en efectivo (con cálculo de cambio) o por transferencia, y ticket imprimible.
- **Apartados:** anticipo mínimo del 50 %, abonos, liquidación, cancelación con devolución y avisos de apartados vencidos o por vencer.
- **Inventario:** alta, edición, desactivación y reactivación de productos, con alerta de bajo stock y datos específicos por categoría (electrónica, papelería, perfumería, joyería).
- **Proveedores:** registro y control de proveedores activos.
- **Corte de caja y reportes:** ventas del día, ventas por periodo y dinero de apartados.
- **Usuarios y roles:** administrador y auxiliar (el auxiliar no ve usuarios, no cancela ventas y tiene un tope de descuento).

## Seguridad

- Contraseñas con `password_hash()` (bcrypt) y bloqueo tras varios intentos fallidos.
- Consultas con **PDO y sentencias preparadas** contra inyección SQL.
- **Token CSRF** en todas las acciones que modifican datos.
- Escape de salida contra XSS y mensajes de error sin detalles técnicos.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.2 (sin framework), PDO |
| Base de datos | MySQL / MariaDB (procedimientos almacenados y triggers) |
| Frontend | HTML, Tailwind CSS, JavaScript, Lucide Icons |
| Entorno | XAMPP (Apache + MySQL), Windows |

## Estructura

```
config/      Configuración de la app y conexión a la base de datos
includes/    Autenticación, validaciones, funciones y vistas parciales
public/      Páginas (ventas, inventario, apartados, reportes…) y API interna
  api/       Endpoints que usa el frontend (carrito, inventario, usuarios…)
sql/         Esquema, datos de ejemplo y migraciones de la aplicación
database/    Scripts de la materia de Bases de Datos: creación, programación
             (procedimientos y triggers), pruebas, usuarios/privilegios y respaldo
docs/        Capturas y notas de versión
```

## Instalación local

1. Instala **XAMPP** y enciende Apache y MySQL.
2. Copia el proyecto y apunta Apache a la carpeta `public/` (por ejemplo, un `Alias /molinapos` en `httpd-xampp.conf`).
3. En phpMyAdmin ejecuta `sql/schema.sql` y después `sql/seed.sql` (datos de ejemplo).
4. Revisa `config/config.php` (host, puerto, usuario y contraseña de MySQL).
5. Abre `http://localhost/molinapos/setup.php` **una sola vez** para definir la contraseña del usuario `admin`, y después borra `setup.php`.
6. Entra en `http://localhost/molinapos/login.php`.

En Windows puedes usar `Iniciar_MolinaPOS.bat` y `Detener_MolinaPOS.bat` (ajusta la ruta de XAMPP).

## Capturas

| Nueva venta | Cobro | Ticket |
|---|---|---|
| ![Carrito](docs/capturas/venta_carrito.png) | ![Cobro](docs/capturas/cobro.png) | ![Ticket](docs/capturas/ticket.png) |

| Inventario | Apartados | Corte de caja |
|---|---|---|
| ![Inventario](docs/capturas/inventario.png) | ![Apartados](docs/capturas/apartados.png) | ![Corte de caja](docs/capturas/corte_caja.png) |

| Reportes | Inicio de sesión |
|---|---|
| ![Reportes](docs/capturas/reportes.png) | ![Login](docs/capturas/login.png) |

*Las capturas usan datos de prueba ficticios.*

## Autor

**Héctor Ramiro Molina** — Estudiante de Ingeniería Informática (ITSZ) e Ingeniería en Ciencia de Datos (UVM).
