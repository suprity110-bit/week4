
<?php

// Upload and validate course image
function handleImageUpload(array $uploadedFile, array &$errors): array
{
    $uploadResult = [
        'filename' => null,
        'path' => null
    ];

    // Check whether a file was selected
    if (
        empty($uploadedFile) ||
        !isset($uploadedFile['error']) ||
        $uploadedFile['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return $uploadResult;
    }

    // Check upload status
    if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The upload failed. Please try again.';
        return $uploadResult;
    }

    // Maximum allowed file size: 2 MB
    $fileLimit = 2 * 1024 * 1024;

    if (($uploadedFile['size'] ?? 0) > $fileLimit) {
        $errors[] = 'File is too large (maximum 2 MB).';
        return $uploadResult;
    }

    // Accepted image formats
    $imageFormats = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    // Identify actual file type
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $fileType = $fileInfo->file($uploadedFile['tmp_name']);

    if (!is_string($fileType) || !array_key_exists($fileType, $imageFormats)) {
        $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
        return $uploadResult;
    }

    // Verify that the file is a valid image
    if (getimagesize($uploadedFile['tmp_name']) === false) {
        $errors[] = 'Uploaded file is not a valid image.';
        return $uploadResult;
    }

    // Create uploads folder if it does not exist
    $folderPath = __DIR__ . '/uploads';

    if (
        !is_dir($folderPath) &&
        !mkdir($folderPath, 0755, true) &&
        !is_dir($folderPath)
    ) {
        $errors[] = 'Upload directory is unavailable.';
        return $uploadResult;
    }

    // Generate a unique filename
    $newFileName = bin2hex(random_bytes(16)) . '.' . $imageFormats[$fileType];

    $destination = $folderPath . '/' . $newFileName;

    // Move uploaded image to destination
    if (!move_uploaded_file($uploadedFile['tmp_name'], $destination)) {
        $errors[] = 'The image could not be saved.';
        return $uploadResult;
    }

    return [
        'filename' => $newFileName,
        'path' => $destination
    ];
}


// Delete an existing uploaded image
function deleteUploadedImage(?string $imageName): void
{
    // Check filename
    if ($imageName === null || $imageName === '') {
        return;
    }

    // Get safe filename
    $cleanName = basename($imageName);

    $directory = realpath(__DIR__ . '/uploads');

    if ($directory === false) {
        return;
    }

    // Find image location
    $imagePath = realpath($directory . '/' . $cleanName);

    // Confirm image is inside uploads directory
    if (
        $imagePath !== false &&
        str_starts_with(
            $imagePath,
            $directory . DIRECTORY_SEPARATOR
        ) &&
        is_file($imagePath)
    ) {
        @unlink($imagePath);
    }
}
