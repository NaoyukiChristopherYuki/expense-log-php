// ****************************
// FILE NAME: app.js
// ****************************
// PURPOSE:
// Handles website interactions, navigation behavior, user interface
// functionality, and client-side validation for the Expense Manager
// website. Includes the mobile navigation menu, the Help Center FAQ
// accordion, and browser-only contact form validation.
// ****************************

'use strict';

// All code is wrapped in a self-invoking function so that internal
// helpers do not become global variables. Only the initial bindings
// remain, and they are stored inside this scope.
(function ()
{
    // -----------------------------------------------------------------
    // Mobile navigation
    // -----------------------------------------------------------------

    // Toggles the mobile navigation menu and keeps ARIA attributes in
    // sync. The menu opens and closes with a single button press.
    function setupMobileNavigation()
    {
        const toggle = document.getElementById('nav-toggle');
        const nav = document.getElementById('primary-nav');

        if (!toggle || !nav)
        {
            return;
        }

        function isOpen()
        {
            return toggle.getAttribute('aria-expanded') === 'true';
        }

        function openMenu()
        {
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Close main menu');
            nav.classList.add('is-open');
        }

        function closeMenu()
        {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open main menu');
            nav.classList.remove('is-open');
        }

        toggle.addEventListener('click', function ()
        {
            if (isOpen())
            {
                closeMenu();
            }
            else
            {
                openMenu();
            }
        });

        // Close the menu after a navigation link is used so the
        // destination is visible on small screens.
        nav.addEventListener('click', function (event)
        {
            const target = event.target;

            if (target && target.tagName === 'A')
            {
                closeMenu();
            }
        });

        // Close the menu when the Escape key is pressed, and return
        // focus to the toggle button for predictable keyboard use.
        document.addEventListener('keydown', function (event)
        {
            if (event.key === 'Escape' && isOpen())
            {
                closeMenu();
                toggle.focus();
            }
        });
    }

    // -----------------------------------------------------------------
    // Help Center FAQ accordion
    // -----------------------------------------------------------------

    // Wires each FAQ toggle so that it shows or hides its panel and
    // updates ARIA attributes accordingly.
    function setupFaqAccordion()
    {
        const toggles = document.querySelectorAll('.faq-toggle');

        toggles.forEach(function (button)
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

                if (expanded)
                {
                    button.setAttribute('aria-expanded', 'false');
                    panel.hidden = true;
                }
                else
                {
                    button.setAttribute('aria-expanded', 'true');
                    panel.hidden = false;
                }
            });
        });
    }

    // -----------------------------------------------------------------
    // Contact form validation
    // -----------------------------------------------------------------

    // Displays a message in the status element under the form. A text
    // prefix is used so meaning is not conveyed by color alone.
    function setFormStatus(element, text, isError)
    {
        if (!element)
        {
            return;
        }

        const prefix = isError ? 'Error: ' : 'Notice: ';
        element.textContent = prefix + text;
        element.classList.toggle('error', Boolean(isError));
        element.classList.toggle('success', !isError && text !== '');
    }

    // Basic email shape check. This is not a full RFC validation and
    // is intended only to catch obvious mistakes in the browser.
    function looksLikeEmail(value)
    {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    // Validates the contact form in the browser only. No data is sent
    // and no delivery is claimed, because no backend exists.
    function setupContactForm()
    {
        const form = document.getElementById('contact-form');
        const status = document.getElementById('contact-message-status');

        if (!form || !status)
        {
            return;
        }

        form.addEventListener('submit', function (event)
        {
            event.preventDefault();

            const nameField = document.getElementById('contact-name');
            const emailField = document.getElementById('contact-email');
            const subjectField =
                document.getElementById('contact-subject');
            const messageField =
                document.getElementById('contact-message');

            const name = nameField ? nameField.value.trim() : '';
            const email = emailField ? emailField.value.trim() : '';
            const subject = subjectField
                ? subjectField.value.trim()
                : '';
            const message = messageField
                ? messageField.value.trim()
                : '';

            if (name === '')
            {
                setFormStatus(status, 'Enter your name.', true);
                return;
            }

            if (!looksLikeEmail(email))
            {
                setFormStatus(status,
                    'Enter a valid email address.', true);
                return;
            }

            if (subject === '')
            {
                setFormStatus(status, 'Enter a subject.', true);
                return;
            }

            if (message === '')
            {
                setFormStatus(status, 'Enter a message.', true);
                return;
            }

            // Validation passed. No transmission occurs. The wording
            // avoids implying that a message was delivered.
            setFormStatus(status,
                'Validation passed. No message was sent because ' +
                'no backend service is connected.', false);
        });
    }

    // -----------------------------------------------------------------
    // Initialization
    // -----------------------------------------------------------------

    // Run each setup function once the document is ready. The script
    // is loaded at the end of the body, so the DOM is already parsed.
    function init()
    {
        setupMobileNavigation();
        setupFaqAccordion();
        setupContactForm();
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