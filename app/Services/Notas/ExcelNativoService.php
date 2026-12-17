<?php

namespace App\Services\Notas;

use DomainException;
use DOMDocument;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lectura y generación nativa de hojas .xlsx y .csv en PHP puro (sin dependencias externas).
 */
class ExcelNativoService
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL_DOC = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_REL_PKG = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const NS_TYPES = 'http://schemas.openxmlformats.org/package/2006/content-types';

    /**
     * Lee todas las hojas de un .xlsx o .csv y retorna ['NombreHoja' => array<int, array<int, string>>].
     *
     * @return array<string, array<int, array<int, string>>>
     */
    public function leerHojas(string $rutaArchivo, ?string $extension = null): array
    {
        if (! is_file($rutaArchivo)) {
            throw new DomainException('No se pudo leer el archivo subido.');
        }

        $ext = strtolower($extension ?? pathinfo($rutaArchivo, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv', 'txt' => ['Hoja1' => $this->leerCsv($rutaArchivo)],
            'xlsx' => $this->leerXlsx($rutaArchivo),
            default => throw new DomainException('Formato no soportado. Sube un archivo Excel (.xlsx) o CSV (.csv).'),
        };
    }

    /**
     * Genera un archivo .xlsx válido en memoria a partir de una matriz de filas.
     *
     * @param  array<int, array<int, string|int|float|null>>  $filas
     */
    public function generarXlsx(string $nombreHoja, array $filas): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new DomainException('La extensión ZipArchive de PHP no está habilitada.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmp === false) {
            throw new DomainException('No se pudo crear el archivo temporal para la plantilla.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new DomainException('No se pudo generar el archivo .xlsx.');
        }

        $hoja = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $nombreHoja) ?: 'Notas', 0, 31);

        $zip->addFromString('[Content_Types].xml', $this->xmlTiposContenido());
        $zip->addFromString('_rels/.rels', $this->xmlRelaciones([
            ['rId1', self::NS_REL_DOC . '/officeDocument', 'xl/workbook.xml'],
        ]));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xmlRelaciones([
            ['rId1', self::NS_REL_DOC . '/worksheet', 'worksheets/sheet1.xml'],
        ]));
        $zip->addFromString('xl/workbook.xml', $this->xmlLibro($hoja));
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->xmlHoja($filas));
        $zip->close();

        $binario = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $binario;
    }

    private function xmlTiposContenido(): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $root = $dom->createElementNS(self::NS_TYPES, 'Types');
        $dom->appendChild($root);

        foreach ([
            'rels' => 'application/vnd.openxmlformats-package.relationships+xml',
            'xml' => 'application/xml',
        ] as $ext => $tipo) {
            $el = $dom->createElement('Default');
            $el->setAttribute('Extension', $ext);
            $el->setAttribute('ContentType', $tipo);
            $root->appendChild($el);
        }

        foreach ([
            '/xl/workbook.xml' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml',
            '/xl/worksheets/sheet1.xml' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml',
        ] as $parte => $tipo) {
            $el = $dom->createElement('Override');
            $el->setAttribute('PartName', $parte);
            $el->setAttribute('ContentType', $tipo);
            $root->appendChild($el);
        }

        return (string) $dom->saveXML();
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $items
     */
    private function xmlRelaciones(array $items): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $root = $dom->createElementNS(self::NS_REL_PKG, 'Relationships');
        $dom->appendChild($root);

        foreach ($items as [$id, $tipo, $destino]) {
            $el = $dom->createElement('Relationship');
            $el->setAttribute('Id', $id);
            $el->setAttribute('Type', $tipo);
            $el->setAttribute('Target', $destino);
            $root->appendChild($el);
        }

        return (string) $dom->saveXML();
    }

    private function xmlLibro(string $nombreHoja): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wb = $dom->createElementNS(self::NS_MAIN, 'workbook');
        $wb->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:r', self::NS_REL_DOC);
        $dom->appendChild($wb);

        $sheets = $dom->createElement('sheets');
        $sheet = $dom->createElement('sheet');
        $sheet->setAttribute('name', $nombreHoja);
        $sheet->setAttribute('sheetId', '1');
        $sheet->setAttributeNS(self::NS_REL_DOC, 'r:id', 'rId1');
        $sheets->appendChild($sheet);
        $wb->appendChild($sheets);

        return (string) $dom->saveXML();
    }

    /**
     * @param  array<int, array<int, string|int|float|null>>  $filas
     */
    private function xmlHoja(array $filas): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $ws = $dom->createElementNS(self::NS_MAIN, 'worksheet');
        $dom->appendChild($ws);

        $cols = $dom->createElement('cols');
        foreach ([[1, 1, 7], [2, 2, 16], [3, 3, 36], [4, 7, 18]] as [$min, $max, $w]) {
            $col = $dom->createElement('col');
            $col->setAttribute('min', (string) $min);
            $col->setAttribute('max', (string) $max);
            $col->setAttribute('width', (string) $w);
            $col->setAttribute('customWidth', '1');
            $cols->appendChild($col);
        }
        $ws->appendChild($cols);

        $data = $dom->createElement('sheetData');
        foreach (array_values($filas) as $rIdx => $fila) {
            $rowNum = $rIdx + 1;
            $rowEl = $dom->createElement('row');
            $rowEl->setAttribute('r', (string) $rowNum);

            foreach (array_values($fila) as $cIdx => $valor) {
                if ($valor === null || $valor === '') {
                    continue;
                }

                $cell = $dom->createElement('c');
                $cell->setAttribute('r', $this->indiceAColumna($cIdx) . $rowNum);

                if (is_int($valor) || is_float($valor)) {
                    $cell->appendChild($dom->createElement('v', (string) $valor));
                } else {
                    $cell->setAttribute('t', 'inlineStr');
                    $is = $dom->createElement('is');
                    $t = $dom->createElement('t');
                    $t->appendChild($dom->createTextNode((string) $valor));
                    $is->appendChild($t);
                    $cell->appendChild($is);
                }

                $rowEl->appendChild($cell);
            }

            $data->appendChild($rowEl);
        }
        $ws->appendChild($data);

        return (string) $dom->saveXML();
    }

    /**
     * @return array<string, array<int, array<int, string>>>
     */
    private function leerXlsx(string $rutaArchivo): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new DomainException('La extensión ZipArchive de PHP no está habilitada.');
        }

        $zip = new ZipArchive();
        if ($zip->open($rutaArchivo) !== true) {
            throw new DomainException('El archivo .xlsx está dañado o no es un libro Excel válido.');
        }

        $sharedStrings = $this->extraerSharedStrings($zip);
        $hojasArchivos = $this->mapearHojas($zip);

        $resultado = [];
        foreach ($hojasArchivos as $nombreHoja => $rutaInterna) {
            $xmlStr = $zip->getFromName($rutaInterna);
            if ($xmlStr === false) {
                continue;
            }
            $sheetXml = @simplexml_load_string($xmlStr);
            if (! ($sheetXml instanceof SimpleXMLElement) || ! isset($sheetXml->sheetData)) {
                continue;
            }

            $filas = [];
            foreach ($sheetXml->sheetData->row as $row) {
                $fila = [];
                $maxCol = -1;
                $colSec = 0;

                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $colIdx = $ref !== '' ? $this->columnaAIndice($ref) : $colSec;
                    $colSec = $colIdx + 1;
                    $maxCol = max($maxCol, $colIdx);

                    $tipo = (string) $c['t'];
                    $val = '';
                    if ($tipo === 's') {
                        $val = $sharedStrings[(int) ($c->v ?? -1)] ?? '';
                    } elseif ($tipo === 'inlineStr') {
                        $val = isset($c->is->t) ? (string) $c->is->t : $this->unirRuns($c->is->r ?? []);
                    } elseif (isset($c->v)) {
                        $val = (string) $c->v;
                    }

                    $fila[$colIdx] = trim($val);
                }

                if ($maxCol >= 0) {
                    $norm = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $norm[] = $fila[$i] ?? '';
                    }
                    $filas[] = $norm;
                }
            }

            $resultado[$nombreHoja] = $filas;
        }

        $zip->close();

        return $resultado;
    }

    /**
     * @return array<int, string>
     */
    private function extraerSharedStrings(ZipArchive $zip): array
    {
        $lista = [];
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return $lista;
        }
        $ss = @simplexml_load_string($xml);
        if (! ($ss instanceof SimpleXMLElement)) {
            return $lista;
        }

        foreach ($ss->si as $si) {
            $lista[] = isset($si->t) ? (string) $si->t : $this->unirRuns($si->r ?? []);
        }

        return $lista;
    }

    private function unirRuns(iterable $runs): string
    {
        $txt = '';
        foreach ($runs as $r) {
            $txt .= (string) ($r->t ?? '');
        }

        return $txt;
    }

    /**
     * @return array<string, string>
     */
    private function mapearHojas(ZipArchive $zip): array
    {
        $rels = [];
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsStr !== false && ($relsXml = @simplexml_load_string($relsStr)) instanceof SimpleXMLElement) {
            foreach ($relsXml->Relationship as $rel) {
                $target = ltrim((string) $rel['Target'], '/');
                $rels[(string) $rel['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
            }
        }

        $mapa = [];
        $wbStr = $zip->getFromName('xl/workbook.xml');
        if ($wbStr !== false && ($wbXml = @simplexml_load_string($wbStr)) instanceof SimpleXMLElement && isset($wbXml->sheets->sheet)) {
            foreach ($wbXml->sheets->sheet as $sheet) {
                $nombre = (string) $sheet['name'] ?: 'Hoja';
                $rId = (string) ($sheet->attributes(self::NS_REL_DOC)['id'] ?? '');
                if ($rId !== '' && isset($rels[$rId])) {
                    $mapa[$nombre] = $rels[$rId];
                }
            }
        }

        if ($mapa === []) {
            for ($i = 1; $i <= 30; $i++) {
                $cand = "xl/worksheets/sheet{$i}.xml";
                if ($zip->locateName($cand) !== false) {
                    $mapa["Hoja{$i}"] = $cand;
                }
            }
        }

        return $mapa;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function leerCsv(string $rutaArchivo): array
    {
        $contenido = (string) file_get_contents($rutaArchivo);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido;
        $primera = strtok($contenido, "\r\n") ?: '';
        $sep = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';

        $filas = [];
        $h = fopen('php://temp', 'r+');
        fwrite($h, $contenido);
        rewind($h);
        while (($cols = fgetcsv($h, 0, $sep)) !== false) {
            $filas[] = array_map(fn ($v) => trim((string) $v), $cols);
        }
        fclose($h);

        return $filas;
    }

    private function columnaAIndice(string $ref): int
    {
        $letras = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?? '';
        $idx = 0;
        for ($i = 0; $i < strlen($letras); $i++) {
            $idx = ($idx * 26) + (ord($letras[$i]) - ord('A') + 1);
        }

        return max(0, $idx - 1);
    }

    private function indiceAColumna(int $idx): string
    {
        $letras = '';
        $n = $idx + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letras = chr(65 + $rem) . $letras;
            $n = intdiv($n - 1, 26);
        }

        return $letras;
    }
}
