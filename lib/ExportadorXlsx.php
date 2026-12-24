<?php

/**
 * Generador mínimo de archivos .xlsx sin dependencias externas.
 * Soporta: strings compartidos, números, celdas fusionadas, anchos de columna,
 * altura de fila, varias hojas, una imagen por hoja, configuración de impresión,
 * un conjunto fijo de estilos predefinidos para la planilla y estilos propios con estilo().
 *
 * Índices de estilo predefinidos:
 *  0  normal
 *  1  encabezado etapa  (negrita, fondo azul oscuro, texto blanco, centrado, texto ajustado, borde)
 *  2  sub-encabezado    (negrita, fondo azul claro, centrado, texto ajustado, borde)
 *  3  dato centrado     (borde)
 *  4  dato izquierda    (borde)
 *  5  fila máximos      (negrita, fondo gris, centrado, borde)
 *  6  nota 1            (negrita, fondo rojo claro, centrado, borde)
 *  7  nota 2            (negrita, fondo ámbar claro, centrado, borde)
 *  8  nota 3            (negrita, fondo violeta claro, centrado, borde)
 *  9  nota 4            (negrita, fondo verde claro, centrado, borde)
 *  10 nota 5            (negrita, fondo azul claro, centrado, borde)
 *  11 suma calific      (negrita, fondo amarillo, centrado, borde)
 *  12 etiqueta negrita  (negrita, izquierda, borde)
 *  13 valor normal      (izquierda, borde)
 *  14 sub-encabezado R/I (negrita, fondo gris claro, centrado, borde)
 *  15 encabezado rotado 90° (igual que 1 pero texto vertical, azul oscuro)
 *  16 sub-encabezado rotado 90° (igual que 2 pero texto vertical, azul claro)
 */
class ExportadorXlsx
{
    private const HOJA_VACIA = [
        'nombre' => 'Final', 'rows' => [], 'merges' => [], 'colW' => [], 'colOculta' => [], 'rowH' => [],
        'maxR' => 0, 'maxC' => 0, 'imagen' => null, 'impresion' => null, 'saltos' => [],
    ];
    /** Cantidad de estilos predefinidos (0 a 16); los de estilo() se numeran a continuación */
    private const ESTILOS_FIJOS = 17;

    private array $ss      = [];   // shared strings: text => index
    private array $hojas   = [self::HOJA_VACIA];
    private int   $actual  = 0;    // hoja en la que se escribe
    private array $estilos = [];   // estilos propios: clave => definición

    // ── API pública ────────────────────────────────────────────────────────

    /** Pone nombre a la hoja actual (por defecto "Final") */
    public function nombrarHoja(string $nombre): void { $this->hojas[$this->actual]['nombre'] = $nombre; }

    /** Agrega una hoja al final; lo que se escriba desde acá va en ella */
    public function nuevaHoja(string $nombre): void
    {
        $this->hojas[] = ['nombre' => $nombre] + self::HOJA_VACIA;
        $this->actual  = count($this->hojas) - 1;
    }

    /**
     * Registra un estilo propio y devuelve su índice. Claves (todas opcionales):
     * fuente, tam, negrita, h (alineación horizontal), v (vertical), ajustar,
     * bordes ['left'|'right'|'top'|'bottom' => 'thin'|'medium'].
     */
    public function estilo(array $def): int
    {
        $clave = serialize($def);
        if (!isset($this->estilos[$clave])) {
            $this->estilos[$clave] = $def + ['indice' => self::ESTILOS_FIJOS + count($this->estilos)];
        }
        return $this->estilos[$clave]['indice'];
    }

    public function str(int $r, int $c, string $val, int $s = 0): void
    {
        if (!isset($this->ss[$val])) {
            $this->ss[$val] = count($this->ss);
        }
        $this->celda($r, $c, ['v' => $this->ss[$val], 's' => $s, 't' => 's']);
    }

    public function num(int $r, int $c, int|float|null $val, int $s = 0): void
    {
        $this->celda($r, $c, $val === null ? ['v' => '', 's' => $s, 't' => 'e'] : ['v' => $val, 's' => $s, 't' => 'n']);
    }

    private function celda(int $r, int $c, array $celda): void
    {
        $h = &$this->hojas[$this->actual];
        $h['rows'][$r][$c] = $celda;
        $h['maxR'] = max($h['maxR'], $r);
        $h['maxC'] = max($h['maxC'], $c);
    }

    public function merge(string $range): void        { $this->hojas[$this->actual]['merges'][] = $range; }
    public function colWidth(int $c, float $w): void  { $this->hojas[$this->actual]['colW'][$c] = $w; }
    public function rowHeight(int $r, float $h): void { $this->hojas[$this->actual]['rowH'][$r] = $h; }
    /** Oculta una columna que ya tiene ancho */
    public function colOculta(int $c): void           { $this->hojas[$this->actual]['colOculta'][$c] = true; }
    /** Al imprimir, empieza página nueva después de esta fila */
    public function saltoPagina(int $r): void         { $this->hojas[$this->actual]['saltos'][] = $r; }

    /** A4 apaisado; escala en % y márgenes en pulgadas */
    public function impresionApaisada(int $escala, float $izq, float $der, float $sup, float $inf): void
    {
        $this->hojas[$this->actual]['impresion'] = compact('escala', 'izq', 'der', 'sup', 'inf');
    }

    /** Coloca un PNG con su esquina superior izquierda en la celda; medidas en EMU (12700 = 1 punto) */
    public function imagenPng(string $ruta, int $r, int $c, int $ancho, int $alto, int $margenX = 0, int $margenY = 0): void
    {
        $this->hojas[$this->actual]['imagen'] = compact('ruta', 'r', 'c', 'ancho', 'alto', 'margenX', 'margenY');
    }

    /** Escribe el .xlsx en la ruta indicada */
    public function guardar(string $ruta): void
    {
        $zip = new ZipArchive();
        $zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml',          $this->xmlContentTypes());
        $zip->addFromString('_rels/.rels',                  $this->xmlRels());
        $zip->addFromString('xl/workbook.xml',              $this->xmlWorkbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels',   $this->xmlWorkbookRels());
        $zip->addFromString('xl/styles.xml',                $this->xmlStyles());
        $zip->addFromString('xl/sharedStrings.xml',         $this->xmlSharedStrings());
        foreach ($this->hojas as $i => $hoja) {
            $n = $i + 1;
            $zip->addFromString("xl/worksheets/sheet$n.xml", $this->xmlSheet($hoja));
            if ($hoja['imagen']) {
                $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                $zip->addFile($hoja['imagen']['ruta'], "xl/media/image$n.png");
                $zip->addFromString("xl/worksheets/_rels/sheet$n.xml.rels", $this->xmlUnaRelacion("$rel/drawing", "../drawings/drawing$n.xml"));
                $zip->addFromString("xl/drawings/_rels/drawing$n.xml.rels", $this->xmlUnaRelacion("$rel/image", "../media/image$n.png"));
                $zip->addFromString("xl/drawings/drawing$n.xml", $this->xmlDrawing($hoja['imagen']));
            }
        }
        $zip->close();
    }

    public function download(string $filename): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'gapi_xlsx_');
        $this->guardar($tmp);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-cache, must-revalidate');
        readfile($tmp);
        unlink($tmp);
        exit;
    }

    /** Convierte columna numérica 1-indexed → letra (A, B, …, Z, AA, AB, …) */
    public static function colLetra(int $c): string
    {
        $s = '';
        while ($c > 0) { $s = chr(64 + (($c - 1) % 26 + 1)) . $s; $c = intdiv($c - 1, 26); }
        return $s;
    }

    // ── Conversión columna numérica → letra (alias privado) ───────────

    private function col(int $c): string
    {
        $s = '';
        while ($c > 0) { $s = chr(64 + (($c - 1) % 26 + 1)) . $s; $c = intdiv($c - 1, 26); }
        return $s;
    }

    /** Convierte letra(s) de columna → número 1-indexed */
    private function colNum(string $col): int
    {
        $n = 0;
        foreach (str_split(strtoupper($col)) as $ch) { $n = $n * 26 + (ord($ch) - 64); }
        return $n;
    }

    private function ref(int $r, int $c): string { return $this->col($c) . $r; }

    // ── XML internos ──────────────────────────────────────────────────────

    private function xmlContentTypes(): string
    {
        $partes = '';
        foreach ($this->hojas as $i => $hoja) {
            $n = $i + 1;
            $partes .= "\n  <Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            if ($hoja['imagen']) {
                $partes .= "\n  <Override PartName=\"/xl/drawings/drawing$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.drawing+xml\"/>";
            }
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Default Extension="png"  ContentType="image/png"/>
  <Override PartName="/xl/workbook.xml"            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $partes . '
  <Override PartName="/xl/styles.xml"              ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/sharedStrings.xml"       ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>';
    }

    private function xmlRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';
    }

    private function xmlUnaRelacion(string $tipo, string $destino): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="' . $tipo . '" Target="' . $destino . '"/>
</Relationships>';
    }

    private function xmlDrawing(array $img): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
  <xdr:oneCellAnchor>
    <xdr:from><xdr:col>' . ($img['c'] - 1) . '</xdr:col><xdr:colOff>' . $img['margenX'] . '</xdr:colOff><xdr:row>' . ($img['r'] - 1) . '</xdr:row><xdr:rowOff>' . $img['margenY'] . '</xdr:rowOff></xdr:from>
    <xdr:ext cx="' . $img['ancho'] . '" cy="' . $img['alto'] . '"/>
    <xdr:pic>
      <xdr:nvPicPr><xdr:cNvPr id="2" name="Logo"/><xdr:cNvPicPr/></xdr:nvPicPr>
      <xdr:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>
      <xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $img['ancho'] . '" cy="' . $img['alto'] . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>
    </xdr:pic>
    <xdr:clientData/>
  </xdr:oneCellAnchor>
</xdr:wsDr>';
    }

    private function xmlWorkbook(): string
    {
        $hojas = '';
        foreach ($this->hojas as $i => $hoja) {
            $n = $i + 1;
            $hojas .= '<sheet name="' . htmlspecialchars($hoja['nombre'], ENT_XML1 | ENT_QUOTES) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    ' . $hojas . '
  </sheets>
</workbook>';
    }

    private function xmlWorkbookRels(): string
    {
        $hojas = '';
        foreach ($this->hojas as $i => $_) {
            $n = $i + 1;
            $hojas .= "\n  <Relationship Id=\"rId$n\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
        }
        $n = count($this->hojas);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $hojas . '
  <Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"        Target="styles.xml"/>
  <Relationship Id="rId' . ($n + 2) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>';
    }

    private function xmlStyles(): string
    {
        // Fuentes: 0=normal, 1=negrita, 2=negrita+blanco
        $fonts = '
    <font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>
    <font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';

        // Rellenos: 0 y 1 son OBLIGATORIOS; 2+ propios
        $s = fn(string $rgb) => "<fill><patternFill patternType=\"solid\"><fgColor rgb=\"$rgb\"/><bgColor indexed=\"64\"/></patternFill></fill>";
        $fills = '
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>'
            . $s('FF1565C0')   // 2 azul oscuro (encabezado etapa)
            . $s('FFBFCFEA')   // 3 azul claro (sub-encabezado)
            . $s('FFE8E8E8')   // 4 gris (máximos, R/I)
            . $s('FFFCE4D6')   // 5 rojo claro (nota 1)
            . $s('FFFFF2CC')   // 6 ámbar claro (nota 2)
            . $s('FFEDE0FF')   // 7 violeta claro (nota 3)
            . $s('FFD9EAD3')   // 8 verde claro (nota 4)
            . $s('FFDBEAFE')   // 9 azul claro2 (nota 5)
            . $s('FFFFF9C3');  // 10 amarillo claro (suma)

        // Bordes: 0=ninguno, 1=fino gris
        $t = '<color rgb="FFB8B8B8"/>';
        $borders = '
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin">'   . $t . '</left>
      <right style="thin">'  . $t . '</right>
      <top style="thin">'    . $t . '</top>
      <bottom style="thin">' . $t . '</bottom>
      <diagonal/>
    </border>';

        // XFs: fontId, fillId, borderId [, align [, wrap [, vCenter [, rot]]]]
        $xf = function(int $f, int $fi, int $b, string $al = '', bool $wr = false, bool $va = false, int $rot = 0): string {
            $ap  = ($al || $wr || $va || $rot) ? ' applyAlignment="1"' : '';
            $aln = '';
            if ($al || $wr || $va || $rot) {
                $attrs  = $al  ? " horizontal=\"$al\""      : '';
                $attrs .= $wr  ? ' wrapText="1"'            : '';
                $attrs .= $va  ? ' vertical="center"'       : '';
                $attrs .= $rot ? " textRotation=\"$rot\""   : '';
                $aln = "<alignment$attrs/>";
            }
            return "<xf numFmtId=\"0\" fontId=\"$f\" fillId=\"$fi\" borderId=\"$b\" xfId=\"0\""
                 . " applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\"$ap>$aln</xf>";
        };

        $cellXfs =
            $xf(0,0,0)                              // 0  normal (sin borde)
          . $xf(2,2,1,'center',true,true)           // 1  encabezado etapa (azul+blanco, centrado, wrap)
          . $xf(1,3,1,'center',true,true)           // 2  sub-encabezado (azul claro, centrado, wrap)
          . $xf(0,0,1,'center',false,true)          // 3  dato centrado
          . $xf(0,0,1,'left')                       // 4  dato izquierda
          . $xf(1,4,1,'center',false,true)          // 5  fila máximos (gris)
          . $xf(1,5,1,'center',false,true)          // 6  nota 1 (rojo)
          . $xf(1,6,1,'center',false,true)          // 7  nota 2 (ámbar)
          . $xf(1,7,1,'center',false,true)          // 8  nota 3 (violeta)
          . $xf(1,8,1,'center',false,true)          // 9  nota 4 (verde)
          . $xf(1,9,1,'center',false,true)          // 10 nota 5 (azul)
          . $xf(1,10,1,'center',false,true)         // 11 suma calific (amarillo)
          . $xf(1,0,1,'left')                       // 12 etiqueta negrita izquierda
          . $xf(0,0,1,'left')                       // 13 valor izquierda
          . $xf(1,4,1,'center',true,true)           // 14 R/I sub-header (gris, wrap)
          . $xf(2,2,1,'center',true,true,90)        // 15 encabezado azul rotado 90° + wrap
          . $xf(1,3,1,'center',true,true,90);       // 16 sub-encabezado azul claro rotado 90° + wrap

        // Estilos propios registrados con estilo(): cada uno agrega su fuente y su borde
        $nFuente = 3;
        $nBorde  = 2;
        foreach ($this->estilos as $e) {
            $fonts .= '
    <font>' . (!empty($e['negrita']) ? '<b/>' : '') . '<sz val="' . ($e['tam'] ?? 11) . '"/><color theme="1"/><name val="' . ($e['fuente'] ?? 'Calibri') . '"/><family val="2"/></font>';
            $lados = '';
            foreach (['left', 'right', 'top', 'bottom'] as $lado) {
                $tipo   = $e['bordes'][$lado] ?? '';
                $lados .= $tipo ? "<$lado style=\"$tipo\"><color indexed=\"64\"/></$lado>" : "<$lado/>";
            }
            $borders .= "\n    <border>$lados<diagonal/></border>";
            $cellXfs .= $xf($nFuente++, 0, $nBorde++, $e['h'] ?? '', !empty($e['ajustar']), ($e['v'] ?? '') === 'center');
        }
        $nXfs = self::ESTILOS_FIJOS + count($this->estilos);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="' . $nFuente . '">' . $fonts . '
  </fonts>
  <fills count="11">' . $fills . '
  </fills>
  <borders count="' . $nBorde . '">' . $borders . '
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="' . $nXfs . '">' . $cellXfs . '</cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>';
    }

    private function xmlSharedStrings(): string
    {
        $count = count($this->ss);
        $items = '';
        foreach (array_keys($this->ss) as $s) {
            $items .= '<si><t xml:space="preserve">' . htmlspecialchars($s, ENT_XML1) . '</t></si>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $count . '" uniqueCount="' . $count . '">' . $items . '</sst>';
    }

    private function xmlSheet(array $h): string
    {
        // Dimensiones
        $dim = 'A1:' . $this->col($h['maxC']) . $h['maxR'];

        // Anchos de columna
        $cols = '';
        if ($h['colW']) {
            $cols = '<cols>';
            foreach ($h['colW'] as $c => $w) {
                $cols .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '"' . (isset($h['colOculta'][$c]) ? ' hidden="1"' : '') . ' customWidth="1"/>';
            }
            $cols .= '</cols>';
        }

        // Para cada rango fusionado, agregar celdas vacías en las posiciones que no
        // son la celda superior-izquierda. Excel requiere elementos <c> explícitos
        // para todos los miembros del merge para renderizar el relleno correctamente.
        foreach ($h['merges'] as $m) {
            if (!preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $m, $mt)) continue;
            $c1 = $this->colNum($mt[1]); $r1 = (int)$mt[2];
            $c2 = $this->colNum($mt[3]); $r2 = (int)$mt[4];
            $s  = $h['rows'][$r1][$c1]['s'] ?? 0;
            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    if ($r === $r1 && $c === $c1) continue;
                    if (!isset($h['rows'][$r][$c])) {
                        $h['rows'][$r][$c] = ['v' => '', 's' => $s, 't' => 'e'];
                        $h['maxR'] = max($h['maxR'], $r);
                        $h['maxC'] = max($h['maxC'], $c);
                    }
                }
            }
        }

        // Filas
        $sheetData = '<sheetData>';
        for ($r = 1; $r <= $h['maxR']; $r++) {
            if (empty($h['rows'][$r]) && !isset($h['rowH'][$r])) continue;
            $h['rows'][$r] ??= [];
            $htAttr = isset($h['rowH'][$r]) ? ' ht="' . $h['rowH'][$r] . '" customHeight="1"' : '';
            $sheetData .= '<row r="' . $r . '"' . $htAttr . '>';
            ksort($h['rows'][$r]);
            foreach ($h['rows'][$r] as $c => $cell) {
                $ref = $this->ref($r, $c);
                if ($cell['t'] === 'e') {
                    $sheetData .= '<c r="' . $ref . '" s="' . $cell['s'] . '"/>';
                } elseif ($cell['t'] === 's') {
                    $sheetData .= '<c r="' . $ref . '" t="s" s="' . $cell['s'] . '"><v>' . $cell['v'] . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" s="' . $cell['s'] . '"><v>' . $cell['v'] . '</v></c>';
                }
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        // Celdas fusionadas
        $mergeCells = '';
        if ($h['merges']) {
            $mergeCells = '<mergeCells count="' . count($h['merges']) . '">';
            foreach ($h['merges'] as $m) {
                $mergeCells .= '<mergeCell ref="' . $m . '"/>';
            }
            $mergeCells .= '</mergeCells>';
        }

        // Impresión e imagen (Excel exige este orden de elementos al final de la hoja)
        $final = '';
        if ($p = $h['impresion']) {
            $final .= "<pageMargins left=\"{$p['izq']}\" right=\"{$p['der']}\" top=\"{$p['sup']}\" bottom=\"{$p['inf']}\" header=\"0.3\" footer=\"0.3\"/>"
                    . "<pageSetup paperSize=\"9\" scale=\"{$p['escala']}\" orientation=\"landscape\"/>";
        }
        if ($h['saltos']) {
            $n = count($h['saltos']);
            $final .= "<rowBreaks count=\"$n\" manualBreakCount=\"$n\">";
            foreach ($h['saltos'] as $r) {
                $final .= "<brk id=\"$r\" max=\"16383\" man=\"1\"/>";
            }
            $final .= '</rowBreaks>';
        }
        if ($h['imagen']) {
            $final .= '<drawing r:id="rId1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <dimension ref="' . $dim . '"/>
  <sheetViews><sheetView workbookViewId="0"/></sheetViews>
  ' . $cols . '
  ' . $sheetData . '
  ' . $mergeCells . $final . '
</worksheet>';
    }
}
