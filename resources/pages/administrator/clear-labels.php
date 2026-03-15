<?php
// Script to delete all files and folders in the labels directory
// Access this file through: http://localhost/attendance-system/clear-labels

$labelsDir = __DIR__ . "/../../labels/";

if (!is_dir($labelsDir)) {
    die("Labels directory does not exist: " . $labelsDir);
}

function deleteDirectory($dir) {
    if (!file_exists($dir)) {
        return true;
    }
    if (!is_dir($dir)) {
        return unlink($dir);
    }
    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..') {
            continue;
        }
        if (!deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
            return false;
        }
    }
    return rmdir($dir);
}

$deleted = [];
$errors = [];

if ($handle = opendir($labelsDir)) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry != "." && $entry != "..") {
            $path = $labelsDir . $entry;
            if (deleteDirectory($path)) {
                $deleted[] = $entry;
            } else {
                $errors[] = $entry;
            }
        }
    }
    closedir($handle);
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Clear Labels Directory</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>Clear Labels Directory</h1>
    
    <?php if (!empty($deleted)): ?>
        <div class="info">
            <h2 class="success">Successfully Deleted:</h2>
            <ul>
                <?php foreach ($deleted as $item): ?>
                    <li><?php echo htmlspecialchars($item); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <div class="info">
            <h2 class="error">Errors (Could not delete):</h2>
            <ul>
                <?php foreach ($errors as $item): ?>
                    <li><?php echo htmlspecialchars($item); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (empty($deleted) && empty($errors)): ?>
        <p class="info">Labels directory is already empty.</p>
    <?php endif; ?>
    
    <p><a href="manage-students">Back to Manage Students</a></p>
</body>
</html>
