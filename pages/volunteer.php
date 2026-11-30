<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$error = '';
if (post()) {
    verifyCsrf();
    if (formHoneypotTriggered()) {
        flash('success', 'Volunteer application submitted.');
        redirect('volunteer');
    }
    if (formRateLimitExceeded('volunteer', 5, 60)) {
        $error = 'Too many volunteer applications from this connection. Please try again later.';
    } else {
        recordFormAttempt('volunteer');
        $name = clean('full_name', 150);
        $email = emailField('email');
        $phone = clean('phone', 40);
        $age = (int)($_POST['age'] ?? 0);
        $area = clean('area', 120);
        $availability = clean('availability', 120);
        $motivation = clean('motivation', 5000);
        if (!$name || !$email || !$phone || $age < 13 || $age > 100 || !$area || !$availability || mb_strlen($motivation) < 20) {
            $error = 'Please complete the application with valid information.';
        } else {
            try {
                db()->prepare('INSERT INTO volunteer_applications(full_name,email,phone,age,area_of_interest,availability,motivation) VALUES(?,?,?,?,?,?,?)')
                    ->execute([$name, $email, $phone, $age, $area, $availability, $motivation]);
                notifyAdmin('New volunteer application', "From: $name <$email>\nPhone: $phone\nArea of interest: $area\nAvailability: $availability\n\n$motivation\n\nReview it: " . APP_URL . '/admin/volunteers.php', $email);
                flash('success', 'Volunteer application submitted.');
                redirect('volunteer');
            } catch (Throwable $exception) {
                error_log('ATACJL volunteer submission failed: ' . $exception->getMessage());
                $error = 'Your application could not be submitted right now. Please try again later.';
            }
        }
    }
}
$pageTitle = 'Volunteer';
$pageDescription = 'Give your time and skills to cultural, youth and community activities with ATACJL.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell"><p class="eyebrow">Get involved</p><h1>Volunteer with ATACJL.</h1>
<?php if ($error): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>
<form method="post" data-disable-on-submit><?=csrfField()?><?=formHoneypotField('volunteer-website')?>
 <div class="field"><label for="volunteer-name">Full name</label><input id="volunteer-name" name="full_name" autocomplete="name" required></div>
 <div class="field"><label for="volunteer-email">Email</label><input id="volunteer-email" type="email" name="email" autocomplete="email" required></div>
 <div class="field"><label for="volunteer-phone">Phone</label><input id="volunteer-phone" name="phone" autocomplete="tel" required></div>
 <div class="field"><label for="volunteer-age">Age</label><input id="volunteer-age" type="number" min="13" max="100" name="age" required></div>
 <div class="field"><label for="volunteer-area">Area of interest</label><input id="volunteer-area" name="area" placeholder="Culture, youth, sport..." required></div>
 <div class="field"><label for="volunteer-availability">Availability</label><input id="volunteer-availability" name="availability" placeholder="Weekends, evenings..." required></div>
 <div class="field"><label for="volunteer-motivation">Motivation</label><textarea id="volunteer-motivation" name="motivation" minlength="20" maxlength="5000" required></textarea></div>
 <button type="submit" class="btn coral">Apply to volunteer</button>
</form></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
