# Expense Log

A small, self-contained web application for recording daily expenses
and viewing simple summaries. It uses only PHP, JavaScript, and CSS.
It is intended as an intermediate-level exercise.

## Table of Contents

- [1. Overview](#1-overview)
- [2. Purpose and Scope](#2-purpose-and-scope)
- [3. Key Features](#3-key-features)
- [4. Technology Stack](#4-technology-stack)
- [5. Project Structure](#5-project-structure)
- [6. File Responsibilities](#6-file-responsibilities)
  - [6.1 index.php](#61-indexphp)
  - [6.2 app.js](#62-appjs)
  - [6.3 style.css](#63-stylecss)
- [7. Data Model](#7-data-model)
- [8. Requirements](#8-requirements)
- [9. Installation](#9-installation)
- [10. Configuration](#10-configuration)
- [11. Usage](#11-usage)
  - [11.1 Add an Expense](#111-add-an-expense)
  - [11.2 View Expenses](#112-view-expenses)
  - [11.3 Delete an Expense](#113-delete-an-expense)
  - [11.4 Filter the List](#114-filter-the-list)
  - [11.5 View Summaries](#115-view-summaries)
- [12. Validation and Error Handling](#12-validation-and-error-handling)
- [13. Security and Data Safety](#13-security-and-data-safety)
- [14. Accessibility and Responsive Design](#14-accessibility-and-responsive-design)
- [15. Known Limitations](#15-known-limitations)
- [16. Contributing](#16-contributing)
- [17. Disclaimer](#17-disclaimer)

## 1. Overview

Expense Log is a small web application for recording daily expenses
and viewing simple summaries. It is designed for a single user
running the project on a local PHP server. All records are stored in
a JSON file on the server. The application presents summaries per
category and per month.

The project is intended as an intermediate-level exercise. It uses
only PHP, JavaScript, and CSS. It uses no query languages and no
external APIs.

## 2. Purpose and Scope

The application exists to demonstrate a small, complete web project
with clear separation between server logic, client behavior, and
presentation.

Scope and constraints:

- The project uses exactly three source files: `index.php`, `app.js`,
  and `style.css`.
- Data persistence is handled by PHP writing a JSON file.
- No database and no SQL are used.
- No external libraries, frameworks, or APIs are used.
- All logic runs either on the server in `index.php` or in the
  browser in `app.js`.
- Styling is handled entirely by `style.css`.
- The application assumes a single user and does not implement
  authentication.

## 3. Key Features

- Add an expense with a date, category, amount, and optional note.
- List expenses in reverse chronological order.
- Delete an expense with a confirmation prompt.
- View totals per category for the current month.
- View totals per month for all recorded months.
- Filter the visible list by category and by month.
- Validate input in the browser for immediate feedback.
- Validate input on the server as the authoritative check.

## 4. Technology Stack

- PHP for the server entry point, request handling, validation, and
  file storage.
- JavaScript for client behavior and dynamic updates.
- CSS for presentation and responsive layout.
- JSON for data storage.

No external dependencies are required.

## 5. Project Structure

The project contains the following files and folders:

- `index.php`: the single entry point and the only server-side
  component.
- `app.js`: all client-side behavior.
- `style.css`: all presentation rules.
- `data/`: the folder that holds the JSON data file. It is created
  automatically if missing.
- `README.md`: this document.

If you add screenshots or other visual media, place them in a
dedicated folder such as `images/` or `screenshots/`. See the
Disclaimer section.

## 6. File Responsibilities

This section describes what each file does.

### 6.1 index.php

`index.php` is the single entry point and the only server-side
component. It performs the following duties:

- Serves the HTML document that loads `app.js` and `style.css`.
- Handles form submissions and requests sent by `app.js`.
- Reads and writes the expense data file in JSON format.
- Validates and sanitizes all incoming input on the server side.
- Returns JSON responses to `app.js` for dynamic updates.
- Uses file locking when writing to prevent data corruption.

The HTML structure includes the expense entry form, the expense list
container, and the summary panels. These are populated or refreshed
by `app.js` after each action.

### 6.2 app.js

`app.js` contains all client-side behavior. It performs the following
duties:

- Handles form submission without a full page reload.
- Sends requests to `index.php` and processes JSON responses.
- Renders the expense list dynamically.
- Renders summary totals per category and per month.
- Performs client-side input validation before submitting.
- Provides user feedback for errors and successful actions.

### 6.3 style.css

`style.css` contains all presentation rules. It performs the
following duties:

- Defines layout for the form, list, and summary panels.
- Styles expense rows, including category labels and amounts.
- Provides visual states for errors and empty lists.
- Keeps the interface readable without decorative or unnecessary
  styling.

## 7. Data Model

Each expense record contains the following fields:

- `id`: a unique identifier generated by PHP.
- `date`: the expense date in `YYYY-MM-DD` format.
- `category`: a short text label chosen from a fixed list.
- `amount`: a positive number with two decimal places.
- `note`: an optional short text description.

Records are stored as a JSON array in a data file. PHP reads the
array, modifies it, and writes it back using file locking. The
amount is stored as a number, and PHP formats it for display only
when rendering summaries.

Default allowed categories are: `Food`, `Transport`, `Housing`,
`Utilities`, `Health`, and `Other`. You can adjust this list in
`index.php`.

## 8. Requirements

- PHP installed and available on the local machine. A version that
  supports `declare(strict_types=1)` and typed function signatures
  is recommended. I cannot confirm a specific minimum version from
  the project overview alone.
- A web server able to serve PHP. For local use, the PHP built-in
  server is sufficient.
- A modern web browser with support for `fetch`, `async`, and
  `await`.
- Write permission for the web server process on the data file
  location.

## 9. Installation

1. Place the project files in a directory on your machine. The
   directory should contain `index.php`, `app.js`, and `style.css`.
2. Ensure the web server process can write to the project directory
   so that the `data/` folder and the JSON data file can be created.
3. Start a local PHP server. From the project directory, run:

   ```
   php -S localhost:8000
   ```

4. Open a browser and navigate to
   `http://localhost:8000/index.php`.

The `data/` folder and the `data/expenses.json` file are created
automatically on the first write. I cannot confirm the behavior of
every server configuration. If the folder cannot be created, check
the permissions for the web server process.

## 10. Configuration

Configuration values are defined near the top of `index.php`:

- `$ALLOWED_CATEGORIES`: the list of permitted categories.
- `NOTE_MAX_LENGTH`: the maximum length of the optional note.
- `$DATA_DIR` and `$DATA_FILE`: the location of the JSON data file.

To change the data file location, edit `$DATA_DIR` and `$DATA_FILE`.
Ensure the new location is writable by the web server process.

## 11. Usage

### 11.1 Add an Expense

1. Open the application in your browser.
2. Fill in the date, category, amount, and optional note.
3. Select Add.

The form is validated in the browser and on the server. On success,
the form clears and the list and summaries refresh.

### 11.2 View Expenses

The expense list shows records in reverse chronological order. Each
row shows the date, category, amount, and note. Each row includes a
Delete control.

### 11.3 Delete an Expense

1. Select Delete on a row.
2. Confirm the prompt.

On success, the row is removed and the summaries recalculate.

### 11.4 Filter the List

Use the category and month filters. Filtering combines both fields:
category AND month, each optional. Filtering is performed in the
browser on data already loaded, so no extra requests are needed.

### 11.5 View Summaries

The application shows two summaries:

- Total per category for the current month.
- Total per month for all recorded months.

## 12. Validation and Error Handling

Server-side validation in `index.php` is authoritative. The server
checks that:

- The date format is valid and is a real calendar date.
- The category is in the allowed list.
- The amount is a positive number with up to two decimal places.
- The note length is within the fixed limit.

Invalid requests return a JSON error response with a clear message.
`app.js` displays the message to the user. File write failures are
detected and reported.

## 13. Security and Data Safety

- All input is validated and sanitized in PHP before storage.
- Output is escaped when rendered to prevent markup injection.
- File writes use locking to avoid corruption from concurrent
  requests.
- The data file is not placed in a publicly served directory if the
  server configuration allows moving it outside the web root. If it
  must remain in the web root, PHP blocks direct access through the
  entry point design.

I cannot confirm behavior under concurrent multi-user access beyond
the protection offered by file locking.

## 14. Accessibility and Responsive Design

The interface is designed to be readable and usable across screen
sizes. The following practices are applied:

- Semantic HTML elements.
- Labels associated with form controls.
- Visible keyboard focus indicators on interactive elements.
- Minimum touch target height on form controls and buttons.
- Feedback messages that carry a text prefix, so meaning is not
  conveyed by color alone.
- Respect for the user's reduced-motion preference.
- Responsive layout that prevents horizontal overflow on smaller
  screens.

Full compliance with any specific accessibility standard has not
been verified. I cannot confirm conformance without a manual audit
and assistive technology testing.

## 15. Known Limitations

- The application assumes PHP is installed and running locally.
- The application assumes the web server process has write
  permission for the data file location.
- The application does not scale to large data sets, since JSON is
  rewritten on each change.
- The application does not include user accounts, multi-user
  support, import or export, charts, or external notifications.
  These are excluded to keep the project small and within the stated
  file and technology limits.
- I cannot confirm behavior under concurrent multi-user access
  beyond the protection offered by file locking.

## 16. Contributing

Contributions should follow the project conventions:

- Keep the code split across the three files, with no inline CSS or
  inline JavaScript.
- Follow Allman style for PHP and JavaScript.
- Include the required documentation header in each source file.
- Keep every line within a reasonable length and avoid decorative
  formatting.
- Include a change summary when submitting updates.

To report a problem or propose a change, please submit a pull request
or open an issue on the corresponding GitHub repository.

## 17. Disclaimer

```
UNDER NO CIRCUMSTANCES SHOULD IMAGES OR EMOJIS BE INCLUDED DIRECTLY IN
THIS FILE. ALL VISUAL MEDIA, INCLUDING SCREENSHOTS AND IMAGES OF THE
APPLICATION, MUST BE STORED IN A DEDICATED FOLDER WITHIN THE PROJECT
DIRECTORY. THIS FOLDER SHOULD BE CLEARLY STRUCTURED AND NAMED
ACCORDINGLY TO INDICATE THAT IT CONTAINS ALL VISUAL CONTENT RELATED TO
THE APPLICATION, FOR EXAMPLE A FOLDER NAMED IMAGES, SCREENSHOTS, OR
MEDIA. THE AUTHOR IS NOT LIABLE OR RESPONSIBLE FOR ANY MALFUNCTIONS,
DEFECTS, OR ISSUES THAT MAY OCCUR AS A RESULT OF COPYING, MODIFYING, OR
USING THIS SOFTWARE. IF ANY PROBLEMS OR ERRORS ARE ENCOUNTERED, PLEASE
DO NOT ATTEMPT TO FIX THEM SILENTLY OR OUTSIDE THE PROJECT. INSTEAD,
SUBMIT A PULL REQUEST OR OPEN AN ISSUE ON THE CORRESPONDING GITHUB
REPOSITORY SO THAT IT CAN BE ADDRESSED APPROPRIATELY BY THE MAINTAINERS
OR CONTRIBUTORS.
```

---

END OF DOCUMENT

---