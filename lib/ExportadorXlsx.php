<?php

/**
 * Generador mínimo de archivos .xlsx sin dependencias externas.
 * Soporta: strings compartidos, números, celdas fusionadas, anchos de columna,
 * altura de fila y un conjunto fijo de estilos predefinidos para la planilla.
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
    private array $ss    = [];   // shared strings: text => index
    private array $rows  = [];   // rows[r][c] = ['v'=>..., 's'=>styleIdx, 't'=>'s'|'n'|'e']
    private array $merges = [];
    private array $colW  = [];
    private array $rowH  = [];   // rowH[r] = height in points
    private int   $maxR  = 0;
    private int   $maxC  = 0;

    // ── API pública ────────────────────────────────────────────────────────

    public function str(int $r, int $c, string $val, int $s = 0): void
    {
        if (!isset($this->ss[$val])) {
            $this->ss[$val] = count($this->ss);
        }
        $this->rows[$r][$c] = ['v' => $this->ss[$val], 's' => $s, 't' => 's'];
        $this->maxR = max($this->maxR, $r);
        $this->maxC = max($this->maxC, $c);
    }

    public function num(int $r, int $c, int|float|null $val, int $s = 0): void
    {
        if ($val === null || $val === '') {
            $this->rows[$r][$c] = ['v' => '', 's' => $s, 't' => 'e'];
        } else {
            $this->rows[$r][$c] = ['v' => $val, 's' => $s, 't' => 'n'];
        }
        $this->maxR = max($this->maxR, $r);
        $this->maxC = max($this->maxC, $c);
    }

    public function merge(string $range): void       { $this->merges[] = $range; }
    public function colWidth(int $c, float $w): void { $this->colW[$c] = $w; }
    public function rowHeight(int $r, float $h): void { $this->rowH[$r] = $h; }

    public function download(string $filename): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'gapi_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml',          $this->xmlContentTypes());
        $zip->addFromString('_rels/.rels',                  $this->xmlRels());
        $zip->addFromString('xl/workbook.xml',              $this->xmlWorkbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels',   $this->xmlWorkbookRels());
        $zip->addFromString('xl/styles.xml',                $this->xmlStyles());
        $zip->addFromString('xl/sharedStrings.xml',         $this->xmlSharedStrings());
        $zip->addFromString('xl/worksheets/sheet1.xml',     $this->xmlSheet());
        $zip->close();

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
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml"            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml"   ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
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

    private function xmlWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Final" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';
    }

    private function xmlWorkbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"     Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"        Target="styles.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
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

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="3">' . $fonts . '
  </fonts>
  <fills count="11">' . $fills . '
  </fills>
  <borders count="2">' . $borders . '
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="17">' . $cellXfs . '</cellXfs>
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

    private function xmlSheet(): string
    {
        // Dimensiones
        $dim = 'A1:' . $this->col($this->maxC) . $this->maxR;

        // Anchos de columna
        $cols = '';
        if ($this->colW) {
            $cols = '<cols>';
            foreach ($this->colW as $c => $w) {
                $cols .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
            }
            $cols .= '</cols>';
        }

        // Para cada rango fusionado, agregar celdas vacías en las posiciones que no
        // son la celda superior-izquierda. Excel requiere elementos <c> explícitos
        // para todos los miembros del merge para renderizar el relleno correctamente.
        foreach ($this->merges as $m) {
            if (!preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $m, $mt)) continue;
            $c1 = $this->colNum($mt[1]); $r1 = (int)$mt[2];
            $c2 = $this->colNum($mt[3]); $r2 = (int)$mt[4];
            $s  = $this->rows[$r1][$c1]['s'] ?? 0;
            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    if ($r === $r1 && $c === $c1) continue;
                    if (!isset($this->rows[$r][$c])) {
                        $this->rows[$r][$c] = ['v' => '', 's' => $s, 't' => 'e'];
                        $this->maxR = max($this->maxR, $r);
                        $this->maxC = max($this->maxC, $c);
                    }
                }
            }
        }

        // Filas
        $sheetData = '<sheetData>';
        for ($r = 1; $r <= $this->maxR; $r++) {
            if (empty($this->rows[$r])) continue;
            $htAttr = isset($this->rowH[$r]) ? ' ht="' . $this->rowH[$r] . '" customHeight="1"' : '';
            $sheetData .= '<row r="' . $r . '"' . $htAttr . '>';
            ksort($this->rows[$r]);
            foreach ($this->rows[$r] as $c => $cell) {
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
        if ($this->merges) {
            $mergeCells = '<mergeCells count="' . count($this->merges) . '">';
            foreach ($this->merges as $m) {
                $mergeCells .= '<mergeCell ref="' . $m . '"/>';
            }
            $mergeCells .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <dimension ref="' . $dim . '"/>
  <sheetViews><sheetView workbookViewId="0"/></sheetViews>
  ' . $cols . '
  ' . $sheetData . '
  ' . $mergeCells . '
</worksheet>';
    }
}
