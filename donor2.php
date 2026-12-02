<?php
session_start();

// Default donor information
if (!isset($_SESSION['donor'])) {
    $_SESSION['donor'] = [
        'fullName' => '',
        'email' => '',
        'phone' => '',
        'address' => '',
        'donorBloodGroup' => 'O+'
    ];
}

if (!isset($_SESSION['availability'])) {
    $_SESSION['availability'] = [
        'preferredDate' => '',
        'timeSlot' => ''
    ];
}

$profileMessage = '';
$availabilityMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['formType']) && $_POST['formType'] === 'profile') {
        $_SESSION['donor'] = [
            'fullName' => trim($_POST['fullName'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'donorBloodGroup' => $_POST['donorBloodGroup'] ?? 'O+'
        ];
        $profileMessage = 'Profile saved successfully!';
    }

    if (isset($_POST['formType']) && $_POST['formType'] === 'availability') {
        $_SESSION['availability'] = [
            'preferredDate' => $_POST['preferredDate'] ?? '',
            'timeSlot' => trim($_POST['timeSlot'] ?? '')
        ];
        $availabilityMessage = 'Availability updated successfully!';
    }
}

$donor = $_SESSION['donor'];
$availability = $_SESSION['availability'];

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$welcomeName = $donor['fullName'] !== '' ? $donor['fullName'] : 'Donor';
$nextAppointment = $availability['preferredDate'] !== ''
    ? $availability['preferredDate'] . ($availability['timeSlot'] !== '' ? ' - ' . $availability['timeSlot'] : '')
    : 'Not set';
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
            <p id="donorWelcome">Welcome, <?= e($welcomeName); ?>! Thank you for saving lives.</p>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h4>TOTAL DONATIONS</h4>
                <h2 id="totalDonations">0 Times</h2>
            </div>
            <div class="summary-card">
                <h4>NEXT APPOINTMENT</h4>
                <h2 id="nextAppointment"><?= e($nextAppointment); ?></h2>
            </div>
            <div class="summary-card">
                <h4>MY BLOOD TYPE</h4>
                <h2 id="myBloodType"><?= e($donor["donorBloodGroup"]); ?></h2>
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
                            <tr>
                                <td colspan="5">No donation records available yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="recent-notifications" id="notifications">
                    <h3>Recent System Notifications</h3>
                    <div id="notificationList">
                        <div class="notification emergency">
                            <strong>IMPORTANT</strong>
                            <p>New notifications will appear here when they are added to the system.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-section">
                <div class="information-box">
                    <h3>My Information</h3>
                    <form id="profileForm" method="POST" action="#profileForm">
                        <input type="hidden" name="formType" value="profile">
                        <div class="form-group">
                            <label for="fullName">Full Name</label>
                            <input type="text" id="fullName" name="fullName" placeholder="Your name" value="<?= e($donor["fullName"]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="name@email.com" value="<?= e($donor["email"]); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" placeholder="01312345678" value="<?= e($donor["phone"]); ?>">
                        </div>
                        <div class="form-group">
                            <label for="address">Home Address</label>
                            <input type="text" id="address" name="address" placeholder="Your address" value="<?= e($donor["address"]); ?>">
                        </div>
                        <div class="form-group">
                            <label for="donorBloodGroup">Blood Group</label>
                            <select id="donorBloodGroup" name="donorBloodGroup">
                                <option value="O+" <?= $donor["donorBloodGroup"] === "O+" ? "selected" : ""; ?>>O+</option>
                                <option value="O-" <?= $donor["donorBloodGroup"] === "O-" ? "selected" : ""; ?>>O-</option>
                                <option value="A+" <?= $donor["donorBloodGroup"] === "A+" ? "selected" : ""; ?>>A+</option>
                                <option value="A-" <?= $donor["donorBloodGroup"] === "A-" ? "selected" : ""; ?>>A-</option>
                                <option value="B+" <?= $donor["donorBloodGroup"] === "B+" ? "selected" : ""; ?>>B+</option>
                                <option value="B-" <?= $donor["donorBloodGroup"] === "B-" ? "selected" : ""; ?>>B-</option>
                                <option value="AB+" <?= $donor["donorBloodGroup"] === "AB+" ? "selected" : ""; ?>>AB+</option>
                                <option value="AB-" <?= $donor["donorBloodGroup"] === "AB-" ? "selected" : ""; ?>>AB-</option>
                            </select>
                        </div>
                        <button type="submit">Save Profile</button>
                    </form>
                    <p id="profileMessage" role="status"><?= e($profileMessage); ?></p>
                </div>

                <div class="availability-box">
                    <h3>Set Availability</h3>
                    <form id="availabilityForm" method="POST" action="#availabilityForm">
                        <input type="hidden" name="formType" value="availability">
                        <div class="form-group">
                            <label for="preferredDate">Preferred Date</label>
                            <input type="date" id="preferredDate" name="preferredDate" value="<?= e($availability["preferredDate"]); ?>">
                        </div>
                        <div class="form-group">
                            <label for="timeSlot">Preferred Time Slot</label>
                            <input type="text" id="timeSlot" name="timeSlot" placeholder="Example: 10:00 AM" value="<?= e($availability["timeSlot"]); ?>">
                        </div>
                        <button type="submit">Update Availability</button>
                    </form>
                    <p id="availabilityMessage" role="status"><?= e($availabilityMessage); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>