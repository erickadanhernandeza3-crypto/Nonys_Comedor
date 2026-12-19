<?php
/*
 * ajustes.php
 * -----------
 * Textos y datos del negocio que el admin puede cambiar desde el panel
 * (apartado "Página"): nombre, frase, dirección, horario, teléfono...
 *
 * Se guardan en la tabla `ajustes` como pares clave => valor.
 * Si una clave no está en la tabla (o la tabla aún no existe), se usa el
 * valor por defecto de AJUSTES_DEFECTO: así la página nunca se queda sin texto.
 *
 * Lo usan la página pública (para mostrarlos) y el admin (para editarlos).
 */

const AJUSTES_DEFECTO = [
    'nombre'        => "Comedor Nony's",
    'lema'          => 'Cocina tradicional mexicana y de la Huasteca Potosina, hecha como en casa.',
    'direccion'     => 'Boulevard ISSSTE',
    'telefono'      => '4831142390',          // 10 dígitos (también es el WhatsApp)
    'hora_apertura' => '07:00',               // formato 24 h
    'hora_cierre'   => '18:00',
    'titulo_hoy'    => 'Comida del día',      // título de la sección destacada
];

// Largo máximo de cada texto (igual que en el formulario del admin).
const AJUSTES_MAXIMO = [
    'nombre' => 60, 'lema' => 200, 'direccion' => 100, 'titulo_hoy' => 60,
];

/*
 * Todos los ajustes, ya combinados con los valores por defecto.
 * "static" = se consulta la base UNA sola vez por petición.
 */
function ajustes(): array
{
    static $ajustes = null;
    if ($ajustes !== null) {
        return $ajustes;
    }
    $ajustes = AJUSTES_DEFECTO;
    try {
        $resultado = conectar()->query('SELECT clave, valor FROM ajustes');
        foreach ($resultado as $fila) {
            // Solo claves conocidas: una fila extraña en la tabla no entra a la página.
            if (array_key_exists($fila['clave'], $ajustes)) {
                $ajustes[$fila['clave']] = $fila['valor'];
            }
        }
    } catch (mysqli_sql_exception $ex) {
        // Tabla todavía no creada: se queda con los valores por defecto.
        error_log('ajustes: ' . $ex->getMessage());
    }
    return $ajustes;
}

function ajuste(string $clave): string
{
    return ajustes()[$clave];
}

/*
 * Valida lo que manda el formulario del admin.
 * Regresa ['ok'=>true, 'datos'=>[...]] o ['ok'=>false, 'mensaje'=>'...'].
 * TODO se revisa aquí aunque el formulario ya lo valide (el navegador se puede saltar).
 */
function validar_ajustes(array $post): array
{
    $datos = [];

    foreach (AJUSTES_MAXIMO as $clave => $maximo) {
        $valor = texto($post[$clave] ?? null, $maximo);
        if ($valor === null || $valor === '') {
            return ['ok' => false, 'mensaje' => "Revisa el campo «" . ETIQUETAS_AJUSTES[$clave] . "» (obligatorio, máximo $maximo letras)."];
        }
        $datos[$clave] = $valor;
    }

    // Teléfono: se aceptan espacios o guiones al escribirlo, pero se guardan solo los 10 dígitos.
    $telefono = preg_replace('/[\s\-]/', '', (string) ($post['telefono'] ?? ''));
    if (!preg_match('/^[0-9]{10}$/', $telefono)) {
        return ['ok' => false, 'mensaje' => 'El teléfono debe tener 10 dígitos.'];
    }
    $datos['telefono'] = $telefono;

    // Horario: formato HH:MM de 24 h, y la apertura antes del cierre.
    foreach (['hora_apertura', 'hora_cierre'] as $clave) {
        $hora = (string) ($post[$clave] ?? '');
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $hora)) {
            return ['ok' => false, 'mensaje' => 'Revisa el horario (' . ETIQUETAS_AJUSTES[$clave] . ').'];
        }
        $datos[$clave] = $hora;
    }
    if ($datos['hora_apertura'] >= $datos['hora_cierre']) {
        return ['ok' => false, 'mensaje' => 'La hora de apertura debe ser antes que la de cierre.'];
    }

    return ['ok' => true, 'datos' => $datos];
}

// Nombres legibles para los mensajes de error y el formulario.
const ETIQUETAS_AJUSTES = [
    'nombre'        => 'Nombre del negocio',
    'lema'          => 'Frase de descripción',
    'direccion'     => 'Dirección',
    'telefono'      => 'Teléfono / WhatsApp',
    'hora_apertura' => 'Abre a las',
    'hora_cierre'   => 'Cierra a las',
    'titulo_hoy'    => 'Título de la sección del día',
];
