<?php
require_once 'config.php';

$student_id = $_GET['id'] ?? 0;
$current_session = getCurrentSession();

// Get student data
$student_query = $conn->prepare("SELECT s.*, c.class_name FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$student_query->bind_param('i', $student_id);
$student_query->execute();
$student = $student_query->get_result()->fetch_assoc();

if (!$student) {
    die('Student not found');
}

// Get subjects
$subjects_query = $conn->prepare("SELECT sub.subject_name FROM student_subjects ss JOIN subjects sub ON ss.subject_id = sub.id WHERE ss.student_id = ? AND ss.status = 'active' AND ss.session = ?");
$subjects_query->bind_param('is', $student_id, $current_session);
$subjects_query->execute();
$subjects_result = $subjects_query->get_result();
$subjects = [];
while ($subject = $subjects_result->fetch_assoc()) {
    $subjects[] = $subject['subject_name'];
}

// Get attendance data
$attendance_query = $conn->prepare("SELECT DATE_FORMAT(attendance_date, '%Y-%m') as month, COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days, COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days, COUNT(*) as total_days FROM attendance WHERE student_id = ? AND session = ? GROUP BY DATE_FORMAT(attendance_date, '%Y-%m') ORDER BY month DESC");
$attendance_query->bind_param('is', $student_id, $current_session);
$attendance_query->execute();
$attendance_data = $attendance_query->get_result();

$total_present = 0;
$total_absent = 0;
$total_days = 0;
$monthly_data = [];

while ($row = $attendance_data->fetch_assoc()) {
    $monthly_data[] = $row;
    $total_present += $row['present_days'];
    $total_absent += $row['absent_days'];
    $total_days += $row['total_days'];
}

$overall_percentage = $total_days > 0 ? round(($total_present / $total_days) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($student['name']) ?> - Attendance Report</title>
  <style>
    body {
      font-family: "Segoe UI", Tahoma, sans-serif;
      margin: 0;
      background: linear-gradient(180deg, rgb(210, 225, 245) 0%, rgb(185, 205, 235) 100%);
      color: #FAFAFA;
      padding: 4px;
    }

    .container {
      max-width: 900px;
      margin: auto;
      padding: 30px;
      border-radius: 16px;
	  background: linear-gradient(180deg, rgb(26, 8, 54) 0%, rgb(26, 8, 54) 100%);
      background-color: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
    }

    /* Header */
    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 30px;
    }
    .header-content {
      text-align: center;
      flex: 1;
    }
    .header h2 {
      margin: 8px 0 0;
      font-size: 18px;
      font-weight: 500;
      color: rgba(255, 255, 255, 0.85);
    }
    .subtitle-row {
      display: none;
    }
    .header h1 {
      margin: 0;
      font-size: 28px;
      font-weight: 700;
      color: #4f9dff;
    }

    .logo {
      width: 100px;
      height: 100px;
      object-fit: contain;
    }
    .logo-mtb {
      filter: brightness(0) invert(1);
    }
    @media(max-width: 600px) {
      .header { flex-direction: column; gap: 15px; }
      .header > .logo { display: none; }
      .header-content h2 { display: none; }
      .subtitle-row { 
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 8px;
      }
      .subtitle-row h2 {
        display: block;
        flex: 1;
        margin: 0;
        font-size: 18px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.85);
      }
      .subtitle-row .logo { width: 50px; height: 50px; }
    }

    /* Info Grid */
    .info-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 20px;
      margin-bottom: 30px;
    }
    @media(min-width: 600px) {
      .info-grid { grid-template-columns: 1fr 1fr; }
    }
    .info-card {
      background-color: rgba(255, 255, 255, 0.05);
      padding: 20px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
    .info-card h4 {
      margin: 0 0 10px;
      font-size: 16px;
      font-weight: 600;
      color: #4f9dff;
    }
    .info-card p {
      margin: 6px 0;
      font-size: 14px;
      color: rgba(255, 255, 255, 0.85);
    }

    /* Attendance Summary */
    .attendance-summary {
      background: rgba(79, 157, 255, 0.1);
      border: 1px solid rgba(79, 157, 255, 0.3);
      color: #fbfbfd;
      padding: 20px;
      border-radius: 12px;
      text-align: center;
      margin-bottom: 30px;
    }
    .attendance-summary h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      color: #4f9dff;
    }
    .attendance-summary p {
      margin: 10px 0 0;
      font-size: 15px;
      color: rgba(255, 255, 255, 0.8);
    }

    /* Table */
    .table-wrapper {
      overflow-x: auto;
      border-radius: 12px;
      overflow: hidden;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }
    thead {
      background: rgba(79, 157, 255, 0.2);
      color: #fbfbfd;
    }
    th, td {
      padding: 12px;
      text-align: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    th:first-child {
      border-top-left-radius: 12px;
    }
    th:last-child {
      border-top-right-radius: 12px;
    }
    tbody tr:nth-child(even) { background: rgba(255, 255, 255, 0.03); }
    tbody tr:hover { background: rgba(79, 157, 255, 0.1); }
    tbody tr:last-child td:first-child {
      border-bottom-left-radius: 12px;
    }
    tbody tr:last-child td:last-child {
      border-bottom-right-radius: 12px;
    }

    /* Badges */
    .badge {
      padding: 4px 10px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      color: #fff;
    }
    .badge-success { background: #10B981; }
    .badge-danger { background: #EF4444; }
    .badge-info { background: #3B82F6; }

    /* Footer */
    .footer {
      text-align: center;
      margin-top: 20px;
      padding-top: 12px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 13px;
      color: rgba(255, 255, 255, 0.6);
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <img src="images/orientLogo.png" alt="Orient Logo" class="logo">
      <div class="header-content">
        <h1>ORIENT SCIENCE ACADEMY</h1>
        <h2>Student Attendance Report</h2>
        <div class="subtitle-row">
          <img src="images/orientLogo.png" alt="Orient Logo" class="logo">
          <h2>Student Attendance Report</h2>
          <img src="images/mtb.png" alt="MTB Logo" class="logo logo-mtb">
        </div>
      </div>
      <img src="images/mtb.png" alt="MTB Logo" class="logo logo-mtb">
    </div>

    <div class="info-grid">
      <div class="info-card">
        <h4>Student Information</h4>
        <p><strong>Name:</strong> <?= htmlspecialchars($student['name']) ?></p>
        <p><strong>Father:</strong> <?= htmlspecialchars($student['father_name']) ?></p>
        <p>
  <strong>Class:</strong> <?= htmlspecialchars($student['class_name']) ?> 
  &nbsp; &nbsp; &nbsp;  
  <strong>Phone:</strong> <?= htmlspecialchars($student['phone']) ?>
</p>
      
      </div>
      <div class="info-card">
        <h4>Academic Details</h4>
        <p><strong>Session:</strong> <?= htmlspecialchars($current_session) ?></p>
        <p><strong>Admission:</strong> <?= date('d M Y', strtotime($student['created_at'])) ?></p>
        <p><strong>Subjects:</strong> <?= implode(', ', $subjects) ?></p>
      </div>
    </div>

    <div class="attendance-summary">
      <h3>Overall Attendance: <?= $overall_percentage ?>%</h3>
      <p>Present: <?= $total_present ?> | Absent: <?= $total_absent ?> | Total: <?= $total_days ?></p>
    </div>

    <h3 style="color:#4f9dff; font-size:16px; margin-bottom:10px;">Month-wise Attendance</h3>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Month</th>
            <th>Present</th>
            <th>Absent</th>
            <th>Total</th>
            <th>%</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($monthly_data as $month_data): 
              $month_percentage = $month_data['total_days'] > 0 ? round(($month_data['present_days'] / $month_data['total_days']) * 100, 1) : 0;
          ?>
              <tr>
                  <td><?= date('M Y', strtotime($month_data['month'] . '-01')) ?></td>
                  <td><span class="badge badge-success"><?= $month_data['present_days'] ?></span></td>
                  <td><span class="badge badge-danger"><?= $month_data['absent_days'] ?></span></td>
                  <td><span class="badge badge-info"><?= $month_data['total_days'] ?></span></td>
                  <td><strong><?= $month_percentage ?>%</strong></td>
              </tr>
          <?php endforeach; ?>
          
          <?php if (empty($monthly_data)): ?>
              <tr>
                  <td colspan="5">No attendance records found</td>
              </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="footer">
      <p>Generated on: <?= date('d M Y, h:i A') ?></p>
      <p>© Orient Science Academy</p>
    </div>
  </div>
</body>
</html>