
<?php

require_once 'connect.php';
require_once 'csrf.php';
require_once 'upload_helper.php';

// Initialize form values
$errors = [];

$resourceTitle = '';
$resourceDescription = '';
$resourceType = 'Documentation';
$resourceLevel = 'Beginner';
$weeksRequired = 4;

// Available options
$typeOptions = ['Documentation', 'Guide', 'Practice'];
$levelOptions = ['Beginner', 'Intermediate', 'Advanced'];

// Check form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify security token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    // Get submitted values
    $resourceTitle = trim($_POST['title'] ?? '');
    $resourceDescription = trim($_POST['description'] ?? '');
    $resourceType = trim($_POST['course_type'] ?? 'Documentation');
    $resourceLevel = trim($_POST['course_level'] ?? 'Beginner');

    $enteredWeeks = trim($_POST['duration_weeks'] ?? '');
    $weeksRequired = filter_var($enteredWeeks, FILTER_VALIDATE_INT);

    // Validate title
    if ($resourceTitle === '' || mb_strlen($resourceTitle) > 150) {
        $errors[] = 'Title is required and must be 150 characters or fewer.';
    }

    // Validate resource type
    if (!in_array($resourceType, $typeOptions, true)) {
        $errors[] = 'Invalid resource type.';
    }

    // Validate course level
    if (!in_array($resourceLevel, $levelOptions, true)) {
        $errors[] = 'Invalid course level.';
    }

    // Validate duration
    if (
        $weeksRequired === false ||
        $weeksRequired < 1 ||
        $weeksRequired > 104
    ) {
        $errors[] = 'Duration must be a whole number between 1 and 104 weeks.';
        $weeksRequired = $enteredWeeks;
    }

    // Handle image upload
    $imageResult = handleImageUpload($_FILES['file'] ?? [], $errors);

    $savedImage = $imageResult['filename'];
    $savedPath = $imageResult['path'];

    // Insert data into database
    if (empty($errors)) {

        try {

            $insertData = $pdo->prepare("
                INSERT INTO MainTable
                (
                    MainTitle,
                    MainDescription,
                    MainImage,
                    CourseType,
                    CourseLevel,
                    DurationWeeks
                )
                VALUES
                (
                    :title,
                    :description,
                    :image,
                    :type,
                    :level,
                    :weeks
                )
            ");

            $insertData->execute([
                'title' => $resourceTitle,
                'description' => $resourceDescription,
                'image' => $savedImage,
                'type' => $resourceType,
                'level' => $resourceLevel,
                'weeks' => (int)$weeksRequired
            ]);

            // Redirect after successful insertion
            header('Location: index.php');
            exit;

        } catch (PDOException $exception) {

            // Remove uploaded image if database insert fails
            if ($savedPath !== null && is_file($savedPath)) {
                @unlink($savedPath);
            }

            error_log($exception->getMessage());

            $errors[] = 'The record could not be saved. Please try again.';
        }

    } elseif ($savedPath !== null && is_file($savedPath)) {

        @unlink($savedPath);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Resource</title>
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
            value="<?= htmlspecialchars((string)$resourceTitle, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
        ><?= htmlspecialchars((string)$resourceDescription, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="course_type">Type</label>

        <select id="course_type" name="course_type">

            <?php foreach ($typeOptions as $option): ?>

                <option
                    value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $resourceType === $option ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="course_level">Level</label>

        <select id="course_level" name="course_level">

            <?php foreach ($levelOptions as $option): ?>

                <option
                    value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $resourceLevel === $option ? 'selected' : '' ?>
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
            value="<?= htmlspecialchars((string)$weeksRequired, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>

        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >

        <button type="submit">Add</button>

        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
