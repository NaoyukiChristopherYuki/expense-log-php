<?php
// ****************************
// FILE NAME: index.php
// ****************************
// PURPOSE:
// Provides the complete website structure, PHP processing,
// navigation, content sections, and footer for the Expense Manager
// website. Contains all HTML, semantic markup, and section content.
// References external style.css and app.js only. Contains no inline
// CSS and no inline JavaScript.
// ****************************

declare(strict_types=1);

// The page is static in content. PHP is used only to centralize
// small repeated values and to render the current year safely.
$site_name = 'Expense Manager';
$site_tagline = 'Manage your finances with clarity and control.';
$current_year = date('Y');

// Escape helper for values placed into the HTML output.
function e(string $value): string
{
    return htmlspecialchars($value,
        ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Contact placeholders. These are intentionally not real addresses.
// Replace them with verified addresses before publishing.
$contact_general = 'general.enquiries@example.invalid';
$contact_support = 'technical.support@example.invalid';
$contact_feedback = 'feedback@example.invalid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?php echo e($site_name); ?>:
    <?php echo e($site_tagline); ?>">
  <title><?php echo e($site_name); ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to main content</a>

  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="#top">
        <span class="brand-name"><?php echo e($site_name); ?></span>
        <span class="brand-tagline">
          <?php echo e($site_tagline); ?>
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
          <li><a href="#about">About Us</a></li>
          <li><a href="#contact">Contact Us</a></li>
          <li><a href="#help">Help Center</a></li>
          <li><a href="#legal">Legal</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main">
    <section id="top" class="hero" aria-labelledby="hero-title">
      <h1 id="hero-title"><?php echo e($site_name); ?></h1>
      <p class="hero-tagline"><?php echo e($site_tagline); ?></p>
    </section>

    <section id="about" class="section"
      aria-labelledby="about-title">
      <h2 id="about-title">About Us</h2>
      <p>
        <?php echo e($site_name); ?> is a simple web tool for recording
        everyday expenses and reviewing basic summaries. It exists to
        make personal financial organization straightforward and
        approachable.
      </p>
      <p>
        The purpose of this website is to help you keep a clear record
        of what you spend. Recording expenses as they happen makes it
        easier to understand where your money goes and to plan with
        confidence.
      </p>
      <p>
        The platform helps users manage expenses by providing a single
        place to enter each expense and to see totals by category and
        by month. Keeping records organized supports better decisions
        about day to day spending.
      </p>
      <p>
        Financial organization matters because it turns scattered
        information into a usable picture. A clear record supports
        planning, reduces uncertainty, and helps you stay in control.
      </p>
      <p>
        We are committed to simplicity and usability. The interface is
        intentionally uncluttered, the language is plain, and the
        controls are familiar so that you can focus on the task rather
        than on learning the tool.
      </p>
    </section>

    <section id="contact" class="section"
      aria-labelledby="contact-title">
      <h2 id="contact-title">Contact Us</h2>
      <p>
        The following contact details are placeholders and are not
        real addresses. Replace them with verified addresses before
        publishing this website.
      </p>

      <div class="contact-grid">
        <div class="contact-card">
          <h3>General enquiries</h3>
          <p class="placeholder">
            <?php echo e($contact_general); ?>
          </p>
        </div>
        <div class="contact-card">
          <h3>Technical support</h3>
          <p class="placeholder">
            <?php echo e($contact_support); ?>
          </p>
        </div>
        <div class="contact-card">
          <h3>Feedback and suggestions</h3>
          <p class="placeholder">
            <?php echo e($contact_feedback); ?>
          </p>
        </div>
      </div>

      <h3 class="form-heading">Send a message</h3>
      <p class="notice">
        This form validates input in your browser only. No message is
        sent, and no data is transmitted or stored. A backend service
        would be required for actual delivery.
      </p>

      <form id="contact-form" class="contact-form" novalidate>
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
        <div class="field">
          <label for="contact-message">Message</label>
          <textarea id="contact-message" name="message" rows="5"
            required></textarea>
        </div>
        <div class="actions">
          <button type="submit">Validate message</button>
        </div>
        <p id="contact-message-status" class="message"
          role="status" aria-live="polite"></p>
      </form>
    </section>

    <section id="help" class="section" aria-labelledby="help-title">
      <h2 id="help-title">Help Center</h2>
      <p>
        Find guidance on the common tasks below. Each topic explains
        what to do in plain language.
      </p>

      <div class="faq" id="faq">
        <div class="faq-item">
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
              Open the application in your browser and review the main
              sections. Begin by recording your first expense with a
              date, category, amount, and optional note.
            </p>
          </div>
        </div>

        <div class="faq-item">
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
              Enter the date, choose a category, and type the amount
              with up to two decimal places. Add a short note if it
              helps you remember the purpose of the expense.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-3"
              id="faq-button-3">
              Managing income
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-3" role="region"
            aria-labelledby="faq-button-3" hidden>
            <p>
              This website focuses on expenses. Income tracking is not
              part of the current scope, and this page does not claim
              otherwise.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-4"
              id="faq-button-4">
              Managing expense categories
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-4" role="region"
            aria-labelledby="faq-button-4" hidden>
            <p>
              Categories come from a fixed list such as Food,
              Transport, Housing, Utilities, Health, and Other. Choose
              the category that best matches the expense.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-5"
              id="faq-button-5">
              Understanding financial reports
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-5" role="region"
            aria-labelledby="faq-button-5" hidden>
            <p>
              Summaries show totals per category for the current month
              and totals per month for all recorded months. These
              figures depend entirely on the data you have entered.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-6"
              id="faq-button-6">
              Managing budgets
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-6" role="region"
            aria-labelledby="faq-button-6" hidden>
            <p>
              Budget features are not part of the current scope. The
              summaries can still help you review spending patterns.
            </p>
          </div>
        </div>

        <div class="faq-item">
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
              This website does not implement user accounts. No sign in
              or account settings are available at this time.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-8"
              id="faq-button-8">
              Password recovery
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-8" role="region"
            aria-labelledby="faq-button-8" hidden>
            <p>
              Because no accounts exist, there is no password to
              recover. If accounts are added in future, recovery steps
              will be documented here.
            </p>
          </div>
        </div>

        <div class="faq-item">
          <h3 class="faq-question">
            <button type="button" class="faq-toggle"
              aria-expanded="false" aria-controls="faq-panel-9"
              id="faq-button-9">
              Troubleshooting common problems
            </button>
          </h3>
          <div class="faq-panel" id="faq-panel-9" role="region"
            aria-labelledby="faq-button-9" hidden>
            <p>
              If a page section does not respond, reload the page and
              confirm that style.css and app.js are present next to
              index.php. If a form rejects input, review the message
              shown below the field.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section id="legal" class="section" aria-labelledby="legal-title">
      <h2 id="legal-title">Legal</h2>
      <p class="notice">
        The legal text below is template content provided for
        demonstration. It is not legal advice and has not been reviewed
        for compliance with any jurisdiction. Consult a qualified
        professional before relying on it.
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
        <p>
          This policy describes how information is handled in this
          demonstration website. It is template text, not legal
          advice.
        </p>
        <h4>Information collected from users</h4>
        <p>
          This website does not collect or transmit personal data. The
          contact form validates input in the browser only and does
          not send the data to a server.
        </p>
        <h4>Personal and financial information processing</h4>
        <p>
          No personal or financial information is processed by this
          website. Any expense records you create in a separate
          application remain under your control.
        </p>
        <h4>Purpose of data collection</h4>
        <p>
          No data is collected, so there is no collection purpose to
          describe for this website.
        </p>
        <h4>Data storage and security</h4>
        <p>
          This website stores no user data. Any storage in a related
          application is the responsibility of that application and
          its operator.
        </p>
        <h4>Information sharing</h4>
        <p>
          This website shares no information with third parties
          because it collects none.
        </p>
        <h4>Data retention</h4>
        <p>
          No retention period applies because no data is retained by
          this website.
        </p>
        <h4>User privacy rights</h4>
        <p>
          Because no data is collected, there is no stored data to
          access, correct, or remove through this website.
        </p>
        <h4>Account and data deletion</h4>
        <p>
          This website has no accounts and no stored data to delete.
        </p>
        <h4>Privacy-related enquiries</h4>
        <p>
          Use the placeholder contact address in the Contact Us
          section for privacy enquiries once it has been replaced with
          a verified address.
        </p>
      </article>

      <article id="terms-conditions" class="legal-doc"
        aria-labelledby="terms-title">
        <h3 id="terms-title">Terms and Conditions</h3>
        <p>
          These terms are template text provided for demonstration.
          They are not legal advice.
        </p>
        <h4>Acceptance of the terms</h4>
        <p>
          By using this website you accept these terms. If you do not
          accept them, do not use the website.
        </p>
        <h4>User responsibilities</h4>
        <p>
          You agree to use the website lawfully and to provide
          accurate information in any form you complete.
        </p>
        <h4>Account requirements</h4>
        <p>
          This website does not provide accounts. No minimum age or
          registration requirement applies here.
        </p>
        <h4>Acceptable use</h4>
        <p>
          Do not attempt to disrupt the website, to gain unauthorized
          access, or to use it for unlawful purposes.
        </p>
        <h4>User account security</h4>
        <p>
          Because no accounts exist, no account credentials are
          issued. Keep any credentials for related applications
          confidential.
        </p>
        <h4>Platform functionality</h4>
        <p>
          The website provides information sections and a browser-only
          form. Functionality may change without notice.
        </p>
        <h4>Intellectual property</h4>
        <p>
          Unless stated otherwise, the content and code of this
          project belong to their respective authors. Do not
          redistribute them without permission.
        </p>
        <h4>Service availability</h4>
        <p>
          The website is provided as is. No guarantee of continuous
          availability is made.
        </p>
        <h4>Limitations of liability</h4>
        <p>
          To the extent permitted by law, the authors are not liable
          for losses arising from use of this website.
        </p>
        <h4>Account termination</h4>
        <p>
          No accounts exist to terminate. Access may be restricted if
          the website is misused.
        </p>
        <h4>Changes to the terms</h4>
        <p>
          These terms may be updated. Continued use after an update
          indicates acceptance of the revised terms.
        </p>
        <h4>Applicable legal jurisdiction</h4>
        <p>
          The applicable jurisdiction is not defined in this
          demonstration. The operator must set it before publication.
        </p>
      </article>

      <article id="cookie-policy" class="legal-doc"
        aria-labelledby="cookie-title">
        <h3 id="cookie-title">Cookie Policy</h3>
        <p>
          This policy is template text provided for demonstration. It
          is not legal advice.
        </p>
        <h4>What cookies are</h4>
        <p>
          Cookies are small text files that a website can store in
          your browser to remember information between visits.
        </p>
        <h4>Why cookies are used</h4>
        <p>
          Cookies may be used to support essential or functional
          behavior. This website does not use cookies.
        </p>
        <h4>Essential cookies</h4>
        <p>
          This website does not set essential cookies.
        </p>
        <h4>Functional cookies</h4>
        <p>
          This website does not set functional cookies.
        </p>
        <h4>Analytics cookies</h4>
        <p>
          This website does not use analytics cookies or any analytics
          technologies.
        </p>
        <h4>Cookie preferences</h4>
        <p>
          Because no cookies are set, no preference controls are
          needed or provided.
        </p>
        <h4>How users can manage cookies</h4>
        <p>
          You can manage or delete cookies through your browser
          settings. This website does not depend on cookies to
          function.
        </p>
      </article>

      <article id="financial-disclaimer" class="legal-doc"
        aria-labelledby="financial-title">
        <h3 id="financial-title">Financial Disclaimer</h3>
        <p>
          This disclaimer is template text provided for
          demonstration. It is not legal advice.
        </p>
        <p>
          This website is intended for expense recording and financial
          organization. It supports keeping records, not providing
          advice.
        </p>
        <p>
          Financial information depends on data provided by the user.
          Any figures shown reflect the records that were entered.
        </p>
        <p>
          Calculations and reports are provided for informational
          purposes only.
        </p>
        <p>
          The platform does not automatically constitute professional
          financial, investment, accounting, or tax advice.
        </p>
        <p>
          Users remain responsible for verifying their financial
          records and for seeking professional advice where
          appropriate.
        </p>
      </article>
    </section>
  </main>

  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <p class="footer-name"><?php echo e($site_name); ?></p>
        <p class="footer-tagline">
          <?php echo e($site_tagline); ?>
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
      Copyright <?php echo e($current_year); ?>.
      <?php echo e($site_name); ?>. All rights reserved.
    </p>
  </footer>

  <script src="app.js"></script>
</body>
</html>