<?php
session_start();
date_default_timezone_set('Asia/Dhaka');

// Temporary demo data for the Receiver Dashboard.
// This is session-based only; no database is connected here.
if (!isset($_SESSION['receiver_requests'])) {
    $_SESSION['receiver_requests'] = [
        ['id' => 'REQ-4091', 'bloodType' => 'O+', 'units' => '3 Units', 'date' => 'Oct 24, 2026', 'status' => 'Approved & Transit'],
        ['id' => 'REQ-4092', 'bloodType' => 'B-', 'units' => '2 Units', 'date' => 'Oct 24, 2026', 'status' => 'Pending Approval'],
        ['id' => 'REQ-4088', 'bloodType' => 'A+', 'units' => '5 Units', 'date' => 'Oct 23, 2026', 'status' => 'Completed'],
        ['id' => 'REQ-4085', 'bloodType' => 'O+', 'units' => '8 Units', 'date' => 'Oct 20, 2026', 'status' => 'Completed'],
        ['id' => 'REQ-4081', 'bloodType' => 'AB-', 'units' => '1 Unit', 'date' => 'Oct 18, 2026', 'status' => 'Rejected']
    ];
}

if (!isset($_SESSION['receiver_counts'])) {
    $_SESSION['receiver_counts'] = ['active' => 3, 'completed' => 18, 'pending' => 2];
}

if (!isset($_SESSION['receiver_next_request'])) {
    $_SESSION['receiver_next_request'] = 4093;
}

if (!isset($_SESSION['receiver_search'])) {
    $_SESSION['receiver_search'] = ['bloodGroup' => 'O+', 'unitsNeeded' => '2', 'urgencyLevel' => 'Urgent'];
}

if (!isset($_SESSION['receiver_request_form'])) {
    $_SESSION['receiver_request_form'] = ['requiredBloodType' => 'O+', 'requiredUnits' => '2', 'hospitalName' => 'City Hospital', 'reason' => ''];
}

$searchMessage = '';
$requestMessage = '';
$errors = [];
$search = $_SESSION['receiver_search'];
$requestFormValues = $_SESSION['receiver_request_form'];

function receiverEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['searchStock'])) {
        $search = [
            'bloodGroup' => trim($_POST['bloodGroup'] ?? 'O+'),
            'unitsNeeded' => trim($_POST['unitsNeeded'] ?? ''),
            'urgencyLevel' => trim($_POST['urgencyLevel'] ?? 'Normal')
        ];

        $validBloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
        $validUrgencies = ['Urgent', 'Normal', 'Emergency'];

        if (!in_array($search['bloodGroup'], $validBloodGroups, true)) {
            $search['bloodGroup'] = 'O+';
        }
        if (!in_array($search['urgencyLevel'], $validUrgencies, true)) {
            $search['urgencyLevel'] = 'Normal';
        }

        if ($search['unitsNeeded'] === '' || filter_var($search['unitsNeeded'], FILTER_VALIDATE_INT) === false || (int)$search['unitsNeeded'] < 1) {
            $errors['unitsNeeded'] = 'Enter a valid quantity (minimum 1).';
        }

        $_SESSION['receiver_search'] = $search;
        if (empty($errors)) {
            if ($search['bloodGroup'] === 'O+') {
                $searchMessage = 'Demo stock information only. Live stock will be connected later.';
            } else {
                $searchMessage = 'No demo stock record is available for this blood group. Live stock will be connected later.';
            }
        }
    }

    if (isset($_POST['submitRequest'])) {
        $requestFormValues = [
            'requiredBloodType' => trim($_POST['requiredBloodType'] ?? 'O+'),
            'requiredUnits' => trim($_POST['requiredUnits'] ?? ''),
            'hospitalName' => trim($_POST['hospitalName'] ?? ''),
            'reason' => trim($_POST['reason'] ?? '')
        ];

        $validBloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
        if (!in_array($requestFormValues['requiredBloodType'], $validBloodGroups, true)) {
            $requestFormValues['requiredBloodType'] = 'O+';
        }

        if ($requestFormValues['requiredUnits'] === '' || filter_var($requestFormValues['requiredUnits'], FILTER_VALIDATE_INT) === false || (int)$requestFormValues['requiredUnits'] < 1) {
            $errors['requiredUnits'] = 'Enter a valid quantity (minimum 1).';
        }

        if ($requestFormValues['hospitalName'] !== '' && strlen($requestFormValues['hospitalName']) < 3) {
            $errors['hospitalName'] = 'Hospital name must be at least 3 characters.';
        }

        if (strlen($requestFormValues['reason']) > 200) {
            $errors['reason'] = 'Notes cannot be more than 200 characters.';
        }

        if (empty($errors)) {
            $requestId = 'REQ-' . $_SESSION['receiver_next_request'];
            $_SESSION['receiver_next_request']++;

            array_unshift($_SESSION['receiver_requests'], [
                'id' => $requestId,
                'bloodType' => $requestFormValues['requiredBloodType'],
                'units' => (int)$requestFormValues['requiredUnits'] . ((int)$requestFormValues['requiredUnits'] === 1 ? ' Unit' : ' Units'),
                'date' => date('M d, Y'),
                'status' => 'Pending Approval'
            ]);

            $_SESSION['receiver_counts']['active']++;
            $_SESSION['receiver_counts']['pending']++;
            $requestMessage = 'Request ' . $requestId . ' submitted successfully.';

            $requestFormValues = ['requiredBloodType' => 'O+', 'requiredUnits' => '2', 'hospitalName' => 'City Hospital', 'reason' => ''];
        }

        $_SESSION['receiver_request_form'] = $requestFormValues;
    }
}

$search = $_SESSION['receiver_search'] ?? $search;
$counts = $_SESSION['receiver_counts'];
$requests = $_SESSION['receiver_requests'];
$bloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receiver Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <h3>Blood Bank System</h3>
        <div class="nav-links">
            <a href="#" class="active">Dashboard</a>
            <a href="#searchBloodForm">Search Blood</a>
            <a href="#requestTable">My Requests</a>
            <a href="#requestTable">Request History</a>
            <a href="#" id="receiverLogout">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-heading">
            <h2>Receiver Dashboard</h2>
            <p id="receiverWelcome">Welcome, City Hospital Admin | Registered Facility: City Hospital Emergency Dept.</p>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h4>ACTIVE REQUESTS</h4>
                <h2 id="activeRequestsCount"><?php echo receiverEscape($counts['active']); ?></h2>
            </div>
            <div class="summary-card">
                <h4>COMPLETED REQUESTS</h4>
                <h2 id="completedRequestsCount"><?php echo receiverEscape($counts['completed']); ?></h2>
            </div>
            <div class="summary-card">
                <h4>PENDING APPROVAL</h4>
                <h2 id="pendingRequestsCount"><?php echo receiverEscape($counts['pending']); ?></h2>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="left-section">
                <div class="search-blood-box">
                    <h3>Search Available Blood Stock</h3>
                    <form id="searchBloodForm" method="post" action="receiver.php" novalidate>
                        <div class="search-fields">
                            <div class="form-group">
                                <label for="bloodGroup">Blood Group Required</label>
                                <select id="bloodGroup" name="bloodGroup" required>
                                    <?php foreach ($bloodGroups as $group): ?>
                                        <option value="<?php echo receiverEscape($group); ?>" <?php echo $search['bloodGroup'] === $group ? 'selected' : ''; ?>><?php echo receiverEscape($group); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="unitsNeeded">Units Needed</label>
                                <input type="number" id="unitsNeeded" name="unitsNeeded" min="1" value="<?php echo receiverEscape($search['unitsNeeded']); ?>" required>
                                <?php if (isset($errors['unitsNeeded'])): ?><small class="error"><?php echo receiverEscape($errors['unitsNeeded']); ?></small><?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="urgencyLevel">Urgency Level</label>
                                <select id="urgencyLevel" name="urgencyLevel">
                                    <?php foreach (['Urgent', 'Normal', 'Emergency'] as $urgency): ?>
                                        <option value="<?php echo receiverEscape($urgency); ?>" <?php echo $search['urgencyLevel'] === $urgency ? 'selected' : ''; ?>><?php echo receiverEscape($urgency); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="searchStock" value="1">Search Stock</button>
                        </div>
                    </form>

                    <div class="search-results">
                        <h4>Search Results:</h4>
                        <table>
                            <thead>
                                <tr>
                                    <th>Blood Type</th>
                                    <th>Units Available</th>
                                    <th>Blood Bank Location</th>
                                </tr>
                            </thead>
                            <tbody id="searchResultsTable">
                                <?php if ($search['bloodGroup'] === 'O+'): ?>
                                    <tr>
                                        <td>O+</td>
                                        <td>821 Units (Optimal)</td>
                                        <td>Central Hospital</td>
                                    </tr>
                                <?php else: ?>
                                    <tr><td colspan="3">No demo stock record for this blood group.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php if ($searchMessage !== ''): ?><p class="form-message" role="status"><?php echo receiverEscape($searchMessage); ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="current-requests">
                    <h3>My Current Blood Requests</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Blood Type</th>
                                <th>Units</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="requestTable">
                            <?php foreach ($requests as $request): ?>
                                <?php
                                $statusClass = 'status-pending';
                                if ($request['status'] === 'Completed') {
                                    $statusClass = 'status-completed';
                                } elseif ($request['status'] === 'Rejected') {
                                    $statusClass = 'status-rejected';
                                } elseif ($request['status'] === 'Approved & Transit') {
                                    $statusClass = 'status-approved';
                                }
                                ?>
                                <tr>
                                    <td><?php echo receiverEscape($request['id']); ?></td>
                                    <td><?php echo receiverEscape($request['bloodType']); ?></td>
                                    <td><?php echo receiverEscape($request['units']); ?></td>
                                    <td><?php echo receiverEscape($request['date']); ?></td>
                                    <td class="<?php echo receiverEscape($statusClass); ?>"><?php echo receiverEscape($request['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="right-section">
                <div class="request-blood-box">
                    <h3>Request Blood (New Entry)</h3>
                    <form id="requestBloodForm" method="post" action="receiver.php" novalidate>
                        <div class="form-group">
                            <label for="requiredBloodType">Required Blood Type</label>
                            <select id="requiredBloodType" name="requiredBloodType" required>
                                <?php foreach ($bloodGroups as $group): ?>
                                    <option value="<?php echo receiverEscape($group); ?>" <?php echo $requestFormValues['requiredBloodType'] === $group ? 'selected' : ''; ?>><?php echo receiverEscape($group); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="requiredUnits">Units Required</label>
                            <input type="number" id="requiredUnits" name="requiredUnits" min="1" value="<?php echo receiverEscape($requestFormValues['requiredUnits']); ?>" required>
                            <?php if (isset($errors['requiredUnits'])): ?><small class="error"><?php echo receiverEscape($errors['requiredUnits']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="hospitalName">Hospital / Facility Name (if applicable)</label>
                            <input type="text" id="hospitalName" name="hospitalName" placeholder="Enter hospital or facility name" value="<?php echo receiverEscape($requestFormValues['hospitalName']); ?>">
                            <?php if (isset($errors['hospitalName'])): ?><small class="error"><?php echo receiverEscape($errors['hospitalName']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="reason">Reason for Request / Notes</label>
                            <textarea id="reason" name="reason" rows="3" maxlength="200" placeholder="Type emergency notes or specific patient details here..."><?php echo receiverEscape($requestFormValues['reason']); ?></textarea>
                            <?php if (isset($errors['reason'])): ?><small class="error"><?php echo receiverEscape($errors['reason']); ?></small><?php endif; ?>
                        </div>
                        <button type="submit" name="submitRequest" value="1">Submit Request</button>
                    </form>
                    <p id="requestMessage" class="form-message" role="status"><?php echo receiverEscape($requestMessage); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
