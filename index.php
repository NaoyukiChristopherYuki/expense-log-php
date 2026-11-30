<?php
// ****************************
// FILE NAME: index.php
// ****************************
// PURPOSE:
// Provides the complete Expense Manager website structure, PHP
// processing, dashboard, expense and income logging interfaces,
// transaction management, information sections, legal sections,
// and navigation. Serves the HTML document and handles JSON API
// requests from app.js. Persists records to a JSON data file
// using an exclusive lock held across the whole read, modify,
// and write cycle. Performs authoritative server-side
// validation of all incoming input.
// ****************************

declare(strict_types=1);

// ---------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------

// Allowed expense categories.
$EXPENSE_CATEGORIES = [
    'Housing',
    'Food',
    'Transportation',
    'Healthcare',
    'Education',
    'Entertainment',
    'Shopping',
    'Utilities',
    'Personal',
    'Other'
];

// Allowed income categories.
$INCOME_CATEGORIES = [
    'Salary',
    'Business',
    'Investments',
    'Gifts',
    'Other'
];

// Allowed payment methods.
$PAYMENT_METHODS = [
    'Cash',
    'Card',
    'Bank Transfer',
    'Other'
];

// Allowed currencies. ZAR is the initial currency.
$CURRENCIES = ['ZAR', 'USD', 'EUR'];

// Note and description length limits. Length is measured in
// Unicode code points via a PCRE pattern, so the mbstring
// extension is not required.
const NOTE_MAX_LENGTH = 300;
const DESCRIPTION_MAX_LENGTH = 120;

// Data file path. It is placed outside the web root by default so
// that the web server cannot serve it directly. A parent-directory
// fallback is used when the project is at a filesystem root.
$PARENT = dirname(__DIR__);
$WEB_ROOT = __DIR__;
$DEFAULT_DIR = $PARENT . '/expense-data';
$DEFAULT_FILE = $DEFAULT_DIR . '/records.json';

// Fallback only for environments where dirname(__DIR__) equals the
// project directory itself. In that rare case, keep the file inside
// the project to avoid writing outside it.
if ($PARENT === $WEB_ROOT)
{
    $DEFAULT_DIR = __DIR__ . '/data';
    $DEFAULT_FILE = $DEFAULT_DIR . '/records.json';
}

// Legacy files from earlier deliveries or the overview. If a
// legacy file exists and the new file does not, it is imported on
// first run. Nothing is deleted.
$LEGACY_FILES = [
    __DIR__ . '/data/expenses.json',
    __DIR__ . '/data/records.json'
];

$DATA_DIR = $DEFAULT_DIR;
$DATA_FILE = $DEFAULT_FILE;

// API dispatch.
if (isset($_GET['action']))
{
    handle_api(
        $_GET['action'],
        $DATA_FILE,
        $DATA_DIR,
        $LEGACY_FILES,
        $EXPENSE_CATEGORIES,
        $INCOME_CATEGORIES,
        $PAYMENT_METHODS,
        $CURRENCIES
    );
    exit;
}

// Otherwise serve the HTML document.
serve_html(
    $EXPENSE_CATEGORIES,
    $INCOME_CATEGORIES,
    $PAYMENT_METHODS,
    $CURRENCIES
);
exit;

// ---------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------

// Escape a value for HTML output.
function e(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Return the number of Unicode code points in a string without
// requiring the mbstring extension. json_decode has already
// rejected invalid UTF-8 for API inputs, so the /u modifier is
// safe here. If the pattern fails for any reason, fall back to
// the byte length, which is an upper bound.
function utf8_length(string $value): int
{
    $count = preg_match_all('/./su', $value, $matches);
    if ($count === false)
    {
        return strlen($value);
    }
    return $count;
}

// Build an empty store structure.
function empty_store(): array
{
    return [
        'transactions' => [],
        'budgets' => [],
        'settings' => ['currency' => 'ZAR']
    ];
}

// Normalize a decoded store, filling any missing keys with safe
// defaults. Unknown keys are dropped.
function normalize_store(array $decoded): array
{
    $transactions = isset($decoded['transactions'])
        && is_array($decoded['transactions'])
        ? $decoded['transactions']
        : [];
    $budgets = isset($decoded['budgets'])
        && is_array($decoded['budgets'])
        ? $decoded['budgets']
        : [];
    $settings = isset($decoded['settings'])
        && is_array($decoded['settings'])
        ? $decoded['settings']
        : [];
    $currency = isset($settings['currency'])
        && is_string($settings['currency'])
        ? $settings['currency']
        : 'ZAR';

    return [
        'transactions' => $transactions,
        'budgets' => $budgets,
        'settings' => ['currency' => $currency]
    ];
}

// Decode a JSON string into a normalized store. Throws on a
// non-empty unreadable payload so callers never overwrite real
// data with an empty store by accident.
function decode_store_or_throw(string $raw): array
{
    $decoded = json_decode($raw, true);

    if (!is_array($decoded))
    {
        throw new RuntimeException(
            'The data file is not valid JSON and cannot be read.'
        );
    }

    return normalize_store($decoded);
}

// Read the store. If the file does not exist, return an empty
// store. If the file exists but is unreadable or not an array,
// throw. This is the fix for the "one unreadable file wipes all
// records" finding.
function read_store(string $data_file): array
{
    if (!file_exists($data_file))
    {
        return empty_store();
    }

    $raw = file_get_contents($data_file);

    if ($raw === false)
    {
        throw new RuntimeException(
            'The data file could not be read.'
        );
    }

    if (trim($raw) === '')
    {
        return empty_store();
    }

    return decode_store_or_throw($raw);
}

// Ensure the data directory exists and is writable.
function ensure_data_dir(string $data_dir): void
{
    if (!is_dir($data_dir))
    {
        if (!mkdir($data_dir, 0775, true) && !is_dir($data_dir))
        {
            throw new RuntimeException(
                'Could not create the data directory.'
            );
        }
    }
}

// Import a legacy file exactly once, on first run, when the
// target file does not yet exist. The legacy file is left in
// place. It is not deleted.
function maybe_import_legacy(
    string $data_file,
    array $legacy_files
): void
{
    if (file_exists($data_file))
    {
        return;
    }

    foreach ($legacy_files as $legacy)
    {
        if (!file_exists($legacy))
        {
            continue;
        }

        $raw = file_get_contents($legacy);

        if ($raw === false || trim($raw) === '')
        {
            continue;
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded))
        {
            continue;
        }

        // If the legacy file is a bare list of records, wrap it
        // in the current structure. Converted records get the
        // fields the current schema needs, with conservative
        // defaults where the legacy record is missing them.
        if (array_is_list($decoded))
        {
            $converted = [];
            foreach ($decoded as $item)
            {
                if (!is_array($item))
                {
                    continue;
                }
                $converted[] = convert_legacy_record($item);
            }
            $decoded = [
                'transactions' => $converted,
                'budgets' => [],
                'settings' => ['currency' => 'ZAR']
            ];
        }

        $store = normalize_store($decoded);

        // Only import if there is something to import.
        if (count($store['transactions']) === 0
            && count($store['budgets']) === 0)
        {
            continue;
        }

        ensure_data_dir(dirname($data_file));
        write_store_atomic($data_file, $store);
        return;
    }
}

// Convert one legacy record to the current schema. Fields that
// the legacy schema did not have are filled with conservative
// defaults. This is a best-effort import; the operator should
// review the imported records.
function convert_legacy_record(array $item): array
{
    $id = isset($item['id']) && is_string($item['id'])
        ? $item['id']
        : bin2hex(random_bytes(8));
    $date = isset($item['date']) && is_string($item['date'])
        ? $item['date']
        : gmdate('Y-m-d');
    $category = isset($item['category'])
        && is_string($item['category'])
        ? $item['category']
        : 'Other';
    $amount = isset($item['amount']) ? (float)$item['amount'] : 0.0;
    $note = isset($item['note']) && is_string($item['note'])
        ? $item['note']
        : '';
    $description = isset($item['description'])
        && is_string($item['description'])
        && $item['description'] !== ''
        ? $item['description']
        : ($note !== '' ? $note : 'Imported record');
    $method = isset($item['method']) && is_string($item['method'])
        ? $item['method']
        : 'Other';
    $type = isset($item['type']) && $item['type'] === 'income'
        ? 'income'
        : 'expense';
    $now = gmdate('c');

    return [
        'id' => $id,
        'type' => $type,
        'description' => $description,
        'amount' => $amount,
        'category' => $category,
        'date' => $date,
        'method' => $method,
        'note' => $note,
        'createdAt' => isset($item['createdAt'])
            && is_string($item['createdAt'])
            ? $item['createdAt']
            : $now,
        'updatedAt' => isset($item['updatedAt'])
            && is_string($item['updatedAt'])
            ? $item['updatedAt']
            : $now
    ];
}

// Atomic write that does not depend on a reader lock. Used only
// for the one-time import path, where no concurrent writer is
// expected.
function write_store_atomic(string $data_file, array $store): void
{
    $json = json_encode(
        $store,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    );

    if ($json === false)
    {
        throw new RuntimeException(
            'Could not encode the data as JSON.'
        );
    }

    $result = file_put_contents($data_file, $json, LOCK_EX);

    if ($result === false)
    {
        throw new RuntimeException(
            'Could not write the data file.'
        );
    }
}

// Perform an exclusive read-modify-write transaction. This is the
// single helper all writers use. The lock is held from the read
// through the write, which is the fix for the "two requests at
// the same time lose records" finding.
//
// $mutator receives the current store by reference and may modify
// it. It may throw to abort. If it throws, no write occurs.
// Returns whatever $mutator returns.
function mutate_store(
    string $data_file,
    string $data_dir,
    callable $mutator
)
{
    ensure_data_dir($data_dir);

    $handle = fopen($data_file, 'c+');

    if ($handle === false)
    {
        throw new RuntimeException(
            'Could not open the data file for writing.'
        );
    }

    try
    {
        if (!flock($handle, LOCK_EX))
        {
            throw new RuntimeException(
                'Could not acquire an exclusive lock on the data ' .
                'file.'
            );
        }

        $raw = stream_get_contents($handle);

        if ($raw === false)
        {
            throw new RuntimeException(
                'Could not read the data file.'
            );
        }

        $store = trim($raw) === ''
            ? empty_store()
            : decode_store_or_throw($raw);

        $result = $mutator($store);

        $json = json_encode(
            $store,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        );

        if ($json === false)
        {
            throw new RuntimeException(
                'Could not encode the data as JSON.'
            );
        }

        if (!ftruncate($handle, 0))
        {
            throw new RuntimeException(
                'Could not truncate the data file.'
            );
        }

        if (!rewind($handle))
        {
            throw new RuntimeException(
                'Could not rewind the data file.'
            );
        }

        if (fwrite($handle, $json) === false)
        {
            throw new RuntimeException(
                'Could not write the data file.'
            );
        }

        if (!fflush($handle))
        {
            throw new RuntimeException(
                'Could not flush the data file.'
            );
        }

        if (!flock($handle, LOCK_UN))
        {
            // Unlock failure is not treated as fatal; the handle
            // is closed below, which releases the lock.
        }

        return $result;
    }
    finally
    {
        fclose($handle);
    }
}

// Send a JSON response and end the request.
function send_json(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
}

// Validate a YYYY-MM-DD date string and confirm it is a real date.
function is_valid_date(string $value): bool
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1)
    {
        return false;
    }

    $parts = explode('-', $value);

    if (count($parts) !== 3)
    {
        return false;
    }

    return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
}

// Validate a YYYY-MM month string. Months are 01 through 12.
function is_valid_month(string $value): bool
{
    return preg_match(
        '/^\d{4}-(0[1-9]|1[0-2])$/',
        $value
    ) === 1;
}

// Validate an amount string as a positive number with at most two
// decimal places and at most nine integer digits. Returns the
// float value or null on failure. The nine-digit cap prevents the
// float overflow that the review found.
function parse_amount(string $value): ?float
{
    if (preg_match('/^\d{1,9}(\.\d{1,2})?$/', $value) !== 1)
    {
        return null;
    }

    $amount = (float)$value;

    if ($amount <= 0.0)
    {
        return null;
    }

    return round($amount, 2);
}

// Reject requests whose body is not application/json. Browsers
// cannot send this Content-Type cross-site without a CORS
// preflight, which a foreign site will not pass. This is a
// practical mitigation, not a complete authorization mechanism.
function require_json_body(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'POST')
    {
        return;
    }

    $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
    $normalized = strtolower(trim($content_type));

    if (strpos($normalized, 'application/json') !== 0)
    {
        send_json(415, [
            'ok' => false,
            'error' => 'Requests must use application/json.'
        ]);
        exit;
    }
}

// ---------------------------------------------------------------------
// API handling
// ---------------------------------------------------------------------

function handle_api(
    string $action,
    string $data_file,
    string $data_dir,
    array $legacy_files,
    array $expense_categories,
    array $income_categories,
    array $payment_methods,
    array $currencies
): void
{
    try
    {
        require_json_body();

        // One-time import of legacy data, on first run only.
        maybe_import_legacy($data_file, $legacy_files);

        switch ($action)
        {
            case 'list':
                $store = read_store($data_file);
                send_json(200, [
                    'ok' => true,
                    'transactions' => $store['transactions'],
                    'budgets' => $store['budgets'],
                    'settings' => $store['settings']
                ]);
                return;

            case 'save-transaction':
                save_transaction(
                    $data_file,
                    $data_dir,
                    $expense_categories,
                    $income_categories,
                    $payment_methods
                );
                return;

            case 'delete-transaction':
                delete_transaction($data_file, $data_dir);
                return;

            case 'save-budget':
                save_budget(
                    $data_file,
                    $data_dir,
                    $expense_categories
                );
                return;

            case 'save-settings':
                save_settings(
                    $data_file,
                    $data_dir,
                    $currencies
                );
                return;

            default:
                send_json(400, [
                    'ok' => false,
                    'error' => 'Unknown action.'
                ]);
                return;
        }
    }
    catch (Throwable $e)
    {
        // Log the real cause for the operator and return a
        // generic message to the client.
        error_log('expense-manager: ' . $e->getMessage());
        send_json(500, [
            'ok' => false,
            'error' => 'Server error while processing the request.'
        ]);
    }
}

// Add or update a transaction. When an id is supplied, the
// existing record is replaced in place.
function save_transaction(
    string $data_file,
    string $data_dir,
    array $expense_categories,
    array $income_categories,
    array $payment_methods
): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Invalid request body.'
        ]);
        return;
    }

    $type = isset($input['type'])
        ? trim((string)$input['type'])
        : '';
    $description = isset($input['description'])
        ? trim((string)$input['description'])
        : '';
    $amount_raw = isset($input['amount'])
        ? trim((string)$input['amount'])
        : '';
    $category = isset($input['category'])
        ? trim((string)$input['category'])
        : '';
    $date = isset($input['date'])
        ? trim((string)$input['date'])
        : '';
    $method = isset($input['method'])
        ? trim((string)$input['method'])
        : '';
    $note = isset($input['note'])
        ? trim((string)$input['note'])
        : '';
    $id = isset($input['id'])
        ? trim((string)$input['id'])
        : '';

    if ($type !== 'expense' && $type !== 'income')
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Type must be expense or income.'
        ]);
        return;
    }

    if ($description === '')
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Description is required.'
        ]);
        return;
    }

    if (utf8_length($description) > DESCRIPTION_MAX_LENGTH)
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Description exceeds ' .
                DESCRIPTION_MAX_LENGTH . ' characters.'
        ]);
        return;
    }

    $amount = parse_amount($amount_raw);

    if ($amount === null)
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Amount must be a positive number with up to ' .
                'nine integer digits and two decimals.'
        ]);
        return;
    }

    $allowed = $type === 'expense'
        ? $expense_categories
        : $income_categories;

    if (!in_array($category, $allowed, true))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Category is not allowed for this type.'
        ]);
        return;
    }

    if (!is_valid_date($date))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Date must be a valid YYYY-MM-DD value.'
        ]);
        return;
    }

    if (!in_array($method, $payment_methods, true))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Payment method is not allowed.'
        ]);
        return;
    }

    if (utf8_length($note) > NOTE_MAX_LENGTH)
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Note exceeds the maximum length of ' .
                NOTE_MAX_LENGTH . ' characters.'
        ]);
        return;
    }

    $now = gmdate('c');
    $saved = null;

    mutate_store(
        $data_file,
        $data_dir,
        function (array &$store) use (
            $id,
            $type,
            $description,
            $amount,
            $category,
            $date,
            $method,
            $note,
            $now,
            &$saved
        ): void
        {
            $transactions = $store['transactions'];

            $record = [
                'id' => $id !== ''
                    ? $id
                    : bin2hex(random_bytes(8)),
                'type' => $type,
                'description' => $description,
                'amount' => $amount,
                'category' => $category,
                'date' => $date,
                'method' => $method,
                'note' => $note,
                'createdAt' => $now,
                'updatedAt' => $now
            ];

            if ($id !== '')
            {
                $found = false;
                foreach ($transactions as $index => $existing)
                {
                    if (isset($existing['id'])
                        && $existing['id'] === $id)
                    {
                        $record['createdAt'] =
                            isset($existing['createdAt'])
                            ? $existing['createdAt']
                            : $now;
                        $transactions[$index] = $record;
                        $found = true;
                        break;
                    }
                }
                if (!$found)
                {
                    throw new RuntimeException(
                        'Transaction to update was not found.'
                    );
                }
            }
            else
            {
                $transactions[] = $record;
            }

            $store['transactions'] = $transactions;
            $saved = $record;
        }
    );

    send_json(200, [
        'ok' => true,
        'transaction' => $saved
    ]);
}

// Delete a transaction by id.
function delete_transaction(
    string $data_file,
    string $data_dir
): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input) || !isset($input['id']))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Missing transaction id.'
        ]);
        return;
    }

    $id = trim((string)$input['id']);

    if ($id === '')
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Transaction id must not be empty.'
        ]);
        return;
    }

    mutate_store(
        $data_file,
        $data_dir,
        function (array &$store) use ($id): void
        {
            $filtered = [];
            $found = false;
            foreach ($store['transactions'] as $record)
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
                throw new RuntimeException(
                    'Transaction was not found.'
                );
            }
            $store['transactions'] = $filtered;
        }
    );

    send_json(200, ['ok' => true, 'id' => $id]);
}

// Save a monthly budget for an expense category.
function save_budget(
    string $data_file,
    string $data_dir,
    array $expense_categories
): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Invalid request body.'
        ]);
        return;
    }

    $category = isset($input['category'])
        ? trim((string)$input['category'])
        : '';
    $month = isset($input['month'])
        ? trim((string)$input['month'])
        : '';
    $amount_raw = isset($input['amount'])
        ? trim((string)$input['amount'])
        : '';

    if (!in_array($category, $expense_categories, true))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Budget category is not allowed.'
        ]);
        return;
    }

    if (!is_valid_month($month))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Month must use the YYYY-MM format and ' .
                'a month from 01 to 12.'
        ]);
        return;
    }

    $amount = parse_amount($amount_raw);

    if ($amount === null)
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Budget amount must be a positive number ' .
                'with up to nine integer digits and two decimals.'
        ]);
        return;
    }

    mutate_store(
        $data_file,
        $data_dir,
        function (array &$store) use (
            $category,
            $month,
            $amount
        ): void
        {
            $budgets = $store['budgets'];
            if (!isset($budgets[$month])
                || !is_array($budgets[$month]))
            {
                $budgets[$month] = [];
            }
            $budgets[$month][$category] = $amount;
            $store['budgets'] = $budgets;
        }
    );

    send_json(200, [
        'ok' => true,
        'budget' => [
            'month' => $month,
            'category' => $category,
            'amount' => $amount
        ]
    ]);
}

// Save user settings. Currently only the display currency is
// stored.
function save_settings(
    string $data_file,
    string $data_dir,
    array $currencies
): void
{
    $body = file_get_contents('php://input');
    $input = json_decode($body, true);

    if (!is_array($input) || !isset($input['currency']))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Missing currency value.'
        ]);
        return;
    }

    $currency = trim((string)$input['currency']);

    if (!in_array($currency, $currencies, true))
    {
        send_json(400, [
            'ok' => false,
            'error' => 'Currency is not allowed.'
        ]);
        return;
    }

    mutate_store(
        $data_file,
        $data_dir,
        function (array &$store) use ($currency): void
        {
            $store['settings'] = ['currency' => $currency];
        }
    );

    send_json(200, [
        'ok' => true,
        'settings' => ['currency' => $currency]
    ]);
}

// ---------------------------------------------------------------------
// HTML document
// ---------------------------------------------------------------------

// Render the HTML document. Category, method, and currency lists
// are passed in so the form can populate selects without
// duplication.
function serve_html(
    array $expense_categories,
    array $income_categories,
    array $payment_methods,
    array $currencies
): void
{
    header('Content-Type: text/html; charset=utf-8');

    $expense_options = '';
    foreach ($expense_categories as $category)
    {
        $safe = e($category);
        $expense_options .=
            '            <option value="' . $safe . '">' .
            $safe . "</option>\n";
    }

    $income_options = '';
    foreach ($income_categories as $category)
    {
        $safe = e($category);
        $income_options .=
            '            <option value="' . $safe . '">' .
            $safe . "</option>\n";
    }

    $method_options = '';
    foreach ($payment_methods as $method)
    {
        $safe = e($method);
        $method_options .=
            '            <option value="' . $safe . '">' .
            $safe . "</option>\n";
    }

    $currency_options = '';
    foreach ($currencies as $currency)
    {
        $safe = e($currency);
        $selected = $currency === 'ZAR' ? ' selected' : '';
        $currency_options .=
            '            <option value="' . $safe . '"' .
            $selected . '>' . $safe . "</option>\n";
    }

    $year = date('Y');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport"
    content="width=device-width, initial-scale=1.0">
  <meta name="description"
    content="Manage your income, expenses, and budgets with
    Expense Manager.">
  <title>Expense Manager | Manage Your Finances</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to main content</a>

  <header class="site-header" role="banner">
    <div class="header-inner">
      <a class="brand" href="#dashboard">
        <span class="brand-name">Expense Manager</span>
        <span class="brand-tagline">
          Manage your finances with clarity and control.
        </span>
      </a>

      <button
        type="button"
        id="nav-toggle"
        class="nav-toggle"
        aria-expanded="false"
        aria-controls="primary-nav"
        aria-label="Open main menu">
        Menu
      </button>

      <nav id="primary-nav" class="primary-nav"
        aria-label="Main navigation">
        <ul>
          <li><a href="#dashboard">Dashboard</a></li>
          <li><a href="#expenses">Expenses</a></li>
          <li><a href="#income">Income</a></li>
          <li><a href="#transactions">Transactions</a></li>
          <li><a href="#reports">Reports</a></li>
          <li><a href="#about">About Us</a></li>
          <li><a href="#contact">Contact Us</a></li>
          <li><a href="#help">Help Center</a></li>
          <li><a href="#legal">Legal</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main" class="site-main">

    <section id="dashboard" class="section"
      aria-labelledby="dashboard-title">
      <h1 id="dashboard-title">Dashboard</h1>
      <p class="section-lede">
        Overview of your financial activity. All figures are
        calculated from your recorded transactions.
      </p>

      <div class="dashboard-grid">
        <article class="card">
          <h2 class="card-title">Total Balance</h2>
          <p class="card-value" id="card-balance">0.00</p>
        </article>
        <article class="card">
          <h2 class="card-title">Total Income</h2>
          <p class="card-value" id="card-income">0.00</p>
        </article>
        <article class="card">
          <h2 class="card-title">Total Expenses</h2>
          <p class="card-value" id="card-expense">0.00</p>
        </article>
        <article class="card">
          <h2 class="card-title">
            Available After Budgets
          </h2>
          <p class="card-value" id="card-available">0.00</p>
        </article>
        <article class="card">
          <h2 class="card-title">This Month Expenses</h2>
          <p class="card-value" id="card-month-expense">0.00</p>
        </article>
        <article class="card">
          <h2 class="card-title">This Month Income</h2>
          <p class="card-value" id="card-month-income">0.00</p>
        </article>
      </div>

      <div class="dashboard-grid two">
        <section class="panel"
          aria-labelledby="recent-title">
          <h2 id="recent-title">Recent Transactions</h2>
          <ul id="recent-list" class="recent-list"></ul>
          <p id="recent-message" class="message" role="status"></p>
        </section>

        <section class="panel"
          aria-labelledby="category-title">
          <h2 id="category-title">
            Expense Distribution by Category
          </h2>
          <ul id="category-chart" class="bar-chart"></ul>
        </section>
      </div>

      <div class="dashboard-grid two">
        <section class="panel"
          aria-labelledby="income-expense-title">
          <h2 id="income-expense-title">
            Income versus Expenses
          </h2>
          <ul id="income-expense-chart" class="bar-chart"></ul>
        </section>

        <section class="panel"
          aria-labelledby="budget-util-title">
          <h2 id="budget-util-title">Budget Utilization</h2>
          <ul id="budget-utilization" class="bar-chart"></ul>
          <p id="budget-util-message" class="message"
            role="status"></p>
        </section>
      </div>
    </section>

    <section id="settings" class="section"
      aria-labelledby="settings-title">
      <h2 id="settings-title">Settings</h2>
      <form id="settings-form" class="form-grid" novalidate>
        <div class="field">
          <label for="settings-currency">Display currency</label>
          <select id="settings-currency" name="currency">
<?php echo $currency_options; ?>
          </select>
        </div>
        <div class="actions">
          <button type="submit">Save Settings</button>
        </div>
        <p id="settings-message" class="message" role="status"
          aria-live="polite"></p>
      </form>
    </section>

    <section id="expenses" class="section"
      aria-labelledby="expenses-title">
      <h2 id="expenses-title">Record an Expense</h2>

      <form id="expense-form" class="form-grid" novalidate>
        <input type="hidden" id="expense-id" name="id" value="">
        <div class="field">
          <label for="expense-description">Description</label>
          <input type="text" id="expense-description"
            name="description" maxlength="120" required>
        </div>
        <div class="field">
          <label for="expense-amount">Amount</label>
          <input type="text" id="expense-amount" name="amount"
            inputmode="decimal" required>
        </div>
        <div class="field">
          <label for="expense-category">Category</label>
          <select id="expense-category" name="category" required>
<?php echo $expense_options; ?>
          </select>
        </div>
        <div class="field">
          <label for="expense-date">Date</label>
          <input type="date" id="expense-date" name="date" required>
        </div>
        <div class="field">
          <label for="expense-method">Payment method</label>
          <select id="expense-method" name="method" required>
<?php echo $method_options; ?>
          </select>
        </div>
        <div class="field wide">
          <label for="expense-note">Notes (optional)</label>
          <textarea id="expense-note" name="note" rows="3"
            maxlength="300"></textarea>
        </div>
        <div class="actions">
          <button type="submit" id="expense-submit">Add Expense</button>
          <button type="button" id="expense-cancel"
            class="secondary" hidden>Cancel Edit</button>
        </div>
        <p id="expense-message" class="message" role="status"
          aria-live="polite"></p>
      </form>
    </section>

    <section id="income" class="section"
      aria-labelledby="income-title">
      <h2 id="income-title">Record Income</h2>

      <form id="income-form" class="form-grid" novalidate>
        <input type="hidden" id="income-id" name="id" value="">
        <div class="field">
          <label for="income-description">Description</label>
          <input type="text" id="income-description"
            name="description" maxlength="120" required>
        </div>
        <div class="field">
          <label for="income-amount">Amount</label>
          <input type="text" id="income-amount" name="amount"
            inputmode="decimal" required>
        </div>
        <div class="field">
          <label for="income-category">Category</label>
          <select id="income-category" name="category" required>
<?php echo $income_options; ?>
          </select>
        </div>
        <div class="field">
          <label for="income-date">Date</label>
          <input type="date" id="income-date" name="date" required>
        </div>
        <div class="field">
          <label for="income-method">Payment method</label>
          <select id="income-method" name="method" required>
<?php echo $method_options; ?>
          </select>
        </div>
        <div class="field wide">
          <label for="income-note">Notes (optional)</label>
          <textarea id="income-note" name="note" rows="3"
            maxlength="300"></textarea>
        </div>
        <div class="actions">
          <button type="submit" id="income-submit">Add Income</button>
          <button type="button" id="income-cancel"
            class="secondary" hidden>Cancel Edit</button>
        </div>
        <p id="income-message" class="message" role="status"
          aria-live="polite"></p>
      </form>
    </section>

    <section id="budgets" class="section"
      aria-labelledby="budgets-title">
      <h2 id="budgets-title">Monthly Budgets</h2>
      <p class="section-lede">
        Set a budget per expense category for a chosen month.
      </p>

      <form id="budget-form" class="form-grid" novalidate>
        <div class="field">
          <label for="budget-category">Category</label>
          <select id="budget-category" name="category" required>
<?php echo $expense_options; ?>
          </select>
        </div>
        <div class="field">
          <label for="budget-month">Month</label>
          <input type="month" id="budget-month" name="month"
            required>
        </div>
        <div class="field">
          <label for="budget-amount">Budget amount</label>
          <input type="text" id="budget-amount" name="amount"
            inputmode="decimal" required>
        </div>
        <div class="actions">
          <button type="submit">Save Budget</button>
        </div>
        <p id="budget-message" class="message" role="status"
          aria-live="polite"></p>
      </form>
    </section>

    <section id="transactions" class="section"
      aria-labelledby="transactions-title">
      <h2 id="transactions-title">Transaction History</h2>

      <div class="filters" role="search"
        aria-label="Transaction filters">
        <div class="field">
          <label for="filter-search">Search</label>
          <input type="search" id="filter-search"
            placeholder="Description or note">
        </div>
        <div class="field">
          <label for="filter-type">Type</label>
          <select id="filter-type">
            <option value="">All</option>
            <option value="expense">Expense</option>
            <option value="income">Income</option>
          </select>
        </div>
        <div class="field">
          <label for="filter-category">Category</label>
          <select id="filter-category">
            <option value="">All</option>
          </select>
        </div>
        <div class="field">
          <label for="filter-from">From date</label>
          <input type="date" id="filter-from">
        </div>
        <div class="field">
          <label for="filter-to">To date</label>
          <input type="date" id="filter-to">
        </div>
        <div class="field">
          <label for="filter-sort">Sort by</label>
          <select id="filter-sort">
            <option value="date-desc">Date, newest first</option>
            <option value="date-asc">Date, oldest first</option>
            <option value="amount-desc">Amount, highest first</option>
            <option value="amount-asc">Amount, lowest first</option>
          </select>
        </div>
      </div>

      <div class="table-wrap">
        <table class="tx-table">
          <caption class="visually-hidden">
            Transaction history
          </caption>
          <thead>
            <tr>
              <th scope="col">Date</th>
              <th scope="col">Description</th>
              <th scope="col">Type</th>
              <th scope="col">Category</th>
              <th scope="col">Method</th>
              <th scope="col" class="num">Amount</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody id="tx-body"></tbody>
        </table>
      </div>
      <p id="tx-message" class="message" role="status"
        aria-live="polite"></p>
    </section>

    <section id="reports" class="section"
      aria-labelledby="reports-title">
      <h2 id="reports-title">Reports</h2>
      <p class="section-lede">
        Summaries calculated from your recorded transactions.
      </p>

      <div class="dashboard-grid two">
        <section class="panel"
          aria-labelledby="report-daily-title">
          <h2 id="report-daily-title">Daily Expenses</h2>
          <ul id="report-daily" class="bar-chart"></ul>
        </section>
        <section class="panel"
          aria-labelledby="report-weekly-title">
          <h2 id="report-weekly-title">Weekly Expenses</h2>
          <ul id="report-weekly" class="bar-chart"></ul>
        </section>
      </div>

      <div class="dashboard-grid two">
        <section class="panel"
          aria-labelledby="report-monthly-title">
          <h2 id="report-monthly-title">Monthly Expenses</h2>
          <ul id="report-monthly" class="bar-chart"></ul>
        </section>
        <section class="panel"
          aria-labelledby="report-annual-title">
          <h2 id="report-annual-title">Annual Expenses</h2>
          <ul id="report-annual" class="bar-chart"></ul>
        </section>
      </div>

      <div class="dashboard-grid two">
        <section class="panel"
          aria-labelledby="report-cat-title">
          <h2 id="report-cat-title">Category Spending</h2>
          <ul id="report-category" class="bar-chart"></ul>
        </section>
        <section class="panel"
          aria-labelledby="report-compare-title">
          <h2 id="report-compare-title">
            Monthly Income versus Expenses
          </h2>
          <ul id="report-compare" class="bar-chart"></ul>
        </section>
      </div>
    </section>

    <section id="about" class="section"
      aria-labelledby="about-title">
      <h2 id="about-title">About Us</h2>
      <p>
        Expense Manager is a simple web application for recording
        income and expenses and for reviewing clear financial
        summaries.
      </p>
      <p>
        Its purpose is to make personal financial organization
        straightforward. Users can record transactions, assign
        categories, set monthly budgets, and review reports.
      </p>
      <p>
        Tracking income and expenses supports better decisions.
        Recording transactions as they happen makes it easier to see
        where money goes and to plan with confidence.
      </p>
      <p>
        This application does not claim company credentials, awards,
        or certifications. It is provided as a working tool for
        personal record keeping.
      </p>
    </section>

    <section id="contact" class="section"
      aria-labelledby="contact-title">
      <h2 id="contact-title">Contact Us</h2>
      <p class="notice">
        Contact details below are placeholders and are not real
        addresses. Replace them with verified addresses before
        publishing.
      </p>

      <div class="contact-grid">
        <article class="card">
          <h3>General enquiries</h3>
          <p class="placeholder">general.enquiries@example.invalid</p>
        </article>
        <article class="card">
          <h3>Technical support</h3>
          <p class="placeholder">technical.support@example.invalid</p>
        </article>
        <article class="card">
          <h3>Feedback</h3>
          <p class="placeholder">feedback@example.invalid</p>
        </article>
      </div>

      <h3>Send a message</h3>
      <p class="notice">
        This form validates input in your browser only. No message is
        sent, and no data is transmitted or stored by this form.
      </p>

      <form id="contact-form" class="form-grid" novalidate>
        <div class="field">
          <label for="contact-name">Name</label>
          <input type="text" id="contact-name" name="name"
            autocomplete="name" required>
        </div>
        <div class="field">
          <label for="contact-email">Email address</label>
          <input type="email" id="contact-email" name="email"
            autocomplete="email" required>
        </div>
        <div class="field">
          <label for="contact-subject">Subject</label>
          <input type="text" id="contact-subject" name="subject"
            required>
        </div>
        <div class="field wide">
          <label for="contact-message">Message</label>
          <textarea id="contact-message" name="message" rows="4"
            required></textarea>
        </div>
        <div class="actions">
          <button type="submit">Validate Message</button>
        </div>
        <p id="contact-message-status" class="message"
          role="status" aria-live="polite"></p>
      </form>
    </section>

    <section id="help" class="section"
      aria-labelledby="help-title">
      <h2 id="help-title">Help Center</h2>
      <p>
        Find guidance on common tasks below. Each topic explains the
        steps in plain language.
      </p>

      <div class="faq" id="faq">
        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-1"
              id="faq-button-1">
              Getting started
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-1" role="region"
            aria-labelledby="faq-button-1" hidden>
            <p>
              Start by recording an income entry so that your balance
              reflects available funds. Then record expenses as they
              occur. The dashboard updates automatically.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-2"
              id="faq-button-2">
              Recording expenses
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-2" role="region"
            aria-labelledby="faq-button-2" hidden>
            <p>
              Use the Expenses form. Enter a description, an amount
              with up to two decimals, a category, a date, and a
              payment method. Notes are optional.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-3"
              id="faq-button-3">
              Recording income
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-3" role="region"
            aria-labelledby="faq-button-3" hidden>
            <p>
              Use the Income form. Enter a description, amount,
              category, date, and payment method. Income increases
              your total balance.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-4"
              id="faq-button-4">
              Managing categories
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-4" role="region"
            aria-labelledby="faq-button-4" hidden>
            <p>
              Expense and income categories are fixed lists defined
              on the server. Choose the category that best matches
              each transaction.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-5"
              id="faq-button-5">
              Managing budgets
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-5" role="region"
            aria-labelledby="faq-button-5" hidden>
            <p>
              In the Budgets section, choose a category, a month, and
              an amount. Budget utilization is shown on the
              dashboard.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-6"
              id="faq-button-6">
              Understanding financial reports
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-6" role="region"
            aria-labelledby="faq-button-6" hidden>
            <p>
              Reports summarize daily, weekly, monthly, and annual
              expenses, category spending, and monthly comparisons.
              All figures derive from recorded transactions.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-7"
              id="faq-button-7">
              Account management
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-7" role="region"
            aria-labelledby="faq-button-7" hidden>
            <p>
              This application does not implement user accounts. All
              records are stored on the server that hosts the
              application.
            </p>
          </div>
        </article>

        <article class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-8"
              id="faq-button-8">
              Troubleshooting
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-8" role="region"
            aria-labelledby="faq-button-8" hidden>
            <p>
              If a section does not respond, reload the page and
              confirm that style.css and app.js sit next to index.php.
              If the server rejects a record, review the message
              shown under the form.
            </p>
          </div>
        </article>
      </div>
    </section>

    <section id="legal" class="section"
      aria-labelledby="legal-title">
      <h2 id="legal-title">Legal</h2>
      <p class="notice">
        The legal text below is template content provided for
        demonstration. It is not legal advice and has not been
        reviewed for compliance with any jurisdiction. Consult a
        qualified professional before relying on it.
      </p>

      <nav class="legal-nav" aria-label="Legal documents">
        <ul>
          <li><a href="#privacy-policy">Privacy Policy</a></li>
          <li><a href="#terms-conditions">Terms and Conditions</a></li>
          <li><a href="#cookie-policy">Cookie Policy</a></li>
          <li><a href="#financial-disclaimer">
            Financial Disclaimer</a></li>
        </ul>
      </nav>

      <article id="privacy-policy" class="legal-doc"
        aria-labelledby="privacy-title">
        <h3 id="privacy-title">Privacy Policy</h3>
        <h4>Information collected</h4>
        <p>
          This application stores the transactions you enter, the
          budgets you set, and your display currency preference, in
          a JSON file outside the public web root where the server
          configuration allows.
        </p>
        <h4>Personal and financial information processing</h4>
        <p>
          Transaction descriptions, amounts, categories, dates,
          payment methods, and optional notes are stored so the
          application can present them back to you and compute
          summaries.
        </p>
        <h4>Data storage and security</h4>
        <p>
          Records are stored in a JSON file. Access control depends
          on the server configuration. This template does not claim a
          specific security level; the operator must configure the
          server appropriately.
        </p>
        <h4>Information sharing</h4>
        <p>
          The application does not transmit your records to third
          parties. It communicates only with its own server.
        </p>
        <h4>Data retention</h4>
        <p>
          Records are retained until they are deleted through the
          application or removed from the data file by the operator.
        </p>
        <h4>User privacy rights</h4>
        <p>
          You can review, edit, and delete your transactions through
          the application interface.
        </p>
        <h4>Account and data deletion</h4>
        <p>
          No accounts exist. Data deletion is performed by deleting
          transactions individually or by the operator removing the
          data file.
        </p>
        <h4>Privacy enquiries</h4>
        <p>
          Use the placeholder contact address in the Contact Us
          section once it has been replaced with a verified address.
        </p>
      </article>

      <article id="terms-conditions" class="legal-doc"
        aria-labelledby="terms-title">
        <h3 id="terms-title">Terms and Conditions</h3>
        <h4>Acceptance of terms</h4>
        <p>
          By using this application you accept these terms. If you do
          not accept them, do not use the application.
        </p>
        <h4>User responsibilities</h4>
        <p>
          You are responsible for the accuracy of the transactions
          you enter and for keeping your device and server access
          secure.
        </p>
        <h4>Account usage</h4>
        <p>
          The application does not implement accounts. It is intended
          for use by a single operator on a trusted server.
        </p>
        <h4>Acceptable use</h4>
        <p>
          Do not attempt to disrupt the application, gain
          unauthorized access, or use it for unlawful purposes.
        </p>
        <h4>Financial record accuracy</h4>
        <p>
          All figures depend on the data you enter. The application
          does not verify the correctness of your records.
        </p>
        <h4>Intellectual property</h4>
        <p>
          Unless stated otherwise, the content and code belong to
          their respective authors. Do not redistribute them without
          permission.
        </p>
        <h4>Service availability</h4>
        <p>
          The application is provided as is. No guarantee of
          continuous availability is made.
        </p>
        <h4>Limitations of liability</h4>
        <p>
          To the extent permitted by law, the authors are not liable
          for losses arising from use of this application.
        </p>
        <h4>Account termination</h4>
        <p>
          No accounts exist to terminate. Access may be restricted if
          the application is misused.
        </p>
        <h4>Changes to terms</h4>
        <p>
          These terms may be updated. Continued use after an update
          indicates acceptance of the revised terms.
        </p>
      </article>

      <article id="cookie-policy" class="legal-doc"
        aria-labelledby="cookie-title">
        <h3 id="cookie-title">Cookie Policy</h3>
        <h4>Cookie functionality</h4>
        <p>
          Cookies are small text files that a website can store in
          your browser to remember information between visits.
        </p>
        <h4>Essential cookies</h4>
        <p>
          This application does not set essential cookies.
        </p>
        <h4>Optional cookies</h4>
        <p>
          This application does not set optional cookies.
        </p>
        <h4>Analytics cookies</h4>
        <p>
          This application does not use analytics cookies or any
          analytics technologies.
        </p>
        <h4>Cookie preferences</h4>
        <p>
          Because no cookies are set, no preference controls are
          needed or provided.
        </p>
        <h4>Cookie management</h4>
        <p>
          You can manage or delete cookies through your browser
          settings. The application does not depend on cookies to
          function.
        </p>
      </article>

      <article id="financial-disclaimer" class="legal-doc"
        aria-labelledby="financial-title">
        <h3 id="financial-title">Financial Disclaimer</h3>
        <p>
          This application is intended for expense tracking and
          financial organization.
        </p>
        <p>
          All figures depend on data entered by the user. The
          application does not independently verify records.
        </p>
        <p>
          Calculations and reports are provided for informational
          purposes only.
        </p>
        <p>
          The platform does not constitute professional financial,
          investment, accounting, or tax advice.
        </p>
        <p>
          Users remain responsible for verifying their financial
          records and for seeking professional advice where
          appropriate.
        </p>
      </article>
    </section>
  </main>

  <footer class="site-footer" role="contentinfo">
    <div class="footer-inner">
      <div class="footer-brand">
        <p class="footer-name">Expense Manager</p>
        <p class="footer-tagline">
          Manage your finances with clarity and control.
        </p>
      </div>
      <nav class="footer-column" aria-label="Company links">
        <h2 class="footer-heading">Company</h2>
        <ul>
          <li><a href="#about">About Us</a></li>
          <li><a href="#contact">Contact Us</a></li>
          <li><a href="#help">Help Center</a></li>
        </ul>
      </nav>
      <nav class="footer-column" aria-label="Legal links">
        <h2 class="footer-heading">Legal</h2>
        <ul>
          <li><a href="#privacy-policy">Privacy Policy</a></li>
          <li><a href="#terms-conditions">Terms and Conditions</a></li>
          <li><a href="#cookie-policy">Cookie Policy</a></li>
          <li><a href="#financial-disclaimer">
            Financial Disclaimer</a></li>
        </ul>
      </nav>
    </div>
    <p class="footer-copy">
      Copyright <?php echo e((string)$year); ?>. Expense Manager.
      All rights reserved.
    </p>
  </footer>

  <script src="app.js"></script>
</body>
</html>
    <?php
}