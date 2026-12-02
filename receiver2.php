<?php
session_start();

if (!isset($_SESSION['bloodRequests'])) {
    $_SESSION['bloodRequests'] = [];
}
$searchMessage = '';
$requestMessage = '';
$searchResult = null;
$searchErrors = [];
$requestErrors = [];

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$groups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['formType'] ?? '';

    if ($formType === 'search') {
        $bloodGroup = $_POST['bloodGroup'] ?? '';
        $units = $_POST['unitsNeeded'] ?? '';
        $urgency = $_POST['urgencyLevel'] ?? 'Normal';

        if (!in_array($bloodGroup, $groups, true)) {
            $searchErrors['bloodGroup'] = 'Please select a valid blood group.';
        }
        if ($units === '' || filter_var($units, FILTER_VALIDATE_INT) === false || (int)$units < 1) {
            $searchErrors['unitsNeeded'] = 'Minimum 1 unit.';
        }

        if (!$searchErrors) {
            $searchResult = [
                'bloodGroup' => $bloodGroup,
                'units' => (int)$units,
                'urgency' => $urgency
            ];
        }
    }

    if ($formType === 'request') {
        $bloodType = $_POST['requiredBloodType'] ?? '';
        $units = $_POST['requiredUnits'] ?? '';
        $hospital = trim($_POST['hospitalName'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        if (!in_array($bloodType, $groups, true)) {
            $requestErrors['requiredBloodType'] = 'Please select a valid blood group.';
        }
        if ($units === '' || filter_var($units, FILTER_VALIDATE_INT) === false || (int)$units < 1) {
            $requestErrors['requiredUnits'] = 'Enter a valid quantity (minimum 1).';
        }
        if ($hospital !== '' && strlen($hospital) < 3) {
            $requestErrors['hospitalName'] = 'Hospital name must be at least 3 characters.';
        }
        if (strlen($reason) > 200) {
            $requestErrors['reason'] = 'Notes cannot be more than 200 characters.';
        }

        if (!$requestErrors) {
            $requestId = 'REQ-' . (1000 + count($_SESSION['bloodRequests']) + 1);
            $newRequest = [
                'id' => $requestId,
                'bloodType' => $bloodType,
                'units' => (int)$units,
                'date' => date('M j, Y'),
                'status' => 'Pending Approval'
            ];
            array_unshift($_SESSION['bloodRequests'], $newRequest);
            $requestMessage = "Request $requestId submitted successfully.";
        }
    }
}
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
            <p id="receiverWelcome">Welcome, Receiver! Find the blood you need.</p>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h4>ACTIVE REQUESTS</h4>
                <h2 id="activeRequestsCount"><?= count($_SESSION["bloodRequests"]); ?></h2>
            </div>
            <div class="summary-card">
                <h4>COMPLETED REQUESTS</h4>
                <h2 id="completedRequestsCount">0</h2>
            </div>
            <div class="summary-card">
                <h4>PENDING APPROVAL</h4>
                <h2 id="pendingRequestsCount"><?= count($_SESSION["bloodRequests"]); ?></h2>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="left-section">
                <div class="search-blood-box">
                    <h3>Search Available Blood Stock</h3>
                    <form id="searchBloodForm" method="POST" action="receiver.php#searchBloodForm">
                        <input type="hidden" name="formType" value="search">
                        <div class="search-fields">
                            <div class="form-group">
                                <label for="bloodGroup">Blood Group Required</label>
                                <select id="bloodGroup" name="bloodGroup" required>
                                    <?php if (isset($searchErrors['bloodGroup'])): ?><small class="error"><?= e($searchErrors['bloodGroup']); ?></small><?php endif; ?>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="unitsNeeded">Units Needed</label>
                                <input type="number" id="unitsNeeded" name="unitsNeeded" min="1" value="1" required>
                                <?php if (isset($searchErrors['unitsNeeded'])): ?><small class="error"><?= e($searchErrors['unitsNeeded']); ?></small><?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="urgencyLevel">Urgency Level</label>
                                <select id="urgencyLevel" name="urgencyLevel" required>
                                    <option value="Urgent">Urgent</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Emergency">Emergency</option>
                                </select>
                            </div>
                            <button type="submit">Search Stock</button>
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
                                <?php if ($searchResult): ?>
                                    <tr>
                                        <td><?= e($searchResult['bloodGroup']); ?></td>
                                        <td><?= e($searchResult['units']); ?> unit(s) requested</td>
                                        <td>Demo stock result (<?= e($searchResult['urgency']); ?>)</td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3">Search for a blood group to see demo stock.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                            <?php if (!empty($_SESSION['bloodRequests'])): ?>
                                <?php foreach ($_SESSION['bloodRequests'] as $request): ?>
                                    <tr>
                                        <td><?= e($request['id']); ?></td>
                                        <td><?= e($request['bloodType']); ?></td>
                                        <td><?= e($request['units']); ?></td>
                                        <td><?= e($request['date']); ?></td>
                                        <td><?= e($request['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No requests submitted yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="right-section">
                <div class="request-blood-box">
                    <h3>Request Blood (New Entry)</h3>
                    <form id="requestBloodForm" method="POST" action="receiver.php#requestBloodForm">
                        <input type="hidden" name="formType" value="request">
                        <div class="form-group">
                            <label for="requiredBloodType">Required Blood Type</label>
                            <select id="requiredBloodType" name="requiredBloodType" required>
                                <?php if (isset($requestErrors['requiredBloodType'])): ?><small class="error"><?= e($requestErrors['requiredBloodType']); ?></small><?php endif; ?>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="requiredUnits">Units Required</label>
                            <input type="number" id="requiredUnits" name="requiredUnits" min="1" value="1" required>
                            <?php if (isset($requestErrors['requiredUnits'])): ?><small class="error"><?= e($requestErrors['requiredUnits']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="hospitalName">Hospital / Facility Name (if applicable)</label>
                            <input type="text" id="hospitalName" name="hospitalName" placeholder="Enter hospital or facility name">
                            <?php if (isset($requestErrors['hospitalName'])): ?><small class="error"><?= e($requestErrors['hospitalName']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="reason">Reason for Request / Notes</label>
                            <textarea id="reason" name="reason" rows="3" placeholder="Type emergency notes or specific patient details here...">
                                <?php if (isset($requestErrors['reason'])): ?><small class="error"><?= e($requestErrors['reason']); ?></small><?php endif; ?></textarea>
                        </div>
                        <button type="submit">Submit Request</button>
                    </form>
                    <p id="requestMessage" role="status"><?= e($requestMessage); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>