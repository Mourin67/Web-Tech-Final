<?php

require_once 'config.php';

date_default_timezone_set('Asia/Dhaka');

function receiverEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$searchMessage = '';
$requestMessage = '';
$errors = [];
$requestFormValues = [
    'requiredBloodType' => '',
    'requiredUnits' => '',
    'hospitalName' => '',
    'reason' => ''
];
$editingRequest = null;
$bloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

/*
 * TEMPORARY INTEGRATION MODE:
 * Authentication is not connected yet, so requests use NULL receiver_id.
 * When the team login module is merged, replace this with the authenticated
 * receiver ID from the shared session and filter every query by that ID.
 */
$receiverId = null;

function receiverValidateRequest($input, $bloodGroups)
{
    $values = [
        'requiredBloodType' => trim($input['requiredBloodType'] ?? ''),
        'requiredUnits' => trim($input['requiredUnits'] ?? ''),
        'hospitalName' => trim($input['hospitalName'] ?? ''),
        'reason' => trim($input['reason'] ?? '')
    ];

    $errors = [];

    if (!in_array($values['requiredBloodType'], $bloodGroups, true)) {
        $errors['requiredBloodType'] = 'Please select a valid blood group.';
    }

    if (
        $values['requiredUnits'] === '' ||
        filter_var($values['requiredUnits'], FILTER_VALIDATE_INT) === false ||
        (int)$values['requiredUnits'] < 1 ||
        (int)$values['requiredUnits'] > 1000
    ) {
        $errors['requiredUnits'] = 'Enter a valid quantity between 1 and 1000.';
    }

    if ($values['hospitalName'] !== '' && mb_strlen($values['hospitalName']) < 3) {
        $errors['hospitalName'] = 'Hospital name must be at least 3 characters.';
    }

    if (mb_strlen($values['hospitalName']) > 150) {
        $errors['hospitalName'] = 'Hospital name cannot exceed 150 characters.';
    }

    if (mb_strlen($values['reason']) > 200) {
        $errors['reason'] = 'Notes cannot be more than 200 characters.';
    }

    return [$values, $errors];
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
            throw new RuntimeException('Security token expired. Refresh the page and try again.');
        }

        // CREATE or UPDATE
        if (isset($_POST['saveRequest'])) {
            [$requestFormValues, $errors] = receiverValidateRequest($_POST, $bloodGroups);
            $editId = filter_var($_POST['request_id'] ?? '', FILTER_VALIDATE_INT);

            if (empty($errors)) {
                if ($editId) {
                    // UPDATE only if this request is still pending.
                    $stmt = $pdo->prepare(
                        "UPDATE blood_requests
                         SET blood_group = ?,
                             units_required = ?,
                             hospital_name = ?,
                             reason = ?
                         WHERE request_id = ?
                           AND receiver_id IS NULL
                           AND status = 'Pending Approval'"
                    );

                    $stmt->execute([
                        $requestFormValues['requiredBloodType'],
                        (int)$requestFormValues['requiredUnits'],
                        $requestFormValues['hospitalName'] ?: null,
                        $requestFormValues['reason'] ?: null,
                        $editId
                    ]);

                    if ($stmt->rowCount() > 0) {
                        $requestMessage = 'Request updated successfully.';
                    } else {
                        $requestMessage = 'Request could not be updated. It may no longer be pending.';
                    }
                } else {
                    // CREATE. MySQL generates the sequential numeric ID.
                    $stmt = $pdo->prepare(
                        "INSERT INTO blood_requests
                         (receiver_id, blood_group, units_required, hospital_name, reason, status)
                         VALUES (NULL, ?, ?, ?, ?, 'Pending Approval')"
                    );

                    $stmt->execute([
                        $requestFormValues['requiredBloodType'],
                        (int)$requestFormValues['requiredUnits'],
                        $requestFormValues['hospitalName'] ?: null,
                        $requestFormValues['reason'] ?: null
                    ]);

                    $numericId = (int)$pdo->lastInsertId();
                    $formattedId = 'REQ-' . str_pad((string)$numericId, 4, '0', STR_PAD_LEFT);
                    $requestMessage = 'Request ' . $formattedId . ' submitted successfully.';
                }

                $requestFormValues = [
                    'requiredBloodType' => '',
                    'requiredUnits' => '',
                    'hospitalName' => '',
                    'reason' => ''
                ];
            } else {
                if ($editId) {
                    $editingRequest = $editId;
                }
            }
        }

        // DELETE / CANCEL only while pending.
        if (isset($_POST['deleteRequest'])) {
            $deleteId = filter_var($_POST['request_id'] ?? '', FILTER_VALIDATE_INT);

            if ($deleteId) {
                $stmt = $pdo->prepare(
                    "UPDATE blood_requests
                     SET status = 'Cancelled'
                     WHERE request_id = ?
                       AND receiver_id IS NULL
                       AND status = 'Pending Approval'"
                );
                $stmt->execute([$deleteId]);

                $requestMessage = $stmt->rowCount() > 0
                    ? 'Pending request cancelled successfully.'
                    : 'Request could not be cancelled. It may no longer be pending.';
            }
        }

        // Load a pending request into the form for editing.
        if (isset($_POST['editRequest'])) {
            $editId = filter_var($_POST['request_id'] ?? '', FILTER_VALIDATE_INT);

            if ($editId) {
                $stmt = $pdo->prepare(
                    "SELECT request_id, blood_group, units_required, hospital_name, reason
                     FROM blood_requests
                     WHERE request_id = ?
                       AND receiver_id IS NULL
                       AND status = 'Pending Approval'"
                );
                $stmt->execute([$editId]);
                $row = $stmt->fetch();

                if ($row) {
                    $editingRequest = (int)$row['request_id'];
                    $requestFormValues = [
                        'requiredBloodType' => $row['blood_group'],
                        'requiredUnits' => (string)$row['units_required'],
                        'hospitalName' => $row['hospital_name'] ?? '',
                        'reason' => $row['reason'] ?? ''
                    ];
                } else {
                    $requestMessage = 'Only pending requests can be edited.';
                }
            }
        }

        // SEARCH FORM: stock search will be connected in its own step.
        if (isset($_POST['searchStock'])) {
            $searchMessage = 'Blood stock search will be connected in the next feature.';
        }
    }

    // READ: fetch requests from MySQL. No demo rows are inserted.
    $stmt = $pdo->prepare(
        "SELECT request_id, blood_group, units_required, hospital_name,
                reason, status, created_at
         FROM blood_requests
         WHERE receiver_id IS NULL
         ORDER BY request_id DESC"
    );
    $stmt->execute();
    $dbRequests = $stmt->fetchAll();

    $requests = [];
    $activeCount = 0;
    $completedCount = 0;
    $pendingCount = 0;

    foreach ($dbRequests as $row) {
        $status = $row['status'];

        if (in_array($status, ['Pending Approval', 'Approved & Transit'], true)) {
            $activeCount++;
        }
        if ($status === 'Completed') {
            $completedCount++;
        }
        if ($status === 'Pending Approval') {
            $pendingCount++;
        }

        $requests[] = [
            'numericId' => (int)$row['request_id'],
            'id' => 'REQ-' . str_pad((string)$row['request_id'], 4, '0', STR_PAD_LEFT),
            'bloodType' => $row['blood_group'],
            'units' => (int)$row['units_required'] . ((int)$row['units_required'] === 1 ? ' Unit' : ' Units'),
            'date' => date('M d, Y', strtotime($row['created_at'])),
            'status' => $status
        ];
    }

    $counts = [
        'active' => $activeCount,
        'completed' => $completedCount,
        'pending' => $pendingCount
    ];

} catch (Throwable $e) {
    error_log($e->getMessage());
    $requestMessage = 'Something went wrong while processing the request. Please try again.';
    $requests = $requests ?? [];
    $counts = $counts ?? ['active' => 0, 'completed' => 0, 'pending' => 0];
}

$search = [
    'bloodGroup' => $_POST['bloodGroup'] ?? '',
    'unitsNeeded' => $_POST['unitsNeeded'] ?? '',
    'urgencyLevel' => $_POST['urgencyLevel'] ?? 'Normal'
];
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
            <p id="receiverWelcome">Welcome to the Receiver Dashboard</p>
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
                        <input type="hidden" name="csrf_token" value="<?php echo receiverEscape($_SESSION['csrf_token']); ?>">
                        <div class="search-fields">
                            <div class="form-group">
                                <label for="bloodGroup">Blood Group Required</label>
                                <select id="bloodGroup" name="bloodGroup" required>
                                    <option value="">Select blood group</option>
                                    <?php foreach ($bloodGroups as $group): ?>
                                        <option value="<?php echo receiverEscape($group); ?>"><?php echo receiverEscape($group); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="unitsNeeded">Units Needed</label>
                                <input type="number" id="unitsNeeded" name="unitsNeeded" min="1" value="<?php echo receiverEscape($search['unitsNeeded']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="urgencyLevel">Urgency Level</label>
                                <select id="urgencyLevel" name="urgencyLevel">
                                    <option value="Normal">Normal</option>
                                    <option value="Urgent">Urgent</option>
                                    <option value="Emergency">Emergency</option>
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
                                <tr><td colspan="3">No search performed yet.</td></tr>
                            </tbody>
                        </table>
                        <?php if ($searchMessage !== ''): ?>
                            <p class="form-message" role="status"><?php echo receiverEscape($searchMessage); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="current-requests">
                    <h3>My Current Blood Requests</h3>
                    <?php if ($requestMessage !== ''): ?>
                        <p class="form-message" role="status"><?php echo receiverEscape($requestMessage); ?></p>
                    <?php endif; ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Blood Type</th>
                                <th>Units</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="requestTable">
                            <?php if (empty($requests)): ?>
                                <tr><td colspan="6">No blood requests found.</td></tr>
                            <?php else: ?>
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
                                        <td>
                                            <?php if ($request['status'] === 'Pending Approval'): ?>
                                                <form method="post" action="receiver.php" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo receiverEscape($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="request_id" value="<?php echo receiverEscape($request['numericId']); ?>">
                                                    <button type="submit" name="editRequest" value="1">Edit</button>
                                                </form>
                                                <form method="post" action="receiver.php" style="display:inline;" onsubmit="return confirm('Cancel this pending request?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo receiverEscape($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="request_id" value="<?php echo receiverEscape($request['numericId']); ?>">
                                                    <button type="submit" name="deleteRequest" value="1">Cancel</button>
                                                </form>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="right-section">
                <div class="request-blood-box">
                    <h3><?php echo $editingRequest ? 'Edit Blood Request' : 'Request Blood (New Entry)'; ?></h3>
                    <form id="requestBloodForm" method="post" action="receiver.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo receiverEscape($_SESSION['csrf_token']); ?>">
                        <?php if ($editingRequest): ?>
                            <input type="hidden" name="request_id" value="<?php echo receiverEscape($editingRequest); ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="requiredBloodType">Required Blood Type</label>
                            <select id="requiredBloodType" name="requiredBloodType" required>
                                <option value="">Select blood group</option>
                                <?php foreach ($bloodGroups as $group): ?>
                                    <option value="<?php echo receiverEscape($group); ?>" <?php echo $requestFormValues['requiredBloodType'] === $group ? 'selected' : ''; ?>><?php echo receiverEscape($group); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['requiredBloodType'])): ?><small class="error"><?php echo receiverEscape($errors['requiredBloodType']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="requiredUnits">Units Required</label>
                            <input type="number" id="requiredUnits" name="requiredUnits" min="1" max="1000" value="<?php echo receiverEscape($requestFormValues['requiredUnits']); ?>" required>
                            <?php if (isset($errors['requiredUnits'])): ?><small class="error"><?php echo receiverEscape($errors['requiredUnits']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="hospitalName">Hospital / Facility Name (if applicable)</label>
                            <input type="text" id="hospitalName" name="hospitalName" maxlength="150" placeholder="Enter hospital or facility name" value="<?php echo receiverEscape($requestFormValues['hospitalName']); ?>">
                            <?php if (isset($errors['hospitalName'])): ?><small class="error"><?php echo receiverEscape($errors['hospitalName']); ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="reason">Reason for Request / Notes</label>
                            <textarea id="reason" name="reason" rows="3" maxlength="200" placeholder="Type emergency notes or specific patient details here..."><?php echo receiverEscape($requestFormValues['reason']); ?></textarea>
                            <?php if (isset($errors['reason'])): ?><small class="error"><?php echo receiverEscape($errors['reason']); ?></small><?php endif; ?>
                        </div>
                        <button type="submit" name="saveRequest" value="1"><?php echo $editingRequest ? 'Update Request' : 'Submit Request'; ?></button>
                        <?php if ($editingRequest): ?>
                            <a href="receiver.php">Cancel Editing</a>
                        <?php endif; ?>
                    </form>
                    <p id="requestMessage" class="form-message" role="status"><?php echo receiverEscape($requestMessage); ?></p>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
