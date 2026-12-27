
<?php

require_once 'connect.php';
require_once 'csrf.php';
require_once 'upload_helper.php';

// Get ID from URL
$resourceId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

// Check valid ID
if ($resourceId === false || $resourceId < 1) {
    header('Location: index.php');
    exit;
}

// Get resource information
$findRecord = $pdo->prepare("
    SELECT MainID, MainTitle, MainImage
    FROM MainTable
    WHERE MainID = :resourceId
");

$findRecord->execute([
    'resourceId' => $resourceId
]);

$resource = $findRecord->fetch();

// Check whether record exists
if (!$resource) {
    http_response_code(404);
    exit('Record not found.');
}

$message = '';

// Process delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

        $message = 'Invalid form submission. Please refresh and try again.';

    } else {

        try {

            // Delete selected record
            $deleteQuery = $pdo->prepare("
                DELETE FROM MainTable
                WHERE MainID = :resourceId
            ");

            $deleteQuery->execute([
                'resourceId' => $resourceId
            ]);

            // Delete associated image
            deleteUploadedImage($resource['MainImage'] ?? null);

            // Return to main page
            header('Location: index.php');
            exit;

        } catch (PDOException $exception) {

            error_log($exception->getMessage());

            $message = 'This record could not be deleted.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Delete Resource</title>
</head>

<body>

    <?php if ($message !== ''): ?>

        <p class="error">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php endif; ?>

    <p>
        Are you sure you want to delete

        <strong>
            <?= htmlspecialchars($resource['MainTitle'], ENT_QUOTES, 'UTF-8') ?>
        </strong>?
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">Yes, delete</button>

        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
