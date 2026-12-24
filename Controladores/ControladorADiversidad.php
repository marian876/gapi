<?php

class ControladorADiversidad extends ControladorBase
{
    // ── Lista / búsqueda ─────────────────────────────────────────────────

    public function lista(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $db = Database::conexion();

        $anio = $db->query("SELECT id FROM anios_academicos WHERE activo = 1 LIMIT 1")->fetch();
        $anioId = (int)($anio['id'] ?? 0);

        $gradoFiltro   = isset($_GET['grado'])   ? (int)$_GET['grado']            : 0;
        $seccionFiltro = isset($_GET['seccion'])  ? strtoupper(trim($_GET['seccion'])) : '';

        // Intenta enriquecer con datos reales de cursos via alumno_id (requiere migración)
        $joinCurso = "
            LEFT JOIN alumnos    al ON al.id  = ar.alumno_id
            LEFT JOIN cursos      c ON c.id   = al.curso_id
            LEFT JOIN grados      g ON g.id   = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
        ";

        // Los docentes solo ven los registros de alumnos de sus cursos
        $permitidos = $this->adiversidadPermitidos();
        $soloMios   = $permitidos === null ? '' : ' AND ar.id IN (' . implode(',', $permitidos ?: [0]) . ')';

        $secciones = [];
        if ($anioId) {
            try {
                $stmtS = $db->prepare("
                    SELECT ar.grado, ar.seccion,
                           MIN(g.nombre)   AS grado_nombre_real,
                           MIN(e.nombre)   AS bachillerato_real,
                           MIN(c.seccion)  AS seccion_real
                    FROM adiversidad_registros ar $joinCurso
                    WHERE ar.anio_academico_id = ? $soloMios
                    GROUP BY ar.grado, ar.seccion
                    ORDER BY ar.grado, ar.seccion
                ");
                $stmtS->execute([$anioId]);
                $secciones = $stmtS->fetchAll();
            } catch (PDOException $e) {
                $stmtS = $db->prepare("SELECT DISTINCT grado, seccion FROM adiversidad_registros ar WHERE anio_academico_id = ? $soloMios ORDER BY grado, seccion");
                $stmtS->execute([$anioId]);
                $secciones = $stmtS->fetchAll();
            }
        }

        $registros = [];
        if ($anioId) {
            try {
                $sql = "
                    SELECT ar.id, ar.nombre_pdf, ar.grado, ar.seccion, ar.etapa,
                           g.nombre   AS grado_nombre_real,
                           e.nombre   AS bachillerato_real,
                           c.seccion  AS seccion_real
                    FROM adiversidad_registros ar $joinCurso
                    WHERE ar.anio_academico_id = ? $soloMios
                ";
                $params = [$anioId];
                if ($gradoFiltro > 0)     { $sql .= " AND ar.grado = ?";   $params[] = $gradoFiltro; }
                if ($seccionFiltro !== '') { $sql .= " AND ar.seccion = ?"; $params[] = $seccionFiltro; }
                $sql .= " ORDER BY ar.grado, ar.seccion, ar.nombre_pdf";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $registros = $stmt->fetchAll();
            } catch (PDOException $e) {
                $sql = "SELECT id, nombre_pdf, grado, seccion, etapa FROM adiversidad_registros ar WHERE anio_academico_id = ? $soloMios";
                $params = [$anioId];
                if ($gradoFiltro > 0)     { $sql .= " AND grado = ?";   $params[] = $gradoFiltro; }
                if ($seccionFiltro !== '') { $sql .= " AND seccion = ?"; $params[] = $seccionFiltro; }
                $sql .= " ORDER BY grado, seccion, nombre_pdf";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $registros = $stmt->fetchAll();
            }
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/adiversidad/lista.php';
    }

    // ── Detalle de alumno + informes ─────────────────────────────────────

    public function ver(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { http_response_code(404); exit; }
        if (!$this->puedeAccederADiversidad($id)) {
            $this->flash('error', 'No tenés acceso a ese registro.');
            $this->redirigir('/adiversidad');
        }

        $db = Database::conexion();

        $stmt = $db->prepare("SELECT * FROM adiversidad_registros WHERE id = ?");
        $stmt->execute([$id]);
        $registro = $stmt->fetch();
        if (!$registro) { http_response_code(404); exit; }

        $stmtInf = $db->prepare("
            SELECT ai.id, ai.contenido, ai.fecha, ai.creado_en, ai.autor_id,
                   p.nombre, p.apellido
            FROM adiversidad_informes ai
            JOIN profesores p ON p.id = ai.autor_id
            WHERE ai.registro_id = ?
            ORDER BY ai.fecha DESC, ai.creado_en DESC
        ");
        $stmtInf->execute([$id]);
        $informes = $stmtInf->fetchAll();

        $profesorId  = $this->profesorIdEfectivo();
        $esAdmin     = $this->tienePermiso('gestionar_cursos');
        // Editar (nombre/curso/recomendaciones) queda abierto a cualquiera que pueda ver el registro;
        // eliminar el registro entero está restringido a admins (lo controla eliminar()).
        $puedeEliminar = $this->esAdmin();
        $puedeEditar = $esAdmin || $this->tienePermiso('acceder_proceso');
        $flash       = $this->getFlash();

        require __DIR__ . '/../Vistas/adiversidad/ver.php';
    }

    // ── Guardar informe ──────────────────────────────────────────────────

    public function guardarInforme(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $registroId = (int)($_POST['registro_id'] ?? 0);
        $contenido  = trim($_POST['contenido'] ?? '');
        $fecha      = $_POST['fecha'] ?? date('Y-m-d');

        if (!$registroId || $contenido === '') {
            $this->flash('error', 'Completá el contenido del informe.');
            $this->redirigir('/adiversidad/ver?id=' . $registroId);
        }
        if (!$this->puedeAccederADiversidad($registroId)) {
            $this->flash('error', 'No tenés acceso a ese registro.');
            $this->redirigir('/adiversidad');
        }

        $profesorId = $this->profesorIdEfectivo();

        Database::conexion()->prepare("
            INSERT INTO adiversidad_informes (registro_id, autor_id, contenido, fecha)
            VALUES (?, ?, ?, ?)
        ")->execute([$registroId, $profesorId, $contenido, $fecha]);

        $this->flash('ok', 'Informe guardado.');
        $this->redirigir('/adiversidad/ver?id=' . $registroId);
    }

    // ── Eliminar informe ─────────────────────────────────────────────────

    public function eliminarInforme(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $informeId  = (int)($_POST['informe_id']  ?? 0);
        $registroId = (int)($_POST['registro_id'] ?? 0);

        $db = Database::conexion();

        $stmt = $db->prepare("SELECT autor_id FROM adiversidad_informes WHERE id = ?");
        $stmt->execute([$informeId]);
        $inf = $stmt->fetch();

        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');

        if ($inf && ($inf['autor_id'] == $profesorId || $esAdmin)) {
            $db->prepare("DELETE FROM adiversidad_informes WHERE id = ?")->execute([$informeId]);
        }

        $this->redirigir('/adiversidad/ver?id=' . $registroId);
    }

    // ── Editar registro ──────────────────────────────────────────────────

    public function editarGuardar(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $id      = (int)($_POST['id']      ?? 0);
        $nombre  = trim($_POST['nombre']   ?? '');
        $grado   = (int)($_POST['grado']   ?? 0);
        $seccion = strtoupper(trim($_POST['seccion'] ?? ''));
        $recom   = trim($_POST['recomendaciones'] ?? '');

        if (!$id || !$nombre || !$grado || !$seccion) {
            $this->flash('error', 'Completá todos los campos requeridos.');
            $this->redirigir('/adiversidad/ver?id=' . $id);
        }
        if (!$this->puedeAccederADiversidad($id)) {
            $this->flash('error', 'No tenés acceso a ese registro.');
            $this->redirigir('/adiversidad');
        }

        Database::conexion()->prepare("
            UPDATE adiversidad_registros
            SET nombre_pdf = ?, grado = ?, seccion = ?, recomendaciones = ?
            WHERE id = ?
        ")->execute([$nombre, $grado, $seccion, $recom, $id]);

        $this->flash('ok', 'Registro actualizado.');
        $this->redirigir('/adiversidad/ver?id=' . $id);
    }

    // ── Eliminar registro ────────────────────────────────────────────────

    public function eliminar(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { $this->redirigir('/adiversidad'); }
        if (!$this->esAdmin()) {
            $this->flash('error', 'No tenés permiso para eliminar registros.');
            $this->redirigir('/adiversidad');
        }

        $db = Database::conexion();
        $db->prepare("DELETE FROM adiversidad_informes WHERE registro_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM adiversidad_registros WHERE id = ?")->execute([$id]);

        $this->flash('ok', 'Registro eliminado.');
        $grado   = (int)($_POST['grado']   ?? 0);
        $seccion = preg_replace('/[^A-Za-z0-9 ]/', '', $_POST['seccion'] ?? '');
        $back = $grado > 0 ? '/adiversidad?grado=' . $grado . '&seccion=' . urlencode($seccion) : '/adiversidad';
        $this->redirigir($back);
    }

    // ── Formulario de importación ────────────────────────────────────────

    public function importar(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $preview = $_SESSION['adiv_preview'] ?? null;
        unset($_SESSION['adiv_preview']);

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/adiversidad/importar.php';
    }

    // ── Procesar PDF y mostrar preview ───────────────────────────────────

    public function importarProcesar(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $textoRaw = trim($_POST['texto_extraido'] ?? '');
        if ($textoRaw === '') {
            $this->flash('error', 'No se recibió texto del PDF. Intentá de nuevo.');
            $this->redirigir('/adiversidad/importar');
        }

        $estudiantes = $this->parsearTexto($textoRaw);

        if (empty($estudiantes)) {
            $this->flash('error', 'No se encontraron alumnos en el PDF. Revisá que sea el formato correcto.');
            $this->redirigir('/adiversidad/importar');
        }

        $_SESSION['adiv_preview'] = ['estudiantes' => $estudiantes];
        $this->redirigir('/adiversidad/importar');
    }

    // ── Confirmar importación ────────────────────────────────────────────

    public function importarConfirmar(): void
    {
        $this->requireCualquiera('acceder_proceso', 'gestionar_cursos');

        $db = Database::conexion();
        $anio = $db->query("SELECT id FROM anios_academicos WHERE activo = 1 LIMIT 1")->fetch();
        $anioId = (int)($anio['id'] ?? 0);

        if (!$anioId) {
            $this->flash('error', 'No hay año académico activo.');
            $this->redirigir('/adiversidad/importar');
        }

        $nombres   = $_POST['nombre']         ?? [];
        $grados    = $_POST['grado']          ?? [];
        $secciones = $_POST['seccion']        ?? [];
        $recoms    = $_POST['recomendaciones']?? [];

        // Normalizar nombre: sin tildes, minúsculas, sin espacios dobles
        $normFn = static function (string $s): string {
            return preg_replace('/\s+/', ' ', strtolower(strtr(trim($s), [
                'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
                'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n',
            ])));
        };
        // Fingerprint por palabras ordenadas: "Silva Agustín" == "Agustín Silva"
        $fingerFn = static function(string $s) use ($normFn): string {
            $words = preg_split('/\s+/', $normFn($s), -1, PREG_SPLIT_NO_EMPTY);
            sort($words);
            return implode(' ', $words);
        };

        // Pre-cargar alumnos del año para vincular por nombre (sin importar orden)
        $stmtAl = $db->prepare("
            SELECT a.id, COALESCE(a.nombre_registro, a.nombre_completo) AS nombre
            FROM alumnos a JOIN cursos c ON c.id = a.curso_id
            WHERE c.anio_academico_id = ?
        ");
        $stmtAl->execute([$anioId]);
        $alumnoFingers = [];
        foreach ($stmtAl->fetchAll() as $a) {
            $alumnoFingers[$fingerFn($a['nombre'])] = (int)$a['id'];
        }

        // Pre-cargar registros ya existentes este año, para actualizar en vez de duplicar
        // (si volvés a importar el mismo curso, esto pisa los datos del alumno en vez de
        // crear una fila nueva — y como es UPDATE, no borra los informes de seguimiento
        // ya cargados, que quedan enganchados al mismo registro)
        $stmtExist = $db->prepare("
            SELECT id, alumno_id, grado, seccion, nombre_pdf
            FROM adiversidad_registros WHERE anio_academico_id = ?
        ");
        $stmtExist->execute([$anioId]);
        $existentePorAlumno = [];  // alumno_id => registro_id
        $existentePorFinger = [];  // "grado|seccion|fingerprint(nombre)" => registro_id
        foreach ($stmtExist->fetchAll() as $e) {
            if (!empty($e['alumno_id'])) {
                $existentePorAlumno[(int)$e['alumno_id']] = (int)$e['id'];
            }
            $clave = $e['grado'] . '|' . $e['seccion'] . '|' . $fingerFn($e['nombre_pdf']);
            $existentePorFinger[$clave] = (int)$e['id'];
        }

        $stmtInsert = $db->prepare("
            INSERT INTO adiversidad_registros (anio_academico_id, alumno_id, nombre_pdf, grado, seccion, recomendaciones)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtUpdate = $db->prepare("
            UPDATE adiversidad_registros
            SET alumno_id = ?, nombre_pdf = ?, grado = ?, seccion = ?, recomendaciones = ?
            WHERE id = ?
        ");

        $creados = 0;
        $actualizados = 0;
        foreach ($nombres as $i => $nombre) {
            $nombre  = trim($nombre);
            $grado   = (int)($grados[$i] ?? 0);
            $seccion = strtoupper(trim($secciones[$i] ?? ''));
            $recom   = trim($recoms[$i] ?? '');
            if ($nombre === '' || !$grado || $seccion === '') continue;
            $alumnoId = $alumnoFingers[$fingerFn($nombre)] ?? null;

            $claveFinger = $grado . '|' . $seccion . '|' . $fingerFn($nombre);
            $registroId  = ($alumnoId && isset($existentePorAlumno[$alumnoId]))
                ? $existentePorAlumno[$alumnoId]
                : ($existentePorFinger[$claveFinger] ?? null);

            if ($registroId) {
                $stmtUpdate->execute([$alumnoId, $nombre, $grado, $seccion, $recom, $registroId]);
                $actualizados++;
            } else {
                $stmtInsert->execute([$anioId, $alumnoId, $nombre, $grado, $seccion, $recom]);
                $creados++;
            }
        }

        $partes = [];
        if ($creados)      $partes[] = "{$creados} nuevo" . ($creados === 1 ? '' : 's');
        if ($actualizados) $partes[] = "{$actualizados} actualizado" . ($actualizados === 1 ? '' : 's');
        $this->flash('ok', 'Importación completa: ' . ($partes ? implode(' y ', $partes) : 'sin cambios') . '.');
        $this->redirigir('/adiversidad');
    }

    // ── Parser del PDF ───────────────────────────────────────────────────

    private function parsearTexto(string $texto): array
    {
        // Nivel Medio: 1=Primer, 2=Segundo, 3=Tercer Curso
        // Tercer Ciclo: 7=Séptimo, 8=Octavo, 9=Noveno
        $cursoMap = [
            'PRIMERO' => 1, 'PRIMER'  => 1,
            'SEGUNDO' => 2,
            'TERCERO' => 3, 'TERCER'  => 3,
            'SEPTIMO' => 7, 'OCTAVO'  => 8, 'NOVENO'  => 9,
        ];

        $norm = static function (string $s): string {
            return strtoupper(strtr($s, [
                'É' => 'E', 'é' => 'E', 'Á' => 'A', 'á' => 'A',
                'Ó' => 'O', 'ó' => 'O', 'Ú' => 'U', 'ú' => 'U',
                'Í' => 'I', 'í' => 'I', 'Ñ' => 'N', 'ñ' => 'N',
            ]));
        };

        $ignorarSubstr = [
            'DEPARTAMENTO DE ORIENTACION', 'TERCER CICLO EEB',
            'DOCUMENTO CONFIDENCIAL', 'SAN IGNACIO',
            'PRIMERA ETAPA', 'SEGUNDA ETAPA',
            'ATENCION A LA DIVERSIDAD',
            'OBSERVACION',
            'EN RESPUESTA A', 'LEY 5136', 'PROGRAMA ATENCION',
            'DE IGUAL MANERA', 'LAS INDICACIONES ESTABLECIDAS',
            'SE APLICA TANTO',
        ];

        $grado   = null;
        $seccion = null;
        $alumno  = null;
        $rBuf    = [];
        $lista   = [];

        $guardarAlumno = function () use (&$alumno, &$rBuf, &$lista) {
            if ($alumno !== null) {
                // Merge "Todas" + "las disciplinas" when PDF.js split them across lines
                $merged = [];
                for ($i = 0; $i < count($rBuf); $i++) {
                    if (preg_match('/^Todas$/iu', trim($rBuf[$i]))
                        && isset($rBuf[$i + 1])
                        && preg_match('/^las discip/iu', trim($rBuf[$i + 1]))) {
                        $merged[] = 'Todas las disciplinas';
                        $i++;
                    } else {
                        $merged[] = $rBuf[$i];
                    }
                }
                $alumno['recomendaciones'] = implode("\n", array_filter(array_map('trim', $merged)));
                $lista[] = $alumno;
                $alumno  = null;
                $rBuf    = [];
            }
        };

        // Fix PDF font ligature encoding issues in this document's font:
        //   "<" mid-word = "ti"  (e.g., "par<cipación" → "participación")
        //   uppercase "J" mid-word = "tí" (e.g., "AgusJn" → "Agustín", "MarJn" → "Martín")
        $texto = preg_replace('/([a-záéíóúüñA-ZÁÉÍÓÚÜÑ])<([a-záéíóúüñA-ZÁÉÍÓÚÜÑ])/u', '$1ti$2', $texto);
        $texto = preg_replace('/(^|\s)<([a-záéíóúüñ])/um', '$1ti$2', $texto);
        $texto = preg_replace('/([a-záéíóúüñ])J([a-záéíóúüñ])/u', '$1tí$2', $texto);

        foreach (explode("\n", $texto) as $linea) {
            $trim = trim($linea);
            if ($trim === '') continue;

            $normTrim = $norm($trim);

            // Skip boilerplate
            $skip = false;
            foreach ($ignorarSubstr as $pat) {
                if (str_contains($normTrim, $pat)) { $skip = true; break; }
            }
            if ($skip) continue;

            // Skip table header rows
            if (preg_match('/^Nombres?\s+Recomendaciones?$/iu', $trim)) continue;
            // Skip "NIVEL MEDIO" line (standalone)
            if ($normTrim === 'NIVEL MEDIO') continue;

            // ── Nivel Medio: sección con letra + BATAN/BATIN ──
            // "PRIMERO A BATAN", "SEGUNDO B BATIN", "SEGUNDO CURSO C BATAN"
            if (preg_match('/^(PRIMERO|SEGUNDO|TERCERO|PRIMER|TERCER)\s+(?:CURSO\s+)?([A-D])\s+(BATAN|BATIN)$/', $normTrim, $m)) {
                $guardarAlumno();
                $grado   = $cursoMap[$m[1]] ?? 1;
                $seccion = $m[2] . ' ' . $m[3];   // "A BATAN"
                continue;
            }

            // ── Nivel Medio: encabezado de curso ──
            // "PRIMER CURSO", "SEGUNDO CURSO", "TERCER CURSO"
            if (preg_match('/^(PRIMER(?:O)?|SEGUNDO|TERCER(?:O)?)\s+CURSO$/', $normTrim, $m)) {
                $guardarAlumno();
                $key   = rtrim($m[1], 'O'); // PRIMERO→PRIMER, TERCERO→TERCER
                $grado = $cursoMap[$key] ?? $cursoMap[$m[1]] ?? 1;
                continue;
            }

            // ── Tercer Ciclo: "SEPTIMO GRADO A" ──
            if (preg_match('/^(SEPTIMO|OCTAVO|NOVENO)\s+GRADO\s+([A-Z])$/', $normTrim, $m)) {
                $guardarAlumno();
                $grado   = $cursoMap[$m[1]] ?? 7;
                $seccion = $m[2];
                continue;
            }
            if (preg_match('/^(SEPTIMO|OCTAVO|NOVENO)\s+GRADO$/', $normTrim, $m)) {
                $guardarAlumno();
                $grado   = $cursoMap[$m[1]] ?? 7;
                $seccion = null;
                continue;
            }
            if ($grado >= 7 && $seccion === null && preg_match('/^([A-D])$/', $normTrim, $m)) {
                $seccion = $m[1];
                continue;
            }

            if ($grado === null) continue;

            // ── Entrada de alumno: "1. Nombre Apellido" ──
            if (preg_match('/^(\d+)\.\s+(.+)/u', $trim, $m)) {
                $guardarAlumno();

                $resto  = trim($m[2]);
                $nombre = $resto;
                $priRec = '';

                // Separar nombre de recomendaciones.
                // "Todas" puede venir en la misma línea ("Nombre Todas") o en la siguiente.
                if (preg_match('/^(.{2,}?)\s+\bTodas\b/iu', $resto, $sp)) {
                    $nombre = rtrim($sp[1]);
                    $priRec = ltrim(mb_substr($resto, mb_strlen($sp[1], 'UTF-8'), null, 'UTF-8'));
                } elseif (preg_match('/^(.{3,45}?)\s{2,}(.+)$/u', $resto, $sp)) {
                    // Fallback para pdftotext -layout: 2+ espacios de separador
                    $nombre = rtrim($sp[1]);
                    $priRec = ltrim($sp[2]);
                }

                $alumno = [
                    'grado'   => $grado,
                    'seccion' => $seccion ?? 'A',
                    'nombre'  => $nombre,
                ];
                if ($priRec !== '') $rBuf[] = $priRec;
                continue;
            }

            if ($alumno === null) continue;

            // ── Contenido posterior al alumno ──
            $esBullet = preg_match('/^[•▪\-\*·]/', $trim);
            // "Todas" solo (sin "las") también marca inicio de recomendaciones
            $esClave  = preg_match('/^(Todas\b|las disciplinas|Durante las|Física|Química|Matemát|Contabilidad|Literatura|Inglés|Language|Educ\.)/ui', $trim);

            if (!$esBullet && !$esClave && preg_match('/^(.{1,35}?)\s+[•▪]\s+(.+)$/u', $trim, $sp)) {
                // "Pereira • Verificar que..." → apellido + primer bullet (aunque rBuf tenga contenido)
                $alumno['nombre'] .= ' ' . rtrim($sp[1]);
                $rBuf[] = '• ' . $sp[2];
            } elseif (!$esBullet && !$esClave && empty($rBuf) && mb_strlen($trim) < 50) {
                // Continuación de nombre en línea separada
                $alumno['nombre'] .= ' ' . $trim;
            } else {
                $rBuf[] = $trim;
            }
        }

        $guardarAlumno();
        return $lista;
    }
}
