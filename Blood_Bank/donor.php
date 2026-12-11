<?php
session_start();
date_default_timezone_set('Asia/Dhaka');

// Temporary demo data for the Donor Dashboard.
// This is session-based only; no database is connected here.
if (!isset($_SESSION['donor_profile'])) {
    $_SESSION['donor_profile'] = [
        'fullName' => 'Jamil Hasan',
        'email' => 'jamil@example.com',
        'phone' => '01880918122',
        'address' => 'House 12, Road 5, Dhanmondi, Dhaka',
        'bloodGroup' => 'O+'
    ];
}

if (!isset($_SESSION['donor_history'])) {
    $_SESSION['donor_history'] = [
        ['date' => 'Aug 14, 2026', 'bloodType' => 'O+', 'units' => '1 Unit', 'location' => 'Dhaka Medical College Hospital', 'status' => 'Completed'],
        ['date' => 'May 10, 2026', 'bloodType' => 'O+', 'units' => '1 Unit', 'location' => 'Bangladesh Red Crescent Society', 'status' => 'Completed'],
        ['date' => 'Jun 12, 2026', 'bloodType' => 'O+', 'units' => '1 Unit', 'location' => 'Central Hospital', 'status' => 'Completed'],
        ['date' => 'Oct 05, 2026', 'bloodType' => 'O+', 'units' => '1 Unit', 'location' => 'AIUB donor camp', 'status' => 'Completed']
    ];
}

if (!isset($_SESSION['donor_total_donations'])) {
    $_SESSION['donor_total_donations'] = 7;
}

if (!isset($_SESSION['donor_availability'])) {
    $_SESSION['donor_availability'] = ['date' => '2026-12-15', 'time' => '10:00 AM'];
}

if (!isset($_SESSION['donor_notifications'])) {
    $_SESSION['donor_notifications'] = [
        ['label' => 'TODAY', 'text' => 'Emergency: O+ blood type needed urgently at City General Hospital. Please share with eligible donors.', 'type' => 'emergency'],
        ['label' => 'YESTERDAY', 'text' => 'Reminder: Your next donation appointment is scheduled for December 15, 2026 at 10:00 AM.', 'type' => ''],
        ['label' => '3 DAYS AGO', 'text' => 'Thank You: Your donation of August 14 was processed successfully and dispatched to emergency care.', 'type' => '']
    ];
}

$profile = $_SESSION['donor_profile'];
$availability = $_SESSION['donor_availability'];
$profileMessage = '';
$availabilityMessage = '';
$errors = [];

function donorEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['saveProfile'])) {
        $profile = [
            'fullName' => trim($_POST['fullName'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'bloodGroup' => trim($_POST['donorBloodGroup'] ?? 'O+')
        ];

        if ($profile['fullName'] === '') {
            $errors['fullName'] = 'Full name is required.';
        } elseif (!preg_match('/^[A-Za-z ]+$/', $profile['fullName'])) {
            $errors['fullName'] = 'Only letters and spaces are allowed.';
        }

        if ($profile['email'] === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email address.';
        }

        if ($profile['phone'] === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif (!preg_match('/^01[0-9]{9}$/', $profile['phone'])) {
            $errors['phone'] = 'Phone number must start with 01 and contain 11 digits.';
        }

        if ($profile['address'] !== '' && strlen($profile['address']) < 10) {
            $errors['address'] = 'Address must be at least 10 characters.';
        }

        $validBloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
        if (!in_array($profile['bloodGroup'], $validBloodGroups, true)) {
            $profile['bloodGroup'] = 'O+';
        }

        if (empty($errors)) {
            $_SESSION['donor_profile'] = $profile;
            $profileMessage = 'Profile saved successfully.';
        }
    }

    if (isset($_POST['updateAvailability'])) {
        $availability = [
            'date' => trim($_POST['preferredDate'] ?? ''),
            'time' => strtoupper(trim($_POST['timeSlot'] ?? ''))
        ];

        $selectedDate = DateTime::createFromFormat('Y-m-d', $availability['date']);
        $today = new DateTime('today');

        if ($availability['date'] === '' || !$selectedDate || $selectedDate->format('Y-m-d') !== $availability['date']) {
            $errors['preferredDate'] = 'Please select a valid preferred date.';
        } elseif ($selectedDate < $today) {
            $errors['preferredDate'] = 'Date cannot be in the past.';
        }

        if ($availability['time'] === '') {
            $errors['timeSlot'] = 'Please enter a time slot.';
        } elseif (!preg_match('/^(0?[1-9]|1[0-2]):[0-5][0-9] ?(AM|PM)$/', $availability['time'])) {
            $errors['timeSlot'] = 'Use this format: 10:00 AM';
        }

        if (empty($errors)) {
            $_SESSION['donor_availability'] = $availability;
            $readableDate = date('F j, Y', strtotime($availability['date']));
            $availabilityMessage = 'Availability updated for ' . $readableDate . ' at ' . $availability['time'] . '.';
            array_unshift($_SESSION['donor_notifications'], [
                'label' => 'JUST NOW',
                'text' => 'Availability updated: You are available to donate on ' . $readableDate . ' at ' . $availability['time'] . '.',
                'type' => ''
            ]);
            $_SESSION['donor_notifications'] = array_slice($_SESSION['donor_notifications'], 0, 5);
        }
    }
}

$savedProfile = $_SESSION['donor_profile'];
$savedAvailability = $_SESSION['donor_availability'];
$nextAppointment = $savedAvailability['date'] !== '' ? date('M d, Y', strtotime($savedAvailability['date'])) : 'Not set';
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
            <p id="donorWelcome">Welcome, <?php echo donorEscape($savedProfile['fullName']); ?>! Thank you for saving lives.</p>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h4>TOTAL DONATIONS</h4>
                <h2 id="totalDonations"><?php echo donorEscape($_SESSION['donor_total_donations']); ?> Times</h2>
            </div>
            <div class="summary-card">
                <h4>NEXT APPOINTMENT</h4>
                <h2 id="nextAppointment"><?php echo donorEscape($nextAppointment); ?></h2>
            </div>
            <div class="summary-card">
                <h4>MY BLOOD TYPE</h4>
                <h2 id="myBloodType"><?php echo donorEscape($savedProfile['bloodGroup']); ?></h2>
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
                            <?php foreach ($_SESSION['donor_history'] as $donation): ?>
                                <tr>
                                    <td><?php echo donorEscape($donation['date']); ?></td>
                                    <td><?php echo donorEscape($donation['bloodType']); ?></td>
                                    <td><?php echo donorEscape($donation['units']); ?></td>
                                    <td><?php echo donorEscape($donation['location']); ?></td>
                                    <td class="status-completed"><?php echo donorEscape($donation['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="recent-notifications" id="notifications">
                    <h3>Recent System Notifications</h3>
                    <div id="notificationList">
                        <?php foreach ($_SESSION['donor_notifications'] as $notification): ?>
                            <div class="notification <?php echo donorEscape($notification['type']); ?>">
                                <strong><?php echo donorEscape($notification['label']); ?></strong>
                                <p><?php echo donorEscape($notification['text']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="right-section">
                <div class="information-box">
                    <h3>My Information</h3>
                    <form id="profileForm" method="post" action="donor.php" novalidate>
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
                            <select id="donorBloodGroup" name="donorBloodGroup">
                                <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $group): ?>
                                    <option value="<?php echo donorEscape($group); ?>" <?php echo $profile['bloodGroup'] === $group ? 'selected' : ''; ?>><?php echo donorEscape($group); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="saveProfile" value="1">Save Profile</button>
                    </form>
                    <p id="profileMessage" class="form-message" role="status"><?php echo donorEscape($profileMessage); ?></p>
                </div>

                <div class="availability-box">
                    <h3>Set Availability</h3>
                    <form id="availabilityForm" method="post" action="donor.php" novalidate>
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

    <script src="script.js"></script>
</body>
</html>
