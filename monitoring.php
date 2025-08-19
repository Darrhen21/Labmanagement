<?php
// Include database connection
require_once '../../config/database.php';

// Set page variable for sidebar and header
$page = 'admin_monitoring';

// Get computers with their status
$stmt = $conn->prepare("
    SELECT c.id, c.computer_name, c.status, c.lab_id, l.lab_name,
           s.id as session_id, s.start_time, u.full_name, u.id as user_id,
           c.ip_address, c.os_type, c.last_updated
    FROM computers c
    LEFT JOIN labs l ON c.lab_id = l.id
    LEFT JOIN sessions s ON c.id = s.computer_id AND s.status = 'active'
    LEFT JOIN users u ON s.user_id = u.id
    ORDER BY c.lab_id, c.computer_name
");
$stmt->execute();
$computers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group computers by lab
$labs = [];
foreach ($computers as $computer) {
    $labId = $computer['lab_id'];
    if (!isset($labs[$labId])) {
        $labs[$labId] = [
            'id' => $labId,
            'name' => $computer['lab_name'],
            'computers' => []
        ];
    }
    $labs[$labId]['computers'][] = $computer;
}

// Get lab statistics
$totalComputers = count($computers);
$activeComputers = 0;
$maintenanceComputers = 0;
$availableComputers = 0;

foreach ($computers as $computer) {
    if ($computer['session_id']) {
        $activeComputers++;
    } elseif ($computer['status'] == 'maintenance') {
        $maintenanceComputers++;
    } else {
        $availableComputers++;
    }
}

// Calculate usage percentage
$usagePercentage = $totalComputers > 0 ? round(($activeComputers / $totalComputers) * 100) : 0;
?>

<!-- Admin Monitoring Page -->
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Live Monitoring</h2>
            <p class="mt-1 text-sm text-gray-500">Monitor computer usage in real-time</p>
        </div>
        <div class="mt-4 md:mt-0 flex flex-col sm:flex-row gap-3">
            <div class="relative">
                <input type="text" placeholder="Search computers..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 w-full">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
            </div>
            <button id="refreshData" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                <i class="fas fa-sync-alt"></i>
                <span>Refresh Data</span>
            </button>
        </div>
    </div>

                <!-- Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Computers</p>
                                <h3 class="text-3xl font-bold mt-1 text-gray-800"><?php echo $totalComputers; ?></h3>
                                <p class="text-xs text-gray-500 mt-1">Across all labs</p>
                            </div>
                            <div class="bg-blue-100 p-3 rounded-full">
                                <i class="fas fa-desktop text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Active Computers</p>
                                <h3 class="text-3xl font-bold mt-1 text-gray-800"><?php echo $activeComputers; ?></h3>
                                <p class="text-xs text-gray-500 mt-1"><?php echo $usagePercentage; ?>% utilization</p>
                            </div>
                            <div class="bg-green-100 p-3 rounded-full">
                                <i class="fas fa-user-check text-green-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-green-500 rounded-full" style="width: <?php echo $usagePercentage; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Available Computers</p>
                                <h3 class="text-3xl font-bold mt-1 text-gray-800"><?php echo $availableComputers; ?></h3>
                                <p class="text-xs text-gray-500 mt-1">Ready for use</p>
                            </div>
                            <div class="bg-gray-100 p-3 rounded-full">
                                <i class="fas fa-check-circle text-gray-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Maintenance</p>
                                <h3 class="text-3xl font-bold mt-1 text-gray-800"><?php echo $maintenanceComputers; ?></h3>
                                <p class="text-xs text-gray-500 mt-1">Under repair</p>
                            </div>
                            <div class="bg-yellow-100 p-3 rounded-full">
                                <i class="fas fa-tools text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lab Filter -->
                <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Filter by Lab</h3>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="lab-filter px-4 py-2 text-sm font-medium bg-green-600 text-white rounded-md shadow-sm transition-all hover:shadow-md" data-lab="all">
                            All Labs
                        </button>
                        <?php foreach ($labs as $lab): ?>
                        <button type="button" class="lab-filter px-4 py-2 text-sm font-medium bg-white text-gray-700 rounded-md shadow-sm border border-gray-200 transition-all hover:bg-gray-50 hover:shadow-md" data-lab="<?php echo $lab['id']; ?>">
                            <?php echo htmlspecialchars($lab['name']); ?> 
                            <span class="ml-1 text-xs bg-gray-100 px-2 py-0.5 rounded-full"><?php echo count($lab['computers']); ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Computer Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                    <?php foreach ($computers as $computer): 
                        $status = 'normal';
                        $statusText = 'Available';
                        $statusClass = 'bg-green-500';
                        $statusIcon = 'fa-check-circle';
                        $borderClass = '';
                        
                        if ($computer['status'] == 'maintenance') {
                            $status = 'warning';
                            $statusText = 'Maintenance';
                            $statusClass = 'bg-yellow-500';
                            $statusIcon = 'fa-tools';
                            $borderClass = 'border-yellow-300';
                        } elseif ($computer['session_id']) {
                            // Computer is in use
                            $status = 'normal';
                            $statusText = 'Active';
                            $statusClass = 'bg-green-500';
                            $statusIcon = 'fa-user';
                            
                            // Simulate some alerts for demo purposes
                            if ($computer['id'] % 5 == 0) {
                                $status = 'alert';
                                $statusText = 'Alert';
                                $statusClass = 'bg-red-500';
                                $statusIcon = 'fa-exclamation-circle';
                                $borderClass = 'border-red-300';
                            } elseif ($computer['id'] % 7 == 0) {
                                $status = 'warning';
                                $statusText = 'Warning';
                                $statusClass = 'bg-yellow-500';
                                $statusIcon = 'fa-exclamation-triangle';
                                $borderClass = 'border-yellow-300';
                            }
                        }

                        // Generate random system data for demo
                        $cpuUsage = rand(5, 95);
                        $memoryUsage = rand(20, 85);
                        $diskUsage = rand(30, 90);
                        $cpuClass = $cpuUsage > 80 ? 'bg-red-500' : ($cpuUsage > 60 ? 'bg-yellow-500' : 'bg-green-500');
                        $memoryClass = $memoryUsage > 80 ? 'bg-red-500' : ($memoryUsage > 60 ? 'bg-yellow-500' : 'bg-green-500');
                        $diskClass = $diskUsage > 80 ? 'bg-red-500' : ($diskUsage > 60 ? 'bg-yellow-500' : 'bg-green-500');
                    ?>
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden computer-card border <?php echo $borderClass; ?>" data-lab="<?php echo $computer['lab_id']; ?>">
                        <div class="relative">
                            <div class="w-full h-[120px] bg-gray-100 flex items-center justify-center">
                                <?php if ($computer['session_id']): ?>
                                <div class="w-full h-full bg-gradient-to-br from-blue-50 to-green-50 flex items-center justify-center">
                                    <i class="fas fa-desktop text-4xl text-gray-400"></i>
                                </div>
                                <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-gray-50 to-gray-100 flex items-center justify-center">
                                    <i class="fas fa-desktop text-4xl text-gray-400"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="absolute top-3 right-3 flex gap-1">
                                <span class="px-2 py-1 text-xs font-semibold text-white rounded-full <?php echo $statusClass; ?> flex items-center gap-1">
                                    <i class="fas <?php echo $statusIcon; ?>"></i>
                                    <?php echo $statusText; ?>
                                </span>
                            </div>
                            <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/30 to-transparent text-white p-3">
                                <h3 class="font-medium"><?php echo htmlspecialchars($computer['computer_name']); ?></h3>
                                <p class="text-xs opacity-90"><?php echo htmlspecialchars($computer['lab_name']); ?></p>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <p class="text-sm font-medium">
                                        <?php 
                                        if ($status == 'alert') {
                                            echo '<span class="text-red-600">Unauthorized Access</span>';
                                        } elseif ($status == 'warning') {
                                            echo '<span class="text-yellow-600">Idle for 15 min</span>';
                                        } elseif ($computer['session_id']) {
                                            echo '<span class="text-green-600">Working on Assignment</span>';
                                        } else {
                                            echo '<span class="text-gray-600">Not in use</span>';
                                        }
                                        ?>
                                    </p>
                                </div>
                                <div class="dropdown relative">
                                    <button class="px-2 py-1 text-gray-500 hover:bg-gray-100 rounded-md dropdown-toggle">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border border-gray-100">
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50" onclick="remoteControl('<?php echo htmlspecialchars($computer['computer_name']); ?>', '<?php echo htmlspecialchars($computer['full_name'] ?? 'No User'); ?>')">
                                            <i class="fas fa-desktop mr-2 text-blue-500"></i> Remote Control
                                        </a>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                            <i class="fas fa-bell mr-2 text-yellow-500"></i> Send Alert
                                        </a>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                            <i class="fas fa-times mr-2 text-red-500"></i> Lock Computer
                                        </a>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                            <i class="fas fa-info-circle mr-2 text-gray-500"></i> View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- System Stats -->
                            <div class="space-y-2 mb-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-gray-500">CPU</span>
                                    <span class="font-medium"><?php echo $cpuUsage; ?>%</span>
                                </div>
                                <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full <?php echo $cpuClass; ?> rounded-full" style="width: <?php echo $cpuUsage; ?>%"></div>
                                </div>
                                
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-gray-500">Memory</span>
                                    <span class="font-medium"><?php echo $memoryUsage; ?>%</span>
                                </div>
                                <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full <?php echo $memoryClass; ?> rounded-full" style="width: <?php echo $memoryUsage; ?>%"></div>
                                </div>
                                
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-gray-500">Disk</span>
                                    <span class="font-medium"><?php echo $diskUsage; ?>%</span>
                                </div>
                                <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full <?php echo $diskClass; ?> rounded-full" style="width: <?php echo $diskUsage; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="mt-3 text-xs text-gray-500 border-t pt-3">
                                <?php if ($computer['session_id']): ?>
                                <div class="flex items-center gap-2 mb-1">
                                    <i class="fas fa-user text-green-500"></i>
                                    <p><?php echo htmlspecialchars($computer['full_name']); ?></p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-clock text-blue-500"></i>
                                    <p>Active since: <?php echo date('h:i A', strtotime($computer['start_time'])); ?></p>
                                </div>
                                <?php else: ?>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-power-off text-gray-400"></i>
                                    <p>No active user</p>
                                </div>
                                <?php endif; ?>
                                <div class="flex items-center gap-2 mt-1">
                                    <i class="fas fa-network-wired text-gray-400"></i>
                                    <p><?php echo $computer['ip_address'] ?? '192.168.1.' . $computer['id']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
</div>

<!-- Remote Control Modal -->
<div id="remoteControlModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-4xl">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50 rounded-t-xl">
            <h3 class="text-lg font-semibold flex items-center gap-2" id="remoteControlTitle">
                <i class="fas fa-desktop text-green-600"></i>
                Remote Control: PC-01
            </h3>
            <button type="button" class="text-gray-500 hover:text-gray-700 bg-white rounded-full w-8 h-8 flex items-center justify-center" onclick="closeRemoteControl()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <div class="border rounded-md overflow-hidden shadow-sm">
                <div class="bg-gray-800 text-white text-xs p-2 flex justify-between items-center">
                    <span id="remoteControlInfo" class="flex items-center gap-2">
                        <i class="fas fa-circle text-green-500"></i>
                        PC-01 - John Doe
                    </span>
                    <div class="flex gap-2">
                        <button class="text-white hover:text-gray-300 w-6 h-6 flex items-center justify-center rounded hover:bg-gray-700">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="text-white hover:text-gray-300 w-6 h-6 flex items-center justify-center rounded hover:bg-gray-700">
                            <i class="fas fa-expand"></i>
                        </button>
                        <button class="text-white hover:text-gray-300 w-6 h-6 flex items-center justify-center rounded hover:bg-gray-700">
                            <i class="fas fa-camera"></i>
                        </button>
                    </div>
                </div>
                <div class="aspect-video bg-gradient-to-br from-gray-800 to-gray-900 flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-desktop text-8xl text-gray-600 mb-4"></i>
                        <p class="text-gray-400">Connecting to remote computer...</p>
                        <div class="mt-4 flex justify-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-gray-500"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap gap-3 justify-between">
                <div class="flex gap-2">
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                        <i class="fas fa-mouse-pointer"></i>
                        Take Control
                    </button>
                    <button class="px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 transition-colors flex items-center gap-2">
                        <i class="fas fa-keyboard"></i>
                        Send Keys
                    </button>
                </div>
                <div class="flex gap-2">
                    <button class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors flex items-center gap-2">
                        <i class="fas fa-lock"></i>
                        Lock Screen
                    </button>
                    <button class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors flex items-center gap-2">
                        <i class="fas fa-power-off"></i>
                        Shutdown
                    </button>
                </div>
            </div>
            
            <div class="mt-6 border-t pt-4">
                <h4 class="text-sm font-medium mb-2">Quick Actions</h4>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button class="p-2 bg-gray-100 rounded hover:bg-gray-200 text-sm flex flex-col items-center">
                        <i class="fas fa-terminal text-gray-700 mb-1"></i>
                        <span>Command Prompt</span>
                    </button>
                    <button class="p-2 bg-gray-100 rounded hover:bg-gray-200 text-sm flex flex-col items-center">
                        <i class="fas fa-tasks text-gray-700 mb-1"></i>
                        <span>Task Manager</span>
                    </button>
                    <button class="p-2 bg-gray-100 rounded hover:bg-gray-200 text-sm flex flex-col items-center">
                        <i class="fas fa-file-alt text-gray-700 mb-1"></i>
                        <span>File Explorer</span>
                    </button>
                    <button class="p-2 bg-gray-100 rounded hover:bg-gray-200 text-sm flex flex-col items-center">
                        <i class="fas fa-cog text-gray-700 mb-1"></i>
                        <span>Settings</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Add loading animation to refresh button
    $('#refreshData').click(function() {
        const $icon = $(this).find('i');
        $icon.addClass('fa-spin');
        
        // Simulate loading
        setTimeout(function() {
            $icon.removeClass('fa-spin');
            
            // Show success toast
            showToast('Data refreshed successfully', 'success');
        }, 1500);
    });
    
    // Lab filter with animation
    $('.lab-filter').click(function() {
        $('.lab-filter').removeClass('bg-green-600 text-white shadow-md')
            .addClass('bg-white text-gray-700 border border-gray-200');
        $(this).removeClass('bg-white text-gray-700 border border-gray-200')
            .addClass('bg-green-600 text-white shadow-md');
        
        var labId = $(this).data('lab');
        
        // Add fade effect
        $('.computer-card').addClass('opacity-50 transition-opacity duration-300');
        
        setTimeout(function() {
            if (labId === 'all') {
                $('.computer-card').show();
            } else {
                $('.computer-card').hide();
                $('.computer-card[data-lab="' + labId + '"]').show();
            }
            
            // Remove fade effect
            $('.computer-card').removeClass('opacity-50');
        }, 300);
    });
    
    // Dropdown toggle with animation
    $('.dropdown-toggle').click(function(e) {
        e.stopPropagation();
        const $menu = $(this).next('.dropdown-menu');
        
        // Close all other dropdowns
        $('.dropdown-menu').not($menu).addClass('hidden');
        
        // Toggle this dropdown
        $menu.toggleClass('hidden');
        
        if (!$menu.hasClass('hidden')) {
            $menu.css('opacity', 0).removeClass('hidden').animate({opacity: 1}, 200);
        }
    });
    
    // Close dropdowns when clicking outside
    $(document).click(function() {
        $('.dropdown-menu').addClass('hidden');
    });
    
    // Hover effect for computer cards
    $('.computer-card').hover(
        function() {
            $(this).addClass('shadow-md').css('transform', 'translateY(-2px)');
        },
        function() {
            $(this).removeClass('shadow-md').css('transform', 'translateY(0)');
        }
    );
});

// Toast notification system
function showToast(message, type = 'info') {
    // Remove existing toasts
    $('.toast').remove();
    
    // Create toast element
    const toast = $('<div>').addClass('toast fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center gap-3 transition-opacity duration-300 opacity-0');
    
    // Set background based on type
    if (type === 'success') {
        toast.addClass('bg-green-500 text-white');
        toast.append($('<i>').addClass('fas fa-check-circle'));
    } else if (type === 'error') {
        toast.addClass('bg-red-500 text-white');
        toast.append($('<i>').addClass('fas fa-exclamation-circle'));
    } else {
        toast.addClass('bg-blue-500 text-white');
        toast.append($('<i>').addClass('fas fa-info-circle'));
    }
    
    // Add message
    toast.append($('<span>').text(message));
    
    // Add close button
    const closeBtn = $('<button>').addClass('ml-auto text-white hover:text-gray-200');
    closeBtn.append($('<i>').addClass('fas fa-times'));
    closeBtn.click(function() {
        $(this).parent().animate({opacity: 0}, 300, function() {
            $(this).remove();
        });
    });
    toast.append(closeBtn);
    
    // Add to body and animate
    $('body').append(toast);
    toast.animate({opacity: 1}, 300);
    
    // Auto hide after 5 seconds
    setTimeout(function() {
        toast.animate({opacity: 0}, 300, function() {
            $(this).remove();
        });
    }, 5000);
}

// Remote control functions
function remoteControl(computerName, userName) {
    $('#remoteControlTitle').html('<i class="fas fa-desktop text-green-600"></i> Remote Control: ' + computerName);
    $('#remoteControlInfo').html('<i class="fas fa-circle text-green-500"></i> ' + computerName + ' - ' + userName);
    
    // Show modal with animation
    const $modal = $('#remoteControlModal');
    $modal.removeClass('hidden').css('opacity', 0).animate({opacity: 1}, 300);
    
    // Add connecting animation
    setTimeout(function() {
        showToast('Connected to ' + computerName, 'success');
    }, 2000);
}

function closeRemoteControl() {
    // Hide modal with animation
    const $modal = $('#remoteControlModal');
    $modal.animate({opacity: 0}, 300, function() {
        $(this).addClass('hidden');
    });
}
</script>

<style>
/* Custom animations */
.computer-card {
    transition: all 0.3s ease;
}

/* Pulse animation for alerts */
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

.computer-card[style*="border: 2px solid #ef4444"] {
    animation: pulse 2s infinite;
}

/* Toast animations */
.toast {
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
</style>
<?php
$content = ob_get_clean();

// Set the content file variable
$content_file = 'monitoring-content.php';

// Create a temporary file with the buffered content
file_put_contents('../../includes/' . $content_file, $content);

// Include the layout if needed
 include '../../includes/admin-layout.php';
?>

