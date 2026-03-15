<?php




$courseCode = isset($_GET['course']) ? $_GET['course'] : '';
$unitCode = isset($_GET['unit']) ? $_GET['unit'] : '';

$studentRows = fetchStudentRecordsFromDatabase($courseCode, $unitCode);

$coursename = "";
if (!empty($courseCode)) {
    $coursename_query = "SELECT name FROM tblcourse WHERE courseCode = '$courseCode'";
    $result = fetch($coursename_query);


    if ($result) {
        foreach ($result as $row) {
            $coursename = $row['name'];
        }
    }
}
$unitname = "";
if (!empty($unitCode)) {
    $unitname_query = "SELECT name FROM tblunit WHERE unitCode = '$unitCode'";
    $result = fetch($unitname_query);
    if ($result) {
        foreach ($result as $row)
            $unitname = $row['name'];
    }
}


?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="resources/images/logo/attnlg.png" rel="icon">
    <title>lecture Dashboard</title>
    <link rel="stylesheet" href="resources/assets/css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>



<body>
    <?php include 'includes/topbar.php'; ?>
    <section class="main">
        <?php include 'includes/sidebar.php'; ?>
        <div class="main--content">
            <form class="lecture-options" id="selectForm">
                <select required name="course" id="courseSelect" onChange="updateTable()">
                    <option value="" selected>Select Course</option>
                    <?php
                    $courseNames = getCourseNames();
                    foreach ($courseNames as $course) {
                        echo '<option value="' . $course["courseCode"] . '">' . $course["name"] . '</option>';
                    }
                    ?>
                </select>

                <select required name="unit" id="unitSelect" onChange="updateTable()">
                    <option value="" selected>Select Unit</option>
                    <?php
                    $unitNames = getUnitNames();
                    foreach ($unitNames as $unit) {
                        echo '<option value="' . $unit["unitCode"] . '">' . $unit["name"] . '</option>';
                    }
                    ?>
                </select>
            </form>

            <button class="add" onclick="exportTableToExcel('attendaceTable', '<?php echo $unitCode . '_on_' . date('Y-m-d'); ?>','<?php echo $coursename ?>', '<?php echo $unitname ?>')">Export Attendance As Excel</button>
            <div>
                <div class="table-container">
                    <div class="title">
                        <h2 class="section--title">Attendance Preview</h2>
                    </div>
                    <div class="table attendance-table" id="attendaceTable">
                        <table>
                            <thead>
                                <tr>
                                    <th>Registration No</th>
                                    <?php
                                    // Fetch distinct dates for the selected course and unit
                                    $distinctDatesQuery = "SELECT DISTINCT dateMarked FROM tblattendance WHERE course = :courseCode AND unit = :unitCode";
                                    $stmtDates = $pdo->prepare($distinctDatesQuery);
                                    $stmtDates->execute([
                                        ':courseCode' => $courseCode,
                                        ':unitCode' => $unitCode,
                                    ]);
                                    $distinctDatesResult = $stmtDates->fetchAll(PDO::FETCH_ASSOC);

                                    // Display each distinct date as a column header
                                    if ($distinctDatesResult) {
                                        foreach ($distinctDatesResult as $dateRow) {
                                            echo "<th>" . $dateRow['dateMarked'] . "</th>";
                                        }
                                    }
                                    ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fetch all unique students for the given course and unit
                                $studentsQuery = "SELECT DISTINCT studentRegistrationNumber FROM tblattendance WHERE course = :courseCode AND unit = :unitCode";
                                $stmtStudents = $pdo->prepare($studentsQuery);
                                $stmtStudents->execute([
                                    ':courseCode' => $courseCode,
                                    ':unitCode' => $unitCode,
                                ]);
                                $studentRows = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

                                // Array to store attendance percentages
                                $attendancePercentages = [];
                                
                                // Display each student's attendance row
                                foreach ($studentRows as $row) {
                                    echo "<tr>";
                                    echo "<td>" . $row['studentRegistrationNumber'] . "</td>";

                                    $presentCount = 0;
                                    $totalDays = count($distinctDatesResult);

                                    // Loop through each date and fetch the attendance status for the student
                                    foreach ($distinctDatesResult as $dateRow) {
                                        $date = $dateRow['dateMarked'];

                                        // Fetch attendance for the current student and date
                                        $attendanceQuery = "SELECT attendanceStatus FROM tblattendance 
                                        WHERE studentRegistrationNumber = :studentRegistrationNumber 
                                        AND dateMarked = :date 
                                        AND course = :courseCode 
                                        AND unit = :unitCode";
                                        $stmtAttendance = $pdo->prepare($attendanceQuery);
                                        $stmtAttendance->execute([
                                            ':studentRegistrationNumber' => $row['studentRegistrationNumber'],
                                            ':date' => $date,
                                            ':courseCode' => $courseCode,
                                            ':unitCode' => $unitCode,
                                        ]);
                                        $attendanceResult = $stmtAttendance->fetch(PDO::FETCH_ASSOC);

                                        // Display attendance status or default to "Absent"
                                        if ($attendanceResult) {
                                            $status = $attendanceResult['attendanceStatus'];
                                            echo "<td>" . $status . "</td>";
                                            // Count "Present" status (case-insensitive)
                                            if (strtolower($status) === 'present') {
                                                $presentCount++;
                                            }
                                        } else {
                                            echo "<td>Absent</td>";
                                        }
                                    }

                                    // Calculate percentage
                                    $percentage = $totalDays > 0 ? round(($presentCount / $totalDays) * 100, 2) : 0;
                                    $attendancePercentages[] = [
                                        'registrationNumber' => $row['studentRegistrationNumber'],
                                        'percentage' => $percentage
                                    ];

                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>



                    </div>
                </div>

                <?php if (!empty($courseCode) && !empty($unitCode) && !empty($attendancePercentages)): ?>
                <div class="table-container" style="margin-top: 30px; height: 600px;">
                    <div style="background: white; padding: 20px; border-radius: 10px; height: 100%;">
                        <h2 class="section--title" style="margin-top: 0; margin-bottom: 20px;">Attendance Percentage Graph</h2>
                        <canvas id="attendanceChart" style="height: 100%;"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </section>
    <div>
</body>


<?php js_asset(["min/js/filesaver", "min/js/xlsx", "active_link"]) ?>
<script>
    function updateTable() {
        var courseSelect = document.getElementById("courseSelect");
        var unitSelect = document.getElementById("unitSelect");

        var selectedCourse = courseSelect.value;
        var selectedUnit = unitSelect.value;

        var url = "download-record";
        if (selectedCourse && selectedUnit) {
            url += "?course=" + encodeURIComponent(selectedCourse) + "&unit=" + encodeURIComponent(selectedUnit);
            window.location.href = url;

        }
    }

    function exportTableToExcel(tableId, filename = '', courseCode = '', unitCode = '') {
        var table = document.getElementById(tableId);
        var currentDate = new Date();
        var formattedDate = currentDate.toLocaleDateString(); // Format the date as needed

        var headerContent = '<p style="font-weight:700;"> Attendance for : ' + courseCode + ' Unit name : ' + unitCode + ' On: ' + formattedDate + '</p>';
        var tbody = document.createElement('tbody');
        var additionalRow = tbody.insertRow(0);
        var additionalCell = additionalRow.insertCell(0);
        additionalCell.innerHTML = headerContent;
        table.insertBefore(tbody, table.firstChild);
        var wb = XLSX.utils.table_to_book(table, {
            sheet: "Attendance"
        });
        var wbout = XLSX.write(wb, {
            bookType: 'xlsx',
            bookSST: true,
            type: 'binary'
        });
        var blob = new Blob([s2ab(wbout)], {
            type: 'application/octet-stream'
        });
        if (!filename.toLowerCase().endsWith('.xlsx')) {
            filename += '.xlsx';
        }

        saveAs(blob, filename);
    }

    function s2ab(s) {
        var buf = new ArrayBuffer(s.length);
        var view = new Uint8Array(buf);
        for (var i = 0; i < s.length; i++) view[i] = s.charCodeAt(i) & 0xFF;
        return buf;
    }

    // Attendance percentage chart
    <?php if (!empty($courseCode) && !empty($unitCode) && !empty($attendancePercentages)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var attendanceData = <?php echo json_encode($attendancePercentages); ?>;
        
        var ctx = document.getElementById('attendanceChart');
        if (ctx && attendanceData && attendanceData.length > 0) {
            var labels = attendanceData.map(function(item) {
                return item.registrationNumber;
            });
            var percentages = attendanceData.map(function(item) {
                return item.percentage;
            });

            // Generate colors based on percentage values
            var backgroundColors = percentages.map(function(value) {
                if (value >= 75) {
                    return 'rgba(75, 192, 192, 0.6)'; // Green for good attendance
                } else if (value >= 50) {
                    return 'rgba(255, 206, 86, 0.6)'; // Yellow for moderate
                } else {
                    return 'rgba(255, 99, 132, 0.6)'; // Red for low attendance
                }
            });

            var borderColors = percentages.map(function(value) {
                if (value >= 75) {
                    return 'rgba(75, 192, 192, 1)';
                } else if (value >= 50) {
                    return 'rgba(255, 206, 86, 1)';
                } else {
                    return 'rgba(255, 99, 132, 1)';
                }
            });

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Attendance Percentage (%)',
                        data: percentages,
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 2,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: 10
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            },
                            title: {
                                display: true,
                                text: 'Attendance Percentage (%)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Student Registration Number'
                            },
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Attendance: ' + context.parsed.y + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
    });
    <?php endif; ?>
</script>

</html>