<?php
require_once '../connection.php';
require_once '../auth.php';

// Set timezone to match your location (e.g., Asia/Dhaka for UTC+6)
date_default_timezone_set('Asia/Dhaka');

// Verify student login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: /login.php?error=access_denied");
    exit();
}

$student_id = $_SESSION['user_id'];

// Get student information
$student_query = $conn->prepare("SELECT name, student_id FROM students WHERE student_id = ?");
$student_query->bind_param("s", $student_id);
$student_query->execute();
$student = $student_query->get_result()->fetch_assoc();

if (!$student) {
    die("Student not found");
}

// Get all extensions for this student (from any course/section)
$student_extensions = [];
$extensions_query = $conn->prepare("
    SELECT ae.*, et.extra_type, t.name as teacher_name, 
           c.course_name, c.course_code as extension_course,
           sc.section_name as extension_section,
           DATE(ae.extension_date) as extension_date_local,
           ae.start_time, ae.end_time
    FROM academic_extensions ae
    JOIN extra_types et ON ae.extra_type_id = et.extra_id
    JOIN teachers t ON ae.created_by = t.teacher_id
    JOIN courses c ON ae.course_code = c.course_code
    JOIN student_courses sc ON ae.course_code = sc.course_code 
                           AND ae.section_name = sc.section_name
    WHERE sc.student_id = ?
    ORDER BY ae.extension_date, ae.start_time
");
$extensions_query->bind_param("s", $student_id);
$extensions_query->execute();
$student_extensions = $extensions_query->get_result()->fetch_all(MYSQLI_ASSOC);

// Group extensions by date for the modal (using local date)
$extensions_by_date = [];
foreach ($student_extensions as $ext) {
    $date = $ext['extension_date_local'];
    if (!isset($extensions_by_date[$date])) {
        $extensions_by_date[$date] = [];
    }
    $extensions_by_date[$date][] = $ext;
}

// Get all dates with extensions for calendar highlighting
$dates_with_extensions = array_keys($extensions_by_date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Extensions Calendar - <?= htmlspecialchars($student['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    },
                    animation: {
                        'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    }
                }
            }
        }
    </script>
    <style>
        /* Calendar Container - Shorter but fully visible */
        .calendar-container {
            height: 550px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .calendar-container:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Highlight extension days with green */
        .fc-daygrid-day-highlight {
            background-color: #dd1313ff !important;
            color: white !important;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        /* Hide unwanted FullCalendar buttons */
        .fc-timeGridWeek-button, .fc-timeGridDay-button {
            display: none !important;
        }

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 28px;
            border-radius: 20px;
            width: 92%;
            max-width: 800px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid #e5e7eb;
            transform: scale(0.95);
            animation: popIn 0.3s forwards;
        }

        @keyframes popIn {
            to { transform: scale(1); }
        }

        .close {
            color: #6b7280;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close:hover {
            color: #1f2937;
        }

        /* Free Time Highlight */
        .free-time {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            padding: 16px;
            margin: 20px 0;
            border-radius: 14px;
            font-weight: 600;
            color: #166534;
            border-left: 4px solid #16a34a;
            box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.1);
        }

        /* Extensions Table */
        .extensions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .extensions-table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #1e293b;
            padding: 14px 16px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }

        .extensions-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            transition: background-color 0.2s;
        }

        .extensions-table tr:last-child td {
            border-bottom: none;
        }

        .extensions-table tr:hover {
            background-color: #f8fafc;
        }

        .time-range {
            font-weight: 600;
            color: #db1a1aff;
        }

        .extension-course {
            font-weight: 600;
            color: #1e293b;
            border-color: black;
        }

        /* Header with gradient */
        .header-gradient {
            background: linear-gradient(135deg, #ffffffff 0%, #fefefeff 100%);
            color: black;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 15px -3px rgba(216, 216, 216, 0.3);
            margin-bottom: 28px;
            animation: pulse-slow 4s infinite;
        }

        /* Card with hover effect */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .btn-primary {
            background-color: #16a34a;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.25s ease;
            box-shadow: 0 4px 6px rgba(22, 163, 74, 0.3);
        }

        .btn-primary:hover {
            background-color: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(22, 163, 74, 0.4);
        }

        .no-extensions {
            text-align: center;
            padding: 50px 20px;
            color: #6b7280;
            font-style: italic;
        }
    </style>
     <?php include '../nav.php'; ?>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen  ">
        <div class="max-w-9xl mx-auto px-4   sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="header-gradient ">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold">My Extensions Calendar</h1>
                        <p class="opacity-90 mt-1">View all your academic extensions across courses</p>
                    </div>
                    <a href="../Student/student_dashboard.php" class="btn-primary mt-4 md:mt-0 inline-flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <?php include '../Initial/student_info.php'; ?>


             <!-- All Extensions Table -->
            <div class="card">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">All Extensions</h3>
                </div>
                <div class="overflow-x-auto">
                    <?php if (!empty($student_extensions)): ?>
                        <table class="extensions-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Course</th>
                                    <th>Section</th>
                                    <th>Time Range</th>
                                    <th>Type</th>
                                    <th>Instructor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($student_extensions as $ext): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ext['extension_date_local']) ?></td>
                                        <td class="extension-course"><?= htmlspecialchars($ext['course_name']) ?> (<?= htmlspecialchars($ext['extension_course']) ?>)</td>
                                        <td><?= htmlspecialchars($ext['extension_section']) ?></td>
                                        <td class="time-range"><?= htmlspecialchars($ext['start_time']) ?> - <?= htmlspecialchars($ext['end_time']) ?></td>
                                        <td><?= htmlspecialchars($ext['extra_type']) ?></td>
                                        <td><?= htmlspecialchars($ext['teacher_name']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-extensions">
                            <i class="fas fa-calendar-times fa-4x text-gray-300 mb-4"></i>
                            <h4 class="text-xl font-medium text-gray-700 mb-2">No Extensions Scheduled</h4>
                            <p class="text-gray-600">You don't have any academic extensions at this time.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <br>
            <!-- Calendar Section -->
            <div class="card mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Extensions Calendar</h3>
                </div>
                <div class="p-4">
                    <div class="calendar-container">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>

           
        </div>
    </div>

    <!-- Modal -->
    <div id="dateModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="text-2xl font-bold text-gray-800 mb-4">My Extensions on <span id="selectedDate"></span></h2>
            <div id="freeTimeMessage" class="free-time"></div>
            <div id="modalExtensions">
                <table class="extensions-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Time Range</th>
                            <th>Type</th>
                            <th>Instructor</th>
                            <th>Instructions</th>
                        </tr>
                    </thead>
                    <tbody id="modalExtensionsBody">
                        <!-- Filled by JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script>
        const extensionsByDate = <?= json_encode($extensions_by_date) ?>;
        const datesWithExtensions = <?= json_encode($dates_with_extensions) ?>;

        function timeToMinutes(timeStr) {
            if (!timeStr) return 0;
            const [hours, minutes] = timeStr.split(':').map(Number);
            return hours * 60 + minutes;
        }

        function minutesToTime(minutes) {
            const hrs = Math.floor(minutes / 60);
            const mins = minutes % 60;
            return `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
        }

        function calculateFreeTime(extensions) {
            const timeBlocks = [];
            extensions.forEach(ext => {
                const start = timeToMinutes(ext.start_time) - 10;
                const end = timeToMinutes(ext.end_time) + 10;
                timeBlocks.push({ start, end });
            });

            timeBlocks.sort((a, b) => a.start - b.start);
            const freeSlots = [];
            let lastEnd = 0;

            if (timeBlocks.length > 0 && timeBlocks[0].start > lastEnd) {
                freeSlots.push({ start: lastEnd, end: timeBlocks[0].start });
                lastEnd = timeBlocks[0].end;
            }

            for (let i = 1; i < timeBlocks.length; i++) {
                if (timeBlocks[i].start > lastEnd) {
                    freeSlots.push({ start: lastEnd, end: timeBlocks[i].start });
                }
                lastEnd = Math.max(lastEnd, timeBlocks[i].end);
            }

            if (lastEnd < 1439) {
                freeSlots.push({ start: lastEnd, end: 1439 });
            }

            return freeSlots.filter(slot => slot.start < slot.end);
        }

        function formatFreeTimeSlots(freeSlots) {
            if (freeSlots.length === 0) return "No free time available";
            return freeSlots.map(slot => `${minutesToTime(slot.start)} - ${minutesToTime(slot.end)}`).join(' and ');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const modal = document.getElementById('dateModal');
            const modalDateTitle = document.getElementById('selectedDate');
            const freeTimeMessage = document.getElementById('freeTimeMessage');
            const modalExtensionsBody = document.getElementById('modalExtensionsBody');
            const closeBtn = document.querySelector('.close');

            const calendar = new FullCalendar.Calendar(calendarEl, {
                timeZone: 'Asia/Dhaka',
                initialView: 'dayGridMonth',
                height: '100%',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth'
                },
                dayCellClassNames: function(arg) {
                    const dateStr = arg.date.toISOString().split('T')[0];
                    const localDateStr = formatLocalDate(arg.date);
                    if (datesWithExtensions.includes(dateStr) || datesWithExtensions.includes(localDateStr)) {
                        return ['fc-daygrid-day-highlight'];
                    }
                    return [];
                },
                dateClick: function(info) {
                    const dateStr = info.dateStr;
                    const dateObj = new Date(dateStr + 'T00:00:00');
                    const options = { year: 'numeric', month: 'long', day: 'numeric' };
                    modalDateTitle.textContent = dateObj.toLocaleDateString(undefined, options);
                    
                    modalExtensionsBody.innerHTML = '';
                    freeTimeMessage.innerHTML = '';
                    
                    if (extensionsByDate[dateStr] && extensionsByDate[dateStr].length > 0) {
                        const extensions = extensionsByDate[dateStr];
                        const freeSlots = calculateFreeTime(extensions);
                        freeTimeMessage.innerHTML = `<strong>Free Time Slots:</strong> ${formatFreeTimeSlots(freeSlots)}`;
                        
                        extensions.forEach(ext => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td class="extension-course">${escapeHtml(ext.course_name)} (${escapeHtml(ext.extension_course)})</td>
                                <td>${escapeHtml(ext.extension_section)}</td>
                                <td class="time-range">${formatTime(ext.start_time)} - ${formatTime(ext.end_time)}</td>
                                <td>${escapeHtml(ext.extra_type)}</td>
                                <td>${escapeHtml(ext.teacher_name)}</td>
                                <td>${escapeHtml(ext.instruction || '')}</td>
                            `;
                            modalExtensionsBody.appendChild(row);
                        });
                    } else {
                        freeTimeMessage.innerHTML = `<strong>Free Time Slots:</strong> 00:00 - 23:59 (whole day available)`;
                        modalExtensionsBody.innerHTML = `
                            <tr><td colspan="6" class="text-center py-8 text-gray-500">No academic extensions found for this date.</td></tr>
                        `;
                    }
                    modal.style.display = 'block';
                    document.body.classList.add('overflow-hidden');
                }
            });
            calendar.render();

            function formatLocalDate(date) {
                return date.getFullYear() + '-' + 
                       String(date.getMonth() + 1).padStart(2, '0') + '-' + 
                       String(date.getDate()).padStart(2, '0');
            }

            function escapeHtml(unsafe) {
                if (!unsafe) return '';
                return unsafe.toString()
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "<")
                    .replace(/>/g, ">")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;");
            }

            function formatTime(timeString) {
                return timeString ? timeString.substring(0, 5) : '';
            }

            closeBtn.onclick = function() {
                modal.style.display = 'none';
                document.body.classList.remove('overflow-hidden');
            }

            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                    document.body.classList.remove('overflow-hidden');
                }
            }
        });
    </script>
</body>
</html>