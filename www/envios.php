<?php
/*
 * Logística Integral Perú - Consulta de envíos
 * Las credenciales se leen desde variables de entorno (definidas en .env
 * y entregadas al contenedor por compose.yaml). No hay contraseñas en el código.
 */

$host     = getenv('DB_HOST') ?: 'mysql';   // nombre del servicio MySQL en la red Docker
$port     = (int) (getenv('DB_PORT') ?: 3306);
$database = getenv('MYSQL_DATABASE');
$user     = getenv('MYSQL_USER');
$password = getenv('MYSQL_PASSWORD');

mysqli_report(MYSQLI_REPORT_OFF);
$conexion = @new mysqli($host, $user, $password, $database, $port);

$error   = null;
$envios  = [];
$resumen = ['Total' => 0, 'Entregado' => 0, 'En tránsito' => 0, 'Pendiente' => 0];

if ($conexion->connect_errno) {
    $error = 'No se pudo conectar a MySQL: ' . $conexion->connect_error;
} else {
    $conexion->set_charset('utf8mb4');
    $resultado = $conexion->query(
        'SELECT codigo, cliente, origen, destino, peso, costo, estado, fecha_envio
           FROM envios ORDER BY id'
    );
    if ($resultado === false) {
        $error = 'Error en la consulta: ' . $conexion->error;
    } else {
        while ($fila = $resultado->fetch_assoc()) {
            $envios[] = $fila;
            $resumen['Total']++;
            if (isset($resumen[$fila['estado']])) {
                $resumen[$fila['estado']]++;
            }
        }
        $resultado->free();
    }
    $conexion->close();
}

function e($texto) { return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8'); }

function claseEstado($estado) {
    return match ($estado) {
        'Entregado'   => 'entregado',
        'En tránsito' => 'transito',
        'Pendiente'   => 'pendiente',
        default       => '',
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Consulta de envíos - Logística Integral Perú</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #f3f5f8; color: #1f2937; }
    header { background: #0b3d91; color: #fff; padding: 24px 40px; }
    header h1 { margin: 0; font-size: 26px; }
    header p { margin: 4px 0 0; opacity: .85; }
    main { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
    .resumen { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
    .tarjeta { background: #fff; border-radius: 10px; padding: 18px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    .tarjeta span { display: block; color: #6b7280; font-size: 14px; }
    .tarjeta strong { font-size: 30px; color: #0b3d91; }
    table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { background: #0b3d91; color: #fff; font-weight: 600; }
    td.num { text-align: right; }
    .estado { padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: 600; }
    .entregado { background: #d1fae5; color: #065f46; }
    .transito  { background: #dbeafe; color: #1e40af; }
    .pendiente { background: #fef3c7; color: #92400e; }
    .error { background: #fee2e2; color: #991b1b; padding: 16px; border-radius: 8px; }
    a { color: #0b3d91; }
    .info { color: #6b7280; font-size: 13px; margin-top: 14px; }
  </style>
</head>
<body>
  <header>
    <h1>Logística Integral Perú</h1>
    <p>Sistema de gestión de envíos</p>
  </header>

  <main>
    <p><a href="index.html">&larr; Volver al inicio</a></p>

    <?php if ($error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php else: ?>
      <section class="resumen">
        <div class="tarjeta"><span>Total</span><strong><?= $resumen['Total'] ?></strong></div>
        <div class="tarjeta"><span>Entregados</span><strong><?= $resumen['Entregado'] ?></strong></div>
        <div class="tarjeta"><span>En tránsito</span><strong><?= $resumen['En tránsito'] ?></strong></div>
        <div class="tarjeta"><span>Pendientes</span><strong><?= $resumen['Pendiente'] ?></strong></div>
      </section>

      <h2>Consulta de envíos</h2>
      <table>
        <thead>
          <tr>
            <th>Código</th><th>Cliente</th><th>Origen</th><th>Destino</th>
            <th>Peso (kg)</th><th>Costo (S/)</th><th>Estado</th><th>Fecha</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($envios as $envio): ?>
            <tr>
              <td><?= e($envio['codigo']) ?></td>
              <td><?= e($envio['cliente']) ?></td>
              <td><?= e($envio['origen']) ?></td>
              <td><?= e($envio['destino']) ?></td>
              <td class="num"><?= number_format((float) $envio['peso'], 2) ?></td>
              <td class="num"><?= number_format((float) $envio['costo'], 2) ?></td>
              <td><span class="estado <?= claseEstado($envio['estado']) ?>"><?= e($envio['estado']) ?></span></td>
              <td><?= e($envio['fecha_envio']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="info">
        Conectado a <strong><?= e($host) ?>:<?= $port ?></strong> &middot;
        base de datos <strong><?= e($database) ?></strong> &middot;
        servidor web <strong><?= e(gethostname()) ?></strong> &middot; PHP <?= PHP_VERSION ?>
      </p>
    <?php endif; ?>
  </main>
</body>
</html>
