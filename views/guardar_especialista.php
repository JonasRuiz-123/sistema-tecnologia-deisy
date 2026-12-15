<?php
/**
 * FONDAS - Alta y edición de especialistas.
 * Módulo exclusivo de la jefatura (Gerente o Coordinador).
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_jefatura()) {
    abort(403, 'Solo Gerente o Coordinador puede administrar al personal especialista.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('control_personal.php');
}

verify_csrf();

$db = (new Database())->getConnection();
$usuarioActual = current_user();
$idUsuarioActual = (int) ($usuarioActual['id'] ?? 0);

$accion = post_value('accion');
$id = (int) ($_POST['id'] ?? 0);

$rolesValidos = ['Gerente', 'Coordinador', 'Tecnico'];
$rolesJefatura = ['Gerente', 'Coordinador'];
$estatusValidos = ['Activo', 'Inactivo', 'Pendiente', 'Bloqueado'];

/**
 * Guarda la fotografía del especialista y devuelve su ruta relativa
 * a la raíz de la aplicación (ej. img/usuarios/esp_15_ab12cd.jpg).
 */
function guardar_foto_especialista(array $file, int $idEspecialista): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo recibir la fotografía. Intente de nuevo.');
    }

    if (($file['size'] ?? 0) <= 0) {
        throw new RuntimeException('La fotografía está vacía.');
    }

    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('La fotografía supera el tamaño máximo permitido (2 MB).');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($permitidos[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('La fotografía debe ser una imagen JPG, PNG o WEBP válida.');
    }

    $directorio = dirname(__DIR__) . '/img/usuarios';
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo preparar el directorio de fotografías.');
    }

    $nombreArchivo = 'esp_' . $idEspecialista . '_' . bin2hex(random_bytes(6)) . '.' . $permitidos[$mime];
    $destino = $directorio . '/' . $nombreArchivo;

    if (!move_uploaded_file($file['tmp_name'], $destino)) {
        throw new RuntimeException('No se pudo guardar la fotografía en el servidor.');
    }

    @chmod($destino, 0644);

    return 'img/usuarios/' . $nombreArchivo;
}

function eliminar_foto_anterior(?string $ruta): void
{
    $ruta = trim((string) $ruta);
    if ($ruta === '' || !preg_match('#^img/usuarios/[A-Za-z0-9._-]+$#', $ruta)) {
        return;
    }

    $archivo = dirname(__DIR__) . '/' . $ruta;
    if (is_file($archivo)) {
        @unlink($archivo);
    }
}

$fotoNueva = null;

try {
    if (!in_array($accion, ['crear', 'editar'], true)) {
        throw new RuntimeException('Acción no reconocida.');
    }

    $ci = normalize_ci($_POST['ci'] ?? '');
    $nombre = post_value('especialista');
    $celular = normalize_ci($_POST['celular'] ?? '');
    $correo = mb_strtolower(post_value('correo'));
    $area = post_value('area_especifica') ?: 'General';
    $rol = post_value('rol');
    $estatus = post_value('estatus_cuenta') ?: 'Activo';
    $quitarFoto = post_value('quitar_foto') === '1';
    $password = (string) ($_POST['password'] ?? '');
    $passwordConf = (string) ($_POST['password_conf'] ?? '');

    if (strlen($ci) < 5 || strlen($ci) > 15) {
        throw new RuntimeException('La cédula debe tener entre 5 y 15 dígitos.');
    }

    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
        throw new RuntimeException('El nombre debe tener entre 3 y 100 caracteres.');
    }

    if ($celular !== '' && (strlen($celular) < 7 || strlen($celular) > 15)) {
        throw new RuntimeException('El número de celular debe tener entre 7 y 15 dígitos.');
    }

    if ($correo !== '' && (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100)) {
        throw new RuntimeException('El correo electrónico no es válido.');
    }

    if (mb_strlen($area) > 100) {
        throw new RuntimeException('El área o cargo no puede superar los 100 caracteres.');
    }

    if (!in_array($rol, $rolesValidos, true)) {
        throw new RuntimeException('El rol seleccionado no es válido.');
    }

    if (!in_array($estatus, $estatusValidos, true)) {
        throw new RuntimeException('El estado de la cuenta no es válido.');
    }

    if ($accion === 'crear' && !valid_password($password)) {
        throw new RuntimeException(password_policy_error($password) ?? 'La contraseña no cumple la política de seguridad.');
    }

    if ($accion === 'editar' && $password !== '' && !valid_password($password)) {
        throw new RuntimeException(password_policy_error($password) ?? 'La nueva contraseña no cumple la política de seguridad.');
    }

    if ($password !== '' && $password !== $passwordConf) {
        throw new RuntimeException('Las contraseñas no coinciden.');
    }

    if ($accion === 'editar') {
        if ($id <= 0) {
            throw new RuntimeException('No se indicó el especialista a editar.');
        }

        $stmt = $db->prepare('SELECT * FROM especialista WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $actual = $stmt->fetch();

        if (!$actual) {
            throw new RuntimeException('El especialista indicado no existe.');
        }

        $esJefaturaActual = in_array($actual['rol'], $rolesJefatura, true);
        $sigueSiendoJefatura = in_array($rol, $rolesJefatura, true) && $estatus === 'Activo';

        if ($id === $idUsuarioActual && !$sigueSiendoJefatura) {
            throw new RuntimeException('No puede quitarse a sí mismo el rol de jefatura (Gerente/Coordinador) ni desactivar su propia cuenta.');
        }

        if ($esJefaturaActual && !$sigueSiendoJefatura) {
            $check = $db->prepare(
                "SELECT COUNT(*) FROM especialista
                 WHERE rol IN ('Gerente', 'Coordinador')
                   AND estatus_cuenta = 'Activo' AND id <> :id"
            );
            $check->execute([':id' => $id]);
            if ((int) $check->fetchColumn() === 0) {
                throw new RuntimeException('Debe existir al menos una jefatura activa (Gerente o Coordinador) en el sistema.');
            }
        }
    } else {
        $actual = null;
    }

    // La cédula y el correo no pueden repetirse entre especialistas.
    $sqlDup = 'SELECT id FROM especialista WHERE ci = :ci';
    $paramsDup = [':ci' => $ci];
    if ($accion === 'editar') {
        $sqlDup .= ' AND id <> :id';
        $paramsDup[':id'] = $id;
    }
    $stmtDup = $db->prepare($sqlDup . ' LIMIT 1');
    $stmtDup->execute($paramsDup);
    if ($stmtDup->fetchColumn()) {
        throw new RuntimeException('Ya existe un especialista registrado con esa cédula.');
    }

    if ($correo !== '') {
        $sqlMail = 'SELECT id FROM especialista WHERE correo = :correo';
        $paramsMail = [':correo' => $correo];
        if ($accion === 'editar') {
            $sqlMail .= ' AND id <> :id';
            $paramsMail[':id'] = $id;
        }
        $stmtMail = $db->prepare($sqlMail . ' LIMIT 1');
        $stmtMail->execute($paramsMail);
        if ($stmtMail->fetchColumn()) {
            throw new RuntimeException('Ya existe un especialista registrado con ese correo electrónico.');
        }
    }

    $db->beginTransaction();

    if ($accion === 'crear') {
        $insert = $db->prepare(
            'INSERT INTO especialista
                (ci, especialista, rol, area_especifica, correo, foto,
                 disponibilidad, password, estado_asistencia, estatus_cuenta,
                 intentos_fallidos, ultimo_intento_fallido)
             VALUES
                (:ci, :nombre, :rol, :area, :correo, NULL,
                 :disponibilidad, :password, :estado_asistencia, :estatus,
                 0, NULL)'
        );
        $insert->execute([
            ':ci' => $ci,
            ':nombre' => $nombre,
            ':rol' => $rol,
            ':area' => $area,
            ':correo' => $correo !== '' ? $correo : null,
                        ':disponibilidad' => 'Inactivo',
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':estado_asistencia' => 'Inactivo',
            ':estatus' => $estatus,
        ]);

        $id = (int) $db->lastInsertId();
    }

    if (isset($_FILES['foto']) && is_array($_FILES['foto'])) {
        $fotoNueva = guardar_foto_especialista($_FILES['foto'], $id);
    }

    if ($accion === 'crear') {
        if ($fotoNueva !== '') {
            $updFoto = $db->prepare('UPDATE especialista SET foto = :foto WHERE id = :id');
            $updFoto->execute([':foto' => $fotoNueva, ':id' => $id]);
        }
    } else {
        $sets = [
            'ci = :ci',
            'especialista = :nombre',
            'rol = :rol',
            'area_especifica = :area',
            'correo = :correo',
            'estatus_cuenta = :estatus',
        ];
        $params = [
            ':ci' => $ci,
            ':nombre' => $nombre,
            ':rol' => $rol,
            ':area' => $area,
            ':correo' => $correo !== '' ? $correo : null,
                        ':estatus' => $estatus,
            ':id' => $id,
        ];

        if ($fotoNueva !== '') {
            $sets[] = 'foto = :foto';
            $params[':foto'] = $fotoNueva;
        } elseif ($quitarFoto) {
            $sets[] = 'foto = NULL';
        }

        if ($password !== '') {
            $sets[] = 'password = :password';
            $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($estatus === 'Activo') {
            $sets[] = 'intentos_fallidos = 0';
            $sets[] = 'ultimo_intento_fallido = NULL';
        } else {
            $sets[] = "disponibilidad = 'Inactivo'";
            $sets[] = "estado_asistencia = 'Inactivo'";
        }

        $update = $db->prepare('UPDATE especialista SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $update->execute($params);
    }

    $db->commit();

    if ($accion === 'editar' && ($fotoNueva !== '' || $quitarFoto) && !empty($actual['foto'])) {
        eliminar_foto_anterior((string) $actual['foto']);
    }

    if ($accion === 'editar' && $id === $idUsuarioActual) {
        $_SESSION['nombre'] = $nombre;
        $_SESSION['ci'] = $ci;
    }

    audit_log(
        $db,
        $accion === 'crear' ? 'Alta de Especialista' : 'Edición de Especialista',
        ($accion === 'crear' ? 'Se registró' : 'Se actualizó') . ' al especialista ' . $nombre . ' (CI ' . $ci . ').'
    );

    flash('success', $accion === 'crear'
        ? 'Especialista ' . $nombre . ' registrado correctamente.'
        : 'Datos de ' . $nombre . ' actualizados correctamente.');
} catch (Throwable $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    if ($fotoNueva !== null && $fotoNueva !== '') {
        eliminar_foto_anterior($fotoNueva);
    }

    if ($exception instanceof RuntimeException) {
        flash('danger', $exception->getMessage());
    } else {
        app_log('Error al guardar especialista', ['error' => $exception->getMessage()]);
        flash('danger', 'No se pudo guardar el especialista. Intente de nuevo.');
    }
}

redirect('control_personal.php');
