<?php

/**
 * "Planilla de Valoración de Aprendizajes": la planilla que se envía al colegio.
 * Respeta las posiciones del modelo oficial (columnas C a G ocultas incluidas), por si
 * alguien copia o lee los datos por celda. Ojo: el orden es C.Prior, C.DEP, C.INST
 * (CP, CD, CI), distinto al de la pantalla.
 */
class PlanillaOficial
{
    private const LOGO = __DIR__ . '/../img/colegio/logo_planilla.png';
    private const ALUMNOS_PRIMERA_PAGINA = 20;
    private const ALUMNOS_OTRAS_PAGINAS  = 25;

    /**
     * @param array $asignacion fila de Curso::buscarAsignacionPorId()
     * @param array $res1,$res2,$resFinal resultados indexados por alumno_id
     * @param array $max1,$max2 puntajes máximos ['CP'=>, 'CI'=>, 'CD'=>] de cada etapa
     */
    public static function escribir(
        ExportadorXlsx $x, array $asignacion, int $anio, array $alumnos,
        array $res1, array $res2, array $resFinal, array $max1, array $max2
    ): void {
        self::hoja($x);
        $curso = self::encabezado($x, $asignacion, $anio, $max2);

        $paginas = [array_slice($alumnos, 0, self::ALUMNOS_PRIMERA_PAGINA)];
        $resto   = array_slice($alumnos, self::ALUMNOS_PRIMERA_PAGINA);
        if ($resto) $paginas = array_merge($paginas, array_chunk($resto, self::ALUMNOS_OTRAS_PAGINAS));

        $fila = 12;
        $nro  = 1;
        foreach ($paginas as $p => $grupo) {
            if ($p > 0) {
                $x->saltoPagina($fila - 1);
                self::alto($x, $fila);
                $x->str($fila++, 2, $curso, $x->estilo(['fuente' => 'Arial', 'negrita' => true]));
            }
            foreach ($grupo as $i => $alumno) {
                $aId = (int)$alumno['id'];
                self::alumno($x, $fila++, $nro++, $alumno['nombre_completo'] ?? '',
                    $res1[$aId] ?? [], $res2[$aId] ?? [], $resFinal[$aId] ?? [], $max1, $max2,
                    $p > 0 && $i === 0, $i === count($grupo) - 1);
            }
            // La primera página va justa: "Fecha" queda pegada a la tabla, igual que en el modelo
            if ($p > 0) self::alto($x, $fila++);
            $pie = $x->estilo(['fuente' => 'Arial', 'tam' => 9]);
            self::alto($x, $fila);
            $x->str($fila++, 2, 'Fecha:', $pie);
            self::alto($x, $fila++);
            self::alto($x, $fila);
            $x->str($fila++, 2, 'Firma del Docente:', $pie);
        }
    }

    private static function alto(ExportadorXlsx $x, int $fila): void { $x->rowHeight($fila, 19); }

    private static function hoja(ExportadorXlsx $x): void
    {
        $anchos = [3.45, 33.82, 14.45, 26.45, 33.82, 33.82, 33.82, 6.45, 6.18, 6.45, 4.63, 4.63, 4.63, 4.63,
                   6.45, 6.45, 6.63, 4.63, 4.63, 4.63, 4.63, 4.82, 6, 6, 14.45, 2];
        foreach ($anchos as $i => $ancho) $x->colWidth($i + 1, $ancho);
        for ($c = 3; $c <= 7; $c++) $x->colOculta($c);
        foreach ([1 => 6.75, 2 => 14.5, 3 => 20.25, 4 => 15.5, 5 => 9.75, 6 => 12.75, 7 => 14.5, 8 => 15,
                  9 => 15.75, 10 => 15, 11 => 15] as $r => $alto) {
            $x->rowHeight($r, $alto);
        }
        $x->impresionApaisada(90, 0.70866, 0, 0.35433, 0);
        if (is_file(self::LOGO)) $x->imagenPng(self::LOGO, 1, 2, 1104900, 847725, 63500, 12700);
    }

    /** Devuelve el curso como se escribe en la planilla: "1º A - Batan" */
    private static function encabezado(ExportadorXlsx $x, array $a, int $anio, array $max2): string
    {
        preg_match('/\d+/', $a['grado_nombre'] ?? '', $m);
        $grado = $m[0] ?? '';
        $esp   = $a['especialidad_nombre'] ?? '';
        $ciclo = $a['ciclo'] ?? '';
        $curso = trim(($grado !== '' ? $grado . 'º ' : '') . ($a['seccion'] ?? '')) . ($esp ? ' - ' . $esp : '');
        $media = (int)($a['grado_orden'] ?? 0) >= 10 || str_contains($ciclo, 'Media');

        // "Apellido, Nombre" → "Nombre Apellido"
        $docente = implode(' ', array_reverse(explode(', ', $a['profesor_nombre'] ?? '', 2)));

        $arial   = fn(int $t) => $x->estilo(['fuente' => 'Arial', 'tam' => $t, 'negrita' => true]);
        $calibri = $x->estilo(['negrita' => true]);
        $x->str(3, 14, $media ? 'NIVEL MEDIO' : 'EDUCACIÓN ESCOLAR BÁSICA', $arial(14));
        $x->str(4, 11, '         Planilla de Valoración de Aprendizajes', $arial(12));
        $x->str(6, 11, 'Ciclo:  ' . ($esp ? "$esp-$grado" : $ciclo), $calibri);
        $x->str(6, 25, 'Año: ' . $anio, $calibri);
        $x->str(7, 1, 'Curso:  ' . $curso, $arial(11));
        $x->str(8, 1, 'Asignatura: ' . ($a['materia_nombre'] ?? ''), $arial(11));
        $x->str(8, 14, 'Profesor/a:', $calibri);
        $x->str(8, 16, $docente, $calibri);

        $th = $x->estilo([
            'fuente' => 'Arial', 'tam' => 7, 'negrita' => true, 'h' => 'center', 'v' => 'center', 'ajustar' => true,
            'bordes' => ['left' => 'medium', 'right' => 'medium', 'top' => 'medium', 'bottom' => 'medium'],
        ]);
        $conMax = fn(string $t, int $max): string => $max > 0 ? "$t\n$max" : $t;
        foreach ([
            ['A9:A11', 'Nº'], ['B9:B11', 'Apellido(s) y Nombre(s)'],
            ['H9:N9', '1ª Etapa'], ['O9:U9', '2ª Etapa'],
            ['V9:V11', 'Calif. Final'], ['W9:W11', 'Ex. Compl.'], ['X9:X11', 'Ex. Regul.'], ['Y9:Z11', 'Observaciones'],
            ['H10:H11', 'C.Prior. 70%'], ['I10:I11', 'C.DEP. 15%'], ['J10:J11', 'C.INST. 15%'],
            ['K10:K11', 'Total'], ['L10:L11', 'Calif.'], ['M10:N10', 'Cond.Integr.'], ['M11', 'R'], ['N11', 'I'],
            ['O10:O11', $conMax('C.Prior. 70%', $max2['CP'])], ['P10:P11', $conMax('C.DEP. 15%', $max2['CD'])],
            ['Q10:Q11', $conMax('C.INST. 15%', $max2['CI'])], ['R10:R11', $conMax('Total', array_sum($max2))],
            ['S10:S11', 'Calif.'], ['T10:U10', 'Cond.Integr.'], ['T11', 'R'], ['U11', 'I'],
        ] as [$rango, $texto]) {
            preg_match('/^([A-Z])(\d+)/', $rango, $m);
            $x->str((int)$m[2], ord($m[1]) - 64, $texto, $th);
            if (str_contains($rango, ':')) $x->merge($rango);
        }
        return $curso;
    }

    private static function alumno(
        ExportadorXlsx $x, int $fila, int $nro, string $nombre, array $r1, array $r2, array $rf,
        array $max1, array $max2, bool $primeraDePagina, bool $ultima
    ): void {
        // La primera fila de la página 1 toma el borde superior del encabezado
        $filaBordes = ['top' => $primeraDePagina ? 'medium' : 'thin', 'bottom' => $ultima ? 'medium' : 'thin'];
        if ($nro === 1) $filaBordes['top'] = 'medium';
        $est = fn(array $def, string $izq = 'thin', string $der = 'thin'): int =>
            $x->estilo($def + ['bordes' => $filaBordes + ['left' => $izq, 'right' => $der]]);

        self::alto($x, $fila);
        $x->num($fila, 1, $nro, $est(['fuente' => 'Arial', 'tam' => 9, 'h' => 'center'], 'medium', 'medium'));
        $x->str($fila, 2, $nombre, $est([], 'medium', 'medium'));

        $negrita = $est(['fuente' => 'Arial', 'negrita' => true, 'h' => 'center']);
        self::etapa($x, $fila, 8,  $r1, $max1, $est(['fuente' => 'Arial', 'tam' => 9]), $negrita);
        self::etapa($x, $fila, 15, $r2, $max2, $est([]), $negrita);

        $nota = fn(array $r): ?int => isset($r['nota']) ? (int)$r['nota'] : null;
        $x->num($fila, 22, ControladorAsignaciones::calcularNotaFinal($nota($r1), $nota($r2)), $negrita);
        $x->num($fila, 23, isset($rf['ex_complementario']) ? (int)$rf['ex_complementario'] : null, $negrita);
        $x->num($fila, 24, isset($rf['ex_regular'])        ? (int)$rf['ex_regular']        : null, $negrita);
        $x->str($fila, 25, $rf['observaciones'] ?? '', $est([], 'thin', 'medium'));
        $x->merge("Y$fila:Z$fila");
    }

    /** Siete columnas: CP, CD, CI, total, calificación, responsabilidad, integración */
    private static function etapa(ExportadorXlsx $x, int $fila, int $col, array $r, array $max, int $normal, int $negrita): void
    {
        // Sin calificación de etapa no hay puntajes que informar (igual que en pantalla)
        $hay = isset($r['nota']);
        $pts = fn(string $campo, int $tope): ?int =>
            $hay ? ($tope > 0 ? min((int)$r[$campo], $tope) : (int)$r[$campo]) : null;
        $x->num($fila, $col,     $pts('cp_obtenido', $max['CP']), $normal);
        $x->num($fila, $col + 1, $pts('cd_obtenido', $max['CD']), $normal);
        $x->num($fila, $col + 2, $pts('ci_obtenido', $max['CI']), $normal);
        $x->num($fila, $col + 3, $pts('puntaje_total', array_sum($max)), $negrita);
        $x->num($fila, $col + 4, $hay ? (int)$r['nota'] : null, $negrita);
        $x->str($fila, $col + 5, $r['responsabilidad'] ?? '', $negrita);
        $x->str($fila, $col + 6, $r['integracion']     ?? '', $negrita);
    }
}
