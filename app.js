// ****************************
// FILE NAME: app.js
// ****************************
// PURPOSE:
// Client-side behavior for expense-log-php. Handles form submission
// without a full page reload, sends requests to index.php, processes
// JSON responses, renders the expense list dynamically, renders
// summary totals per category and per month, performs client-side
// input validation before submitting, and provides user feedback for
// errors and successful actions.
// ****************************

// Assumptions (documented, adjustable):
//   Filters combine: category AND month, each optional.
//   Delete requires a confirmation prompt.
//   Categories are read from the form select element.

'use strict';

// Cached DOM references.
const form = document.getElementById('expense-form');
const dateInput = document.getElementById('date');
const categoryInput = document.getElementById('category');
const amountInput = document.getElementById('amount');
const noteInput = document.getElementById('note');
const formMessage = document.getElementById('form-message');
const listElement = document.getElementById('expense-list');
const listMessage = document.getElementById('list-message');
const categorySummary = document.getElementById('category-summary');
const monthSummary = document.getElementById('month-summary');
const filterCategory = document.getElementById('filter-category');
const filterMonth = document.getElementById('filter-month');

// In-memory copy of loaded records, newest operations update it.
let records = [];

// Build the list of allowed categories from the form select.
function getCategories()
{
    const options = [];
    for (const option of categoryInput.options)
    {
        options.push(option.value);
    }
    return options;
}

// Escape text before inserting into HTML.
function escapeText(value)
{
    const div = document.createElement('div');
    div.textContent = String(value);
    return div.innerHTML;
}

// Format a number as currency-like text with two decimals.
function formatAmount(value)
{
    return Number(value).toFixed(2);
}

// Show a message in a target element. A short text prefix is added
// so that meaning is not conveyed by color alone.
function showMessage(element, text, isError)
{
    const prefix = isError ? 'Error: ' : 'Notice: ';
    element.textContent = prefix + text;
    element.classList.toggle('error', Boolean(isError));
    element.classList.toggle('success', !isError && text !== '');
}

// Clear a target message element.
function clearMessage(element)
{
    element.textContent = '';
    element.classList.remove('error');
    element.classList.remove('success');
}

// Validate the form fields on the client side before sending.
function validateForm()
{
    const categories = getCategories();
    const date = dateInput.value.trim();
    const category = categoryInput.value;
    const amount = amountInput.value.trim();
    const note = noteInput.value.trim();

    if (!/^\d{4}-\d{2}-\d{2}$/.test(date))
    {
        return 'Date must use the YYYY-MM-DD format.';
    }
    if (categories.indexOf(category) === -1)
    {
        return 'Select a valid category.';
    }
    if (!/^\d+(\.\d{1,2})?$/.test(amount) || Number(amount) <= 0)
    {
        return 'Amount must be a positive number with up to two ' +
            'decimals.';
    }
    if (note.length > 200)
    {
        return 'Note exceeds 200 characters.';
    }
    return '';
}

// Send a request to index.php and parse the JSON response.
async function callApi(action, body)
{
    const options = {
        method: body ? 'POST' : 'GET',
        headers: {}
    };
    if (body)
    {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }
    const url = 'index.php?action=' + encodeURIComponent(action);
    const response = await fetch(url, options);
    let data = null;
    try
    {
        data = await response.json();
    }
    catch (err)
    {
        throw new Error('The server returned an invalid response.');
    }
    if (!response.ok || !data || data.ok !== true)
    {
        const message = data && data.error
            ? data.error
            : 'The request failed.';
        throw new Error(message);
    }
    return data;
}

// Load records from the server and refresh the UI.
async function loadRecords()
{
    try
    {
        const data = await callApi('list');
        records = Array.isArray(data.records) ? data.records : [];
        clearMessage(listMessage);
        renderAll();
    }
    catch (err)
    {
        showMessage(listMessage, err.message, true);
    }
}

// Render the expense list, summaries, and apply filters.
function renderAll()
{
    renderList();
    renderCategorySummary();
    renderMonthSummary();
}

// Return records sorted in reverse chronological order.
function sortedRecords()
{
    return records.slice().sort((a, b) =>
    {
        if (a.date < b.date)
        {
            return 1;
        }
        if (a.date > b.date)
        {
            return -1;
        }
        return 0;
    });
}

// Return records that match the active filters.
function filteredRecords()
{
    const category = filterCategory.value;
    const month = filterMonth.value;
    return sortedRecords().filter((record) =>
    {
        if (category && record.category !== category)
        {
            return false;
        }
        if (month && String(record.date).slice(0, 7) !== month)
        {
            return false;
        }
        return true;
    });
}

// Render the filtered expense list.
function renderList()
{
    const items = filteredRecords();
    listElement.innerHTML = '';
    if (items.length === 0)
    {
        showMessage(listMessage, 'No expenses to display.', false);
        return;
    }
    clearMessage(listMessage);
    for (const record of items)
    {
        const li = document.createElement('li');
        li.className = 'expense-row';
        li.innerHTML =
            '<span class="cell date">' +
            escapeText(record.date) + '</span>' +
            '<span class="cell category">' +
            escapeText(record.category) + '</span>' +
            '<span class="cell amount">' +
            escapeText(formatAmount(record.amount)) + '</span>' +
            '<span class="cell note">' +
            escapeText(record.note || '') + '</span>' +
            '<button type="button" class="delete" ' +
            'data-id="' + escapeText(record.id) + '">Delete</button>';
        listElement.appendChild(li);
    }
}

// Render totals per category for the current calendar month.
function renderCategorySummary()
{
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const prefix = year + '-' + month;
    const totals = {};
    for (const record of records)
    {
        if (String(record.date).slice(0, 7) !== prefix)
        {
            continue;
        }
        const key = record.category;
        totals[key] = (totals[key] || 0) + Number(record.amount);
    }
    renderSummary(categorySummary, totals, prefix);
}

// Render totals per month for all recorded months.
function renderMonthSummary()
{
    const totals = {};
    for (const record of records)
    {
        const key = String(record.date).slice(0, 7);
        totals[key] = (totals[key] || 0) + Number(record.amount);
    }
    renderSummary(monthSummary, totals, null);
}

// Render a totals object into a summary list element.
function renderSummary(element, totals, emptyLabel)
{
    element.innerHTML = '';
    const keys = Object.keys(totals).sort();
    if (keys.length === 0)
    {
        const li = document.createElement('li');
        li.className = 'summary-empty';
        li.textContent = 'No data.';
        element.appendChild(li);
        return;
    }
    for (const key of keys)
    {
        const li = document.createElement('li');
        li.className = 'summary-row';
        li.innerHTML =
            '<span class="summary-key">' + escapeText(key) + '</span>' +
            '<span class="summary-value">' +
            escapeText(formatAmount(totals[key])) + '</span>';
        element.appendChild(li);
    }
}

// Handle form submission without a full page reload.
form.addEventListener('submit', async (event) =>
{
    event.preventDefault();
    clearMessage(formMessage);
    const validationError = validateForm();
    if (validationError)
    {
        showMessage(formMessage, validationError, true);
        return;
    }
    const payload = {
        date: dateInput.value.trim(),
        category: categoryInput.value,
        amount: amountInput.value.trim(),
        note: noteInput.value.trim()
    };
    try
    {
        await callApi('add', payload);
        form.reset();
        showMessage(formMessage, 'Expense added.', false);
        await loadRecords();
    }
    catch (err)
    {
        showMessage(formMessage, err.message, true);
    }
});

// Handle delete clicks through event delegation.
listElement.addEventListener('click', async (event) =>
{
    const target = event.target;
    if (!target || !target.classList.contains('delete'))
    {
        return;
    }
    const id = target.getAttribute('data-id');
    if (!id)
    {
        return;
    }
    const confirmed = window.confirm(
        'Delete this expense? This cannot be undone.');
    if (!confirmed)
    {
        return;
    }
    try
    {
        await callApi('delete', { id: id });
        await loadRecords();
    }
    catch (err)
    {
        showMessage(listMessage, err.message, true);
    }
});

// Re-render the list when filters change. No extra requests needed.
filterCategory.addEventListener('change', renderList);
filterMonth.addEventListener('change', renderList);

// Load records on initial page load.
loadRecords();