<?php
declare(strict_types=1);

define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . '/data');
define('SCHEMA_DIR', DATA_DIR . '/schemas');

/**
 * Escapa cadenas para salida segura en HTML5.
 */
function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

/**
 * Devuelve las rutas XML y XSD para cada colección del sistema.
 *
 * @return array{xml: string, xsd: string}
 */
function obtenerRutasXml(string $nombre): array
{
    $mapa = [
        'usuarios' => [
            'xml' => DATA_DIR . '/usuarios.xml',
            'xsd' => SCHEMA_DIR . '/usuarios.xsd',
        ],
        'instituciones' => [
            'xml' => DATA_DIR . '/instituciones.xml',
            'xsd' => SCHEMA_DIR . '/instituciones.xsd',
        ],
        'empresas_vacantes' => [
            'xml' => DATA_DIR . '/empresas_vacantes.xml',
            'xsd' => SCHEMA_DIR . '/empresas_vacantes.xsd',
        ],
        'postulaciones' => [
            'xml' => DATA_DIR . '/postulaciones.xml',
            'xsd' => SCHEMA_DIR . '/postulaciones.xsd',
        ],
    ];

    if (!isset($mapa[$nombre])) {
        throw new InvalidArgumentException("Colección XML desconocida: $nombre");
    }

    return $mapa[$nombre];
}

/**
 * Carga un archivo XML como DOMDocument configurado para formato legible.
 */
function cargarDom(string $nombre): DOMDocument
{
    $rutas = obtenerRutasXml($nombre);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;

    if (!file_exists($rutas['xml']) || !$dom->load($rutas['xml'])) {
        throw new RuntimeException("No se pudo cargar el archivo XML: {$rutas['xml']}");
    }

    return $dom;
}

/**
 * Carga un archivo XML como SimpleXMLElement para lectura rápida.
 */
function cargarXml(string $nombre): SimpleXMLElement
{
    $rutas = obtenerRutasXml($nombre);
    $xml = simplexml_load_file($rutas['xml']);
    if ($xml === false) {
        throw new RuntimeException("No se pudo interpretar el archivo XML: {$rutas['xml']}");
    }
    return $xml;
}

/**
 * Valida un DOMDocument contra su esquema XSD y lo guarda con bloqueo exclusivo (LOCK_EX).
 *
 * @return array{ok: bool, errores: string[]}
 */
function guardarDom(string $nombre, DOMDocument $dom): array
{
    $rutas = obtenerRutasXml($nombre);
    libxml_use_internal_errors(true);
    libxml_clear_errors();

    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;

    if (!$dom->schemaValidate($rutas['xsd'])) {
        $errores = [];
        foreach (libxml_get_errors() as $error) {
            $errores[] = trim($error->message) . " (línea {$error->line})";
        }
        libxml_clear_errors();
        return ['ok' => false, 'errores' => $errores];
    }

    $contenido = $dom->saveXML();
    if ($contenido === false) {
        return ['ok' => false, 'errores' => ['No se pudo serializar el documento XML.']];
    }

    $escrito = file_put_contents($rutas['xml'], $contenido, LOCK_EX);
    if ($escrito === false) {
        return ['ok' => false, 'errores' => ['No se pudo escribir en el archivo XML.']];
    }

    return ['ok' => true, 'errores' => []];
}

/**
 * Genera el siguiente ID secuencial con prefijo (ej. VAC-07).
 */
function generarSiguienteId(DOMDocument $dom, string $xpathExpr, string $prefijo): string
{
    $xpath = new DOMXPath($dom);
    $nodos = $xpath->query($xpathExpr);
    $max = 0;

    if ($nodos !== false) {
        foreach ($nodos as $nodo) {
            if ($nodo instanceof DOMElement && $nodo->hasAttribute('id')) {
                $idStr = $nodo->getAttribute('id');
                if (preg_match('/^' . preg_quote($prefijo, '/') . '-(\d+)$/', $idStr, $m)) {
                    $num = (int)$m[1];
                    if ($num > $max) {
                        $max = $num;
                    }
                }
            }
        }
    }

    return sprintf('%s-%02d', $prefijo, $max + 1);
}

/**
 * Busca un elemento por atributo id mediante XPath.
 */
function buscarPorId(DOMDocument $dom, string $tagName, string $id): ?DOMElement
{
    $xpath = new DOMXPath($dom);
    $seguro = str_replace("'", '', $id);
    $nodos = $xpath->query("//{$tagName}[@id='{$seguro}']");
    if ($nodos !== false && $nodos->length > 0 && $nodos->item(0) instanceof DOMElement) {
        return $nodos->item(0);
    }
    return null;
}

/**
 * Actualiza o crea un nodo hijo de texto dentro de un DOMElement.
 */
function establecerHijoTexto(DOMDocument $dom, DOMElement $padre, string $etiqueta, string $valor): void
{
    $hijos = $padre->getElementsByTagName($etiqueta);
    if ($hijos->length > 0) {
        $hijos->item(0)->nodeValue = '';
        $hijos->item(0)->appendChild($dom->createTextNode($valor));
    } else {
        $nuevo = $dom->createElement($etiqueta);
        $nuevo->appendChild($dom->createTextNode($valor));
        $padre->appendChild($nuevo);
    }
}
