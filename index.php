<?php
// ****************************
// FILE NAME: index.php
// ****************************
// PURPOSE:
// Single entry point for the expense-log-php application. Serves the
// HTML document and handles JSON API requests from app.js. Reads and
// writes the expense data file in JSON format. Performs authoritative
// server-side validation of all incoming input. Uses file locking
// when writing to prevent data corruption.
// ****************************

// Assumptions (documented, adjustable):
//   Data file path is data/expenses.json relative to this file.
//   Allowed categories are listed in $ALLOWED_CATEGORIES.
//   Note length limit is 200 characters.
//   Amount must be strictly greater than zero.

declare(strict_types=1);

// Allowed categories. Adjust as needed.
$ALLOWED_CATEGORIES = [
    'Food',
    'Transport',
    'Housing',
    'Utilities',
    'Health',
    'Other'
];

// Note length limit in characters.
const NOTE_MAX_LENGTH = 200;

// Data file path. Created if missing.
$DATA_DIR = __DIR__ . '/data';
$DATA_FILE = $DATA_DIR . '/expenses.json';

// If the request is an API call, handle it and exit.
// API calls use the query string parameter action.
if (isset($_GET['action']))
{
    handle_api($_GET['action'], $DATA_FILE, $DATA_DIR,
        $ALLOWED_CATEGORIES);
    exit;
}

// Otherwise, serve the HTML document.
serve_html($ALLOWED_CATEGORIES);
exit;

// ---------------------------------------------------------------------
// API handling
// ---------------------------------------------------------------------

function handle_api(string $action, string $data_file,
    string $data_dir, array $allowed_categories): void
{
    // All API responses are JSON.
    header('Content-Type: application/json; charset=utf-8');

    try
    {
        switch ($action)
        {
            case 'list':
                $records = read_records($data_file);
                echo json_encode([
                    'ok' => true,
                    'records' => $records
                ]);
                return;

            case 'add':
                add_record($data_file, $data_dir,
                    $allowed_categories);
                return;

            case 'delete':
                delete_record($data_file);
                return;

            default:
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Unknown action.'
                ]);
                return;
        }
    }
    catch (Throwable $e)
    {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'Server error while processing request.'
        ]);
        return;
    }
}

// Read the JSON data file into an array of records.
// Returns an empty array if the file does not exist or is empty.
function read_records(string $data_file): array
{
    if (!file_exists($data_file))
    {
        return [];
    }

    $raw = file_get_contents($data_file);

    if ($raw === false || trim($raw) === '')
    {
        return [];
    }

    $decoded = json_decode($raw, true);

    if (!is_array($decoded))
    {
        return [];
    }

    return $decoded;
}

// Write the records array back to the data file using locking.
// Returns true on success, false on failure.
function write_records(string $data_file, array $records): bool
{
    $json = json_encode($records,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($json === false)
    {
        return false;
    }

    $result = file_put_contents($data_file, $json, LOCK_EX);

    return $result !== false;
}

// Validate and append a new record from the POST body.
function add_record(string $data_file, string $data_dir,
    array $allowed_categories): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input))
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Invalid request body.'
        ]);
        return;
    }

    $date = isset($input['date']) ? trim((string)$input['date']) : '';
    $category = isset($input['category'])
        ? trim((string)$input['category']) : '';
    $amount_raw = isset($input['amount'])
        ? (string)$input['amount'] : '';
    $note = isset($input['note'])
        ? trim((string)$input['note']) : '';

    // Validate date format YYYY-MM-DD and real calendar date.
    $date_ok = false;

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1)
    {
        $parts = explode('-', $date);

        if (count($parts) === 3
            && checkdate((int)$parts[1], (int)$parts[2],
                (int)$parts[0]))
        {
            $date_ok = true;
        }
    }

    if (!$date_ok)
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Date must be a valid YYYY-MM-DD value.'
        ]);
        return;
    }

    // Validate category against the allowed list.
    if (!in_array($category, $allowed_categories, true))
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Category is not allowed.'
        ]);
        return;
    }

    // Validate amount as a positive number with up to two decimals.
    $amount_ok = false;
    $amount_value = 0.0;

    if (preg_match('/^\d+(\.\d{1,2})?$/', $amount_raw) === 1)
    {
        $amount_value = (float)$amount_raw;

        if ($amount_value > 0.0)
        {
            $amount_ok = true;
        }
    }

    if (!$amount_ok)
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Amount must be a positive number with ' .
                'up to two decimals.'
        ]);
        return;
    }

    // Validate note length.
    if (mb_strlen($note) > NOTE_MAX_LENGTH)
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Note exceeds the maximum length of ' .
                NOTE_MAX_LENGTH . ' characters.'
        ]);
        return;
    }

    // Ensure the data directory exists.
    if (!is_dir($data_dir))
    {
        if (!mkdir($data_dir, 0775, true) && !is_dir($data_dir))
        {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'Could not create the data directory.'
            ]);
            return;
        }
    }

    // Build the new record with a unique identifier.
    $records = read_records($data_file);

    $record = [
        'id' => bin2hex(random_bytes(8)),
        'date' => $date,
        'category' => $category,
        'amount' => round($amount_value, 2),
        'note' => $note
    ];

    $records[] = $record;

    if (!write_records($data_file, $records))
    {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'Could not write the data file.'
        ]);
        return;
    }

    echo json_encode([
        'ok' => true,
        'record' => $record
    ]);
}

// Delete a record by id from the POST body.
function delete_record(string $data_file): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input) || !isset($input['id']))
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Missing record id.'
        ]);
        return;
    }

    $id = trim((string)$input['id']);

    if ($id === '')
    {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Record id must not be empty.'
        ]);
        return;
    }

    $records = read_records($data_file);
    $filtered = [];
    $found = false;

    foreach ($records as $record)
    {
        if (isset($record['id']) && $record['id'] === $id)
        {
            $found = true;
            continue;
        }

        $filtered[] = $record;
    }

    if (!$found)
    {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'Record not found.'
        ]);
        return;
    }

    if (!write_records($data_file, $filtered))
    {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'Could not write the data file.'
        ]);
        return;
    }

    echo json_encode([
        'ok' => true,
        'id' => $id
    ]);
}

// ---------------------------------------------------------------------
// HTML document
// ---------------------------------------------------------------------

// Emit the HTML document. Categories are passed in so the form can
// list them without duplication.
function serve_html(array $allowed_categories): void
{
    header('Content-Type: text/html; charset=utf-8');

    $category_options = '';

    foreach ($allowed_categories as $category)
    {
        $safe = htmlspecialchars($category,
            ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $category_options .= '          <option value="' . $safe .
            '">' . $safe . "</option>\n";
    }

    // The heredoc is used to keep markup readable. The category
    // options are inserted where the placeholder appears.
    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Expense Log</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="app">
    <h1>Expense Log</h1>

    <section class="panel">
      <h2>Add Expense</h2>
      <form id="expense-form" novalidate>
        <div class="field">
          <label for="date">Date</label>
          <input type="date" id="date" name="date" required>
        </div>
        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category" required>
__CATEGORY_OPTIONS__
          </select>
        </div>
        <div class="field">
          <label for="amount">Amount</label>
          <input type="number" id="amount" name="amount"
            step="0.01" min="0.01" required>
        </div>
        <div class="field">
          <label for="note">Note (optional)</label>
          <input type="text" id="note" name="note" maxlength="200">
        </div>
        <div class="actions">
          <button type="submit">Add</button>
        </div>
        <p id="form-message" class="message" role="status"></p>
      </form>
    </section>

    <section class="panel">
      <h2>Filters</h2>
      <div class="filters">
        <div class="field">
          <label for="filter-category">Category</label>
          <select id="filter-category">
            <option value="">All categories</option>
__CATEGORY_OPTIONS__
          </select>
        </div>
        <div class="field">
          <label for="filter-month">Month</label>
          <input type="month" id="filter-month">
        </div>
      </div>
    </section>

    <section class="panel">
      <h2>Expenses</h2>
      <ul id="expense-list" class="expense-list"></ul>
      <p id="list-message" class="message" role="status"></p>
    </section>

    <section class="panel">
      <h2>Totals by Category (Current Month)</h2>
      <ul id="category-summary" class="summary"></ul>
    </section>

    <section class="panel">
      <h2>Totals by Month</h2>
      <ul id="month-summary" class="summary"></ul>
    </section>
  </main>
  <script src="app.js"></script>
</body>
</html>
HTML;

    // Insert the category options into both placeholders.
    $html = str_replace('__CATEGORY_OPTIONS__',
        rtrim($category_options), $html);

    echo $html;
}