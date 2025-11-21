<?php
require __DIR__ . '/../vendor/autoload.php'; // Cargar Composer desde fuera de /public
use MongoDB\Client;

$mensaje = "";
$tipoMensaje = "";
$documentos = [];

try {
    // Conexión segura usando variable de entorno
    $cliente = new Client($_ENV['MONGODB_URI']);
    $db = $cliente->incidentes;
    $coleccion = $db->reportes;

    // Procesar formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $tipo_incidente = trim($_POST['tipo_incidente'] ?? '');
        $prioridad = trim($_POST['prioridad'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $ubicacion = trim($_POST['ubicacion'] ?? '');

        if (!$nombre || !$email || !$tipo_incidente || !$prioridad || !$descripcion) {
            $mensaje = "❌ Por favor complete todos los campos obligatorios";
            $tipoMensaje = "danger";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "❌ Email inválido";
            $tipoMensaje = "danger";
        } else {
            $documento = [
                "nombre" => $nombre,
                "email" => $email,
                "tipo_incidente" => $tipo_incidente,
                "prioridad" => $prioridad,
                "descripcion" => $descripcion,
                "ubicacion" => $ubicacion,
                "fecha_registro" => date('Y-m-d H:i:s'),
                "estado" => "pendiente"
            ];

            $insertar = $coleccion->insertOne($documento);

            if ($insertar->getInsertedId()) {
                $mensaje = "✅ Incidente registrado exitosamente con código: " . $insertar->getInsertedId();
                $tipoMensaje = "success";
            } else {
                $mensaje = "❌ Error al registrar el incidente";
                $tipoMensaje = "danger";
            }
        }
    }

    // Consultar reportes
    $consulta = $coleccion->find([], [
        'sort' => ['fecha_registro' => -1],
        'limit' => 100
    ]);
    $documentos = $consulta->toArray();

} catch (Exception $e) {
    $mensaje = "❌ Error de conexión: " . $e->getMessage();
    $tipoMensaje = "danger";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Incidentes Técnicos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
  <h1 class="text-center text-primary mb-4">🔧 Reporte de Incidentes</h1>
  <p class="text-center text-secondary">Sistema de registro técnico de fallos</p>

  <?php if ($mensaje): ?>
    <div class="alert alert-<?= $tipoMensaje ?> text-center">
      <?= $mensaje ?>
    </div>
  <?php endif; ?>

  <form action="incidentes.php" method="post" class="p-4 bg-white shadow rounded mb-4">
    <div class="mb-3">
      <label for="nombre" class="form-label">Nombre del Reportante *</label>
      <input type="text" id="nombre" name="nombre" required class="form-control">
    </div>
    <div class="mb-3">
      <label for="email" class="form-label">Email de Contacto *</label>
      <input type="email" id="email" name="email" required class="form-control">
    </div>
    <div class="mb-3">
      <label for="tipo_incidente" class="form-label">Tipo de Incidente *</label>
      <select id="tipo_incidente" name="tipo_incidente" required class="form-select">
        <option value="">Seleccione una opción</option>
        <option value="hardware">Hardware</option>
        <option value="software">Software</option>
        <option value="red">Red</option>
        <option value="seguridad">Seguridad</option>
        <option value="otro">Otro</option>
      </select>
    </div>
    <div class="mb-3">
      <label for="prioridad" class="form-label">Prioridad *</label>
      <select id="prioridad" name="prioridad" required class="form-select">
        <option value="">Seleccione prioridad</option>
        <option value="baja">Baja</option>
        <option value="media">Media</option>
        <option value="alta">Alta</option>
        <option value="critica">Crítica</option>
      </select>
    </div>
    <div class="mb-3">
      <label for="descripcion" class="form-label">Descripción *</label>
      <textarea id="descripcion" name="descripcion" required class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label for="ubicacion" class="form-label">Ubicación</label>
      <input type="text" id="ubicacion" name="ubicacion" class="form-control">
    </div>
    <div class="text-center">
      <button type="submit" class="btn btn-primary">📤 Enviar Reporte</button>
    </div>
  </form>

  <h2 class="text-primary">📋 Reportes registrados</h2>
  <?php if ($documentos): ?>
    <div class="table-responsive">
      <table class="table table-hover table-bordered">
        <thead class="table-dark">
          <tr>
            <th>Fecha</th>
            <th>Reportante</th>
            <th>Email</th>
            <th>Tipo</th>
            <th>Prioridad</th>
            <th>Descripción</th>
            <th>Ubicación</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($documentos as $doc): ?>
            <tr>
              <td><?= $doc['fecha_registro'] ?? 'N/A' ?></td>
              <td><?= htmlspecialchars($doc['nombre']) ?></td>
              <td><?= htmlspecialchars($doc['email']) ?></td>
              <td><?= ucfirst($doc['tipo_incidente']) ?></td>
              <td><span class="badge bg-info"><?= ucfirst($doc['prioridad']) ?></span></td>
              <td><?= htmlspecialchars(substr($doc['descripcion'], 0, 50)) . '...' ?></td>
              <td><?= htmlspecialchars($doc['ubicacion']) ?></td>
              <td><span class="badge bg-secondary"><?= ucfirst($doc['estado']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-center text-muted">😔 No hay incidentes registrados aún</p>
  <?php endif; ?>
</div>
</body>
</html>
