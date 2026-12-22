<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        case 'get': {
            $id = (int) ($_GET['id'] ?? 0);
            $stmt = db()->prepare("SELECT * FROM template_fields WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('Field tidak ditemukan.');
            echo json_encode($row);
            break;
        }

        case 'create': {
            $templateId = (int) ($_POST['template_id'] ?? 0);
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['field_key'] ?? '');
            if ($key === '') throw new RuntimeException('Nama field wajib diisi (huruf/angka/underscore saja).');

            $stmt = db()->prepare(
                "INSERT INTO template_fields (template_id, field_key, pos_x, pos_y, font_size, font_color, font_family, align, max_width)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $templateId,
                $key,
                (float) $_POST['pos_x'],
                (float) $_POST['pos_y'],
                (int) $_POST['font_size'],
                $_POST['font_color'],
                font_key($_POST['font_family'] ?? null),
                $_POST['align'],
                (float) $_POST['max_width'],
            ]);
            echo json_encode(['ok' => true, 'id' => db()->lastInsertId()]);
            break;
        }

        case 'update': {
            $id = (int) ($_POST['field_id'] ?? 0);
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['field_key'] ?? '');
            if ($key === '') throw new RuntimeException('Nama field wajib diisi.');

            $stmt = db()->prepare(
                "UPDATE template_fields SET field_key=?, pos_x=?, pos_y=?, font_size=?, font_color=?, font_family=?, align=?, max_width=? WHERE id=?"
            );
            $stmt->execute([
                $key,
                (float) $_POST['pos_x'],
                (float) $_POST['pos_y'],
                (int) $_POST['font_size'],
                $_POST['font_color'],
                font_key($_POST['font_family'] ?? null),
                $_POST['align'],
                (float) $_POST['max_width'],
                $id,
            ]);
            echo json_encode(['ok' => true]);
            break;
        }

        case 'move': {
            $id = (int) ($_POST['field_id'] ?? 0);
            $stmt = db()->prepare("UPDATE template_fields SET pos_x=?, pos_y=? WHERE id=?");
            $stmt->execute([(float) $_POST['pos_x'], (float) $_POST['pos_y'], $id]);
            echo json_encode(['ok' => true]);
            break;
        }

        case 'delete': {
            $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
            $stmt = db()->prepare("DELETE FROM template_fields WHERE id=?");
            $stmt->execute([$id]);
            echo json_encode(['ok' => true]);
            break;
        }

        default:
            throw new RuntimeException('Aksi tidak dikenal.');
    }
} catch (Throwable $ex) {
    http_response_code(400);
    echo json_encode(['error' => $ex->getMessage()]);
}
