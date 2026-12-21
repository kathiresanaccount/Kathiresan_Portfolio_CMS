<?php

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_contact_message') {
    try {
        verify_csrf();
        $name = trim(preg_replace('/[\r\n\t]+/', ' ', $_POST['name'] ?? '') ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim(preg_replace('/[\r\n\t]+/', ' ', $_POST['subject'] ?? '') ?? '');
        $mobile = trim(preg_replace('/[\r\n\t]+/', ' ', $_POST['mobile'] ?? '') ?? '');
        $message = trim(str_replace(["\r\n", "\r"], "\n", $_POST['message'] ?? ''));

        if ($name === '' || strlen($name) > 150) {
            throw new InvalidArgumentException('Please enter your name.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if ($subject === '' || strlen($subject) > 200) {
            throw new InvalidArgumentException('Please enter a subject of up to 200 characters.');
        }
        if (strlen($mobile) < 7 || strlen($mobile) > 40) {
            throw new InvalidArgumentException('Please enter a valid mobile number.');
        }
        if ($message === '' || strlen($message) > 5000) {
            throw new InvalidArgumentException('Please enter a message of up to 5,000 characters.');
        }

        $recipient = 'kathiresannic@gmail.com';

        db()->exec(
            'CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                email VARCHAR(190) NOT NULL,
                mobile VARCHAR(40) NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $storedMessage = "Subject: {$subject}\n\n{$message}";
        db()->prepare(
            'INSERT INTO contact_messages (name, email, mobile, message) VALUES (?, ?, ?, ?)'
        )->execute([$name, $email, $mobile, $storedMessage]);

        $submittedAt = date('Y-m-d H:i:s');
        $emailBody = "Visitor Name: {$name}\n"
            . "Visitor Email: {$email}\n"
            . "Subject: {$subject}\n"
            . "Visitor Mobile Number: {$mobile}\n"
            . "Date/Time: {$submittedAt}\n\n"
            . "Message:\n{$message}";
        try {
            $emailConfig = require __DIR__ . '/config/email.php';
            $smtpUsername = $emailConfig['username'];
            $smtpPassword = $emailConfig['password'];
            if ($smtpPassword === 'YOUR_GMAIL_APP_PASSWORD') {
                throw new RuntimeException('Gmail SMTP credentials are not configured.');
            }

            $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = $emailConfig['host'];
            $mailer->SMTPAuth = true;
            $mailer->Username = $smtpUsername;
            $mailer->Password = $smtpPassword;
            $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port = $emailConfig['port'];
            $mailer->CharSet = 'UTF-8';
            $mailer->setFrom($smtpUsername, $emailConfig['from_name']);
            $mailer->addAddress($recipient);
            $mailer->addReplyTo($email, $name);
            $mailer->Subject = 'New portfolio contact message: ' . $subject;
            $mailer->Body = $emailBody;
            $mailer->send();

            $_SESSION['contact_message_feedback'] = ['success', 'Message sent successfully!'];
        } catch (Throwable $mailException) {
            error_log('Contact notification email failed: ' . $mailException->getMessage());
            $_SESSION['contact_message_feedback'] = [
                'warning',
                'Message saved successfully, but the notification email could not be sent. Please try again later.',
            ];
        }
    } catch (InvalidArgumentException $exception) {
        $_SESSION['contact_message_feedback'] = ['error', $exception->getMessage()];
    } catch (Throwable $exception) {
        error_log('Contact message submission failed: ' . $exception->getMessage());
        $_SESSION['contact_message_feedback'] = [
            'error',
            'Your message could not be sent. Please try again later.',
        ];
    }

    redirect('index.php#send-message');
}

$contactFeedback = $_SESSION['contact_message_feedback'] ?? null;
unset($_SESSION['contact_message_feedback']);

require __DIR__ . '/includes/header.php';

$contactMap = [];
foreach ($contacts as $contact) {
    $contactMap[$contact['label']] = $contact['value'];
}

$profilePhoto = !empty($profile['photo'])
    ? 'uploads/profile/' . rawurlencode($profile['photo'])
    : null;

$experienceText = (string) ($profile['experience'] ?? '');
$experienceText = preg_replace('/<br\s*\/?>/i', "\n", $experienceText) ?? $experienceText;
$experienceItems = preg_split('/\R+/', $experienceText) ?: [];
$experienceItems = array_values(array_filter(array_map(
    static fn (string $item): string => trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8'))),
    $experienceItems
), static fn (string $item): bool => $item !== ''));

if (count($experienceItems) === 1 && str_word_count($experienceItems[0]) > 20) {
    $sentenceItems = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9])/', $experienceItems[0]) ?: [];
    $experienceItems = array_values(array_filter(array_map('trim', $sentenceItems)));
}
?>
<aside class="profile-column lg:col-span-4 lg:sticky lg:top-8">

    <section class="profile-card glass-panel">
        <div class="profile-card__accent"></div>
        <div class="profile-card__intro">
            <div class="profile-photo-frame">
                <?php if ($profilePhoto): ?>
                    <img
                        class="profile-photo"
                        src="<?= e($profilePhoto) ?>"
                        alt="<?= e($profile['full_name']) ?>"
                        loading="eager"
                        decoding="async"
                    >
                <?php else: ?>
                    <div class="profile-photo profile-photo--fallback" aria-label="Profile photo unavailable">
                        <i class="fa-solid fa-user"></i>
                    </div>
                <?php endif; ?>
                <span class="availability-dot" title="Available for development"></span>
            </div>
            <span class="status-pill">
                <span class="status-pill__dot"></span>
                Available for development
            </span>
            <h1 class="profile-name"><?= e($profile['full_name']) ?></h1>
            <p class="profile-tamil"><?= e($profile['tamil_name']) ?></p>
            <p class="profile-role">
                <i class="fa-solid fa-code"></i>
                <?= e($profile['designation']) ?>
            </p>
            <p class="profile-organization">
                <i class="fa-solid fa-building-columns"></i>
                <?= e($profile['organization']) ?>
            </p>
        </div>

        <div class="profile-divider"></div>

        <div class="contact-list" id="contact-details">
            <?php foreach ($contacts as $contact): ?>
                <?php
                $contactHref = match ($contact['label']) {
                    'Email' => 'mailto:' . $contact['value'],
                    'Phone' => 'tel:' . $contact['value'],
                    'Location' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($contact['value']),
                    default => '#',
                };
                $contactDisplayValue = (string) $contact['value'];
                if ($contact['label'] === 'Location') {
                    $addressParts = array_map('trim', explode(',', $contactDisplayValue));
                    $city = trim((string) end($addressParts));
                    $contactDisplayValue = trim(preg_replace(
                        '/\s*(?:[-–—]\s*)?\d{3,}(?:[\s-]+\d+)*\s*$/u',
                        '',
                        $city
                    ) ?? $city);
                }
                $locationAttributes = $contact['label'] === 'Location'
                    ? ' target="_blank" rel="noopener noreferrer"'
                    : '';
                ?>
                <a class="contact-item<?= $contact['label'] === 'Location' ? ' contact-item--location' : '' ?>" href="<?= e($contactHref) ?>"<?= $locationAttributes ?>>
                    <span class="contact-icon">
                        <i class="fa-solid <?= e($contact['icon'] ?: 'fa-circle-info') ?>"></i>
                    </span>
                    <span>
                        <?php if ($contact['label'] !== 'Location'): ?>
                            <small><?= e($contact['label']) ?></small>
                        <?php endif; ?>
                        <strong><?= e($contactDisplayValue) ?></strong>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

    

        <div class="social-list">
            <?php foreach ($socials as $social): ?>
                <a
                    class="social-link"
                    href="<?= e($social['url']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    title="<?= e($social['platform_name']) ?>"
                >
                    <i class="<?= e($social['icon']) ?>"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
     <section class="profile-facts glass-panel">
        <div class="profile-fact">
            <span><i class="fa-solid fa-award"></i> Qualification</span>
            <strong><?= e($profile['qualification']) ?></strong>
        </div>
        <div class="profile-fact profile-fact--experience">
            <span><i class="fa-solid fa-timeline"></i> Experience</span>
            <strong><?= e(implode(', ', $experienceItems)) ?></strong>
        </div>
    </section>

</aside>

<main class="main-column lg:col-span-8">
    <nav class="profile-navigation" aria-label="Portfolio sections">
        <button class="profile-navigation__toggle" type="button" aria-expanded="false" aria-controls="portfolio-navigation-links" aria-label="Toggle section navigation">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <div class="profile-navigation__links" id="portfolio-navigation-links">
            <a href="#professional-overview">Professional</a>
            <a href="#project-showcase">Project Showcase</a>
            <a href="#resume-certificates">Resume</a>
            <a href="#certificates">Certificates</a>
            <a href="#contact-details">Contact Details</a>
        </div>
    </nav>
    <section class="section-panel glass-panel reveal-on-load" id="professional-overview">
        <div class="section-heading">
            <div class="section-icon section-icon--cyan"><i class="fa-solid fa-user-gear"></i></div>
            <div>
                <p class="eyebrow">Profile </p>
                <h3>Professional Overview</h3>
                <p>Full Stack PHP Developer | Application Support &amp; Implementation Specialist</p>
            </div>
        </div>
        <p class="overview-copy">Full Stack PHP Developer with 3+ years of experience in PHP, MySQL, JavaScript, HTML, CSS, and Bootstrap. Experienced in web application development, database management, technical support, testing, troubleshooting, and enterprise application implementation. Skilled in building reliable, user-friendly, and business-focused web solutions.</p>
        <div class="subsection-heading">
            <span>Core technical capabilities</span>
            <span class="subsection-line"></span>
        </div>
        <div class="skill-list">
            <?php foreach ($skills as $skill): ?>
                <span class="skill-chip <?= e($skill['color_class'] ?: 'skill-chip--cyan') ?>">
                    <i class="<?= e($skill['icon']) ?>"></i>
                    <?= e($skill['name']) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="project-section reveal-on-load" id="project-showcase">
        <div class="section-heading section-heading--outside">
            <div class="section-icon section-icon--purple"><i class="fa-solid fa-diagram-project"></i></div>
            <div>
                <p class="eyebrow">Selected work</p>
               <h3>Project Showcase</h3>
<p>Government enterprise applications, workflow-driven systems, and full-stack web solutions.</p>
            </div>
            <div class="segmented-control" role="tablist" aria-label="Project category">
                <button class="segment-button is-active" id="tab-official" data-project-tab="official" type="button" role="tab" aria-selected="true">Official / Govt Projects</button>
                <button class="segment-button" id="tab-personal" data-project-tab="personal" type="button" role="tab" aria-selected="false">Personal Projects</button>
            </div>
        </div>

        <?php foreach (['official' => 'content-official', 'personal' => 'content-personal'] as $type => $id): ?>
            <div
                class="project-grid <?= $type === 'personal' ? 'is-hidden' : '' ?>"
                id="<?= e($id) ?>"
                role="tabpanel"
            >
                <?php foreach ($projects as $project): ?>
                    <?php if ($project['project_type'] !== $type) continue; ?>
                    <article class="project-card glass-panel" data-project-id="<?= (int) $project['id'] ?>" tabindex="0">
                        <div class="project-card__topline">
                            <span class="project-category"><?= e($project['category']) ?></span>
                            <span class="project-status"><span></span> Active System</span>
                        </div>
                        <div class="project-number">0<?= (int) $project['id'] ?></div>
                        <h3><?= e($project['title']) ?></h3>
                        <p><?= e($project['short_description']) ?></p>
                        <div class="project-technologies">
                            <?php foreach (array_filter(array_map('trim', explode(',', $project['languages'] ?? ''))) as $language): ?>
                                <span><?= e($language) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <button class="project-link" type="button">
                            View detailed explanation <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="documents-section reveal-on-load" id="resume-certificates" aria-labelledby="documents-title">
        <div class="section-heading section-heading--outside">
            <div class="section-icon section-icon--emerald"><i class="fa-solid fa-file-circle-check"></i></div>
            <div>
                <p class="eyebrow">Career documents</p>
                <h3 id="documents-title">Resume &amp; Certificates</h3>
                <p>Explore the latest resume and verified professional credentials.</p>
            </div>
        </div>

        <?php if ($resume): ?>
        <section class="resume-card glass-panel">
            <div class="resume-card__visual"><i class="fa-solid fa-file-pdf"></i><span>PDF</span></div>
            <div class="resume-card__body">
                <div class="resume-card__heading">
                    <div>
                        <p class="eyebrow">Career document </p>
                        <h3>Professional Resume</h3>
                        <p>PHP Developer | Full Stack Web Developer</p>
                    </div>
                    <span class="document-badge"><i class="fa-solid fa-circle-check"></i> Latest Resume</span>
                </div>
                <p class="resume-file"><i class="fa-solid fa-paperclip"></i> <?= e($resume['file_name']) ?></p>
                <div class="resume-actions">
                    <button class="button button--primary" type="button" data-open-modal="resume-viewer-modal"><i class="fa-solid fa-eye"></i> View Resume</button>
                    <a class="button button--secondary" href="uploads/resume/<?= e(rawurlencode($resume['file_name'])) ?>" download><i class="fa-solid fa-download"></i> Download</a>
                </div>
            </div>
        </section>
        <?php endif; ?>

    <section class="section-panel glass-panel" id="certificates">
        <div class="section-heading">
            <div class="section-icon section-icon--cyan"><i class="fa-solid fa-certificate"></i></div>
            <div>
                <p class="eyebrow">Verified credentials</p>
                <h3>Certificates</h3>
                <p>Verified professional learning and technical credentials.</p>
            </div>
        </div>
        <div class="certificate-grid">
            <?php foreach ($certificates as $certificate): ?>
                <article class="certificate-card" data-certificate-id="<?= (int) $certificate['id'] ?>" tabindex="0">
                    <div class="certificate-preview">
                        <?php if ($certificate['certificate_image']): ?>
                            <img src="uploads/certificates/<?= e(rawurlencode($certificate['certificate_image'])) ?>" alt="<?= e($certificate['certificate_title']) ?>">
                        <?php else: ?>
                            <div class="certificate-placeholder"><i class="fa-solid fa-award"></i><span>Certificate Preview</span></div>
                        <?php endif; ?>
                        <span class="verified-badge"><i class="fa-solid fa-check"></i> Verified</span>
                    </div>
                    <div class="certificate-card__body">
                        <h3><?= e($certificate['certificate_title']) ?></h3>
                        <p><?= e($certificate['issuer']) ?></p>
                        <time><?= e($certificate['issue_date'] ?: 'Professional certification') ?></time>
                        <button class="certificate-link" type="button">View Certificate <i class="fa-solid fa-arrow-up-right-from-square"></i></button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    </section>

    <section class="section-panel glass-panel" id="send-message" aria-labelledby="contact-form-title">
        <div class="section-heading">
            <div class="section-icon section-icon--cyan"><i class="fa-solid fa-envelope"></i></div>
            <div>
                <p class="eyebrow">Get in touch</p>
                <h3 id="contact-form-title">Send Message / Contact Me</h3>
            </div>
        </div>
        <?php if ($contactFeedback): ?>
            <p class="contact-form-feedback contact-form-feedback--<?= e($contactFeedback[0]) ?>" role="status">
                <?= e($contactFeedback[1]) ?>
            </p>
        <?php endif; ?>
        <form class="contact-form" method="post" action="index.php#send-message">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_contact_message">
            <div class="contact-form__fields">
                <div class="contact-form__field">
                    <label for="contact-name">Name</label>
                    <input id="contact-name" name="name" type="text" maxlength="150" autocomplete="name" required>
                </div>
                <div class="contact-form__field">
                    <label for="contact-email">Email</label>
                    <input id="contact-email" name="email" type="email" maxlength="190" autocomplete="email" required>
                </div>
                <div class="contact-form__field">
                    <label for="contact-mobile">Mobile Number</label>
                    <input id="contact-mobile" name="mobile" type="tel" maxlength="40" autocomplete="tel" required>
                </div>
                <div class="contact-form__field contact-form__field--full">
                    <label for="contact-subject">Subject</label>
                    <input id="contact-subject" name="subject" type="text" maxlength="200" required>
                </div>
                <div class="contact-form__field contact-form__field--full">
                    <label for="contact-message">Message</label>
                    <textarea id="contact-message" name="message" rows="3" maxlength="5000" required></textarea>
                </div>
            </div>
            <button class="button button--primary" type="submit"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
        </form>
    </section>
</main>

<div id="project-detail-modal" class="modal-shell" aria-hidden="true">
    <div class="modal-panel modal-panel--wide" role="dialog" aria-modal="true" aria-labelledby="p-title">
        <div class="modal-header">
            <div><span id="p-category" class="modal-kicker"></span><h3 id="p-title"></h3></div>
            <button class="modal-close" type="button" data-close-modal aria-label="Close project details"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="p-explanation" class="modal-copy"></p>
        <div id="p-languages" class="modal-tags"></div>
        <p id="p-models" class="modal-detail"></p>
        <a id="p-site-url" class="button button--primary button--full" target="_blank" rel="noopener">Open Live Site <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
    </div>
</div>

<div id="resume-viewer-modal" class="modal-shell" aria-hidden="true">
    <div class="modal-panel modal-panel--document" role="dialog" aria-modal="true" aria-labelledby="resume-modal-title">
        <div class="modal-header">
            <div><span class="modal-kicker">Document preview</span><h3 id="resume-modal-title">Resume Preview</h3></div>
            <button class="modal-close" type="button" data-close-modal aria-label="Close resume preview"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php if ($resume): ?>
            <iframe class="document-frame" src="uploads/resume/<?= e(rawurlencode($resume['file_name'])) ?>" title="Resume PDF preview"></iframe>
            <div class="modal-actions">
                <a class="button button--secondary" href="uploads/resume/<?= e(rawurlencode($resume['file_name'])) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square"></i> Open in New Tab</a>
                <a class="button button--primary" href="uploads/resume/<?= e(rawurlencode($resume['file_name'])) ?>" download><i class="fa-solid fa-download"></i> Download</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="cert-viewer-modal" class="modal-shell" aria-hidden="true">
    <div class="modal-panel modal-panel--document" role="dialog" aria-modal="true" aria-labelledby="c-title">
        <div class="modal-header">
            <div><span class="modal-kicker">Verified credential</span><h3 id="c-title"></h3></div>
            <button class="modal-close" type="button" data-close-modal aria-label="Close certificate preview"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="c-issuer" class="modal-meta"></p>
        <p id="c-date" class="modal-meta"></p>
        <p id="c-desc" class="modal-copy"></p>
        <div id="c-preview" class="certificate-modal-preview"></div>
        <a id="c-download" class="button button--primary button--full" target="_blank" rel="noopener" download><i class="fa-solid fa-download"></i> Download Certificate</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
