
<?php
require_once 'connect.php';
require_once 'csrf.php';
require_once 'upload_helper.php';

// Get record ID
$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$recordId || $recordId < 1) {
    header('Location: index.php');
    exit;
}

// Find existing record
$query = $pdo->prepare("
    SELECT MainID, MainTitle, MainDescription, MainImage,
           CourseType, CourseLevel, DurationWeeks
    FROM MainTable
    WHERE MainID = :recordId
");

$query->execute(['recordId' => $recordId]);
$course = $query->fetch();

if (!$course) {
    http_response_code(404);
    exit('Record not found.');
}

// Existing values
$title = $course['MainTitle'];
$description = $course['MainDescription'] ?? '';
$type = $course['CourseType'] ?? 'Documentation';
$level = $course['CourseLevel'] ?? 'Beginner';
$weeks = (int)($course['DurationWeeks'] ?? 4);

$errors = [];

$types = ['Documentation', 'Guide', 'Practice'];
$levels = ['Beginner', 'Intermediate', 'Advanced'];

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = trim($_POST['course_type'] ?? 'Documentation');
    $level = trim($_POST['course_level'] ?? 'Beginner');

    $inputWeeks = trim($_POST['duration_weeks'] ?? '');
    $weeks = filter_var($inputWeeks, FILTER_VALIDATE_INT);

    // Validate title
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must be 150 characters or fewer.';
    }

    // Validate type
    if (!in_array($type, $types, true)) {
        $errors[] = 'Invalid resource type.';
    }

    // Validate level
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Invalid course level.';
    }

    // Validate duration
    if ($weeks === false || $weeks < 1 || $weeks > 104) {
        $errors[] = 'Duration must be a whole number between 1 and 104 weeks.';
        $weeks = $inputWeeks;
    }

    // Upload image
    $image = handleImageUpload($_FILES['file'] ?? [], $errors);

    $newImage = $image['filename'];
    $newPath = $image['path'];

    if (empty($errors)) {

        try {

            $update = $pdo->prepare("
                UPDATE MainTable
                SET
                    MainTitle = :title,
                    MainDescription = :description,
                    CourseType = :type,
                    CourseLevel = :level,
                    DurationWeeks = :weeks,
                    MainImage = COALESCE(:image, MainImage)
                WHERE MainID = :id
            ");

            $update->execute([
                'title' => $title,
                'description' => $description,
                'type' => $type,
                'level' => $level,
                'weeks' => (int)$weeks,
                'image' => $newImage,
                'id' => $recordId
            ]);

            // Remove old image if a new one was uploaded
            if ($newImage !== null && !empty($course['MainImage'])) {
                deleteUploadedImage($course['MainImage']);
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $exception) {

            if ($newPath !== null && is_file($newPath)) {
                @unlink($newPath);
            }

            error_log($exception->getMessage());

            $errors[] = 'The record could not be saved. Please try again.';
        }

    } elseif ($newPath !== null && is_file($newPath)) {

        @unlink($newPath);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Resource</title>
</head>

<body>

    <?php if (!empty($errors)): ?>

        <ul class="errors">

            <?php foreach ($errors as $message): ?>

                <li>
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="title">Title</label>

        <input
            type="text"
            id="title"
            name="title"
            value="<?= htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
        ><?= htmlspecialchars((string)$description, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="course_type">Type</label>

        <select id="course_type" name="course_type">

            <?php foreach ($types as $option): ?>

                <option
                    value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $type === $option ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="course_level">Level</label>

        <select id="course_level" name="course_level">

            <?php foreach ($levels as $option): ?>

                <option
                    value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $level === $option ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="duration_weeks">Duration (weeks)</label>

        <input
            type="number"
            id="duration_weeks"
            name="duration_weeks"
            min="1"
            max="104"
            value="<?= htmlspecialchars((string)$weeks, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>

        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >

        <button type="submit">Save changes</button>

        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
