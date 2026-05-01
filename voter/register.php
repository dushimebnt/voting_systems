<?php
// voter/register.php — Self registration for new voters
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['voter_id'])) redirect(SITE_URL . '/voter/elections.php');

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $full_name        = trim($_POST['full_name'] ?? '');
        $national_id      = strtoupper(trim($_POST['national_id'] ?? ''));
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $date_of_birth    = $_POST['date_of_birth'] ?? '';
        $province         = trim($_POST['province'] ?? '');
        $password         = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validation
        if (!$full_name)     $errors[] = 'Full name is required.';
        if (!$national_id)   $errors[] = 'National ID is required.';
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
        if (!$phone)         $errors[] = 'Phone number is required.';
        if (!$date_of_birth) $errors[] = 'Date of birth is required.';
        if (!$province)      $errors[] = 'Province is required.';
        if (!$password)      $errors[] = 'Password is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

        // Age check — must be 18+
        if ($date_of_birth) {
            $dob = new DateTime($date_of_birth);
            $now = new DateTime();
            $age = $now->diff($dob)->y;
            if ($age < 18) $errors[] = 'You must be at least 18 years old to register as a voter.';
        }

        if (empty($errors)) {
            $db = getDB();

            // Check duplicates
            $stmt = $db->prepare("SELECT id FROM voters WHERE email = ? OR voter_id = ?");
            $stmt->execute([$email, $national_id]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email or National ID already exists.';
            } else {
                try {
                    $stmt = $db->prepare("
                        INSERT INTO voters (voter_id, full_name, email, password_hash, phone, date_of_birth, province, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 0)
                    ");
                    // is_active = 0 means PENDING — admin must approve
                    $stmt->execute([
                        $national_id,
                        $full_name,
                        $email,
                        password_hash($password, PASSWORD_BCRYPT),
                        $phone,
                        $date_of_birth,
                        $province,
                    ]);
                    $success = true;
                } catch (PDOException $e) {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Voter Registration — VoteSecure</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div style="background:linear-gradient(135deg,var(--navy) 0%,var(--navy-light) 100%);min-height:100vh;padding:2rem 1rem;">
<div style="max-width:580px;margin:0 auto;">

  <!-- Logo -->
  <div style="text-align:center;margin-bottom:1.5rem;">
    <a href="<?= SITE_URL ?>" style="text-decoration:none;">
      <div style="display:inline-flex;align-items:center;gap:10px;">
        <div style="width:40px;height:40px;background:var(--gold);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;">🗳️</div>
        <span style="font-family:'Playfair Display',serif;font-size:1.4rem;color:var(--white);font-weight:700;">Vote<span style="color:var(--gold);">Secure</span></span>
      </div>
    </a>
  </div>

  <div class="card">
    <div style="background:var(--navy);padding:1.5rem;text-align:center;">
      <h1 style="color:var(--white);font-size:1.5rem;margin-bottom:4px;">Voter Registration</h1>
      <p style="color:var(--slate-light);font-size:0.85rem;">Register to participate in national elections</p>
    </div>

    <div class="card-body">

      <?php if ($success): ?>
      <!-- Success Message -->
      <div style="text-align:center;padding:2rem 1rem;">
        <div style="width:70px;height:70px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 1rem;animation:popIn 0.4s cubic-bezier(0.34,1.56,0.64,1);">⏳</div>
        <h2 style="font-size:1.3rem;color:var(--navy);margin-bottom:0.75rem;">Registration Submitted!</h2>
        <p style="color:var(--slate);font-size:0.9rem;line-height:1.7;">
          Your registration is <strong>pending approval</strong> by the election administrator.<br>
          Once approved, you will be able to log in and vote.<br><br>
          You will be contacted via <strong><?= e($email ?? '') ?></strong> when your account is activated.
        </p>
        <a href="<?= SITE_URL ?>/voter/login.php" class="btn btn-gold mt-3">Go to Login</a>
      </div>

      <?php else: ?>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <div>❌ <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <p style="background:var(--gold-pale);border:1px solid var(--gold);border-radius:8px;padding:10px 14px;font-size:0.83rem;color:var(--navy);margin-bottom:1.25rem;">
          📋 All fields are required. Use your official <strong>National ID</strong> as it appears on your ID card.
        </p>

        <!-- Personal Info -->
        <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--slate);margin-bottom:0.75rem;">Personal Information</div>

        <div class="form-group">
          <label>Full Name (as on National ID) *</label>
          <input type="text" name="full_name" class="form-control" required
                 value="<?= e($_POST['full_name'] ?? '') ?>"
                 placeholder="e.g. UWIMANA Jean Pierre">
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label>National ID Number *</label>
            <input type="text" name="national_id" class="form-control" required
                   value="<?= e($_POST['national_id'] ?? '') ?>"
                   placeholder="e.g. 1199880012345678"
                   maxlength="50">
            <div class="form-text">This becomes your Voter ID</div>
          </div>
          <div class="form-group">
            <label>Date of Birth *</label>
            <input type="date" name="date_of_birth" class="form-control" required
                   value="<?= e($_POST['date_of_birth'] ?? '') ?>"
                   max="<?= date('Y-m-d', strtotime('-18 years')) ?>">
            <div class="form-text">Must be 18 years or older</div>
          </div>
        </div>

        <!-- Contact Info -->
        <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--slate);margin:1.25rem 0 0.75rem;">Contact Information</div>

        <div class="grid-2">
          <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email" class="form-control" required
                   value="<?= e($_POST['email'] ?? '') ?>"
                   placeholder="your@email.com">
          </div>
          <div class="form-group">
            <label>Phone Number *</label>
            <input type="tel" name="phone" class="form-control" required
                   value="<?= e($_POST['phone'] ?? '') ?>"
                   placeholder="e.g. 0781234567">
          </div>
        </div>

        <div class="form-group">
          <label>Province / Region *</label>
          <select name="province" class="form-control" required>
            <option value="">Select your province...</option>
            <option value="Kigali" <?= ($_POST['province']??'')==='Kigali'?'selected':'' ?>>Kigali</option>
            <option value="Northern" <?= ($_POST['province']??'')==='Northern'?'selected':'' ?>>Northern Province</option>
            <option value="Southern" <?= ($_POST['province']??'')==='Southern'?'selected':'' ?>>Southern Province</option>
            <option value="Eastern" <?= ($_POST['province']??'')==='Eastern'?'selected':'' ?>>Eastern Province</option>
            <option value="Western" <?= ($_POST['province']??'')==='Western'?'selected':'' ?>>Western Province</option>
          </select>
        </div>

        <!-- Password -->
        <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--slate);margin:1.25rem 0 0.75rem;">Create Password</div>

        <div class="grid-2">
          <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" class="form-control" required
                   placeholder="Min. 6 characters">
          </div>
          <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" class="form-control" required
                   placeholder="Repeat password">
          </div>
        </div>

        <!-- Terms -->
        <div style="display:flex;align-items:flex-start;gap:10px;margin:1rem 0 1.25rem;padding:12px;background:var(--cream);border-radius:8px;">
          <input type="checkbox" id="terms" name="terms" required style="margin-top:3px;flex-shrink:0;">
          <label for="terms" style="font-size:0.83rem;color:var(--slate);margin:0;font-weight:400;cursor:pointer;">
            I confirm that the information I have provided is accurate and matches my official National ID. I understand that providing false information is a criminal offence.
          </label>
        </div>

        <button type="submit" class="btn btn-gold btn-block btn-lg">
          📝 Submit Registration
        </button>
      </form>

      <p style="text-align:center;margin-top:1.25rem;font-size:0.85rem;color:var(--slate);">
        Already registered? <a href="<?= SITE_URL ?>/voter/login.php" style="color:var(--gold);font-weight:600;">Login here</a>
      </p>

      <?php endif; ?>
    </div>
  </div>

  <p style="text-align:center;color:var(--slate-light);font-size:0.78rem;margin-top:1rem;">
    🔒 Your information is protected and used only for election purposes.
  </p>
</div>
</div>
</body>
</html>
