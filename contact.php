<?php
require_once 'database.php';
require_once 'functions.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email) || !validate_email($email)) $errors[] = 'Valid email is required';
    if (empty($message)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
        
        if ($stmt->execute([$name, $email, $subject, $message])) {
            set_flash('success', 'Thank you for contacting us! We will get back to you soon.');
            redirect('contact.php');
        } else {
            $errors[] = 'Failed to send message. Please try again.';
        }
    }
}

$page_title = 'Contact Us';
include 'header.php';
?>

<section class="about-hero">
    <div class="container">
        <h1>Contact Us</h1>
        <p>Have questions? We'd love to hear from you</p>
    </div>
</section>

<div class="container">
    <div class="contact-grid">
        <div class="contact-form">
            <h2 style="margin-bottom: 1rem;">Send Us a Message</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="name">Name *</label>
                    <input type="text" id="name" name="name" value="<?= $_POST['name'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" value="<?= $_POST['email'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" value="<?= $_POST['subject'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="6" required><?= $_POST['message'] ?? '' ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Send Message</button>
            </form>
        </div>
        
        <div class="contact-info">
            <h2 style="margin-bottom: 1rem;">Get In Touch</h2>
            <p style="color: #6b7280; margin-bottom: 2rem;">
                We're here to help and answer any questions you might have. We look forward to hearing from you!
            </p>
            
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div>
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📧</div>
                    <h3 style="margin-bottom: 0.25rem;">Email</h3>
                    <p style="color: #6b7280;">info@helpus.org</p>
                </div>
                
                <div>
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📞</div>
                    <h3 style="margin-bottom: 0.25rem;">Phone</h3>
                    <p style="color: #6b7280;">+256 700 000 000</p>
                </div>
                
                <div>
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📍</div>
                    <h3 style="margin-bottom: 0.25rem;">Address</h3>
                    <p style="color: #6b7280;">Kampala, Uganda</p>
                </div>
                
                <div>
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">⏰</div>
                    <h3 style="margin-bottom: 0.25rem;">Business Hours</h3>
                    <p style="color: #6b7280;">Monday - Friday: 9:00 AM - 5:00 PM</p>
                    <p style="color: #6b7280;">Saturday: 10:00 AM - 2:00 PM</p>
                </div>
            </div>
            
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
                <h3 style="margin-bottom: 1rem;">Follow Us</h3>
                <div class="social-links">
                    <a href="#" class="social-link">Facebook</a>
                    <a href="#" class="social-link">Twitter</a>
                    <a href="#" class="social-link">Instagram</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
