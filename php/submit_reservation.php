<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Determines whether the client expects a JSON response.
 */
function expectsJsonResponse(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return stripos($accept, 'application/json') !== false
        || strcasecmp($requestedWith, 'XMLHttpRequest') === 0;
}

/**
 * Sends a JSON or HTML response and terminates execution.
 *
 * @param array<string, string> $errors
 */
function sendResponse(int $statusCode, bool $success, string $message, ?int $reservationId = null, array $errors = []): void
{
    http_response_code($statusCode);

    if (expectsJsonResponse()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'reservationId' => $reservationId,
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    $safeTitle = $success ? 'Reservation Confirmed' : 'Reservation Error';
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $statusClass = $success ? 'success' : 'error';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $safeTitle; ?> | Mama Njeri's Kitchen</title>
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../html/index.html#home">
        <strong>MAMA NJERI'S</strong><span>TRADITIONAL KITCHEN</span>
      </a>
    </div>
  </header>
  <main>
    <section class="reservation">
      <div class="container">
        <div class="info-panel" style="max-width: 680px; margin: 0 auto;">
          <h2><?php echo $safeTitle; ?></h2>
          <div class="form-status <?php echo $statusClass; ?>" style="display: block;">
            <?php echo $safeMessage; ?>
            <?php if ($reservationId !== null): ?>
              (Reference #<?php echo (int) $reservationId; ?>)
            <?php endif; ?>
          </div>
          <?php if (!empty($errors)): ?>
            <ul style="margin: 16px 0 16px 20px; color: #9e2a2b;">
              <?php foreach ($errors as $errorText): ?>
                <li><?php echo htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8'); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <p style="margin-top: 20px;">
            <a class="button" href="../html/index.html#reservation">Back to Mama Njeri's Kitchen</a>
          </p>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
    <?php
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sendResponse(405, false, 'Invalid request method. Please submit the reservation form.');
}

$fullName = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$reservationDate = trim((string) ($_POST['date'] ?? ''));
$guestsRaw = trim((string) ($_POST['guests'] ?? ''));
$preferredMeal = trim((string) ($_POST['meal'] ?? ''));
$specialRequests = trim((string) ($_POST['requests'] ?? ''));

$errors = [];

if ($fullName === '' || mb_strlen($fullName) < 2) {
    $errors['name'] = 'Please enter your full name (at least 2 characters).';
} elseif (mb_strlen($fullName) > 120) {
    $errors['name'] = 'Full name must not exceed 120 characters.';
} elseif (!preg_match("/^[a-zA-Z\s.'-]+$/u", $fullName)) {
    $errors['name'] = 'Full name contains invalid characters.';
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
} elseif (mb_strlen($email) > 160) {
    $errors['email'] = 'Email address must not exceed 160 characters.';
}

$phoneDigits = preg_replace('/[\s\-()+]/', '', $phone) ?? '';
if ($phone === '' || !preg_match('/^\d{9,15}$/', $phoneDigits)) {
    $errors['phone'] = 'Please enter a valid telephone number (9 to 15 digits).';
} elseif (mb_strlen($phone) > 30) {
    $errors['phone'] = 'Telephone number must not exceed 30 characters.';
}

$dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $reservationDate);
$dateValid = $dateObj !== false && $dateObj->format('Y-m-d') === $reservationDate;
$today = new DateTimeImmutable('today');

if (!$dateValid) {
    $errors['date'] = 'Please enter a valid reservation date.';
} elseif ($dateObj < $today) {
    $errors['date'] = 'Reservation date cannot be in the past.';
}

$guests = filter_var($guestsRaw, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 30],
]);
if ($guests === false) {
    $errors['guests'] = 'Number of guests must be a whole number between 1 and 30.';
}

$allowedMeals = [
    '',
    'Nyama Choma',
    'Ugali & Beef',
    'Chicken Pilau',
    'Chapati & Beans',
    'Githeri',
    'Mukimo',
    'Family Weekend Combo',
    'Other',
];
if (!in_array($preferredMeal, $allowedMeals, true)) {
    $errors['meal'] = 'Please choose a valid meal option.';
}

if (mb_strlen($specialRequests) > 500) {
    $errors['requests'] = 'Special requests must not exceed 500 characters.';
}

if (!empty($errors)) {
    sendResponse(422, false, 'Please correct the highlighted reservation fields.', null, $errors);
}

$mealValue = $preferredMeal !== '' ? $preferredMeal : null;
$requestsValue = $specialRequests !== '' ? $specialRequests : null;

try {
    $conn = getDbConnection();
    $stmt = $conn->prepare(
        'INSERT INTO reservations (full_name, email, phone, reservation_date, guests, preferred_meal, special_requests)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssiss',
        $fullName,
        $email,
        $phone,
        $reservationDate,
        $guests,
        $mealValue,
        $requestsValue
    );
    $stmt->execute();

    $reservationId = (int) $conn->insert_id;
    $stmt->close();
    $conn->close();

    sendResponse(
        201,
        true,
        "Asante, {$fullName}! Your table for {$guests} on {$reservationDate} has been reserved.",
        $reservationId
    );
} catch (Throwable $e) {
    error_log('Reservation error: ' . $e->getMessage());
    sendResponse(500, false, 'Unable to save your reservation right now. Please ensure MySQL is running.');
}
