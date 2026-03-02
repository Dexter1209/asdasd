<?php
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";
require_once PROJECT_PATH . "/auth.php";
require_once PROJECT_PATH . "/functions.php";
?>
<!DOCTYPE html>
<html lang="en">
  <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>BRIDGE</title>
      <!-- Correct jQuery CDN -->
      <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
      <!-- Correct DataTables JS CDN -->
      <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
      <!-- Correct DataTables CSS CDN 
      <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css" />-->
      <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
      <link rel="stylesheet" href="modules/user_information/css/user_list.css">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.css">
      <script src="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.js"></script>
      <!-- Bootstrap 5.3.3 CSS -->
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
      <link rel="shortcut icon" href="Pictures/favicon.ico" type="image/x-icon">
  </head>
  <body>
      <div class="main-wrapper">
      <?php echo renderSidebar(); ?>

            <!-- Sidebar Toggle Button -->
            <button class="toggle-btn" onclick="toggleSidebar()">
                <i id="toggleIcon" class="bi bi-chevron-double-left"></i>
            </button>

            <div class="sidebar-overlay"></div>

            <header>
                <a href="home">
                <img src="Pictures/white_logo.png" alt="MCU Logo" class="logo img-fluid">
                </a>
            </header>

          <!-- NEW content wrapper to prevent overlap -->
          <div class="content">
              <div class="container-wrapper">
              <div class="container">
                  <h2>List of Users</h2>
                  <div class="dataTables_wrapper">
                      <div class="table-wrapper">
                          <table id="myTable" class="display nowrap">
                              <thead>
                                  <tr class="top">
                                      <th class="select-column hidden">Select</th>
                                      <th>Username</th>
                                      <th>Full Name</th> 
                                      <th>Email</th>
                                      <th>College</th>
                                      <th>Position</th>
                                      <th>Program</th>
                                      <th>Date Registered</th>
                                  </tr>
                              </thead>                        
                              <tbody id="userTableBody">
                              </tbody>
                          </table>
                          <p class="note"> Note: Click on the User ID to edit the user information.</p>
                      </div> <!--- Table wrapper -->
                  </div> <!--- DataTables wrapper -->
                  <div class="button-container">
                      <button class="button" id="deleteBtn" title="Click here to remove student/s.">Remove User</button>
                  </div>
              </div>
          </div> <!--- Container -->
      </div> <!--- Content wrapper -->

      <!-- Enhanced Delete Modal -->
      <div id="enhancedDeleteModal" class="modal">
        <div class="modal-content">
          <h2>Remove Student</h2>
          <p>You are about to delete the selected usesr(s). Please provide a reason for this action.</p>
          <div style="margin-bottom: 12px; display: flex; align-items: center; gap: 24px;">
            <label style="font-weight: normal; display: flex; align-items: center; gap: 4px; margin-bottom: 0;">
              <input type="radio" name="deleteMode" value="single" checked style="margin-right: 4px;">
              Use one reason for all users
            </label>
            <label style="font-weight: normal; display: flex; align-items: center; gap: 4px; margin-bottom: 0;">
              <input type="radio" name="deleteMode" value="multiple" style="margin-right: 4px;">
              Use separate reason per user
            </label>
          </div>
          <!-- Single Reason Section -->
          <div id="singleReasonSection">
            <div id="singleStudentList" style="margin-bottom: 10px;"></div>
            <label for="singleReasonSelect" style="font-weight: normal;">Select a reason:</label>
            <select id="singleReasonSelect" class="custom-combobox">
              <option value="">Select</option>
              <option value="User resigned">User resigned</option>
              <option value="Moved to other department">User moved to other department</option>
              <option value="Position changed">User's position changed</option>
              <option value="Other">Other (please specify)</option>
            </select>
            <textarea id="singleOtherReason" style="display:none; margin-top:8px; width:100%; min-height:40px;" placeholder="Please specify the reason"></textarea>
          </div>
          <!-- Multiple Reason Section -->
          <div id="multipleReasonSection" style="display:none; max-height: 250px; overflow-y: auto; margin-top: 10px;"></div>
          <div class="modal-buttons" style="margin-top: 20px;">         
            <button id="cancelDeleteWithReason" class="button cancel-delete btn-back">Cancel</button>
            <button id="confirmDeleteWithReason" class="button delete-confirm">Confirm and Delete</button>
          </div>
        </div>
      </div>

      <!-- Bootstrap JS -->
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>     
      <script src="modules/user_information/js/user_list.js"></script>
      <script src="core/get_pending_count.js"></script>
      <script src="core/session_warning.js"></script>
      <script>
            window.userSession = {
            level: <?php echo json_encode($_SESSION['level']); ?>,
            college: <?php echo json_encode($_SESSION['college']); ?>,
            program: <?php echo json_encode($_SESSION['program']); ?>
            };
            
        document.addEventListener('DOMContentLoaded', function () {
          const formData = new FormData();
          formData.append('college', <?php echo json_encode($_SESSION['college']); ?>);
          formData.append('program', <?php echo json_encode($_SESSION['program']); ?>);

          fetch("/bridge/modules/user_information/processes/process_populate_user_list.php", {
            method: "POST",
            body: formData
          })
          .then(res => res.text())
          .then(data => {
            const table = window.userInfoTable || $('#myTable').DataTable();
            table.clear();
            const $rows = $(data).filter('tr');
            $rows.each(function () { table.row.add(this); });
            table.draw(false);
          })
          .catch(err => console.error("Error loading user table:", err));
        });
    </script>
  </body>
</html>