
<?php

function formatDuration(int $numberOfWeeks): string
{
    return ($numberOfWeeks > 1)
        ? $numberOfWeeks . ' weeks'
        : '1 week';
}

function renderCourseCard(array $courseData): string
{
    $courseId = (int)$courseData['MainID'];

    $courseName = htmlspecialchars(
        $courseData['MainTitle'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $courseInfo = htmlspecialchars(
        $courseData['MainDescription'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $resourceType = htmlspecialchars(
        $courseData['CourseType'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $difficulty = htmlspecialchars(
        $courseData['CourseLevel'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $timeRequired = htmlspecialchars(
        formatDuration((int)($courseData['DurationWeeks'] ?? 0)),
        ENT_QUOTES,
        'UTF-8'
    );

    // Display image if available
    $courseImage = '';

    if (isset($courseData['MainImage']) && $courseData['MainImage'] !== '') {

        $fileName = basename((string)$courseData['MainImage']);

        $imageSource = 'uploads/' . rawurlencode($fileName);

        $courseImage = '<img src="' .
            htmlspecialchars($imageSource, ENT_QUOTES, 'UTF-8') .
            '" alt="' . $courseName .
            '" class="course-img">';
    }

    // Generate HTML card
    $html = '
    <article class="card">

        ' . $courseImage . '

        <div class="card-meta">

            <span class="badge badge-type">' . $resourceType . '</span>

            <span class="badge badge-level">' . $difficulty . '</span>

            <span class="duration-pill">' . $timeRequired . '</span>

        </div>

        <h3>' . $courseName . '</h3>

        <p>' . $courseInfo . '</p>

        <a href="edit.php?id=' . $courseId . '">Edit</a>

        <a href="delete.php?id=' . $courseId . '">Delete</a>

    </article>';

    return $html;
}
