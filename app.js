// ****************************
// FILE NAME: app.js
// ****************************
// PURPOSE:
// Implements expense logging, income management, financial
// calculations, transaction management, navigation, dashboard
// updates, reporting, budget handling, and interactive website
// functionality for Expense Manager. Communicates with index.php
// using fetch and JSON, and applies the fixes recorded in the
// review document.
// ****************************

'use strict';

(function ()
{
    // -------------------------------------------------------------
    // Configuration
    // -------------------------------------------------------------

    const CURRENCIES = {
        ZAR: { symbol: 'R', locale: 'en-ZA' },
        USD: { symbol: '$', locale: 'en-US' },
        EUR: { symbol: '\u20AC', locale: 'de-DE' }
    };

    // Amount pattern shared with the server: up to nine integer
    // digits and up to two decimals.
    const AMOUNT_PATTERN = /^\d{1,9}(\.\d{1,2})?$/;

    // Month pattern shared with the server: 01 through 12.
    const MONTH_PATTERN = /^\d{4}-(0[1-9]|1[0-2])$/;

    // -------------------------------------------------------------
    // State
    // -------------------------------------------------------------

    const state = {
        transactions: [],
        budgets: {},
        currency: 'ZAR'
    };

    // -------------------------------------------------------------
    // Utilities
    // -------------------------------------------------------------

    function $(id)
    {
        return document.getElementById(id);
    }

    function escapeText(value)
    {
        const div = document.createElement('div');
        div.textContent = String(value);
        return div.innerHTML;
    }

    function formatMoney(value)
    {
        const cfg = CURRENCIES[state.currency] || CURRENCIES.ZAR;
        const number = Number(value) || 0;
        return cfg.symbol + ' ' + number.toLocaleString(
            cfg.locale,
            { minimumFractionDigits: 2, maximumFractionDigits: 2 }
        );
    }

    function setStatus(element, text, isError)
    {
        if (!element)
        {
            return;
        }
        const prefix = isError ? 'Error: ' : 'Notice: ';
        element.textContent = prefix + text;
        element.classList.toggle('error', Boolean(isError));
        element.classList.toggle(
            'success',
            !isError && text !== ''
        );
    }

    function clearStatus(element)
    {
        if (!element)
        {
            return;
        }
        element.textContent = '';
        element.classList.remove('error');
        element.classList.remove('success');
    }

    function today()
    {
        const now = new Date();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return now.getFullYear() + '-' + month + '-' + day;
    }

    function currentMonth()
    {
        return today().slice(0, 7);
    }

    function sumBy(list, predicate, valueOf)
    {
        return list.reduce(function (total, item)
        {
            if (predicate(item))
            {
                return total + valueOf(item);
            }
            return total;
        }, 0);
    }

    // Stable ordering helper: newest date first, then by
    // createdAt descending so equal dates do not swap between
    // renders.
    function compareByDateDesc(a, b)
    {
        if (a.date !== b.date)
        {
            return a.date < b.date ? 1 : -1;
        }
        const aCreated = String(a.createdAt || '');
        const bCreated = String(b.createdAt || '');
        if (aCreated !== bCreated)
        {
            return aCreated < bCreated ? 1 : -1;
        }
        return 0;
    }

    function compareByDateAsc(a, b)
    {
        if (a.date !== b.date)
        {
            return a.date < b.date ? -1 : 1;
        }
        const aCreated = String(a.createdAt || '');
        const bCreated = String(b.createdAt || '');
        if (aCreated !== bCreated)
        {
            return aCreated < bCreated ? -1 : 1;
        }
        return 0;
    }

    // -------------------------------------------------------------
    // API
    // -------------------------------------------------------------

    async function callApi(action, body)
    {
        const options = { method: body ? 'POST' : 'GET' };
        if (body)
        {
            options.headers = {
                'Content-Type': 'application/json'
            };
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

    async function loadAll()
    {
        const data = await callApi('list');
        state.transactions = Array.isArray(data.transactions)
            ? data.transactions
            : [];
        state.budgets = data.budgets && typeof data.budgets === 'object'
            ? data.budgets
            : {};
        const settings = data.settings && typeof data.settings === 'object'
            ? data.settings
            : {};
        state.currency = CURRENCIES[settings.currency]
            ? settings.currency
            : 'ZAR';
        // Keep the settings select in sync with the loaded
        // currency, so the user sees the persisted value.
        const select = $('settings-currency');
        if (select)
        {
            select.value = state.currency;
        }
        renderEverything();
    }

    // -------------------------------------------------------------
    // Mobile navigation
    // -------------------------------------------------------------

    function setupMobileNavigation()
    {
        const toggle = $('nav-toggle');
        const nav = $('primary-nav');
        if (!toggle || !nav)
        {
            return;
        }

        function isOpen()
        {
            return toggle.getAttribute('aria-expanded') === 'true';
        }

        function close()
        {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open main menu');
            nav.classList.remove('is-open');
        }

        toggle.addEventListener('click', function ()
        {
            if (isOpen())
            {
                close();
            }
            else
            {
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('aria-label', 'Close main menu');
                nav.classList.add('is-open');
            }
        });

        nav.addEventListener('click', function (event)
        {
            if (event.target && event.target.tagName === 'A')
            {
                close();
            }
        });

        document.addEventListener('keydown', function (event)
        {
            if (event.key === 'Escape' && isOpen())
            {
                close();
                toggle.focus();
            }
        });
    }

    // -------------------------------------------------------------
    // FAQ accordion
    // -------------------------------------------------------------

    function setupFaq()
    {
        document.querySelectorAll('.faq-toggle').forEach(
            function (button)
        {
            button.addEventListener('click', function ()
            {
                const panelId = button.getAttribute('aria-controls');
                const panel = panelId
                    ? document.getElementById(panelId)
                    : null;
                if (!panel)
                {
                    return;
                }
                const expanded =
                    button.getAttribute('aria-expanded') === 'true';
                button.setAttribute(
                    'aria-expanded',
                    expanded ? 'false' : 'true'
                );
                panel.hidden = expanded;
            });
        });
    }

    // -------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------

    function validateTransaction(payload)
    {
        if (payload.description.trim() === '')
        {
            return 'Description is required.';
        }
        if (payload.description.length > 120)
        {
            return 'Description exceeds 120 characters.';
        }
        if (!AMOUNT_PATTERN.test(payload.amount.trim())
            || Number(payload.amount) <= 0)
        {
            return 'Amount must be a positive number with up to ' +
                'nine integer digits and two decimals.';
        }
        if (!/^\d{4}-\d{2}-\d{2}$/.test(payload.date.trim()))
        {
            return 'Date must use the YYYY-MM-DD format.';
        }
        if (payload.note.length > 300)
        {
            return 'Notes exceed 300 characters.';
        }
        return '';
    }

    // -------------------------------------------------------------
    // Expense form
    // -------------------------------------------------------------

    function readExpenseForm()
    {
        return {
            id: $('expense-id').value.trim(),
            type: 'expense',
            description: $('expense-description').value,
            amount: $('expense-amount').value,
            category: $('expense-category').value,
            date: $('expense-date').value,
            method: $('expense-method').value,
            note: $('expense-note').value
        };
    }

    function resetExpenseForm()
    {
        $('expense-id').value = '';
        $('expense-description').value = '';
        $('expense-amount').value = '';
        $('expense-date').value = today();
        $('expense-note').value = '';
        $('expense-submit').textContent = 'Add Expense';
        $('expense-cancel').hidden = true;
        clearStatus($('expense-message'));
    }

    function fillExpenseForm(record)
    {
        $('expense-id').value = record.id;
        $('expense-description').value = record.description;
        $('expense-amount').value = String(record.amount);
        $('expense-category').value = record.category;
        $('expense-date').value = record.date;
        $('expense-method').value = record.method;
        $('expense-note').value = record.note || '';
        $('expense-submit').textContent = 'Update Expense';
        $('expense-cancel').hidden = false;
        window.location.hash = '#expenses';
        $('expense-description').focus();
    }

    function setupExpenseForm()
    {
        $('expense-date').value = today();

        $('expense-form').addEventListener('submit',
            async function (event)
        {
            event.preventDefault();
            const message = $('expense-message');
            clearStatus(message);
            const payload = readExpenseForm();
            const error = validateTransaction(payload);
            if (error)
            {
                setStatus(message, error, true);
                return;
            }
            try
            {
                await callApi('save-transaction', payload);
                resetExpenseForm();
                setStatus(message, 'Expense saved.', false);
                await loadAll();
            }
            catch (err)
            {
                setStatus(message, err.message, true);
            }
        });

        $('expense-cancel').addEventListener('click', function ()
        {
            resetExpenseForm();
        });
    }

    // -------------------------------------------------------------
    // Income form
    // -------------------------------------------------------------

    function readIncomeForm()
    {
        return {
            id: $('income-id').value.trim(),
            type: 'income',
            description: $('income-description').value,
            amount: $('income-amount').value,
            category: $('income-category').value,
            date: $('income-date').value,
            method: $('income-method').value,
            note: $('income-note').value
        };
    }

    function resetIncomeForm()
    {
        $('income-id').value = '';
        $('income-description').value = '';
        $('income-amount').value = '';
        $('income-date').value = today();
        $('income-note').value = '';
        $('income-submit').textContent = 'Add Income';
        $('income-cancel').hidden = true;
        clearStatus($('income-message'));
    }

    function fillIncomeForm(record)
    {
        $('income-id').value = record.id;
        $('income-description').value = record.description;
        $('income-amount').value = String(record.amount);
        $('income-category').value = record.category;
        $('income-date').value = record.date;
        $('income-method').value = record.method;
        $('income-note').value = record.note || '';
        $('income-submit').textContent = 'Update Income';
        $('income-cancel').hidden = false;
        window.location.hash = '#income';
        $('income-description').focus();
    }

    function setupIncomeForm()
    {
        $('income-date').value = today();

        $('income-form').addEventListener('submit',
            async function (event)
        {
            event.preventDefault();
            const message = $('income-message');
            clearStatus(message);
            const payload = readIncomeForm();
            const error = validateTransaction(payload);
            if (error)
            {
                setStatus(message, error, true);
                return;
            }
            try
            {
                await callApi('save-transaction', payload);
                resetIncomeForm();
                setStatus(message, 'Income saved.', false);
                await loadAll();
            }
            catch (err)
            {
                setStatus(message, err.message, true);
            }
        });

        $('income-cancel').addEventListener('click', function ()
        {
            resetIncomeForm();
        });
    }

    // -------------------------------------------------------------
    // Budgets
    // -------------------------------------------------------------

    function setupBudgetForm()
    {
        $('budget-month').value = currentMonth();

        $('budget-form').addEventListener('submit',
            async function (event)
            {
                event.preventDefault();
                const message = $('budget-message');
                clearStatus(message);
                const category = $('budget-category').value;
                const month = $('budget-month').value;
                const amount = $('budget-amount').value;
                if (!MONTH_PATTERN.test(month))
                {
                    setStatus(message,
                        'Month must use the YYYY-MM format and ' +
                        'a month from 01 to 12.', true);
                    return;
                }
                if (!AMOUNT_PATTERN.test(amount)
                    || Number(amount) <= 0)
                {
                    setStatus(message,
                        'Budget amount must be a positive number ' +
                        'with up to nine integer digits and two ' +
                        'decimals.', true);
                    return;
                }
                try
                {
                    await callApi('save-budget', {
                        category: category,
                        month: month,
                        amount: amount
                    });
                    setStatus(message, 'Budget saved.', false);
                    await loadAll();
                }
                catch (err)
                {
                    setStatus(message, err.message, true);
                }
            });
    }

    // -------------------------------------------------------------
    // Settings
    // -------------------------------------------------------------

    function setupSettingsForm()
    {
        $('settings-form').addEventListener('submit',
            async function (event)
            {
                event.preventDefault();
                const message = $('settings-message');
                clearStatus(message);
                const currency = $('settings-currency').value;
                try
                {
                    await callApi('save-settings', {
                        currency: currency
                    });
                    state.currency = currency;
                    setStatus(message, 'Settings saved.', false);
                    renderEverything();
                }
                catch (err)
                {
                    setStatus(message, err.message, true);
                }
            });
    }

    // -------------------------------------------------------------
    // Filtering and sorting
    // -------------------------------------------------------------

    function getFilteredTransactions()
    {
        const search = $('filter-search').value.trim().toLowerCase();
        const type = $('filter-type').value;
        const category = $('filter-category').value;
        const from = $('filter-from').value;
        const to = $('filter-to').value;

        const filtered = state.transactions.filter(function (record)
        {
            if (type && record.type !== type)
            {
                return false;
            }
            if (category && record.category !== category)
            {
                return false;
            }
            if (from && record.date < from)
            {
                return false;
            }
            if (to && record.date > to)
            {
                return false;
            }
            if (search)
            {
                const haystack = (
                    String(record.description || '') + ' ' +
                    String(record.note || '')
                ).toLowerCase();
                if (haystack.indexOf(search) === -1)
                {
                    return false;
                }
            }
            return true;
        });

        const sort = $('filter-sort').value;
        if (sort === 'amount-asc')
        {
            filtered.sort(function (a, b)
            {
                if (a.amount !== b.amount)
                {
                    return a.amount - b.amount;
                }
                return compareByDateDesc(a, b);
            });
        }
        else if (sort === 'amount-desc')
        {
            filtered.sort(function (a, b)
            {
                if (a.amount !== b.amount)
                {
                    return b.amount - a.amount;
                }
                return compareByDateDesc(a, b);
            });
        }
        else if (sort === 'date-asc')
        {
            filtered.sort(compareByDateAsc);
        }
        else
        {
            filtered.sort(compareByDateDesc);
        }

        return filtered;
    }

    function populateFilterCategories()
    {
        const select = $('filter-category');
        const current = select.value;
        const categories = {};
        state.transactions.forEach(function (record)
        {
            categories[record.category] = true;
        });
        const names = Object.keys(categories).sort();
        select.innerHTML = '<option value="">All</option>';
        names.forEach(function (name)
        {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            select.appendChild(option);
        });
        if (names.indexOf(current) !== -1)
        {
            select.value = current;
        }
    }

    // -------------------------------------------------------------
    // Rendering: transaction table
    // -------------------------------------------------------------

    function renderTransactions()
    {
        const body = $('tx-body');
        const message = $('tx-message');
        body.innerHTML = '';
        const items = getFilteredTransactions();

        if (items.length === 0)
        {
            setStatus(message, 'No transactions to display.', false);
            return;
        }
        clearStatus(message);

        items.forEach(function (record)
        {
            const row = document.createElement('tr');
            row.className = record.type === 'income'
                ? 'row-income'
                : 'row-expense';
            row.innerHTML =
                '<td data-label="Date">' +
                escapeText(record.date) + '</td>' +
                '<td data-label="Description">' +
                escapeText(record.description) + '</td>' +
                '<td data-label="Type">' +
                escapeText(record.type) + '</td>' +
                '<td data-label="Category">' +
                escapeText(record.category) + '</td>' +
                '<td data-label="Method">' +
                escapeText(record.method) + '</td>' +
                '<td class="num" data-label="Amount">' +
                escapeText(formatMoney(record.amount)) + '</td>' +
                '<td data-label="Actions" class="row-actions">' +
                '<button type="button" class="action-edit" ' +
                'data-id="' + escapeText(record.id) + '">Edit</button>' +
                '<button type="button" class="action-delete" ' +
                'data-id="' + escapeText(record.id) + '">Delete' +
                '</button>' +
                '</td>';
            body.appendChild(row);
        });
    }

    // -------------------------------------------------------------
    // Rendering: dashboard
    // -------------------------------------------------------------

    function computeTotals()
    {
        const list = state.transactions;
        const income = sumBy(
            list,
            function (r) { return r.type === 'income'; },
            function (r) { return Number(r.amount); }
        );
        const expense = sumBy(
            list,
            function (r) { return r.type === 'expense'; },
            function (r) { return Number(r.amount); }
        );
        const month = currentMonth();
        const monthIncome = sumBy(
            list,
            function (r)
            {
                return r.type === 'income' &&
                    String(r.date).slice(0, 7) === month;
            },
            function (r) { return Number(r.amount); }
        );
        const monthExpense = sumBy(
            list,
            function (r)
            {
                return r.type === 'expense' &&
                    String(r.date).slice(0, 7) === month;
            },
            function (r) { return Number(r.amount); }
        );
        const monthBudgets = state.budgets[month] || {};
        const monthBudgetTotal = Object.keys(monthBudgets).reduce(
            function (total, key)
            {
                return total + (Number(monthBudgets[key]) || 0);
            },
            0
        );

        return {
            income: income,
            expense: expense,
            balance: income - expense,
            monthIncome: monthIncome,
            monthExpense: monthExpense,
            monthBudgetTotal: monthBudgetTotal
        };
    }

    function renderDashboard()
    {
        const totals = computeTotals();

        $('card-balance').textContent =
            formatMoney(totals.balance);
        $('card-income').textContent =
            formatMoney(totals.income);
        $('card-expense').textContent =
            formatMoney(totals.expense);
        // "Available After Budgets" is balance minus the total of
        // this month's budgets. It is not the same as Balance.
        $('card-available').textContent = formatMoney(
            totals.balance - totals.monthBudgetTotal
        );
        $('card-month-expense').textContent =
            formatMoney(totals.monthExpense);
        $('card-month-income').textContent =
            formatMoney(totals.monthIncome);

        renderRecent();
        renderCategoryChart();
        renderIncomeExpenseChart();
        renderBudgetUtilization();
    }

    function renderRecent()
    {
        const listElement = $('recent-list');
        const message = $('recent-message');
        listElement.innerHTML = '';
        const sorted = state.transactions.slice()
            .sort(compareByDateDesc)
            .slice(0, 5);

        if (sorted.length === 0)
        {
            setStatus(message, 'No transactions recorded yet.', false);
            return;
        }
        clearStatus(message);

        sorted.forEach(function (record)
        {
            const li = document.createElement('li');
            li.className = 'recent-item';
            li.innerHTML =
                '<span class="recent-date">' +
                escapeText(record.date) + '</span>' +
                '<span class="recent-desc">' +
                escapeText(record.description) + '</span>' +
                '<span class="recent-amount ' + record.type + '">' +
                escapeText(formatMoney(record.amount)) + '</span>';
            listElement.appendChild(li);
        });
    }

    // Build a horizontal bar chart. Each row shows a label, a bar
    // sized from the absolute value as a percentage of the
    // largest absolute value, and the formatted value. A row
    // class marks negative values so they can be styled
    // differently. This is the fix for the "monthly net chart
    // cannot show a loss" finding.
    function renderBarChart(element, rows, emptyMessage)
    {
        element.innerHTML = '';
        if (rows.length === 0)
        {
            const li = document.createElement('li');
            li.className = 'bar-empty';
            li.textContent = emptyMessage;
            element.appendChild(li);
            return;
        }
        const max = rows.reduce(function (best, row)
        {
            return Math.max(best, Math.abs(row.value));
        }, 0);
        const safeMax = max > 0 ? max : 1;

        rows.forEach(function (row)
        {
            const magnitude = Math.abs(row.value);
            const width = Math.round((magnitude / safeMax) * 100);
            const isNegative = row.value < 0;
            const li = document.createElement('li');
            li.className = 'bar-row' +
                (isNegative ? ' bar-row-negative' : '');
            li.innerHTML =
                '<span class="bar-label">' +
                escapeText(row.label) + '</span>' +
                '<span class="bar-track">' +
                '<span class="bar-fill" style="width:' +
                width + '%"></span>' +
                '</span>' +
                '<span class="bar-value">' +
                escapeText(formatMoney(row.value)) + '</span>';
            element.appendChild(li);
        });
    }

    // Shared category aggregation used by both the dashboard and
    // the report panel.
    function categoryTotals()
    {
        const totals = {};
        state.transactions.forEach(function (record)
        {
            if (record.type !== 'expense')
            {
                return;
            }
            totals[record.category] =
                (totals[record.category] || 0) + Number(record.amount);
        });
        return Object.keys(totals).sort().map(function (name)
        {
            return { label: name, value: totals[name] };
        });
    }

    function renderCategoryChart()
    {
        renderBarChart(
            $('category-chart'),
            categoryTotals(),
            'No expenses recorded.'
        );
    }

    function renderCategoryChartInto(elementId)
    {
        renderBarChart(
            $(elementId),
            categoryTotals(),
            'No expenses recorded.'
        );
    }

    function renderIncomeExpenseChart()
    {
        const totals = computeTotals();
        renderBarChart(
            $('income-expense-chart'),
            [
                { label: 'Income', value: totals.income },
                { label: 'Expenses', value: totals.expense }
            ],
            'No transactions recorded.'
        );
    }

    function renderBudgetUtilization()
    {
        const month = currentMonth();
        const message = $('budget-util-message');
        const monthBudgets = state.budgets[month] || {};
        const rows = [];
        Object.keys(monthBudgets).forEach(function (category)
        {
            const budget = Number(monthBudgets[category]) || 0;
            const actual = sumBy(
                state.transactions,
                function (r)
                {
                    return r.type === 'expense' &&
                        r.category === category &&
                        String(r.date).slice(0, 7) === month;
                },
                function (r) { return Number(r.amount); }
            );
            const utilization = budget > 0
                ? (actual / budget) * 100
                : 0;
            rows.push({
                label: category + ' (' +
                    utilization.toFixed(0) + '%)',
                value: actual
            });
        });
        if (rows.length === 0)
        {
            setStatus(
                message,
                'No budgets defined for this month.',
                false
            );
        }
        else
        {
            clearStatus(message);
        }
        renderBarChart(
            $('budget-utilization'),
            rows,
            'No budgets defined for this month.'
        );
    }

    // -------------------------------------------------------------
    // Rendering: reports
    // -------------------------------------------------------------

    function renderReports()
    {
        renderReportGroup('report-daily', 'day');
        renderReportGroup('report-weekly', 'week');
        renderReportGroup('report-monthly', 'month');
        renderReportGroup('report-annual', 'year');
        renderCategoryChartInto('report-category');
        renderMonthlyCompare();
    }

    function groupExpenses(keyFn)
    {
        const totals = {};
        state.transactions.forEach(function (record)
        {
            if (record.type !== 'expense')
            {
                return;
            }
            const key = keyFn(record.date);
            totals[key] = (totals[key] || 0) + Number(record.amount);
        });
        return Object.keys(totals).sort().map(function (key)
        {
            return { label: key, value: totals[key] };
        });
    }

    function renderReportGroup(elementId, mode)
    {
        const rows = groupExpenses(function (date)
        {
            if (mode === 'day')
            {
                return date;
            }
            if (mode === 'month')
            {
                return date.slice(0, 7);
            }
            if (mode === 'year')
            {
                return date.slice(0, 4);
            }
            const d = new Date(date + 'T00:00:00Z');
            const day = d.getUTCDay() || 7;
            d.setUTCDate(d.getUTCDate() + 4 - day);
            const yearStart = new Date(Date.UTC(
                d.getUTCFullYear(), 0, 1
            ));
            const week = Math.ceil(
                ((d - yearStart) / 86400000 + 1) / 7
            );
            return d.getUTCFullYear() + '-W' +
                String(week).padStart(2, '0');
        });
        renderBarChart(
            $(elementId),
            rows,
            'No expenses recorded.'
        );
    }

    function renderMonthlyCompare()
    {
        const income = {};
        const expense = {};
        state.transactions.forEach(function (record)
        {
            const key = String(record.date).slice(0, 7);
            if (record.type === 'income')
            {
                income[key] = (income[key] || 0) +
                    Number(record.amount);
            }
            else
            {
                expense[key] = (expense[key] || 0) +
                    Number(record.amount);
            }
        });
        const months = {};
        Object.keys(income).forEach(function (m) { months[m] = true; });
        Object.keys(expense).forEach(function (m) { months[m] = true; });
        const rows = Object.keys(months).sort().map(function (m)
        {
            const net = (income[m] || 0) - (expense[m] || 0);
            return { label: m, value: net };
        });
        renderBarChart(
            $('report-compare'),
            rows,
            'No transactions recorded.'
        );
    }

    // -------------------------------------------------------------
    // Transaction actions
    // -------------------------------------------------------------

    function setupTransactionActions()
    {
        $('tx-body').addEventListener('click', async function (event)
        {
            const target = event.target;
            if (!target || target.tagName !== 'BUTTON')
            {
                return;
            }
            const id = target.getAttribute('data-id');
            if (!id)
            {
                return;
            }
            const record = state.transactions.find(
                function (r) { return r.id === id; }
            );
            if (!record)
            {
                return;
            }
            if (target.classList.contains('action-edit'))
            {
                if (record.type === 'expense')
                {
                    fillExpenseForm(record);
                }
                else
                {
                    fillIncomeForm(record);
                }
                return;
            }
            if (target.classList.contains('action-delete'))
            {
                const confirmed = window.confirm(
                    'Delete this transaction? This cannot be undone.'
                );
                if (!confirmed)
                {
                    return;
                }
                try
                {
                    await callApi('delete-transaction', { id: id });
                    await loadAll();
                }
                catch (err)
                {
                    setStatus($('tx-message'), err.message, true);
                }
            }
        });
    }

    // -------------------------------------------------------------
    // Filter listeners
    // -------------------------------------------------------------

    function setupFilterListeners()
    {
        ['filter-search', 'filter-type', 'filter-category',
            'filter-from', 'filter-to', 'filter-sort'].forEach(
            function (id)
            {
                const element = $(id);
                if (!element)
                {
                    return;
                }
                element.addEventListener('input', renderTransactions);
                element.addEventListener('change', renderTransactions);
            }
        );
    }

    // -------------------------------------------------------------
    // Contact form
    // -------------------------------------------------------------

    function setupContactForm()
    {
        const form = $('contact-form');
        const status = $('contact-message-status');
        if (!form || !status)
        {
            return;
        }
        form.addEventListener('submit', function (event)
        {
            event.preventDefault();
            const name = $('contact-name').value.trim();
            const email = $('contact-email').value.trim();
            const subject = $('contact-subject').value.trim();
            const message = $('contact-message').value.trim();
            if (name === '')
            {
                setStatus(status, 'Enter your name.', true);
                return;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
            {
                setStatus(status,
                    'Enter a valid email address.', true);
                return;
            }
            if (subject === '')
            {
                setStatus(status, 'Enter a subject.', true);
                return;
            }
            if (message === '')
            {
                setStatus(status, 'Enter a message.', true);
                return;
            }
            setStatus(status,
                'Validation passed. No message was sent because ' +
                'no backend service is connected to this form.',
                false);
        });
    }

    // -------------------------------------------------------------
    // Bootstrap
    // -------------------------------------------------------------

    function renderEverything()
    {
        renderDashboard();
        renderTransactions();
        renderReports();
        populateFilterCategories();
    }

    async function init()
    {
        setupMobileNavigation();
        setupFaq();
        setupExpenseForm();
        setupIncomeForm();
        setupBudgetForm();
        setupSettingsForm();
        setupTransactionActions();
        setupFilterListeners();
        setupContactForm();

        try
        {
            await loadAll();
        }
        catch (err)
        {
            setStatus(
                $('tx-message'),
                err.message + ' Check that index.php is reachable ' +
                'and that the data directory is writable.',
                true
            );
        }
    }

    if (document.readyState === 'loading')
    {
        document.addEventListener('DOMContentLoaded', init);
    }
    else
    {
        init();
    }
})();