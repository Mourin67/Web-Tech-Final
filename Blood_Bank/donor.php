<?php
require_once 'config.php';
date_default_timezone_set('Asia/Dhaka');

/* Temporary donor session until the shared login system is connected. */
if (!isset($_SESSION['donor_id'])) {
    $stmt = $pdo->prepare("INSERT INTO donor_profiles (full_name, email, phone, address, blood_group) VALUES ('', '', '', '', NULL)");
    $stmt->execute();
    $_SESSION['donor_id'] = $pdo->lastInsertId();
}
$donorId = (int)$_SESSION['donor_id'];

if (empty($_SESSION['donor_csrf_token'])) {
    $_SESSION['donor_csrf_token'] = bin2hex(random_bytes(32));
}

function donorEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$validBloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
$errors = [];
$profileMessage = $_SESSION['profile_message'] ?? '';
$availabilityMessage = $_SESSION['availability_message'] ?? '';
unset($_SESSION['profile_message'], $_SESSION['availability_message']);

$profile = ['fullName'=>'', 'email'=>'', 'phone'=>'', 'address'=>'', 'bloodGroup'=>''];
$availability = ['date'=>'', 'time'=>''];
$donationHistory = [];
$notifications = [];
$totalDonations = 0;
$pendingBloodGroupChange = false;

$stmt = $pdo->prepare("SELECT * FROM donor_profiles WHERE donor_id = ?");
$stmt->execute([$donorId]);
$row = $stmt->fetch();

if ($row) {
    $profile = [
        'fullName' => $row['full_name'],
        'email' => $row['email'],
        'phone' => $row['phone'],
        'address' => $row['address'],
        'bloodGroup' => $row['blood_group'] ?? ''
    ];
}

/* Save donor profile */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveProfile'])) {
    if (!hash_equals($_SESSION['donor_csrf_token'], $_POST['csrf_token'] ?? '')) exit('Invalid form submission. Please refresh the page.');
    $name = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $newBloodGroup = $_POST['donorBloodGroup'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^01[0-9]{9}$/', $phone) ||
        !in_array($newBloodGroup, $validBloodGroups, true)) {
        $errors['fullName'] = 'Please enter valid profile information.';
    }

    $oldBloodGroup = $profile['bloodGroup'];
    $changingBloodGroup = ($oldBloodGroup !== '' && $newBloodGroup !== $oldBloodGroup);
    $uploadName = '';

    if ($changingBloodGroup && empty($errors)) {
        $check = $pdo->prepare("SELECT request_id FROM blood_group_change_requests WHERE donor_id = ? AND status = 'Pending Approval'");
        $check->execute([$donorId]);

        if ($check->fetch()) {
            $errors['bloodGroupDocument'] = 'You already have a request waiting for admin approval.';
        } elseif (!isset($_FILES['bloodGroupDocument']) || $_FILES['bloodGroupDocument']['error'] !== UPLOAD_ERR_OK) {
            $errors['bloodGroupDocument'] = 'Please upload a supporting document.';
        } else {
            $file = $_FILES['bloodGroupDocument'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $types = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'];

            if ($file['size'] > 5 * 1024 * 1024 || !isset($types[$mime])) {
                $errors['bloodGroupDocument'] = 'Only PDF, JPG or PNG files up to 5 MB are allowed.';
            } else {
                $folder = __DIR__ . '/private_uploads/blood_group_docs/';
                if (!is_dir($folder)) {
                    mkdir($folder, 0750, true);
                }
                $uploadName = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                if (!move_uploaded_file($file['tmp_name'], $folder . $uploadName)) {
                    $errors['bloodGroupDocument'] = 'Could not upload the document. Please try again.';
                }
            }
        }
    }

    if (empty($errors)) {
        $update = $pdo->prepare("UPDATE donor_profiles SET full_name=?, email=?, phone=?, address=? WHERE donor_id=?");
        $update->execute([$name, $email, $phone, $address, $donorId]);

        if ($oldBloodGroup === '') {
            $updateGroup = $pdo->prepare("UPDATE donor_profiles SET blood_group=? WHERE donor_id=?");
            $updateGroup->execute([$newBloodGroup, $donorId]);
            $_SESSION['profile_message'] = 'Profile saved successfully.';
        } elseif ($changingBloodGroup) {
            $insert = $pdo->prepare("INSERT INTO blood_group_change_requests (donor_id, current_blood_group, requested_blood_group, document_path, status) VALUES (?, ?, ?, ?, 'Pending Approval')");
            $insert->execute([$donorId, $oldBloodGroup, $newBloodGroup, 'private_uploads/blood_group_docs/' . $uploadName]);
            $_SESSION['profile_message'] = 'Profile saved. Your blood-group change request is waiting for admin approval.';
        } else {
            $_SESSION['profile_message'] = 'Profile saved successfully.';
        }

        header('Location: donor.php');
        exit;
    }

    $profile = ['fullName'=>$name, 'email'=>$email, 'phone'=>$phone, 'address'=>$address, 'bloodGroup'=>$oldBloodGroup];
}

/* Save availability */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateAvailability'])) {
    if (!hash_equals($_SESSION['donor_csrf_token'], $_POST['csrf_token'] ?? '')) exit('Invalid form submission. Please refresh the page.');
    $date = $_POST['preferredDate'] ?? '';
    $time = strtoupper(trim($_POST['timeSlot'] ?? ''));

    if ($date === '' || strtotime($date) < strtotime('today') ||
        !preg_match('/^(0?[1-9]|1[0-2]):[0-5][0-9] ?(AM|PM)$/', $time)) {
        $errors['preferredDate'] = 'Please enter a valid future date and time (example: 10:00 AM).';
    } else {
        $save = $pdo->prepare("INSERT INTO donor_availability (donor_id, preferred_date, preferred_time) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE preferred_date=VALUES(preferred_date), preferred_time=VALUES(preferred_time)");
        $save->execute([$donorId, $date, $time]);
        $_SESSION['availability_message'] = 'Availability updated successfully.';
        header('Location: donor.php');
        exit;
    }
    $availability = ['date'=>$date, 'time'=>$time];
}

/* Load dashboard information from the database */
$stmt = $pdo->prepare("SELECT preferred_date, preferred_time FROM donor_availability WHERE donor_id=?");
$stmt->execute([$donorId]);
$availableRow = $stmt->fetch();
if ($availableRow) {
    $availability = ['date'=>$availableRow['preferred_date'], 'time'=>$availableRow['preferred_time']];
}

$stmt = $pdo->prepare("SELECT donation_date, blood_group, units, location, status FROM donation_history WHERE donor_id=? ORDER BY donation_date DESC");
$stmt->execute([$donorId]);
$donationHistory = $stmt->fetchAll();

foreach ($donationHistory as $donation) {
    if ($donation['status'] === 'Completed') {
        $totalDonations += (int)$donation['units'];
    }
}

$stmt = $pdo->prepare("SELECT label, message, type FROM donor_notifications WHERE donor_id=? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$donorId]);
$notifications = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT requested_blood_group FROM blood_group_change_requests WHERE donor_id=? AND status='Pending Approval' ORDER BY request_id DESC LIMIT 1");
$stmt->execute([$donorId]);
$pendingBloodGroupChange = $stmt->fetch();

$nextAppointment = !empty($availability['date']) ? date('M d, Y', strtotime($availability['date'])) : 'Not set';
$todayForDateInput = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <h3>Blood Bank System</h3>
        <div class="nav-links">
            <a href="#" class="active">Dashboard</a>
            <a href="#profileForm">My Profile</a>
            <a href="#donationHistoryTable">Donation History</a>
            <a href="#availabilityForm">Availability</a>
            <a href="#notifications">Notifications</a>
            <a href="#" id="donorLogout">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-heading">
            <h2>Donor Dashboard</h2>
            <p id="donorWelcome">
                <?php echo $profile['fullName'] !== ''
                    ? 'Welcome, ' . donorEscape($profile['fullName']) . '! Thank you for saving lives.'
                    : 'Welcome to the Donor Dashboard.'; ?>
            </p>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h4>TOTAL DONATIONS</h4>
                <h2 id="totalDonations"><?php echo donorEscape($totalDonations); ?> Times</h2>
            </div>
            <div class="summary-card">
                <h4>NEXT APPOINTMENT</h4>
                <h2 id="nextAppointment"><?php echo donorEscape($nextAppointment); ?></h2>
            </div>
            <div class="summary-card">
                <h4>MY BLOOD TYPE</h4>
                <h2 id="myBloodType"><?php echo donorEscape($profile['bloodGroup'] ?: 'Not set'); ?></h2>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="left-section">
                <div class="donation-history">
                    <h3>My Donation History</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Blood Type</th>
                                <th>Units</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="donationHistoryTable">
                            <?php if (empty($donationHistory)): ?>
                                <tr><td colspan="5">No donation history found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($donationHistory as $donation): ?>
                                    <tr>
                                        <td><?php echo donorEscape(date('M d, Y', strtotime($donation['donation_date']))); ?></td>
                                        <td><?php echo donorEscape($donation['blood_group']); ?></td>
                                        <td><?php echo donorEscape($donation['units']); ?> Unit(s)</td>
                                        <td><?php echo donorEscape($donation['location']); ?></td>
                                        <td class="status-completed"><?php echo donorEscape($donation['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="recent-notifications" id="notifications">
                    <h3>Recent System Notifications</h3>
                    <div id="notificationList">
                        <?php if (empty($notifications)): ?>
                            <p>No notifications yet.</p>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification <?php echo donorEscape($notification['type']); ?>">
                                    <strong><?php echo donorEscape($notification['label']); ?></strong>
                                    <p><?php echo donorEscape($notification['message']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="right-section">
                <div class="information-box">
                    <h3>My Information</h3>
                    <form id="profileForm" method="post" action="donor.php" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo donorEscape($_SESSION['donor_csrf_token']); ?>">
                        <div class="form-group">
                            <label for="fullName">Full Name</label>
                            <input type="text" id="fullName" name="fullName" placeholder="Your name" value="<?php echo donorEscape($profile['fullName']); ?>" required>
                            <?php if (isset($errors['fullName'])): ?><small class="error"><?php echo donorEscape($errors['fullName']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="name@email.com" value="<?php echo donorEscape($profile['email']); ?>" required>
                            <?php if (isset($errors['email'])): ?><small class="error"><?php echo donorEscape($errors['email']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" placeholder="01312345678" value="<?php echo donorEscape($profile['phone']); ?>" required>
                            <?php if (isset($errors['phone'])): ?><small class="error"><?php echo donorEscape($errors['phone']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="address">Home Address</label>
                            <input type="text" id="address" name="address" placeholder="Your address" value="<?php echo donorEscape($profile['address']); ?>">
                            <?php if (isset($errors['address'])): ?><small class="error"><?php echo donorEscape($errors['address']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="donorBloodGroup">Blood Group</label>
                            <select id="donorBloodGroup" name="donorBloodGroup" required>
                                <option value="">Select blood group</option>
                                <?php foreach ($validBloodGroups as $group): ?>
                                    <option value="<?php echo donorEscape($group); ?>" <?php echo $profile['bloodGroup'] === $group ? 'selected' : ''; ?>><?php echo donorEscape($group); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" id="bloodGroupDocumentGroup" style="display:none;">
                            <label for="bloodGroupDocument">Upload blood-group supporting document (PDF/JPG/PNG, max 5 MB)</label>
                            <input type="file" id="bloodGroupDocument" name="bloodGroupDocument" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                            <?php if (isset($errors['bloodGroupDocument'])): ?><small class="error"><?php echo donorEscape($errors['bloodGroupDocument']); ?></small><?php endif; ?>
                        </div>
                        <?php if ($pendingBloodGroupChange): ?>
                            <p class="form-message" role="status">
                                Blood-group change to <?php echo donorEscape($pendingBloodGroupChange['requested_blood_group']); ?> is awaiting admin approval.
                            </p>
                        <?php endif; ?>
                        <button type="submit" name="saveProfile" value="1">Save Profile</button>
                    </form>
                    <p id="profileMessage" class="form-message" role="status"><?php echo donorEscape($profileMessage); ?></p>
                </div>

                <div class="availability-box">
                    <h3>Set Availability</h3>
                    <form id="availabilityForm" method="post" action="donor.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo donorEscape($_SESSION['donor_csrf_token']); ?>">
                        <div class="form-group">
                            <label for="preferredDate">Preferred Date</label>
                            <input type="date" id="preferredDate" name="preferredDate" min="<?php echo donorEscape($todayForDateInput); ?>" value="<?php echo donorEscape($availability['date']); ?>">
                            <?php if (isset($errors['preferredDate'])): ?><small class="error"><?php echo donorEscape($errors['preferredDate']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="timeSlot">Preferred Time Slot</label>
                            <input type="text" id="timeSlot" name="timeSlot" placeholder="Example: 10:00 AM" value="<?php echo donorEscape($availability['time']); ?>">
                            <?php if (isset($errors['timeSlot'])): ?><small class="error"><?php echo donorEscape($errors['timeSlot']); ?></small><?php endif; ?>
                        </div>
                        <button type="submit" name="updateAvailability" value="1">Update Availability</button>
                    </form>
                    <p id="availabilityMessage" class="form-message" role="status"><?php echo donorEscape($availabilityMessage); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const bloodGroupSelect = document.getElementById('donorBloodGroup');
        const documentGroup = document.getElementById('bloodGroupDocumentGroup');
        const documentInput = document.getElementById('bloodGroupDocument');
        const originalBloodGroup = <?php echo json_encode($profile['bloodGroup']); ?>;
        const hasPendingRequest = <?php echo $pendingBloodGroupChange ? 'true' : 'false'; ?>;

        function updateDocumentVisibility() {
            const changed = originalBloodGroup !== '' && bloodGroupSelect.value !== originalBloodGroup;
            documentGroup.style.display = changed && !hasPendingRequest ? 'block' : 'none';
            documentInput.required = changed && !hasPendingRequest;
        }

        bloodGroupSelect.addEventListener('change', updateDocumentVisibility);
        updateDocumentVisibility();
    })();
    </script>
    <script src="script.js"></script>
</body>
</html>
