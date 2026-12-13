<?php

/**
 * Lector genérico de .xlsx (sin Composer).
 * Lee la primera hoja (o una hoja específica) y devuelve [fila][col] => valor.
 */
class LectorXlsx
{
    private array $ss   = [];   // shared strings (índice → texto)
    private array $data = [];   // [fila][col_num] => string

    // ── API pública ────────────────────────────────────────────────────

    /**
     * Lista todas las hojas del archivo.
     * @return array [['nombre' => 'Hoja1', 'path' => 'xl/worksheets/sheet1.xml'], ...]
     */
    public function listarHojas(string $ruta): array
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo .xlsx');
        }
        $wbXml   = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();

        if (!$wbXml || !$relsXml) return [];

        // rId → path
        $rIdToPath = [];
        libxml_use_internal_errors(true);
        $relsDoc = new DOMDocument();
        $relsDoc->loadXML($relsXml);
        libxml_clear_errors();
        foreach ($relsDoc->getElementsByTagName('Relationship') as $r) {
            if (str_contains($r->getAttribute('Type'), '/worksheet')) {
                $target = $r->getAttribute('Target');
                $path   = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                $rIdToPath[$r->getAttribute('Id')] = $path;
            }
        }

        // sheet name → rId
        $hojas = [];
        $wbDoc = new DOMDocument();
        libxml_use_internal_errors(true);
        $wbDoc->loadXML($wbXml);
        libxml_clear_errors();
        foreach ($wbDoc->getElementsByTagName('sheet') as $sheet) {
            $nombre = $sheet->getAttribute('name');
            // r:id puede estar con namespace o sin él
            $rId = $sheet->getAttributeNS(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id'
            );
            if (!$rId) {
                // Fallback: buscar cualquier atributo que termine en :id
                foreach ($sheet->attributes as $attr) {
                    if ($attr->localName === 'id') { $rId = $attr->value; break; }
                }
            }
            if ($nombre && $rId && isset($rIdToPath[$rId])) {
                $hojas[] = ['nombre' => $nombre, 'path' => $rIdToPath[$rId]];
            }
        }

        return $hojas;
    }

    /**
     * Carga el .xlsx y devuelve los datos de la hoja indicada (o la primera si se omite).
     * @param  string $hojaPath  Ruta interna dentro del zip, p.ej. 'xl/worksheets/sheet2.xml'
     * @return array [fila][col_num_1indexed] => string
     */
    public function leer(string $ruta, string $hojaPath = ''): array
    {
        $this->ss   = [];
        $this->data = [];

        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo .xlsx');
        }

        $ssXml    = $zip->getFromName('xl/sharedStrings.xml');
        $usarHoja = $hojaPath ?: $this->rutaPrimeraHoja($zip);
        $sheetXml = $zip->getFromName($usarHoja);
        $zip->close();

        if ($ssXml)    $this->parsearSharedStrings($ssXml);
        if ($sheetXml) $this->parsearHoja($sheetXml);

        return $this->data;
    }

    // ── Privados ──────────────────────────────────────────────────────

    private function rutaPrimeraHoja(ZipArchive $zip): string
    {
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($rels) {
            $xml = @simplexml_load_string($rels);
            if ($xml) {
                foreach ($xml->Relationship as $r) {
                    $type = (string)$r['Type'];
                    if (str_contains($type, '/worksheet')) {
                        $target = (string)$r['Target'];
                        return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                    }
                }
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    private function parsearSharedStrings(string $xml): void
    {
        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $doc->loadXML($xml, LIBXML_NOENT | LIBXML_NOCDATA);
        libxml_clear_errors();

        foreach ($doc->getElementsByTagName('si') as $si) {
            $texto = '';
            foreach ($si->getElementsByTagName('t') as $t) {
                $texto .= $t->textContent;
            }
            $this->ss[] = $texto;
        }
    }

    private function parsearHoja(string $xml): void
    {
        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $doc->loadXML($xml, LIBXML_NOENT | LIBXML_NOCDATA);
        libxml_clear_errors();

        foreach ($doc->getElementsByTagName('c') as $c) {
            $ref   = $c->getAttribute('r');
            $tipo  = $c->getAttribute('t');
            [$col, $fila] = $this->refACoordenadas($ref);

            $valor  = '';
            $isNode = $c->getElementsByTagName('is')->item(0);
            $vNode  = $c->getElementsByTagName('v')->item(0);

            if ($tipo === 'inlineStr' && $isNode) {
                foreach ($isNode->getElementsByTagName('t') as $t) {
                    $valor .= $t->textContent;
                }
            } elseif ($vNode) {
                $valor = $vNode->textContent;
                if ($tipo === 's') {
                    $valor = $this->ss[(int)$valor] ?? '';
                }
            }

            $this->data[$fila][$col] = trim($valor);
        }
    }

    /** Convierte "AB12" → [col_num_1indexed, row_num] */
    private function refACoordenadas(string $ref): array
    {
        preg_match('/([A-Za-z]+)(\d+)/', $ref, $m);
        $col = 0;
        foreach (str_split(strtoupper($m[1])) as $ch) {
            $col = $col * 26 + (ord($ch) - 64);
        }
        return [(int)$col, (int)$m[2]];
    }
}
