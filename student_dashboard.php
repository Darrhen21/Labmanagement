<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen bg-gray-50 overflow-hidden">
        <!-- Sidebar -->
        <div class="hidden md:block w-64 bg-smartlab-green shadow-md">
            <!-- Sidebar content -->
            <div class="p-6">
                <div class="flex items-center gap-2">
                    <div class="flex-shrink-0">
                      <img 
                        src="logo.png" 
                        alt="UDM Logo" 
                        class="h-8 w-auto"
                      />
                    </div>
                    <h2 class="text-xl font-bold text-gray-800">SmartLab</h2>
                  </div>
            </div>
            <nav class="mt-6">
    <div class="px-4">
        <a href="#" class="block py-2 px-4 bg-green-50 rounded-md text-green-700 font-medium">
            Dashboard
        </a>
        <a href="#" class="block py-2 px-4 text-gray-600 hover:bg-gray-50 rounded-md mt-1">
            Resources
        </a>
        <a href="#" class="block py-2 px-4 text-gray-600 hover:bg-gray-50 rounded-md mt-1">
            Workstation
        </a>
        <a href="#" class="block py-2 px-4 text-gray-600 hover:bg-gray-50 rounded-md mt-1">
            My Schedule
        </a>
        <a href="#" class="block py-2 px-4 text-gray-600 hover:bg-gray-50 rounded-md mt-1">
            Profile
        </a>
    </div>
</nav>

        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white shadow-sm z-10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16 items-center">
                        <div class="flex">
                            <button class="md:hidden p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100">
                                <span class="sr-only">Open sidebar</span>
                                <i class="fas fa-bars h-6 w-6"></i>
                            </button>
                            <div class="ml-4 md:ml-0 flex items-center">
                                <h1 class="text-xl font-semibold text-gray-900">Student Dashboard</h1>
                            </div>
                        </div>
                        <div class="flex items-center space-x-4">
                            <button class="p-1 rounded-full text-gray-400 hover:text-gray-500 relative">
                                <span class="sr-only">View notifications</span>
                                <i class="fas fa-bell h-6 w-6"></i>
                                <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                            </button>
                            <div class="flex items-center">
                                <img
                                    class="h-8 w-8 rounded-full"
                                    src="https://via.placeholder.com/32"
                                    alt="User avatar"
                                />
                                <span class="ml-2 text-sm font-medium text-gray-700 hidden md:block">
                                    John Doe
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-50 p-4 md:p-6">
                <div class="max-w-7xl mx-auto space-y-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between bg-white p-6 rounded-lg shadow-sm">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">Welcome, John Doe</h2>
                            <p class="text-gray-500 mt-1">Computer Lab 101 - PC-15</p>
                        </div>
                        <div class="flex items-center gap-2 mt-4 md:mt-0 bg-green-50 px-4 py-2 rounded-full">
                            <i class="fas fa-clock text-green-600"></i>
                            <span class="text-green-700 font-medium">Session Time: <span id="sessionTimer">01:15:30</span></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Current Status Card -->
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800">Current Status</h3>
                                <p class="text-sm text-gray-500">Your lab session information</p>
                            </div>
                            <div class="p-6">
                                <div class="space-y-4">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-medium text-gray-700">Session Progress</span>
                                        <span class="text-sm text-gray-500">75%</span>
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-2.5">
                                        <div class="bg-green-500 h-2.5 rounded-full" style="width: 75%"></div>
                                    </div>

                                    <div class="pt-2 space-y-3">
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500">Start Time</span>
                                            <span class="text-sm font-medium">10:30 AM</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500">End Time</span>
                                            <span class="text-sm font-medium">12:30 PM</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500">Lab</span>
                                            <span class="text-sm font-medium">Computer Lab 101</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500">Computer</span>
                                            <span class="text-sm font-medium">PC-15</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6">
                                <button class="w-full py-2 px-4 border border-gray-300 rounded-md text-center hover:bg-gray-50 transition duration-150 ease-in-out flex items-center justify-center">
                                    <i class="fas fa-sign-out-alt mr-2"></i>
                                    End Session
                                </button>
                            </div>
                        </div>

                        <!-- Current Assignment Card -->
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800">Current Assignment</h3>
                                <p class="text-sm text-gray-500">Due today at 5:00 PM</p>
                            </div>
                            <div class="p-6">
                                <div class="space-y-4">
                                    <h3 class="font-medium text-gray-800">Database Design Project</h3>
                                    <p class="text-sm text-gray-600">
                                        Create an ER diagram and implement a database schema
                                    </p>

                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-medium text-gray-700">Progress</span>
                                        <span class="text-sm text-gray-500">75%</span>
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-2.5">
                                        <div class="bg-green-500 h-2.5 rounded-full" style="width: 75%"></div>
                                    </div>

                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-yellow-50 text-yellow-700 border border-yellow-200">
                                            In Progress
                                        </span>
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                            Database
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6">
                                <button class="w-full py-2 px-4 bg-green-600 hover:bg-green-700 text-white rounded-md text-center transition duration-150 ease-in-out">
                                    Continue Working
                                </button>
                            </div>
                        </div>

                        <!-- Notifications Card -->
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
                                <p class="text-sm text-gray-500">Recent alerts and messages</p>
                            </div>
                            <div class="p-6">
                                <div class="space-y-4">
                                    <div class="flex gap-3 items-start pb-3 border-b border-gray-100">
                                        <div class="bg-blue-100 p-2 rounded-full">
                                            <i class="fas fa-bell text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-800">Assignment Reminder</p>
                                            <p class="text-xs text-gray-600">Database Design Project due today at 5:00 PM</p>
                                            <p class="text-xs text-gray-400 mt-1">30 minutes ago</p>
                                        </div>
                                    </div>

                                    <div class="flex gap-3 items-start pb-3 border-b border-gray-100">
                                        <div class="bg-green-100 p-2 rounded-full">
                                            <i class="fas fa-comment-alt text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-800">Message from Instructor</p>
                                            <p class="text-xs text-gray-600">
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
                                            <p class="text-sm font-medium text-gray-800">Lab Schedule Update</p>
                                            <p class="text-xs text-gray-600">Tomorrow's lab session will start at 9:00 AM</p>
                                            <p class="text-xs text-gray-400 mt-1">2 hours ago</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6">
                                <button class="w-full py-2 px-4 text-center text-gray-700 hover:bg-gray-50 rounded-md transition duration-150 ease-in-out">
                                    View All Notifications
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities Section -->
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-semibold text-gray-800">Recent Activities</h3>
                            <p class="text-sm text-gray-500">Your recent actions and accessed resources</p>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div class="flex items-start gap-4 p-4 rounded-lg border border-gray-100 hover:bg-gray-50 transition-colors">
                                    <div class="bg-gray-100 p-2 rounded-full">
                                        <i class="fas fa-globe text-gray-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800">W3Schools - SQL Tutorial</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                                Website
                                            </span>
                                            <p class="text-xs text-gray-500">2:30 PM</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex items-start gap-4 p-4 rounded-lg border border-gray-100 hover:bg-gray-50 transition-colors">
                                    <div class="bg-gray-100 p-2 rounded-full">
                                        <i class="fas fa-window-restore text-gray-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800">MySQL Workbench</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                                Application
                                            </span>
                                            <p class="text-xs text-gray-500">2:15 PM</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex items-start gap-4 p-4 rounded-lg border border-gray-100 hover:bg-gray-50 transition-colors">
                                    <div class="bg-gray-100 p-2 rounded-full">
                                        <i class="fas fa-file-alt text-gray-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800">Database Schema.pdf</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                                File
                                            </span>
                                            <p class="text-xs text-gray-500">2:00 PM</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100 mb-6">
    <div class="p-6 border-b border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800">My Schedule</h3>
        <p class="text-sm text-gray-500">Weekly course schedule</p>
    </div>
    <div class="p-6">
        <div class="overflow-x-auto">
            <div class="min-w-[800px]">
                <!-- Calendar Header -->
                <div class="grid grid-cols-6 gap-2 mb-2">
                    <div class="h-12 flex items-center justify-center font-medium text-gray-500"></div>
                    <div class="h-12 flex items-center justify-center font-medium text-gray-800 bg-gray-50 rounded-md">Monday</div>
                    <div class="h-12 flex items-center justify-center font-medium text-gray-800 bg-gray-50 rounded-md">Tuesday</div>
                    <div class="h-12 flex items-center justify-center font-medium text-gray-800 bg-gray-50 rounded-md">Wednesday</div>
                    <div class="h-12 flex items-center justify-center font-medium text-gray-800 bg-gray-50 rounded-md">Thursday</div>
                    <div class="h-12 flex items-center justify-center font-medium text-gray-800 bg-gray-50 rounded-md">Friday</div>
                </div>
                
                <!-- Calendar Body -->
                <div class="relative grid grid-cols-6 gap-2 h-[400px]">
                    <!-- Time slots -->
                    <div class="space-y-6 pt-6">
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">8:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">9:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">10:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">11:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">12:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">13:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">14:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">15:00</div>
                        <div class="text-xs text-gray-500 text-right pr-2 h-6">16:00</div>
                    </div>
                    
                    <!-- Monday -->
                    <div class="relative bg-gray-50 rounded-md">
                        <!-- Time grid lines -->
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 0px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 30px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 60px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 90px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 120px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 150px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 180px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 210px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 240px"></div>
                        
                        <!-- CC100 Course -->
                        <div class="absolute left-1 right-1 rounded-md border p-2 overflow-hidden bg-blue-100 border-blue-300 text-blue-800" style="top: 30px; height: 45px;">
                            <div class="text-xs font-bold">CC100</div>
                            <div class="text-xs truncate">Introduction to Computing</div>
                            <div class="text-xs mt-1 truncate">09:00 - 10:30</div>
                            <div class="text-xs truncate">Lab 1</div>
                        </div>
                    </div>
                    
                    <!-- Tuesday -->
                    <div class="relative bg-gray-50 rounded-md">
                        <!-- Time grid lines -->
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 0px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 30px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 60px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 90px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 120px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 150px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 180px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 210px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 240px"></div>
                        
                        <!-- PC121 Course -->
                        <div class="absolute left-1 right-1 rounded-md border p-2 overflow-hidden bg-green-100 border-green-300 text-green-800" style="top: 150px; height: 45px;">
                            <div class="text-xs font-bold">PC121</div>
                            <div class="text-xs truncate">Programming Fundamentals</div>
                            <div class="text-xs mt-1 truncate">13:00 - 14:30</div>
                            <div class="text-xs truncate">Lab 3</div>
                        </div>
                    </div>
                    
                    <!-- Wednesday -->
                    <div class="relative bg-gray-50 rounded-md">
                        <!-- Time grid lines -->
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 0px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 30px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 60px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 90px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 120px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 150px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 180px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 210px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 240px"></div>
                        
                        <!-- PC123 Course -->
                        <div class="absolute left-1 right-1 rounded-md border p-2 overflow-hidden bg-purple-100 border-purple-300 text-purple-800" style="top: 60px; height: 45px;">
                            <div class="text-xs font-bold">PC123</div>
                            <div class="text-xs truncate">Data Structures</div>
                            <div class="text-xs mt-1 truncate">10:00 - 11:30</div>
                            <div class="text-xs truncate">Lab 2</div>
                        </div>
                    </div>
                    
                    <!-- Thursday -->
                    <div class="relative bg-gray-50 rounded-md">
                        <!-- Time grid lines -->
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 0px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 30px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 60px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 90px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 120px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 150px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 180px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 210px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 240px"></div>
                        
                        <!-- CYBER31 Course -->
                        <div class="absolute left-1 right-1 rounded-md border p-2 overflow-hidden bg-red-100 border-red-300 text-red-800" style="top: 180px; height: 45px;">
                            <div class="text-xs font-bold">CYBER31</div>
                            <div class="text-xs truncate">Cybersecurity Basics</div>
                            <div class="text-xs mt-1 truncate">14:00 - 15:30</div>
                            <div class="text-xs truncate">Lab 4</div>
                        </div>
                    </div>
                    
                    <!-- Friday -->
                    <div class="relative bg-gray-50 rounded-md">
                        <!-- Time grid lines -->
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 0px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 30px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 60px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 90px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 120px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 150px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 180px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 210px"></div>
                        <div class="absolute w-full h-[1px] bg-gray-200" style="top: 240px"></div>
                        
                        <!-- CC200 Course -->
                        <div class="absolute left-1 right-1 rounded-md border p-2 overflow-hidden bg-yellow-100 border-yellow-300 text-yellow-800" style="top: 90px; height: 45px;">
                            <div class="text-xs font-bold">CC200</div>
                            <div class="text-xs truncate">Advanced Computing</div>
                            <div class="text-xs mt-1 truncate">11:00 - 12:30</div>
                            <div class="text-xs truncate">Lab 1</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Upcoming Assignments -->
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800">Upcoming Assignments</h3>
                                <p class="text-sm text-gray-500">Tasks due in the next 7 days</p>
                            </div>
                            <div class="p-6">
                                <div class="space-y-4">
                                    <div class="p-4 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-medium text-gray-800">Database Design Project</h3>
                                                <p class="text-sm text-gray-600">Database Systems</p>
                                            </div>
                                            <span class="px-2.5 py-1 text-xs font-semibold text-white rounded-full bg-red-500">
                                                Today, 5:00 PM
                                            </span>
                                        </div>
                                        <div class="mt-3">
                                            <div class="flex justify-between items-center">
                                                <span class="text-xs text-gray-500">Progress</span>
                                                <span class="text-xs text-gray-500">75%</span>
                                            </div>
                                            <div class="w-full bg-gray-100 rounded-full h-1.5 mt-1">
                                                <div class="bg-green-500 h-1.5 rounded-full" style="width: 75%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="p-4 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-medium text-gray-800">Network Security Analysis</h3>
                                                <p class="text-sm text-gray-600">Network Security</p>
                                            </div>
                                            <span class="px-2.5 py-1 text-xs font-semibold text-white rounded-full bg-yellow-500">
                                                Tomorrow, 11:59 PM
                                            </span>
                                        </div>
                                        <div class="mt-3">
                                            <div class="flex justify-between items-center">
                                                <span class="text-xs text-gray-500">Progress</span>
                                                <span class="text-xs text-gray-500">30%</span>
                                            </div>
                                            <div class="w-full bg-gray-100 rounded-full h-1.5 mt-1">
                                                <div class="bg-green-500 h-1.5 rounded-full" style="width: 30%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="p-4 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-medium text-gray-800">Web Application Development</h3>
                                                <p class="text-sm text-gray-600">Web Development</p>
                                            </div>
                                            <span class="px-2.5 py-1 text-xs font-semibold text-white rounded-full bg-blue-500">
                                                May 25, 5:00 PM
                                            </span>
                                        </div>
                                        <div class="mt-3">
                                            <div class="flex justify-between items-center">
                                                <span class="text-xs text-gray-500">Progress</span>
                                                <span class="text-xs text-gray-500">50%</span>
                                            </div>
                                            <div class="w-full bg-gray-100 rounded-full h-1.5 mt-1">
                                                <div class="bg-green-500 h-1.5 rounded-full" style="width: 50%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
