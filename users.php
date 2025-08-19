<?php
// Include database connection
require_once 'config/database.php';

// Set page variable for sidebar and header
$page = 'admin_users';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_user':
                $userId = $_POST['user_id'];
                try {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
                    $stmt->execute([$userId]);
                    $success_message = "Student deleted successfully!";
                } catch (PDOException $e) {
                    $error_message = "Error deleting student: " . $e->getMessage();
                }
                break;
                
            case 'edit_user':
                $userId = $_POST['user_id'];
                $fullName = $_POST['full_name'];
                $email = $_POST['email'];
                $username = $_POST['username'];
                $studentId = $_POST['student_id'];
                $course = $_POST['course'];
                $yearLevel = $_POST['year_level'];
                
                try {
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, username = ?, student_id = ?, course = ?, year_level = ? WHERE id = ? AND role = 'student'");
                    $stmt->execute([$fullName, $email, $username, $studentId, $course, $yearLevel, $userId]);
                    $success_message = "Student updated successfully!";
                } catch (PDOException $e) {
                    $error_message = "Error updating student: " . $e->getMessage();
                }
                break;
        }
    }
}

// Fetch students from database
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE role = 'student' ORDER BY full_name ASC");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $totalStudents = count($students);
    $activeStudents = count(array_filter($students, function($student) {
        return ($student['status'] ?? 'active') === 'active';
    }));
} catch (PDOException $e) {
    $error_message = "Error fetching students: " . $e->getMessage();
    $students = [];
    $totalStudents = 0;
    $activeStudents = 0;
}

// Start output buffering
ob_start();
?>

<div class="p-6">
    <?php if (isset($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-users text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Total Students</h3>
                    <p class="text-3xl font-bold text-blue-600"><?php echo $totalStudents; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-user-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Active Students</h3>
                    <p class="text-3xl font-bold text-green-600"><?php echo $activeStudents; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-graduation-cap text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Courses</h3>
                    <p class="text-3xl font-bold text-purple-600">
                        <?php 
                        $courses = array_unique(array_column($students, 'course'));
                        echo count(array_filter($courses));
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Students Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <h2 class="text-xl font-semibold text-gray-900">Students Management</h2>
                <div class="mt-4 md:mt-0">
                    <button class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center gap-2">
                        <i class="fas fa-plus"></i>
                        <span>Add Student</span>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student Info</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Course</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year Level</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($students as $student): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-gray-500"></i>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($student['email']); ?></div>
                                    <div class="text-xs text-gray-400">@<?php echo htmlspecialchars($student['username']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo htmlspecialchars($student['course'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo htmlspecialchars($student['year_level'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo ($student['status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo ucfirst($student['status'] ?? 'active'); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button class="text-blue-600 hover:text-blue-900 edit-student" 
                                        data-id="<?php echo $student['id']; ?>"
                                        data-full-name="<?php echo htmlspecialchars($student['full_name']); ?>"
                                        data-email="<?php echo htmlspecialchars($student['email']); ?>"
                                        data-username="<?php echo htmlspecialchars($student['username']); ?>"
                                        data-student-id="<?php echo htmlspecialchars($student['student_id'] ?? ''); ?>"
                                        data-course="<?php echo htmlspecialchars($student['course'] ?? ''); ?>"
                                        data-year-level="<?php echo htmlspecialchars($student['year_level'] ?? ''); ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="text-red-600 hover:text-red-900 delete-student" data-id="<?php echo $student['id']; ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="editStudentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Edit Student</h3>
        </div>
        <form method="POST" class="px-6 py-4">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" id="editUserId">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="full_name" id="editFullName" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" id="editEmail" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Username</label>
                    <input type="text" name="username" id="editUsername" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Student ID</label>
                    <input type="text" name="student_id" id="editStudentId" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Course</label>
                    <input type="text" name="course" id="editCourse" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Year Level</label>
                    <select name="year_level" id="editYearLevel" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500">
                        <option value="">Select Year Level</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-md" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 hover:bg-green-700 rounded-md">Update Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteStudentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="px-6 py-4">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Delete Student</h3>
            <p class="text-sm text-gray-600 mb-6">Are you sure you want to delete this student? This action cannot be undone.</p>
            
            <form method="POST" class="flex justify-end space-x-3">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" id="deleteUserId">
                
                <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-md" onclick="closeDeleteModal()">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-md">Delete Student</button>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        // Edit Student Modal
        $('.edit-student').click(function() {
            const studentId = $(this).data('id');
            const fullName = $(this).data('full-name');
            const email = $(this).data('email');
            const username = $(this).data('username');
            const studentIdValue = $(this).data('student-id');
            const course = $(this).data('course');
            const yearLevel = $(this).data('year-level');
            
            // Populate modal fields
            $('#editUserId').val(studentId);
            $('#editFullName').val(fullName);
            $('#editEmail').val(email);
            $('#editUsername').val(username);
            $('#editStudentId').val(studentIdValue);
            $('#editCourse').val(course);
            $('#editYearLevel').val(yearLevel);
            
            $('#editStudentModal').removeClass('hidden').addClass('flex');
        });

        // Delete Student Modal
        $('.delete-student').click(function() {
            const studentId = $(this).data('id');
            $('#deleteUserId').val(studentId);
            $('#deleteStudentModal').removeClass('hidden').addClass('flex');
        });

        // Close modals when clicking outside
        $(document).click(function(e) {
            if ($(e.target).is('#editStudentModal')) {
                closeEditModal();
            }
            if ($(e.target).is('#deleteStudentModal')) {
                closeDeleteModal();
            }
        });
    });

    function closeEditModal() {
        $('#editStudentModal').addClass('hidden').removeClass('flex');
    }

    function closeDeleteModal() {
        $('#deleteStudentModal').addClass('hidden').removeClass('flex');
    }
</script>

<?php
$content = ob_get_clean();

// Set the content file variable
$content_file = 'student-content.php';

// Create the includes directory if it doesn't exist
if (!file_exists('includes')) {
    mkdir('includes', 0755, true);
}

// Create the content file with the buffered content
file_put_contents('includes/' . $content_file, $content);

// Include the layout
include 'includes/admin-layout.php';
?>
