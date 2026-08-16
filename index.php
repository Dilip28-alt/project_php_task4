<?php
/**
 * Employee Onboarding Wizard - Main Controller & View (index.php)
 * 
 * Manages 3-step form wizard using PHP Sessions:
 * Step 1: Personal Information
 * Step 2: Bank & Salary Details
 * Step 3: Tax Documents & Review
 * Step 4: Completion / Success View
 * 
 * Performs database INSERT to MySQL ONLY when Finish is clicked on Step 3.
 */

// Initialize PHP Session
session_start();

// Initialize onboarding session data structure if not already set
if (!isset($_SESSION['onboarding_data'])) {
    $_SESSION['onboarding_data'] = [
        'full_name'       => '',
        'email'           => '',
        'phone'           => '',
        'address'         => '',
        'bank_account_no' => '',
        'bank_name'       => '',
        'salary'          => '',
        'tax_id'          => ''
    ];
}

// Track active step (Default: 1)
$current_step = isset($_SESSION['current_step']) ? (int)$_SESSION['current_step'] : 1;
$errors = [];

// Handle Form Submissions & Navigation Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: Start Over / Reset Session
    if ($action === 'start_over') {
        unset($_SESSION['onboarding_data']);
        unset($_SESSION['submitted_data']);
        $_SESSION['current_step'] = 1;
        header("Location: index.php");
        exit;
    }

    // Action: Previous Button Navigation
    if ($action === 'previous') {
        if ($current_step === 2) {
            // Save whatever Step 2 data was entered before going back
            $_SESSION['onboarding_data']['bank_account_no'] = trim($_POST['bank_account_no'] ?? '');
            $_SESSION['onboarding_data']['bank_name']       = trim($_POST['bank_name'] ?? '');
            $_SESSION['onboarding_data']['salary']          = trim($_POST['salary'] ?? '');
            $current_step = 1;
        } elseif ($current_step === 3) {
            // Save whatever Step 3 data was entered before going back
            $_SESSION['onboarding_data']['tax_id']          = trim($_POST['tax_id'] ?? '');
            $current_step = 2;
        }
        $_SESSION['current_step'] = $current_step;
        header("Location: index.php");
        exit;
    }

    // Action: Next Button Navigation
    if ($action === 'next') {
        if ($current_step === 1) {
            $full_name = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $phone     = trim($_POST['phone'] ?? '');
            $address   = trim($_POST['address'] ?? '');

            // Server-Side Validation for Step 1
            if (empty($full_name) || strlen($full_name) < 2) {
                $errors[] = "Full Name is required (at least 2 characters).";
            }
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "A valid Email address is required.";
            }
            if (empty($phone) || !preg_match('/^[0-9\-\+\s\(\)]{7,20}$/', $phone)) {
                $errors[] = "A valid Phone number is required.";
            }
            if (empty($address) || strlen($address) < 5) {
                $errors[] = "Address is required (at least 5 characters).";
            }

            // Save to Session and Advance if Valid
            if (empty($errors)) {
                $_SESSION['onboarding_data']['full_name'] = $full_name;
                $_SESSION['onboarding_data']['email']     = $email;
                $_SESSION['onboarding_data']['phone']     = $phone;
                $_SESSION['onboarding_data']['address']   = $address;

                $current_step = 2;
                $_SESSION['current_step'] = $current_step;
                header("Location: index.php");
                exit;
            }
        } elseif ($current_step === 2) {
            $bank_account_no = trim($_POST['bank_account_no'] ?? '');
            $bank_name       = trim($_POST['bank_name'] ?? '');
            $salary          = trim($_POST['salary'] ?? '');

            // Server-Side Validation for Step 2
            if (empty($bank_account_no) || strlen($bank_account_no) < 5) {
                $errors[] = "Bank Account Number is required.";
            }
            if (empty($bank_name) || strlen($bank_name) < 2) {
                $errors[] = "Bank Name is required.";
            }
            if (empty($salary) || !is_numeric($salary) || (float)$salary <= 0) {
                $errors[] = "A valid positive Salary amount is required.";
            }

            // Save to Session and Advance if Valid
            if (empty($errors)) {
                $_SESSION['onboarding_data']['bank_account_no'] = $bank_account_no;
                $_SESSION['onboarding_data']['bank_name']       = $bank_name;
                $_SESSION['onboarding_data']['salary']          = $salary;

                $current_step = 3;
                $_SESSION['current_step'] = $current_step;
                header("Location: index.php");
                exit;
            }
        }
    }

    // Action: Finish Button (Step 3 Final Submission)
    if ($action === 'finish' && $current_step === 3) {
        $tax_id = trim($_POST['tax_id'] ?? '');

        // Server-Side Validation for Step 3
        if (empty($tax_id) || strlen($tax_id) < 3) {
            $errors[] = "Tax ID is required (at least 3 characters).";
        }

        // Validate earlier steps are complete in session
        $data = $_SESSION['onboarding_data'];
        if (empty($data['full_name']) || empty($data['email'])) {
            $errors[] = "Step 1 (Personal Information) is incomplete. Please return to Step 1.";
        }
        if (empty($data['bank_account_no'])) {
            $errors[] = "Step 2 (Bank Details) is incomplete. Please return to Step 2.";
        }

        if (empty($errors)) {
            $_SESSION['onboarding_data']['tax_id'] = $tax_id;

            // Connect to MySQL Database
            require_once 'db.php';

            $full_name       = $_SESSION['onboarding_data']['full_name'];
            $email           = $_SESSION['onboarding_data']['email'];
            $bank_account_no = $_SESSION['onboarding_data']['bank_account_no'];

            // Prepared Statement for MySQL INSERT
            $sql = "INSERT INTO onboarding_submissions (full_name, email, bank_account_no, tax_id) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            if ($stmt) {
                $stmt->bind_param("ssss", $full_name, $email, $bank_account_no, $tax_id);

                if ($stmt->execute()) {
                    // Store submitted summary for victory screen
                    $_SESSION['submitted_data'] = [
                        'full_name'       => $full_name,
                        'email'           => $email,
                        'phone'           => $_SESSION['onboarding_data']['phone'],
                        'address'         => $_SESSION['onboarding_data']['address'],
                        'bank_account_no' => $bank_account_no,
                        'bank_name'       => $_SESSION['onboarding_data']['bank_name'],
                        'salary'          => $_SESSION['onboarding_data']['salary'],
                        'tax_id'          => $tax_id,
                        'submission_id'   => $stmt->insert_id
                    ];

                    // CLEAR THE ONBOARDING SESSION AFTER SUCCESSFUL INSERT
                    unset($_SESSION['onboarding_data']);
                    $_SESSION['current_step'] = 4; // Move to Success Screen

                    $stmt->close();
                    header("Location: index.php");
                    exit;
                } else {
                    $errors[] = "Database Insertion Error: " . htmlspecialchars($stmt->error);
                }
            } else {
                $errors[] = "Failed to prepare SQL statement: " . htmlspecialchars($conn->error);
            }
        }
    }
}

// Retrieve current session data for view population
$formData = $_SESSION['onboarding_data'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Onboarding Wizard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Stylesheet -->
    <link href="style.css" rel="stylesheet">
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">

            <div class="card wizard-card">
                
                <!-- Wizard Header -->
                <div class="wizard-header">
                    <h2><i class="bi bi-person-badge-fill me-2"></i>Employee Onboarding</h2>
                    <p>Complete the 3-step registration process to finalize employee setup.</p>
                </div>

                <?php if ($current_step <= 3): ?>
                <!-- Bootstrap Nav Pills Step Indicator -->
                <div class="step-navigation-container">
                    <ul class="nav nav-pills-custom">
                        
                        <!-- Step 1 Nav Pill -->
                        <li class="nav-item">
                            <span class="nav-link <?php echo $current_step === 1 ? 'active' : ($current_step > 1 ? 'completed' : ''); ?>">
                                <span class="step-number">
                                    <?php echo $current_step > 1 ? '<i class="bi bi-check-lg"></i>' : '1'; ?>
                                </span>
                                <span class="step-title">Personal</span>
                            </span>
                        </li>

                        <!-- Step 2 Nav Pill -->
                        <li class="nav-item">
                            <span class="nav-link <?php echo $current_step === 2 ? 'active' : ($current_step > 2 ? 'completed' : ''); ?>">
                                <span class="step-number">
                                    <?php echo $current_step > 2 ? '<i class="bi bi-check-lg"></i>' : '2'; ?>
                                </span>
                                <span class="step-title">Bank & Salary</span>
                            </span>
                        </li>

                        <!-- Step 3 Nav Pill -->
                        <li class="nav-item">
                            <span class="nav-link <?php echo $current_step === 3 ? 'active' : ''; ?>">
                                <span class="step-number">3</span>
                                <span class="step-title">Tax & Review</span>
                            </span>
                        </li>

                    </ul>
                </div>
                <?php endif; ?>

                <div class="wizard-body">
                    
                    <!-- Server-Side Error Alert -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <h6 class="alert-heading fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Validation Error</h6>
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Form Start -->
                    <form id="onboardingForm" action="index.php" method="POST" data-step="<?php echo $current_step; ?>" novalidate>

                        <!-- ========================================== -->
                        <!-- STEP 1: Personal Information              -->
                        <!-- ========================================== -->
                        <?php if ($current_step === 1): ?>
                            <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-person-fill text-primary me-2"></i>Step 1: Personal Information</h4>
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($formData['full_name'] ?? ''); ?>" 
                                       placeholder="e.g., Dileep Kumar" required>
                                <div class="invalid-feedback">Please enter full name (at least 2 characters).</div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" 
                                       placeholder="e.g., dileep@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" 
                                       placeholder="e.g., +1 (555) 019-2834" required>
                                <div class="invalid-feedback">Please enter a valid phone number.</div>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="address" name="address" rows="3" 
                                          placeholder="e.g., 123 Innovation Way, Tech Suite 400" required><?php echo htmlspecialchars($formData['address'] ?? ''); ?></textarea>
                                <div class="invalid-feedback">Please enter a valid address (at least 5 characters).</div>
                            </div>

                            <div class="wizard-footer">
                                <div></div>
                                <button type="submit" name="action" value="next" class="btn btn-primary btn-custom btn-next" id="btn-next" disabled>
                                    Next <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        <?php endif; ?>


                        <!-- ========================================== -->
                        <!-- STEP 2: Bank & Salary Details             -->
                        <!-- ========================================== -->
                        <?php if ($current_step === 2): ?>
                            <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-bank2 text-primary me-2"></i>Step 2: Bank & Salary Details</h4>
                            
                            <div class="mb-3">
                                <label for="bank_account_no" class="form-label">Bank Account Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bank_account_no" name="bank_account_no" 
                                       value="<?php echo htmlspecialchars($formData['bank_account_no'] ?? ''); ?>" 
                                       placeholder="e.g., 9876543210123" required>
                                <div class="invalid-feedback">Please enter account number (at least 5 characters).</div>
                            </div>

                            <div class="mb-3">
                                <label for="bank_name" class="form-label">Bank Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                       value="<?php echo htmlspecialchars($formData['bank_name'] ?? ''); ?>" 
                                       placeholder="e.g., JPMorgan Chase / HDFC Bank" required>
                                <div class="invalid-feedback">Please enter Bank Name.</div>
                            </div>

                            <div class="mb-3">
                                <label for="salary" class="form-label">Annual Salary ($) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" id="salary" name="salary" 
                                       value="<?php echo htmlspecialchars($formData['salary'] ?? ''); ?>" 
                                       placeholder="e.g., 75000.00" required>
                                <div class="invalid-feedback">Please enter a valid positive salary amount.</div>
                            </div>

                            <div class="wizard-footer">
                                <button type="submit" name="action" value="previous" class="btn btn-secondary btn-custom" formnovalidate>
                                    <i class="bi bi-arrow-left"></i> Previous
                                </button>
                                <button type="submit" name="action" value="next" class="btn btn-primary btn-custom btn-next" id="btn-next" disabled>
                                    Next <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        <?php endif; ?>


                        <!-- ========================================== -->
                        <!-- STEP 3: Tax Documents & Summary Review    -->
                        <!-- ========================================== -->
                        <?php if ($current_step === 3): ?>
                            <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-file-earmark-check-fill text-primary me-2"></i>Step 3: Tax Documents & Review</h4>
                            
                            <div class="mb-4">
                                <label for="tax_id" class="form-label">Tax ID / SSN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="tax_id" name="tax_id" 
                                       value="<?php echo htmlspecialchars($formData['tax_id'] ?? ''); ?>" 
                                       placeholder="e.g., TAX-9988-77" required>
                                <div class="invalid-feedback">Please enter a valid Tax ID.</div>
                            </div>

                            <!-- Summary Review Component -->
                            <div class="review-card">
                                <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-journal-text me-2"></i>Review All Information</h5>

                                <div class="row">
                                    <!-- Personal Info Review -->
                                    <div class="col-md-6 mb-3">
                                        <div class="review-section-title"><i class="bi bi-person me-1"></i> Personal Information</div>
                                        <div class="review-item">
                                            <span class="review-label">Full Name:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['full_name'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Email:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['email'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Phone:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['phone'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Address:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['address'] ?? 'N/A'); ?></span>
                                        </div>
                                    </div>

                                    <!-- Bank & Salary Review -->
                                    <div class="col-md-6 mb-3">
                                        <div class="review-section-title"><i class="bi bi-bank me-1"></i> Bank & Salary Details</div>
                                        <div class="review-item">
                                            <span class="review-label">Bank Account No:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['bank_account_no'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Bank Name:</span> 
                                            <span class="review-value"><?php echo htmlspecialchars($formData['bank_name'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Annual Salary:</span> 
                                            <span class="review-value">$<?php echo htmlspecialchars(number_format((float)($formData['salary'] ?? 0), 2)); ?></span>
                                        </div>
                                        <div class="review-item">
                                            <span class="review-label">Tax ID:</span> 
                                            <span class="review-value" id="review-tax-id"><?php echo htmlspecialchars($formData['tax_id'] ?? 'Not provided'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="wizard-footer">
                                <button type="submit" name="action" value="previous" class="btn btn-secondary btn-custom" formnovalidate>
                                    <i class="bi bi-arrow-left"></i> Previous
                                </button>
                                <button type="submit" name="action" value="finish" class="btn btn-success btn-custom btn-finish" id="btn-finish" disabled>
                                    <i class="bi bi-check-circle-fill"></i> Finish
                                </button>
                            </div>
                        <?php endif; ?>


                        <!-- ========================================== -->
                        <!-- STEP 4: Success View                      -->
                        <!-- ========================================== -->
                        <?php if ($current_step === 4 && isset($_SESSION['submitted_data'])): ?>
                            <?php $sub = $_SESSION['submitted_data']; ?>
                            <div class="success-card">
                                <div class="success-icon">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                                <h3 class="fw-bold text-dark mb-2">Employee Onboarding Completed Successfully!</h3>
                                <p class="text-muted mb-4">The record has been permanently saved to the MySQL database.</p>

                                <div class="alert alert-success d-inline-block text-start mb-4 px-4 py-3 border-0 shadow-sm" style="background-color: #ecfdf5;">
                                    <h6 class="fw-bold text-success mb-2"><i class="bi bi-database-check me-2"></i>Database Record Created</h6>
                                    <div class="small">
                                        <strong>Submission ID:</strong> #<?php echo htmlspecialchars($sub['submission_id']); ?><br>
                                        <strong>Full Name:</strong> <?php echo htmlspecialchars($sub['full_name']); ?><br>
                                        <strong>Email:</strong> <?php echo htmlspecialchars($sub['email']); ?><br>
                                        <strong>Bank Account No:</strong> <?php echo htmlspecialchars($sub['bank_account_no']); ?><br>
                                        <strong>Tax ID:</strong> <?php echo htmlspecialchars($sub['tax_id']); ?>
                                    </div>
                                </div>

                                <div>
                                    <button type="submit" name="action" value="start_over" class="btn btn-primary btn-custom">
                                        <i class="bi bi-plus-circle me-1"></i> Onboard Another Employee
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                    </form>
                    <!-- Form End -->

                </div>
            </div>

        </div>
    </div>
</div>

<!-- jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JavaScript -->
<script src="script.js"></script>

</body>
</html>
