

<?php
require_once 'connect.php';
require_once 'functions.php';

// Read search input
$searchText = isset($_GET['q']) ? trim($_GET['q']) : '';
$selectedLevel = isset($_GET['filter']) ? trim($_GET['filter']) : '';

// Available course levels
$availableLevels = ['Beginner', 'Intermediate', 'Advanced'];

if (!in_array($selectedLevel, $availableLevels, true)) {
    $selectedLevel = '';
}

// Page configuration
$pageNumber = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$limit = 10;

// Prepare SQL conditions
$whereParts = [];
$params = [];

if ($searchText !== '') {
    $escapedText = str_replace(
        ['\\', '%', '_'],
        ['\\\\', '\\%', '\\_'],
        $searchText
    );

    $whereParts[] = "m.MainTitle LIKE :keyword ESCAPE '\\\\'";
    $params['keyword'] = '%' . $escapedText . '%';
}

if ($selectedLevel !== '') {
    $whereParts[] = 'm.CourseLevel = :level';
    $params['level'] = $selectedLevel;
}

// Create WHERE clause
$whereClause = '';

if (!empty($whereParts)) {
    $whereClause = ' WHERE ' . implode(' AND ', $whereParts);
}

// Get total number of records
$tableName = ' FROM MainTable m';

$totalStatement = $pdo->prepare(
    'SELECT COUNT(*)' . $tableName . $whereClause
);

$totalStatement->execute($params);

$totalRecords = (int) $totalStatement->fetchColumn();

$pageCount = max(1, (int) ceil($totalRecords / $limit));

$pageNumber = min($pageNumber, $pageCount);

$offset = ($pageNumber - 1) * $limit;

// Retrieve course records
$sql = '
    SELECT
        m.MainID,
        m.MainTitle,
        m.MainDescription,
        m.MainImage,
        m.CourseType,
        m.CourseLevel,
        m.DurationWeeks
    FROM MainTable m
    ' . $whereClause . '
    ORDER BY m.MainID DESC
    LIMIT :limit OFFSET :offset
';

$statement = $pdo->prepare($sql);

// Bind search and filter values
foreach ($params as $paramName => $paramValue) {
    $statement->bindValue(':' . $paramName, $paramValue, PDO::PARAM_STR);
}

$statement->bindValue(':limit', $limit, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);

$statement->execute();

$courseList = $statement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Resources</title>
</head>

<body>

    <a href="add.php">Add MainTable</a>

    <form method="GET" action="index.php">

        <input
            type="search"
            name="q"
            placeholder="Search"
            value="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>"
        >

        <select name="filter">

            <option value="">All</option>

            <?php foreach ($availableLevels as $courseLevel): ?>

                <option
                    value="<?= htmlspecialchars($courseLevel, ENT_QUOTES, 'UTF-8') ?>"
                    <?= ($selectedLevel == $courseLevel) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($courseLevel, ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Search</button>

        <a href="index.php">Reset</a>

    </form>

    <section class="resource-grid">

        <?php if (empty($courseList)): ?>

            <p>No records found.</p>

        <?php else: ?>

            <?php foreach ($courseList as $courseItem): ?>

                <?= renderCourseCard($courseItem) ?>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <?php if ($pageCount > 1): ?>

        <nav class="pagination" aria-label="Pagination">

            <?php for ($page = 1; $page <= $pageCount; $page++): ?>

                <?php
                $urlParameters = ['page' => $page];

                if ($searchText !== '') {
                    $urlParameters['q'] = $searchText;
                }

                if ($selectedLevel !== '') {
                    $urlParameters['filter'] = $selectedLevel;
                }

                $link = 'index.php?' . http_build_query($urlParameters);

                $currentAttribute = ($page == $pageNumber)
                    ? ' aria-current="page"'
                    : '';
                ?>

                <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>"<?= $currentAttribute ?>>
                    <?= $page ?>
                </a>

            <?php endfor; ?>

        </nav>

    <?php endif; ?>

</body>
</html>
