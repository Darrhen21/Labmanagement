<?php
// Include database connection
require_once '../../config/database.php';

// Set page variable for sidebar and header
$page = 'admin_incidents';

// Get incidents from database
$stmt = $conn->prepare("
    SELECT i.id, i.title, i.description, i.status, i.priority, i.created_at, 
           i.updated_at, u.full_name as reported_by, c.computer_name
    FROM incidents i
    LEFT JOIN users u ON i.user_id = u.id
    LEFT JOIN computers c ON i.computer_id = c.id
    ORDER BY 
        CASE i.status 
            WHEN 'open' THEN 1 
            WHEN 'investigating' THEN 2
            WHEN 'resolved' THEN 3
            ELSE 4
        END,
        CASE i.priority
            WHEN 'high' THEN 1
            WHEN 'medium' THEN 2
            WHEN 'low' THEN 3
            ELSE 4
        END,
        i.created_at DESC
");
$stmt->execute();
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count incidents by status
$openCount = 0;
$investigatingCount = 0;
$resolvedCount = 0;

foreach ($incidents as $incident) {
    if ($incident['status'] == 'open') {
        $openCount++;
    } elseif ($incident['status'] == 'investigating') {
        $investigatingCount++;
    } elseif ($incident['status'] == 'resolved') {
        $resolvedCount++;
    }
}

// Filter incidents by status if requested
$filterStatus = isset($_GET['status']) ? $_GET['status'] : 'all';
$filteredIncidents = [];

if ($filterStatus == 'all') {
    $filteredIncidents = $incidents;
} else {
    foreach ($incidents as $incident) {
        if ($incident['status'] == $filterStatus) {
            $filteredIncidents[] = $incident;
        }
    }
}

// Start output buffering
ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Management - Lab System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-100">
    <div class="space-y-6 p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Incident Management</h2>
                <p class="mt-1 text-sm text-gray-500">Track and resolve lab incidents</p>
            </div>
            <div class="mt-4 md:mt-0 flex flex-col sm:flex-row gap-3">
                <button id="reportIncidentBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                    <i class="fas fa-plus"></i>
                    <span>Report Incident</span>
                </button>
            </div>
        </div>

        <!-- Incident Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Open Incidents</p>
                        <h3 class="text-3xl font-bold mt-1"><?php echo $openCount; ?></h3>
                    </div>
                    <div class="bg-red-100 p-3 rounded-full">
                        <i class="fas fa-exclamation-circle text-red-600"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?status=open" class="text-sm text-red-600 hover:underline">View all open incidents</a>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Investigating</p>
                        <h3 class="text-3xl font-bold mt-1"><?php echo $investigatingCount; ?></h3>
                    </div>
                    <div class="bg-yellow-100 p-3 rounded-full">
                        <i class="fas fa-search text-yellow-600"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?status=investigating" class="text-sm text-yellow-600 hover:underline">View all investigating incidents</a>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Resolved</p>
                        <h3 class="text-3xl font-bold mt-1"><?php echo $resolvedCount; ?></h3>
                    </div>
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?status=resolved" class="text-sm text-green-600 hover:underline">View all resolved incidents</a>
                </div>
            </div>
        </div>

        <!-- Status Filter -->
        <div class="bg-white rounded-md shadow-sm p-4">
            <div class="flex flex-wrap gap-2">
                <a href="?status=all" class="px-4 py-2 text-sm font-medium rounded-md <?php echo $filterStatus == 'all' ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    All Incidents
                </a>
                <a href="?status=open" class="px-4 py-2 text-sm font-medium rounded-md <?php echo $filterStatus == 'open' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    Open
                </a>
                <a href="?status=investigating" class="px-4 py-2 text-sm font-medium rounded-md <?php echo $filterStatus == 'investigating' ? 'bg-yellow-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    Investigating
                </a>
                <a href="?status=resolved" class="px-4 py-2 text-sm font-medium rounded-md <?php echo $filterStatus == 'resolved' ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    Resolved
                </a>
            </div>
        </div>

        <!-- Incidents Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold">
                    <?php 
                    if ($filterStatus == 'all') {
                        echo 'All Incidents';
                    } else {
                        echo ucfirst($filterStatus) . ' Incidents';
                    }
                    ?>
                </h2>
                <p class="text-sm text-gray-500">
                    <?php echo count($filteredIncidents); ?> incidents found
                </p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                ID
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Title
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Priority
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Computer
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Reported By
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($filteredIncidents)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                                No incidents found
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($filteredIncidents as $incident): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">INC-<?php echo str_pad($incident['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($incident['title']); ?></div>
                                    <div class="text-xs text-gray-500 truncate max-w-xs"><?php echo htmlspecialchars($incident['description']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                    $statusClass = '';
                                    switch ($incident['status']) {
                                        case 'open':
                                            $statusClass = 'bg-red-100 text-red-800';
                                            break;
                                        case 'investigating':
                                            $statusClass = 'bg-yellow-100 text-yellow-800';
                                            break;
                                        case 'resolved':
                                            $statusClass = 'bg-green-100 text-green-800';
                                            break;
                                        default:
                                            $statusClass = 'bg-gray-100 text-gray-800';
                                    }
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($incident['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                    $priorityClass = '';
                                    switch ($incident['priority']) {
                                        case 'high':
                                            $priorityClass = 'bg-red-100 text-red-800';
                                            break;
                                        case 'medium':
                                            $priorityClass = 'bg-yellow-100 text-yellow-800';
                                            break;
                                        case 'low':
                                            $priorityClass = 'bg-blue-100 text-blue-800';
                                            break;
                                        default:
                                            $priorityClass = 'bg-gray-100 text-gray-800';
                                    }
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $priorityClass; ?>">
                                        <?php echo ucfirst($incident['priority']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($incident['computer_name']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($incident['reported_by']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo date('M d, Y', strtotime($incident['created_at'])); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($incident['created_at'])); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button class="text-blue-600 hover:text-blue-900 view-incident" data-id="<?php echo $incident['id']; ?>" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="text-green-600 hover:text-green-900 edit-incident" data-id="<?php echo $incident['id']; ?>" title="Update Status">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="text-red-600 hover:text-red-900 close-incident" data-id="<?php echo $incident['id']; ?>" title="Close Incident">
                                            <i class="fas fa-times-circle"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Showing <span class="font-medium">1</span> to <span class="font-medium">10</span> of <span class="font-medium"><?php echo count($filteredIncidents); ?></span> results
                </div>
                <div class="flex space-x-2">
                    <button class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50" disabled>
                        Previous
                    </button>
                    <button class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Incident Modal -->
    <div id="reportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Report New Incident</h3>
                <form id="reportForm">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
                        <input type="text" id="incidentTitle" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea id="incidentDescription" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" required></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Priority</label>
                        <select id="incidentPriority" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="cancelReport" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Report Incident</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Report Incident Modal
        $('#reportIncidentBtn').click(function() {
            $('#reportModal').removeClass('hidden');
        });

        $('#cancelReport').click(function() {
            $('#reportModal').addClass('hidden');
            $('#reportForm')[0].reset();
        });

        // Report Form Submission
        $('#reportForm').submit(function(e) {
            e.preventDefault();
            
            const title = $('#incidentTitle').val();
            const description = $('#incidentDescription').val();
            const priority = $('#incidentPriority').val();
            
            // Here you would typically send an AJAX request to save the incident
            console.log('[v0] Reporting incident:', { title, description, priority });
            
            alert('Incident reported successfully!');
            $('#reportModal').addClass('hidden');
            $('#reportForm')[0].reset();
            
            // Reload page to show new incident
            location.reload();
        });

        // View Incident Details
        $('.view-incident').click(function() {
            const incidentId = $(this).data('id');
            console.log('[v0] Viewing incident:', incidentId);
            alert('View incident details for ID: ' + incidentId);
        });

        // Edit Incident
        $('.edit-incident').click(function() {
            const incidentId = $(this).data('id');
            console.log('[v0] Editing incident:', incidentId);
            alert('Edit incident for ID: ' + incidentId);
        });

        // Close Incident
        $('.close-incident').click(function() {
            const incidentId = $(this).data('id');
            if (confirm('Are you sure you want to close this incident?')) {
                console.log('[v0] Closing incident:', incidentId);
                alert('Incident closed for ID: ' + incidentId);
                // Here you would typically send an AJAX request to update the incident status
                location.reload();
            }
        });
    });
    </script>
</body>
</html>

<?php
// Get the buffered content
$content = ob_get_clean();

// Set the content file variable
$content_file = 'incidents-content.php';

// Create a temporary file with the buffered content
file_put_contents('../../includes/' . $content_file, $content);

// Include the layout if needed
// include '../../includes/admin-layout.php';
?>
