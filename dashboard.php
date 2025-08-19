<?php
// Get student information
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $userId);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get active session
$stmt = $conn->prepare("
    SELECT s.*, c.computer_name, l.lab_name
    FROM sessions s
    JOIN computers c ON s.computer_id = c.id
    JOIN labs l ON c.lab_id = l.id
    WHERE s.user_id = :user_id AND s.status = 'active'
    ORDER BY s.start_time DESC
    LIMIT 1
");
$stmt->bindParam(':user_id', $userId);
$stmt->execute();
$activeSession = $stmt->fetch(PDO::FETCH_ASSOC);

// Get assignments
$stmt = $conn->prepare("
    SELECT a.*, sa.progress, sa.status as assignment_status
    FROM assignments a
    JOIN student_assignments sa ON a.id = sa.assignment_id
    WHERE sa.student_id = :user_id
    ORDER BY a.due_date ASC
    LIMIT 3
");
$stmt->bindParam(':user_id', $userId);
$stmt->execute();
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activities
$stmt = $conn->prepare("
    SELECT a.*
    FROM activities a
    JOIN sessions s ON a.session_id = s.id
    WHERE s.user_id = :user_id
    ORDER BY a.timestamp DESC
    LIMIT 5
");
$stmt->bindParam(':user_id', $userId);
$stmt->execute();
$recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get resources
$stmt = $conn->prepare("
    SELECT * FROM resources
    ORDER BY uploaded_at DESC
    LIMIT 4
");
$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate session time if active
$sessionTime = "00:00:00";
if ($activeSession) {
    $startTime = new DateTime($activeSession['start_time']);
    $currentTime = new DateTime();
    $interval = $startTime->diff($currentTime);
    $sessionTime = sprintf("%02d:%02d:%02d", $interval->h, $interval->i, $interval->s);
}
?>

<!-- Student Dashboard -->
<div class="flex h-screen bg-gray-100 overflow-hidden">
    <!-- Sidebar -->
    <?php include 'includes/student-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Header -->
        <?php include 'includes/student-header.php'; ?>

        <!-- Content -->
        <main class="flex-1 overflow-y-auto p-6">
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold">Welcome, <?php echo htmlspecialchars($student['full_name']); ?></h2>
                        <?php if ($activeSession): ?>
                        <p class="text-gray-500"><?php echo htmlspecialchars($activeSession['lab_name']); ?> - <?php echo htmlspecialchars($activeSession['computer_name']); ?></p>
                        <?php else: ?>
                        <p class="text-gray-500">No active session</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($activeSession): ?>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-clock text-gray-500"></i>
                        <span class="text-gray-500">Session Time: <span id="sessionTimer"><?php echo $sessionTime; ?></span></span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-lg shadow-md">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold">Current Status</h3>
                            <p class="text-sm text-gray-500">Your lab session information</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php if ($activeSession): ?>
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium">Session Progress</span>
                                    <span class="text-sm text-gray-500">75%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-600 h-2 rounded-full" style="width: 75%"></div>
                                </div>

                                <div class="pt-2 space-y-2">
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500">Start Time</span>
                                        <span class="text-sm"><?php echo date('h:i A', strtotime($activeSession['start_time'])); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500">End Time</span>
                                        <span class="text-sm">12:30 PM</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500">Lab</span>
                                        <span class="text-sm"><?php echo htmlspecialchars($activeSession['lab_name']); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500">Computer</span>
                                        <span class="text-sm"><?php echo htmlspecialchars($activeSession['computer_name']); ?></span>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-4">
                                    <p class="text-gray-500 mb-4">You don't have an active session</p>
                                    <a href="index.php?page=student_start_session" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-md">Start Session</a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($activeSession): ?>
                        <div class="px-6 pb-6">
                            <a href="index.php?page=student_end_session" class="block w-full py-2 px-4 border border-gray-300 rounded-md text-center hover:bg-gray-100">
                                <i class="fas fa-sign-out-alt mr-2"></i> End Session
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-white rounded-lg shadow-md">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold">Current Assignment</h3>
                            <p class="text-sm text-gray-500">Due today at 5:00 PM</p>
                        </div>
                        <div class="p-6">
                            <?php if (!empty($assignments)): ?>
                            <div class="space-y-4">
                                <h3 class="font-medium"><?php echo htmlspecialchars($assignments[0]['title']); ?></h3>
                                <p class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($assignments[0]['description']); ?>
                                </p>

                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium">Progress</span>
                                    <span class="text-sm text-gray-500"><?php echo $assignments[0]['progress']; ?>%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo $assignments[0]['progress']; ?>%"></div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-50 text-yellow-700 border border-yellow-200">
                                        In Progress
                                    </span>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                        Database
                                    </span>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="text-center py-4 text-gray-500">
                                No current assignments
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($assignments)): ?>
                        <div class="px-6 pb-6">
                            <a href="index.php?page=student_assignment&id=<?php echo $assignments[0]['id']; ?>" class="block w-full py-2 px-4 bg-green-600 hover:bg-green-700 text-white rounded-md text-center">Continue Working</a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-white rounded-lg shadow-md">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold">Notifications</h3>
                            <p class="text-sm text-gray-500">Recent alerts and messages</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div class="flex gap-3 items-start pb-3 border-b">
                                    <div class="bg-blue-100 p-2 rounded-full">
                                        <i class="fas fa-bell text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Assignment Reminder</p>
                                        <p class="text-xs text-gray-500">Database Design Project due today at 5:00 PM</p>
                                        <p class="text-xs text-gray-400 mt-1">30 minutes ago</p>
                                    </div>
                                </div>

                                <div class="flex gap-3 items-start pb-3 border-b">
                                    <div class="bg-green-100 p-2 rounded-full">
                                        <i class="fas fa-comment-alt text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Message from Instructor</p>
                                        <p class="text-xs text-gray-500">
                                            Please submit your progress report by end of lab session
                                        </p>
                                        <p class="text-xs text-gray-400 mt-1">1 hour ago</p>
                                    </div>
                                </div>

                                <div class="flex gap-3 items-start">
                                    <div class="bg-purple-100 p-2 rounded-full">
                                        <i class="fas fa-calendar-alt text-purple-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Lab Schedule Update</p>
                                        <p class="text-xs text-gray-500">Tomorrow's lab session will start at 9:00 AM</p>
                                        <p class="text-xs text-gray-400 mt-1">2 hours ago</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 pb-6">
                            <a href="index.php?page=student_notifications" class="block w-full py-2 px-4 text-center text-gray-700 hover:bg-gray-100 rounded-md">
                                View All Notifications
                            </a>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold">Recent Activities</h3>
                        <p class="text-sm text-gray-500">Your recent actions and accessed resources</p>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php if (!empty($recentActivities)): ?>
                                <?php foreach ($recentActivities as $activity): ?>
                                <div class="flex items-start gap-4">
                                    <div class="bg-gray-100 p-2 rounded-full">
                                        <i class="fas fa-<?php echo $activity['activity_type'] == 'website' ? 'globe' : ($activity['activity_type'] == 'application' ? 'window-restore' : 'file-alt'); ?> text-gray-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium"><?php echo htmlspecialchars($activity['activity_name']); ?></p>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                                <?php echo ucfirst($activity['activity_type']); ?>
                                            </span>
                                            <p class="text-sm text-gray-500"><?php echo date('h:i A', strtotime($activity['timestamp'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">
                                    No recent activities
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-lg shadow-md">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold">Upcoming Assignments</h3>
                            <p class="text-sm text-gray-500">Tasks due in the next 7 days</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php if (!empty($assignments)): ?>
                                    <?php foreach ($assignments as $assignment): ?>
                                    <div class="p-3 border rounded-lg">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-medium"><?php echo htmlspecialchars($assignment['title']); ?></h3>
                                                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($assignment['subject']); ?></p>
                                            </div>
                                            <?php 
                                            $dueDate = new DateTime($assignment['due_date']);
                                            $currentDate = new DateTime();
                                            $interval = $currentDate->diff($dueDate);
                                            $daysRemaining = $interval->days;
                                            
                                            $badgeClass = 'bg-blue-500';
                                            if ($daysRemaining == 0) {
                                                $badgeClass = 'bg-red-500';
                                                $dueText = 'Today, ' . date('h:i A', strtotime($assignment['due_date']));
                                            } elseif ($daysRemaining == 1) {
                                                $badgeClass = 'bg-yellow-500';
                                                $dueText = 'Tomorrow, ' . date('h:i A', strtotime($assignment['due_date']));
                                            } else {
                                                $dueText = date('M d, h:i A', strtotime($assignment['due_date']));
                                            }
                                            ?>
                                            <span class="px-2 py-1 text-xs font-semibold text-white rounded-full <?php echo $badgeClass; ?>">
                                                <?php echo $dueText; ?>
                                            </span>
                                        </div>
                                        <div class="mt-2">
                                            <div class="flex justify-between items-center">
                                                <span class="text-xs text-gray-500">Progress</span>
                                                <span class="text-xs text-gray-500"><?php echo $assignment['progress']; ?>%</span>
                                            </div>
                                            <div class="w-full bg-gray-200 rounded-full h-1 mt-1">
                                                <div class="bg-green-600 h-1 rounded-full" style="width: <?php echo $assignment['progress']; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-gray-500">
                                        No upcoming assignments
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-md">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold">Available Resources</h3>
                            <p class="text-sm text-gray-500">Learning materials for your courses</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php if (!empty($resources)): ?>
                                    <?php foreach ($resources as $resource): 
                                        $bgColor = 'bg-red-100';
                                        $textColor = 'text-red-500';
                                        
                                        if ($resource['file_type'] == 'Video') {
                                            $bgColor = 'bg-blue-100';
                                            $textColor = 'text-blue-500';
                                        } elseif ($resource['file_type'] == 'ZIP') {
                                            $bgColor = 'bg-green-100';
                                            $textColor = 'text-green-500';
                                        }
                                    ?>
                                    <div class="flex items-center justify-between p-3 border rounded-lg">
                                        <div class="flex items-center gap-3">
                                            <div class="p-2 rounded-full <?php echo $bgColor; ?>">
                                                <i class="fas fa-file-alt <?php echo $textColor; ?>"></i>
                                            </div>
                                            <div>
                                                <p class="font-medium"><?php echo htmlspecialchars($resource['title']); ?></p>
                                                <div class="flex items-center gap-2 text-xs text-gray-500">
                                                    <span><?php echo $resource['file_type']; ?></span>
                                                    <span>•</span>
                                                    <span><?php echo $resource['file_size']; ?></span>
                                                    <span>•</span>
                                                    <span><?php echo htmlspecialchars($resource['subject']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="<?php echo $resource['file_path']; ?>" class="px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 rounded-md">
                                            Access
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-gray-500">
                                        No resources available
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php if ($activeSession): ?>
<script>
// Session timer
$(document).ready(function() {
    var sessionTime = "<?php echo $sessionTime; ?>";
    var timeParts = sessionTime.split(':');
    var hours = parseInt(timeParts[0]);
    var minutes = parseInt(timeParts[1]);
    var seconds = parseInt(timeParts[2]);
    
    var totalSeconds = hours * 3600 + minutes * 60 + seconds;
    
    function updateTimer() {
        totalSeconds++;
        
        var hours = Math.floor(totalSeconds / 3600);
        var minutes = Math.floor((totalSeconds % 3600) / 60);
        var seconds = totalSeconds % 60;
        
        var timeString = 
            (hours < 10 ? "0" + hours : hours) + ":" + 
            (minutes < 10 ? "0" + minutes : minutes) + ":" + 
            (seconds < 10 ? "0" + seconds : seconds);
        
        $('#sessionTimer').text(timeString);
    }
    
    setInterval(updateTimer, 1000);
});
</script>
<?php endif; ?>
