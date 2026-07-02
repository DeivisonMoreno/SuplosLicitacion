<?php

declare(strict_types=1);

namespace App;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OfertaController
{
    public function index(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = (int) ($_GET['per_page'] ?? 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($page < 1) {
            $page = 1;
        }

        $query = Oferta::with('actividad');

        if (!empty($_GET['consecutivo'])) {
            $query->where('consecutivo', 'like', '%' . $_GET['consecutivo'] . '%');
        }
        if (!empty($_GET['objeto'])) {
            $query->where('objeto', 'like', '%' . $_GET['objeto'] . '%');
        }
        if (!empty($_GET['descripcion'])) {
            $query->where('descripcion', 'like', '%' . $_GET['descripcion'] . '%');
        }

        $total = $query->count();
        $items = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        foreach ($items as $oferta) {
            $this->sincronizarEstado($oferta);
        }

        echo json_encode([
            'data' => $items,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    public function store(): void
    {
        $input = $this->getJsonInput();

        $errors = $this->validateOferta($input);
        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['errors' => $errors]);
            return;
        }

        $consecutivo = Oferta::generarConsecutivo();

        $oferta = Oferta::create([
            'consecutivo' => $consecutivo,
            'objeto' => $input['objeto'],
            'descripcion' => $input['descripcion'],
            'fecha_inicio' => $input['fecha_inicio'],
            'fecha_cierre' => $input['fecha_cierre'],
            'hora_inicio' => $input['hora_inicio'],
            'hora_cierre' => $input['hora_cierre'],
            'presupuesto' => $input['presupuesto'],
            'moneda' => $input['moneda'],
            'actividad_id' => $input['actividad_id'],
            'estado' => $input['estado'] ?? 'Activa',
        ]);

        http_response_code(201);
        echo json_encode($oferta->load('actividad'));
    }

    public function show(int $id): void
    {
        $oferta = Oferta::with(['actividad', 'documentos'])->find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }
        $this->sincronizarEstado($oferta);
        echo json_encode($oferta);
    }

    public function cancelar(int $id): void
    {
        $oferta = Oferta::find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }

        if (strtolower((string) $oferta->estado) === 'cancelada') {
            http_response_code(422);
            echo json_encode(['errors' => ['estado' => ['La oferta ya esta cancelada.']]]);
            return;
        }

        $oferta->estado = 'Cancelada';
        $oferta->save();

        echo json_encode($oferta->load('actividad'));
    }

    public function update(int $id): void
    {
        $oferta = Oferta::find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }

        if ($oferta->documentos()->count() === 0) {
            http_response_code(422);
            echo json_encode(['errors' => ['documentos' => ['Debe existir al menos un documento para editar la oferta.']]]);
            return;
        }

        $input = $this->getJsonInput();
        $errors = $this->validateOferta($input);
        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['errors' => $errors]);
            return;
        }

        $oferta->update([
            'objeto' => $input['objeto'],
            'descripcion' => $input['descripcion'],
            'fecha_inicio' => $input['fecha_inicio'],
            'fecha_cierre' => $input['fecha_cierre'],
            'hora_inicio' => $input['hora_inicio'],
            'hora_cierre' => $input['hora_cierre'],
            'presupuesto' => $input['presupuesto'],
            'moneda' => $input['moneda'],
            'actividad_id' => $input['actividad_id'],
            'estado' => $input['estado'] ?? $oferta->estado,
        ]);

        echo json_encode($oferta->load('actividad'));
    }

    public function destroy(int $id): void
    {
        $oferta = Oferta::find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }

        foreach ($oferta->documentos as $doc) {
            $fullPath = __DIR__ . '/../uploads/' . $doc->archivo;
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }

        $oferta->documentos()->delete();
        $oferta->delete();

        echo json_encode(['message' => 'Oferta eliminada correctamente']);
    }

    public function uploadDocumento(int $id): void
    {
        $oferta = Oferta::find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }

        $titulo = $_POST['titulo'] ?? '';
        $descripcion = $_POST['descripcion'] ?? '';

        if (empty($titulo)) {
            http_response_code(422);
            echo json_encode(['errors' => ['titulo' => ['El titulo es requerido.']]]);
            return;
        }
        if (mb_strlen($titulo) > 100) {
            http_response_code(422);
            echo json_encode(['errors' => ['titulo' => ['El titulo no puede exceder 100 caracteres.']]]);
            return;
        }
        if (mb_strlen($descripcion) > 200) {
            http_response_code(422);
            echo json_encode(['errors' => ['descripcion' => ['La descripcion no puede exceder 200 caracteres.']]]);
            return;
        }

        if (empty($_FILES['archivo'])) {
            http_response_code(422);
            echo json_encode(['errors' => ['archivo' => ['El archivo es requerido.']]]);
            return;
        }

        $file = $_FILES['archivo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(422);
            echo json_encode(['errors' => ['archivo' => ['Error al subir el archivo.']]]);
            return;
        }

        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            http_response_code(422);
            echo json_encode(['errors' => ['archivo' => ['El archivo excede el tamano maximo de 10MB.']]]);
            return;
        }

        $allowedExtensions = ['pdf', 'zip'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            http_response_code(422);
            echo json_encode(['errors' => ['archivo' => ['Solo se permiten archivos PDF o ZIP.']]]);
            return;
        }

        $allowedMimes = [
            'application/pdf',
            'application/zip',
            'application/x-zip-compressed',
            'multipart/x-zip',
        ];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $allowedMimes, true)) {
            http_response_code(422);
            echo json_encode(['errors' => ['archivo' => ['Tipo de archivo no permitido.']]]);
            return;
        }

        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = sprintf('%d_%s_%s', $id, uniqid(), basename($file['name']));
        $destination = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            http_response_code(500);
            echo json_encode(['errors' => ['archivo' => ['No se pudo guardar el archivo.']]]);
            return;
        }

        $doc = OfertaDocumento::create([
            'licitacion_id' => $id,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'archivo' => $filename,
        ]);

        http_response_code(201);
        echo json_encode($doc);
    }

    public function downloadDocumento(int $docId): void
    {
        $doc = OfertaDocumento::find($docId);
        if (!$doc) {
            http_response_code(404);
            echo json_encode(['message' => 'Documento no encontrado']);
            return;
        }

        $filePath = __DIR__ . '/../uploads/' . $doc->archivo;
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo json_encode(['message' => 'Archivo no encontrado en el servidor']);
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($filePath);

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename($doc->archivo) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    public function listarDocumentos(int $id): void
    {
        $oferta = Oferta::find($id);
        if (!$oferta) {
            http_response_code(404);
            echo json_encode(['message' => 'Oferta no encontrada']);
            return;
        }
        echo json_encode($oferta->documentos);
    }

    public function exportExcel(): void
    {
        $query = Oferta::select([
            'consecutivo',
            'objeto',
            'descripcion',
            'fecha_inicio',
            'fecha_cierre',
            'estado',
        ]);

        if (!empty($_GET['consecutivo'])) {
            $query->where('consecutivo', 'like', '%' . $_GET['consecutivo'] . '%');
        }
        if (!empty($_GET['objeto'])) {
            $query->where('objeto', 'like', '%' . $_GET['objeto'] . '%');
        }
        if (!empty($_GET['descripcion'])) {
            $query->where('descripcion', 'like', '%' . $_GET['descripcion'] . '%');
        }

        $ofertas = $query->orderBy('id', 'desc')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['Consecutivo', 'Objeto', 'Descripcion', 'Fecha Inicio', 'Fecha Cierre', 'Estado'];
        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValue([$col, 1], $header);
            $col++;
        }

        $row = 2;
        foreach ($ofertas as $oferta) {
            $sheet->setCellValue([1, $row], $oferta->consecutivo);
            $sheet->setCellValue([2, $row], $oferta->objeto);
            $sheet->setCellValue([3, $row], $oferta->descripcion);
            $sheet->setCellValue([4, $row], $oferta->fecha_inicio);
            $sheet->setCellValue([5, $row], $oferta->fecha_cierre);
            $sheet->setCellValue([6, $row], $oferta->estado);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'ofertas_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function actividades(): void
    {
        $actividades = Actividad::all();
        echo json_encode($actividades);
    }

    public function segmentos(): void
    {
        $segmentos = Actividad::selectRaw('codigo_segmento, MIN(segmento) as segmento')
            ->groupBy('codigo_segmento', 'segmento')
            ->orderBy('segmento')
            ->get();
        echo json_encode($segmentos);
    }

    public function familias(): void
    {
        $codigoSegmento = $_GET['codigo_segmento'] ?? null;
        $query = Actividad::selectRaw('codigo_familia, MIN(familia) as familia')
            ->groupBy('codigo_familia', 'familia')
            ->orderBy('familia');
        if ($codigoSegmento !== null && $codigoSegmento !== '') {
            $query->where('codigo_segmento', $codigoSegmento);
        }
        echo json_encode($query->get());
    }

    public function clases(): void
    {
        $codigoFamilia = $_GET['codigo_familia'] ?? null;
        $query = Actividad::selectRaw('codigo_clase, MIN(clase) as clase')
            ->groupBy('codigo_clase', 'clase')
            ->orderBy('clase');
        if ($codigoFamilia !== null && $codigoFamilia !== '') {
            $query->where('codigo_familia', $codigoFamilia);
        }
        echo json_encode($query->get());
    }

    public function productos(): void
    {
        $codigoClase = $_GET['codigo_clase'] ?? null;
        $query = Actividad::select('id', 'codigo_producto', 'producto')
            ->orderBy('producto');
        if ($codigoClase !== null && $codigoClase !== '') {
            $query->where('codigo_clase', $codigoClase);
        }
        echo json_encode($query->get());
    }

    private function sincronizarEstado($oferta): void
    {
        if (strtolower((string) $oferta->estado) !== 'activa' && strtolower((string) $oferta->estado) !== 'activo') {
            return;
        }

        $hoy = date('Y-m-d');
        if (!empty($oferta->fecha_cierre) && $oferta->fecha_cierre < $hoy) {
            $oferta->estado = 'Cerrada';
            $oferta->save();
        }
    }

    private function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        return json_decode($raw, true) ?? [];
    }

    private function validateOferta(array $input): array
    {
        $errors = [];

        $required = ['objeto', 'descripcion', 'fecha_inicio', 'fecha_cierre', 'hora_inicio', 'hora_cierre', 'presupuesto', 'moneda', 'actividad_id'];
        foreach ($required as $field) {
            if (!isset($input[$field]) || $input[$field] === '' || $input[$field] === null) {
                $errors[$field][] = "El campo {$field} es requerido.";
            }
        }

        if (isset($input['objeto']) && mb_strlen((string) $input['objeto']) > 150) {
            $errors['objeto'][] = 'El objeto no puede exceder 150 caracteres.';
        }
        if (isset($input['descripcion']) && mb_strlen((string) $input['descripcion']) > 400) {
            $errors['descripcion'][] = 'La descripcion no puede exceder 400 caracteres.';
        }

        if (isset($input['fecha_inicio']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $input['fecha_inicio'])) {
            $errors['fecha_inicio'][] = 'Formato de fecha inicio invalido (YYYY-MM-DD).';
        }
        if (isset($input['fecha_cierre']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $input['fecha_cierre'])) {
            $errors['fecha_cierre'][] = 'Formato de fecha cierre invalido (YYYY-MM-DD).';
        }
        if (isset($input['hora_inicio']) && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string) $input['hora_inicio'])) {
            $errors['hora_inicio'][] = 'Formato de hora inicio invalido (HH:MM o HH:MM:SS).';
        }
        if (isset($input['hora_cierre']) && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string) $input['hora_cierre'])) {
            $errors['hora_cierre'][] = 'Formato de hora cierre invalido (HH:MM o HH:MM:SS).';
        }

        if (!empty($input['fecha_inicio']) && !empty($input['fecha_cierre']) && empty($errors['fecha_inicio']) && empty($errors['fecha_cierre'])) {
            $fi = strtotime((string) $input['fecha_inicio']);
            $fc = strtotime((string) $input['fecha_cierre']);
            if ($fi && $fc) {
                if ($fi > $fc) {
                    $errors['fecha_cierre'][] = 'La fecha de cierre debe ser mayor o igual a la fecha de inicio.';
                } elseif ($fi === $fc) {
                    $hi = strtotime((string) ($input['hora_inicio'] ?? '00:00'));
                    $hc = strtotime((string) ($input['hora_cierre'] ?? '00:00'));
                    if ($hi && $hc && $hi >= $hc) {
                        $errors['hora_cierre'][] = 'La hora de cierre debe ser mayor a la hora de inicio cuando las fechas son iguales.';
                    }
                }
            }
        }

        if (isset($input['presupuesto'])) {
            if (!is_numeric($input['presupuesto']) || (float) $input['presupuesto'] <= 0) {
                $errors['presupuesto'][] = 'El presupuesto debe ser un numero mayor a 0.';
            }
        }

        if (isset($input['moneda']) && !in_array((string) $input['moneda'], ['COP', 'USD', 'EUR'], true)) {
            $errors['moneda'][] = 'La moneda debe ser COP, USD o EUR.';
        }

        if (isset($input['actividad_id'])) {
            if (!Actividad::where('id', $input['actividad_id'])->exists()) {
                $errors['actividad_id'][] = 'La actividad seleccionada no existe.';
            }
        }

        return $errors;
    }
}
